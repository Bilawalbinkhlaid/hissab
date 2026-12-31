<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\DocumentSequenceService;
use App\Services\HrPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrPayrollController extends Controller
{
    /**
     * Payroll Runs / Payroll Sheet Directory
     */
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        $monthFilter = $request->input('month');
        $branchFilter = $request->input('branch_id');

        $query = DB::table('hr_payrolls as p')
            ->leftJoin('branches as b', 'p.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'p.created_by', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'b.name as branch_name', 'u.name as created_by_name');

        if ($monthFilter) {
            $query->where('p.payroll_month', $monthFilter);
        }
        if ($branchFilter) {
            $query->where('p.branch_id', $branchFilter);
        }

        $payrolls = $query->orderBy('p.payroll_month', 'desc')->orderBy('p.id', 'desc')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        return view('tenant.hr.payroll.index', compact('payrolls', 'branches', 'monthFilter', 'branchFilter'));
    }

    /**
     * Generate Monthly Payroll Screen
     */
    public function create(Request $request)
    {
        $tenantId = active_tenant_id();
        HrPayrollService::ensureDefaultComponents($tenantId);

        $payrollMonth = $request->input('payroll_month', date('Y-m'));
        $branchId = $request->input('branch_id');

        $empQuery = DB::table('hr_employees as e')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', 'active')
            ->select('e.*', 'b.name as branch_name');

        if ($branchId) {
            $empQuery->where('e.branch_id', $branchId);
        }

        $employees = $empQuery->orderBy('e.name', 'asc')->get();

        // Check which employees already have non-cancelled payroll generated for this month
        $existingEmpIds = DB::table('hr_payroll_items as pi')
            ->join('hr_payrolls as p', 'pi.payroll_id', '=', 'p.id')
            ->where('pi.tenant_id', $tenantId)
            ->where('p.payroll_month', $payrollMonth)
            ->where('p.status', '!=', 'cancelled')
            ->pluck('pi.employee_id')
            ->toArray();

        foreach ($employees as $emp) {
            $emp->already_generated = in_array($emp->id, $existingEmpIds);
            $breakdown = HrPayrollService::getEmployeePayrollBreakdown($tenantId, $emp->id, (float)$emp->basic_salary);
            $emp->breakdown = $breakdown;
        }

        $branches = DB::table('branches')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $bankAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();

        return view('tenant.hr.payroll.create', compact(
            'payrollMonth',
            'branchId',
            'employees',
            'branches',
            'cashAccounts',
            'bankAccounts'
        ));
    }

    /**
     * Store Generated Payroll Sheet and optionally Disburse Salaries immediately (Cash / Bank)
     */
    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'payroll_month' => 'required|regex:/^\d{4}-\d{2}$/',
            'payment_date' => 'required|date',
            'employees' => 'required|array|min:1',
        ]);

        $selectedRows = array_filter($request->employees, function ($row) {
            return !empty($row['selected']);
        });

        if (empty($selectedRows)) {
            return redirect()->back()->withInput()->with('error', 'Please select at least one employee to generate payroll.');
        }

        $payNow = $request->input('action') === 'generate_and_pay';

        try {
            $payrollId = DB::transaction(function () use ($tenantId, $request, $selectedRows, $payNow) {
                $branchId = $request->branch_id ?: active_branch_id();
                $payrollNo = DocumentSequenceService::generateNextNumber($tenantId, 'payroll', $branchId, 'PAY-');

                $payrollId = DB::table('hr_payrolls')->insertGetId([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'payroll_no' => $payrollNo,
                    'payroll_month' => $request->payroll_month,
                    'payment_date' => $request->payment_date,
                    'status' => 'draft',
                    'notes' => $request->notes,
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $disburseQueue = [];
                $seqIndex = 1;

                foreach ($selectedRows as $empId => $row) {
                    $empId = (int)$empId;
                    $emp = DB::table('hr_employees')->where('id', $empId)->where('tenant_id', $tenantId)->first();
                    if (!$emp) {
                        continue;
                    }

                    // Prevent double generation for same month
                    $alreadyExists = DB::table('hr_payroll_items as pi')
                        ->join('hr_payrolls as p', 'pi.payroll_id', '=', 'p.id')
                        ->where('pi.tenant_id', $tenantId)
                        ->where('pi.employee_id', $empId)
                        ->where('p.payroll_month', $request->payroll_month)
                        ->where('p.status', '!=', 'cancelled')
                        ->exists();
                    if ($alreadyExists) {
                        throw new \Exception("Payroll for {$emp->name} ({$request->payroll_month}) is already generated.");
                    }

                    $basic = round((float)($row['basic_salary'] ?? $emp->basic_salary), 2);
                    $extraAllowance = round((float)($row['extra_allowance'] ?? 0), 2);
                    $extraDeduction = round((float)($row['extra_deduction'] ?? 0), 2);
                    $mode = in_array($row['payment_mode'] ?? $emp->payment_mode, ['cash', 'bank']) ? ($row['payment_mode'] ?? $emp->payment_mode) : 'cash';
                    $accountId = !empty($row['account_id']) ? (int)$row['account_id'] : ($emp->default_account_id ?: null);

                    $breakdown = HrPayrollService::getEmployeePayrollBreakdown($tenantId, $empId, $basic);
                    $totalAllowances = round($breakdown['total_allowances'] + $extraAllowance, 2);
                    $totalDeductions = round($breakdown['total_deductions'] + $extraDeduction, 2);
                    $grossSalary = round($basic + $totalAllowances, 2);
                    $netSalary = round(max(0, $grossSalary - $totalDeductions), 2);

                    $slipNo = $payrollNo . '-' . str_pad($seqIndex++, 3, '0', STR_PAD_LEFT);

                    $itemId = DB::table('hr_payroll_items')->insertGetId([
                        'tenant_id' => $tenantId,
                        'branch_id' => $emp->branch_id ?: $branchId,
                        'payroll_id' => $payrollId,
                        'employee_id' => $empId,
                        'slip_no' => $slipNo,
                        'basic_salary' => $basic,
                        'total_allowances' => $totalAllowances,
                        'total_deductions' => $totalDeductions,
                        'gross_salary' => $grossSalary,
                        'net_salary' => $netSalary,
                        'payment_mode' => $mode,
                        'account_id' => $accountId,
                        'payment_status' => 'unpaid',
                        'notes' => $row['notes'] ?? null,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    foreach ($breakdown['items'] as $comp) {
                        DB::table('hr_payroll_item_components')->insert([
                            'payroll_item_id' => $itemId,
                            'pay_component_id' => $comp->pay_component_id,
                            'component_name' => $comp->name,
                            'component_type' => $comp->type,
                            'amount' => $comp->computed_amount,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    if ($extraAllowance > 0) {
                        DB::table('hr_payroll_item_components')->insert([
                            'payroll_item_id' => $itemId,
                            'pay_component_id' => null,
                            'component_name' => 'Bonus / Extra Allowance',
                            'component_type' => 'allowance',
                            'amount' => $extraAllowance,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    if ($extraDeduction > 0) {
                        DB::table('hr_payroll_item_components')->insert([
                            'payroll_item_id' => $itemId,
                            'pay_component_id' => null,
                            'component_name' => 'Other / Extra Deduction',
                            'component_type' => 'deduction',
                            'amount' => $extraDeduction,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    if ($payNow) {
                        $disburseQueue[] = [
                            'item_id' => $itemId,
                            'mode' => $mode,
                            'account_id' => $accountId,
                            'ref' => $row['payment_ref'] ?? null,
                        ];
                    }
                }

                HrPayrollService::recalculatePayrollHeader($tenantId, $payrollId);

                foreach ($disburseQueue as $q) {
                    HrPayrollService::disbursePayrollItem(
                        $tenantId,
                        $q['item_id'],
                        $q['mode'],
                        $q['account_id'],
                        $request->payment_date,
                        $q['ref']
                    );
                }

                AuditService::log('create', 'hr_payrolls', $payrollId, null, [
                    'payroll_no' => $payrollNo,
                    'payroll_month' => $request->payroll_month,
                    'paid_now' => $payNow,
                ]);

                return $payrollId;
            });

            $msg = $payNow
                ? 'Payroll generated and salaries disbursed! Cash In Hand / Bank balances updated.'
                : 'Payroll sheet generated as Draft. You can pay salaries individually or all at once below.';

            return redirect()->route('tenant.hr.payroll.show', $payrollId)->with('success', $msg);
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    /**
     * View & Print Monthly Payroll Sheet
     */
    public function show($id)
    {
        $tenantId = active_tenant_id();

        $payroll = DB::table('hr_payrolls as p')
            ->leftJoin('branches as b', 'p.branch_id', '=', 'b.id')
            ->where('p.id', $id)
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'b.name as branch_name')
            ->first();

        if (!$payroll) {
            return redirect()->route('tenant.hr.payroll.index')->with('error', 'Payroll sheet not found.');
        }

        $items = DB::table('hr_payroll_items as pi')
            ->join('hr_employees as e', 'pi.employee_id', '=', 'e.id')
            ->leftJoin('accounts as a', 'pi.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'pi.branch_id', '=', 'b.id')
            ->where('pi.payroll_id', $id)
            ->where('pi.tenant_id', $tenantId)
            ->select(
                'pi.*',
                'e.employee_code',
                'e.name as employee_name',
                'e.designation',
                'e.department',
                'e.phone',
                'e.bank_name as emp_bank_name',
                'e.bank_account_number as emp_bank_account',
                'a.account_name',
                'a.bank_name as paid_bank_name',
                'b.name as branch_name'
            )
            ->orderBy('pi.id', 'asc')
            ->get();

        foreach ($items as $item) {
            $item->components = DB::table('hr_payroll_item_components')
                ->where('payroll_item_id', $item->id)
                ->orderBy('component_type', 'asc')
                ->get();
        }

        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $bankAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();

        return view('tenant.hr.payroll.show', compact('payroll', 'items', 'cashAccounts', 'bankAccounts'));
    }

    /**
     * Pay a single salary slip (Cash or Bank)
     */
    public function payItem(Request $request, $itemId)
    {
        $tenantId = active_tenant_id();
        $request->validate([
            'payment_mode' => 'required|in:cash,bank',
            'account_id' => 'nullable|integer',
            'paid_date' => 'required|date',
            'payment_ref' => 'nullable|string|max:100',
        ]);

        try {
            HrPayrollService::disbursePayrollItem(
                $tenantId,
                (int)$itemId,
                $request->payment_mode,
                $request->account_id ? (int)$request->account_id : null,
                $request->paid_date,
                $request->payment_ref
            );

            return redirect()->back()->with('success', 'Salary paid cleanly and deducted from selected ' . strtoupper($request->payment_mode) . ' account!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Batch pay all unpaid items on a Payroll Sheet
     */
    public function payAll(Request $request, $payrollId)
    {
        $tenantId = active_tenant_id();
        $request->validate([
            'paid_date' => 'required|date',
            'batch_mode' => 'required|in:employee_default,cash,bank',
            'account_id' => 'nullable|integer',
        ]);

        try {
            $unpaidItems = DB::table('hr_payroll_items')
                ->where('tenant_id', $tenantId)
                ->where('payroll_id', $payrollId)
                ->where('payment_status', 'unpaid')
                ->get();

            if ($unpaidItems->isEmpty()) {
                return redirect()->back()->with('error', 'All salary slips on this sheet are already paid.');
            }

            DB::transaction(function () use ($tenantId, $unpaidItems, $request) {
                foreach ($unpaidItems as $item) {
                    $mode = $request->batch_mode === 'employee_default' ? $item->payment_mode : $request->batch_mode;
                    $accId = $request->batch_mode === 'employee_default'
                        ? ($item->account_id ?: null)
                        : ($request->account_id ? (int)$request->account_id : null);

                    HrPayrollService::disbursePayrollItem(
                        $tenantId,
                        (int)$item->id,
                        $mode,
                        $accId,
                        $request->paid_date,
                        $request->payment_ref
                    );
                }
            });

            return redirect()->back()->with('success', 'All pending salaries paid and deducted from Cash/Bank accounts!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Reverse a salary payment & restore Cash/Bank account balance
     */
    public function reverseItem($itemId)
    {
        $tenantId = active_tenant_id();
        try {
            HrPayrollService::reversePayrollItemPayment($tenantId, (int)$itemId);
            return redirect()->back()->with('success', 'Salary payment reversed and account balance restored.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Printable Individual Salary Slip
     */
    public function slip($itemId)
    {
        $tenantId = active_tenant_id();

        $item = DB::table('hr_payroll_items as pi')
            ->join('hr_payrolls as p', 'pi.payroll_id', '=', 'p.id')
            ->join('hr_employees as e', 'pi.employee_id', '=', 'e.id')
            ->leftJoin('branches as b', 'pi.branch_id', '=', 'b.id')
            ->leftJoin('accounts as a', 'pi.account_id', '=', 'a.id')
            ->where('pi.id', $itemId)
            ->where('pi.tenant_id', $tenantId)
            ->select(
                'pi.*',
                'p.payroll_no',
                'p.payroll_month',
                'p.payment_date',
                'e.employee_code',
                'e.name as employee_name',
                'e.father_name',
                'e.cnic',
                'e.phone',
                'e.designation',
                'e.department',
                'e.joining_date',
                'e.bank_name as emp_bank_name',
                'e.bank_account_title as emp_bank_title',
                'e.bank_account_number as emp_bank_account',
                'b.name as branch_name',
                'a.account_name',
                'a.bank_name as paid_bank_name'
            )
            ->first();

        if (!$item) {
            return redirect()->route('tenant.hr.payroll.index')->with('error', 'Salary slip not found.');
        }

        $components = DB::table('hr_payroll_item_components')
            ->where('payroll_item_id', $item->id)
            ->orderBy('component_type', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        $allowances = $components->where('component_type', 'allowance');
        $deductions = $components->where('component_type', 'deduction');

        return view('tenant.hr.payroll.slip', compact('item', 'allowances', 'deductions'));
    }

    /**
     * Delete entire Payroll Run (safely reversing any Cash/Bank disbursements first)
     */
    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($tenantId, $id) {
                $payroll = DB::table('hr_payrolls')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payroll) {
                    throw new \Exception('Payroll run not found.');
                }

                $items = DB::table('hr_payroll_items')->where('payroll_id', $id)->where('tenant_id', $tenantId)->get();
                foreach ($items as $item) {
                    if ($item->payment_status === 'paid') {
                        HrPayrollService::reversePayrollItemPayment($tenantId, (int)$item->id);
                    }
                }

                DB::table('hr_payrolls')->where('id', $id)->where('tenant_id', $tenantId)->delete();
                AuditService::log('delete', 'hr_payrolls', $id, ['payroll_no' => $payroll->payroll_no, 'payroll_month' => $payroll->payroll_month], null);
            });

            return redirect()->route('tenant.hr.payroll.index')->with('success', 'Payroll sheet deleted and any paid Cash/Bank deductions reversed cleanly.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
