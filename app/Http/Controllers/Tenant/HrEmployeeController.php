<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\HrPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrEmployeeController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        HrPayrollService::ensureDefaultComponents($tenantId);

        $employees = DB::table('hr_employees as e')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->leftJoin('accounts as a', 'e.default_account_id', '=', 'a.id')
            ->where('e.tenant_id', $tenantId)
            ->select(
                'e.*',
                'b.name as branch_name',
                'a.account_name as default_account_name',
                'a.bank_name as account_bank_name'
            )
            ->orderBy('e.id', 'desc')
            ->get();

        foreach ($employees as $emp) {
            $breakdown = HrPayrollService::getEmployeePayrollBreakdown($tenantId, $emp->id, (float)$emp->basic_salary);
            $emp->total_allowances = $breakdown['total_allowances'];
            $emp->total_deductions = $breakdown['total_deductions'];
            $emp->net_salary = $breakdown['net_salary'];
        }

        $stats = [
            'total_employees' => $employees->count(),
            'active_employees' => $employees->where('status', 'active')->count(),
            'monthly_payroll_est' => (float)$employees->where('status', 'active')->sum('net_salary'),
        ];

        $branches = DB::table('branches')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $bankAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();

        return view('tenant.hr.employees.index', compact('employees', 'stats', 'branches', 'cashAccounts', 'bankAccounts'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        HrPayrollService::ensureDefaultComponents($tenantId);

        $branches = DB::table('branches')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $bankAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();
        $components = DB::table('hr_pay_components')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('type', 'asc')->orderBy('name', 'asc')->get();

        return view('tenant.hr.employees.create', compact('branches', 'cashAccounts', 'bankAccounts', 'components'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'branch_id' => 'nullable|integer',
            'basic_salary' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,bank',
            'default_account_id' => 'nullable|integer',
        ]);

        try {
            $employeeId = DB::transaction(function () use ($tenantId, $request) {
                $count = DB::table('hr_employees')->where('tenant_id', $tenantId)->count();
                $code = 'EMP-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
                while (DB::table('hr_employees')->where('tenant_id', $tenantId)->where('employee_code', $code)->exists()) {
                    $count++;
                    $code = 'EMP-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
                }

                $branchId = $request->branch_id ?: active_branch_id();
                $accountId = $request->default_account_id;
                if (!$accountId && $request->payment_mode === 'cash') {
                    $accountId = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->value('id');
                }

                $empId = DB::table('hr_employees')->insertGetId([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'employee_code' => $code,
                    'name' => $request->name,
                    'father_name' => $request->father_name,
                    'phone' => $request->phone,
                    'cnic' => $request->cnic,
                    'email' => $request->email,
                    'department' => $request->department,
                    'designation' => $request->designation,
                    'joining_date' => $request->joining_date ?: date('Y-m-d'),
                    'employment_type' => $request->employment_type ?: 'full_time',
                    'basic_salary' => (float)$request->basic_salary,
                    'payment_mode' => $request->payment_mode,
                    'default_account_id' => $accountId,
                    'bank_name' => $request->bank_name,
                    'bank_account_title' => $request->bank_account_title,
                    'bank_account_number' => $request->bank_account_number,
                    'address' => $request->address,
                    'notes' => $request->notes,
                    'status' => $request->status ?: 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Save optional inline Allowances & Deductions if passed during registration
                if (is_array($request->components)) {
                    foreach ($request->components as $row) {
                        $compId = (int)($row['pay_component_id'] ?? 0);
                        $amt = (float)($row['amount_or_rate'] ?? 0);
                        if ($compId > 0 && $amt > 0) {
                            $comp = DB::table('hr_pay_components')->where('id', $compId)->where('tenant_id', $tenantId)->first();
                            if ($comp) {
                                DB::table('hr_employee_pay_components')->insert([
                                    'tenant_id' => $tenantId,
                                    'employee_id' => $empId,
                                    'pay_component_id' => $compId,
                                    'calculation_type' => in_array($row['calculation_type'] ?? 'fixed', ['fixed', 'percentage']) ? $row['calculation_type'] : 'fixed',
                                    'amount_or_rate' => $amt,
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]);
                            }
                        }
                    }
                }

                AuditService::log('create', 'hr_employees', $empId, null, [
                    'employee_code' => $code,
                    'name' => $request->name,
                    'basic_salary' => (float)$request->basic_salary,
                ]);

                return $empId;
            });

            if ($request->input('after_save') === 'payroll_setup') {
                return redirect()->route('tenant.hr.employees.setup', $employeeId)
                    ->with('success', 'Employee registered! Now fine-tune their Allowances & Deductions below.');
            }

            return redirect()->route('tenant.hr.employees.index')
                ->with('success', 'Employee registered successfully!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'basic_salary' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,bank',
        ]);

        $emp = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$emp) {
            return redirect()->route('tenant.hr.employees.index')->with('error', 'Employee not found.');
        }

        $accountId = $request->default_account_id;
        if (!$accountId && $request->payment_mode === 'cash') {
            $accountId = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->value('id');
        }

        DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->update([
            'branch_id' => $request->branch_id ?: $emp->branch_id,
            'name' => $request->name,
            'father_name' => $request->father_name,
            'phone' => $request->phone,
            'cnic' => $request->cnic,
            'email' => $request->email,
            'department' => $request->department,
            'designation' => $request->designation,
            'joining_date' => $request->joining_date ?: $emp->joining_date,
            'employment_type' => $request->employment_type ?: $emp->employment_type,
            'basic_salary' => (float)$request->basic_salary,
            'payment_mode' => $request->payment_mode,
            'default_account_id' => $accountId,
            'bank_name' => $request->bank_name,
            'bank_account_title' => $request->bank_account_title,
            'bank_account_number' => $request->bank_account_number,
            'address' => $request->address,
            'notes' => $request->notes,
            'status' => $request->status ?: 'active',
            'updated_at' => now(),
        ]);

        AuditService::log('update', 'hr_employees', $id, ['name' => $emp->name], ['name' => $request->name, 'basic_salary' => (float)$request->basic_salary]);

        return redirect()->route('tenant.hr.employees.index')->with('success', 'Employee profile updated successfully!');
    }

    /**
     * Payroll Setup per Employee (Basic Salary, Transfer Mode Cash/Bank, Allowances & Deductions)
     */
    public function setup($id)
    {
        $tenantId = active_tenant_id();
        HrPayrollService::ensureDefaultComponents($tenantId);

        $employee = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$employee) {
            return redirect()->route('tenant.hr.employees.index')->with('error', 'Employee not found.');
        }

        $allEmployees = DB::table('hr_employees')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $components = DB::table('hr_pay_components')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('type', 'asc')->orderBy('name', 'asc')->get();
        $assigned = DB::table('hr_employee_pay_components as epc')
            ->join('hr_pay_components as pc', 'epc.pay_component_id', '=', 'pc.id')
            ->where('epc.tenant_id', $tenantId)
            ->where('epc.employee_id', $id)
            ->select('epc.*', 'pc.name', 'pc.type')
            ->get();

        $cashAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $bankAccounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();

        return view('tenant.hr.employees.setup', compact('employee', 'allEmployees', 'components', 'assigned', 'cashAccounts', 'bankAccounts'));
    }

    public function saveSetup(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'basic_salary' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,bank',
            'default_account_id' => 'nullable|integer',
        ]);

        $employee = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$employee) {
            return redirect()->route('tenant.hr.employees.index')->with('error', 'Employee not found.');
        }

        try {
            DB::transaction(function () use ($tenantId, $id, $request) {
                $accountId = $request->default_account_id;
                if (!$accountId && $request->payment_mode === 'cash') {
                    $accountId = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->value('id');
                }
                if ($request->payment_mode === 'bank' && !$accountId) {
                    throw new \Exception('Please select a default Bank Account when salary transfer mode is Bank.');
                }

                DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->update([
                    'basic_salary' => (float)$request->basic_salary,
                    'payment_mode' => $request->payment_mode,
                    'default_account_id' => $accountId,
                    'bank_name' => $request->bank_name,
                    'bank_account_title' => $request->bank_account_title,
                    'bank_account_number' => $request->bank_account_number,
                    'updated_at' => now(),
                ]);

                DB::table('hr_employee_pay_components')
                    ->where('tenant_id', $tenantId)
                    ->where('employee_id', $id)
                    ->delete();

                if (is_array($request->items)) {
                    foreach ($request->items as $item) {
                        $compId = (int)($item['pay_component_id'] ?? 0);
                        $amt = (float)($item['amount_or_rate'] ?? 0);
                        if ($compId <= 0 || $amt <= 0) {
                            continue;
                        }
                        $comp = DB::table('hr_pay_components')->where('id', $compId)->where('tenant_id', $tenantId)->first();
                        if ($comp) {
                            DB::table('hr_employee_pay_components')->insert([
                                'tenant_id' => $tenantId,
                                'employee_id' => $id,
                                'pay_component_id' => $compId,
                                'calculation_type' => in_array($item['calculation_type'] ?? 'fixed', ['fixed', 'percentage']) ? $item['calculation_type'] : 'fixed',
                                'amount_or_rate' => $amt,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }

                AuditService::log('update_payroll_setup', 'hr_employees', $id, null, [
                    'basic_salary' => (float)$request->basic_salary,
                    'payment_mode' => $request->payment_mode,
                    'default_account_id' => $accountId,
                ]);
            });

            return redirect()->route('tenant.hr.employees.setup', $id)
                ->with('success', 'Employee payroll setup, allowances & deductions saved!');
        } catch (\Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();
        $emp = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$emp) {
            return redirect()->back()->with('error', 'Employee not found.');
        }

        $hasPayroll = DB::table('hr_payroll_items')->where('employee_id', $id)->where('tenant_id', $tenantId)->exists();
        if ($hasPayroll) {
            DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->update(['status' => 'inactive', 'updated_at' => now()]);
            return redirect()->route('tenant.hr.employees.index')->with('success', 'Employee has existing payroll history so their status was marked Inactive.');
        }

        DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        AuditService::log('delete', 'hr_employees', $id, ['name' => $emp->name], null);

        return redirect()->route('tenant.hr.employees.index')->with('success', 'Employee deleted successfully.');
    }
}
