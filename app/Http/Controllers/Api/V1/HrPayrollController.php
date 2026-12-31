<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\DocumentSequenceService;
use App\Services\HrPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HrPayrollController extends BaseApiController
{
    /**
     * List generated Payroll Sheets.
     * GET /api/v1/hr/payroll
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_view')) {
            return $this->permissionDeniedResponse('view payroll sheets');
        }

        $tenantId = $this->getTenantId($user, $request);

        $query = DB::table('hr_payrolls as p')
            ->leftJoin('branches as b', 'p.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'p.created_by', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'b.name as branch_name', 'u.name as created_by_name');

        if ($request->filled('payroll_month')) {
            $query->where('p.payroll_month', $request->query('payroll_month'));
        }
        if ($request->filled('branch_id')) {
            $query->where('p.branch_id', (int) $request->query('branch_id'));
        }
        if ($request->filled('status')) {
            $query->where('p.status', $request->query('status'));
        }

        $query->orderBy('p.payroll_month', 'desc')->orderBy('p.id', 'desc');

        $perPage = max(1, min((int) $request->query('per_page', 15), 100));
        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $payrolls = $query->forPage($page, $perPage)->get();

        return $this->successResponse($payrolls, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Preview active employees & computed salaries before generating payroll.
     * GET /api/v1/hr/payroll/eligible-employees
     */
    public function eligibleEmployees(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_generate') && !$this->userHasPermission($user, 'hr.payroll_view')) {
            return $this->permissionDeniedResponse('view eligible payroll employees');
        }

        $tenantId = $this->getTenantId($user, $request);
        $payrollMonth = $request->query('payroll_month', date('Y-m'));
        $branchId = $request->filled('branch_id') ? (int) $request->query('branch_id') : null;

        $empQuery = DB::table('hr_employees as e')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->leftJoin('accounts as a', 'e.default_account_id', '=', 'a.id')
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', 'active')
            ->select('e.*', 'b.name as branch_name', 'a.account_name as default_account_name');

        if ($branchId) {
            $empQuery->where('e.branch_id', $branchId);
        }

        $employees = $empQuery->orderBy('e.name', 'asc')->get();

        $existingEmpIds = DB::table('hr_payroll_items as pi')
            ->join('hr_payrolls as p', 'pi.payroll_id', '=', 'p.id')
            ->where('pi.tenant_id', $tenantId)
            ->where('p.payroll_month', $payrollMonth)
            ->where('p.status', '!=', 'cancelled')
            ->pluck('pi.employee_id')
            ->toArray();

        foreach ($employees as $emp) {
            $emp->already_generated = in_array($emp->id, $existingEmpIds);
            $emp->breakdown = HrPayrollService::getEmployeePayrollBreakdown($tenantId, (int) $emp->id, (float) $emp->basic_salary);
        }

        return $this->successResponse([
            'payroll_month' => $payrollMonth,
            'employees' => $employees,
        ]);
    }

    /**
     * Generate a Payroll Sheet and optionally disburse salaries immediately (deducting Cash In Hand / Bank).
     * POST /api/v1/hr/payroll
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_generate')) {
            return $this->permissionDeniedResponse('generate payroll');
        }

        $payNow = $request->boolean('pay_now');
        if ($payNow && !$this->userHasPermission($user, 'hr.payroll_pay')) {
            return $this->permissionDeniedResponse('disburse salaries');
        }

        $validator = Validator::make($request->all(), [
            'payroll_month' => 'required|regex:/^\d{4}-\d{2}$/',
            'payment_date' => 'required|date',
            'branch_id' => 'nullable|integer',
            'employees' => 'required|array|min:1',
            'employees.*.employee_id' => 'required|integer',
            'employees.*.basic_salary' => 'nullable|numeric|min:0',
            'employees.*.extra_allowance' => 'nullable|numeric|min:0',
            'employees.*.extra_deduction' => 'nullable|numeric|min:0',
            'employees.*.payment_mode' => 'nullable|in:cash,bank',
            'employees.*.account_id' => 'nullable|integer',
            'pay_now' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        try {
            $payrollId = DB::transaction(function () use ($tenantId, $branchId, $request, $user, $payNow) {
                $payrollNo = DocumentSequenceService::generateNextNumber($tenantId, 'payroll', $branchId, 'PAY-');

                $payrollId = DB::table('hr_payrolls')->insertGetId([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'payroll_no' => $payrollNo,
                    'payroll_month' => $request->payroll_month,
                    'payment_date' => $request->payment_date,
                    'status' => 'draft',
                    'notes' => $request->notes,
                    'created_by' => $user ? $user->id : 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                $disburseQueue = [];
                $seqIndex = 1;

                foreach ($request->employees as $row) {
                    $empId = (int) $row['employee_id'];
                    $emp = DB::table('hr_employees')->where('id', $empId)->where('tenant_id', $tenantId)->first();
                    if (!$emp) {
                        throw new \Exception("Employee ID {$empId} not found.");
                    }

                    $alreadyExists = DB::table('hr_payroll_items as pi')
                        ->join('hr_payrolls as p', 'pi.payroll_id', '=', 'p.id')
                        ->where('pi.tenant_id', $tenantId)
                        ->where('pi.employee_id', $empId)
                        ->where('p.payroll_month', $request->payroll_month)
                        ->where('p.status', '!=', 'cancelled')
                        ->exists();

                    if ($alreadyExists) {
                        throw new \Exception("Payroll for {$emp->name} ({$request->payroll_month}) already exists.");
                    }

                    $basic = round((float) ($row['basic_salary'] ?? $emp->basic_salary), 2);
                    $extraAllowance = round((float) ($row['extra_allowance'] ?? 0), 2);
                    $extraDeduction = round((float) ($row['extra_deduction'] ?? 0), 2);
                    $mode = in_array($row['payment_mode'] ?? $emp->payment_mode, ['cash', 'bank'])
                        ? ($row['payment_mode'] ?? $emp->payment_mode)
                        : 'cash';
                    $accountId = !empty($row['account_id']) ? (int) $row['account_id'] : ($emp->default_account_id ?: null);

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

                $this->logAudit($request, $user, $tenantId, $branchId, 'create', 'hr_payrolls', $payrollId, null, [
                    'payroll_no' => $payrollNo,
                    'payroll_month' => $request->payroll_month,
                    'pay_now' => $payNow,
                ]);

                return $payrollId;
            });

            return $this->successResponse(
                $this->fetchPayrollSheet($tenantId, $payrollId),
                $payNow ? 'Payroll generated and salaries disbursed from Cash/Bank accounts.' : 'Draft payroll sheet generated successfully.',
                201
            );
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * View full Payroll Sheet with all employees & components.
     * GET /api/v1/hr/payroll/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_view')) {
            return $this->permissionDeniedResponse('view payroll sheet');
        }

        $tenantId = $this->getTenantId($user, $request);
        $data = $this->fetchPayrollSheet($tenantId, (int) $id);
        if (!$data) {
            return $this->errorResponse('Payroll sheet not found.', 404);
        }

        return $this->successResponse($data);
    }

    /**
     * Pay a single employee's salary slip via Cash or Bank and deduct account balance.
     * POST /api/v1/hr/payroll-items/{itemId}/pay
     */
    public function payItem(Request $request, $itemId)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_pay')) {
            return $this->permissionDeniedResponse('disburse employee salary');
        }

        $validator = Validator::make($request->all(), [
            'payment_mode' => 'required|in:cash,bank',
            'account_id' => 'nullable|integer',
            'paid_date' => 'required|date',
            'payment_ref' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            HrPayrollService::disbursePayrollItem(
                $tenantId,
                (int) $itemId,
                $request->payment_mode,
                $request->account_id ? (int) $request->account_id : null,
                $request->paid_date,
                $request->payment_ref
            );

            $item = DB::table('hr_payroll_items as pi')
                ->leftJoin('accounts as a', 'pi.account_id', '=', 'a.id')
                ->where('pi.id', $itemId)
                ->select('pi.*', 'a.account_name', 'a.current_balance as account_balance_after')
                ->first();

            return $this->successResponse($item, 'Salary disbursed and deducted from selected ' . strtoupper($request->payment_mode) . ' account.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Batch pay all pending salary slips in a Payroll Sheet.
     * POST /api/v1/hr/payroll/{id}/pay-all
     */
    public function payAll(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_pay')) {
            return $this->permissionDeniedResponse('disburse payroll salaries');
        }

        $validator = Validator::make($request->all(), [
            'paid_date' => 'required|date',
            'batch_mode' => 'required|in:employee_default,cash,bank',
            'account_id' => 'nullable|integer',
            'payment_ref' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $unpaidItems = DB::table('hr_payroll_items')
                ->where('tenant_id', $tenantId)
                ->where('payroll_id', $id)
                ->where('payment_status', 'unpaid')
                ->get();

            if ($unpaidItems->isEmpty()) {
                return $this->errorResponse('All salary slips on this payroll sheet are already paid.', 400);
            }

            DB::transaction(function () use ($tenantId, $unpaidItems, $request) {
                foreach ($unpaidItems as $item) {
                    $mode = $request->batch_mode === 'employee_default' ? $item->payment_mode : $request->batch_mode;
                    $accId = $request->batch_mode === 'employee_default'
                        ? ($item->account_id ?: null)
                        : ($request->account_id ? (int) $request->account_id : null);

                    HrPayrollService::disbursePayrollItem(
                        $tenantId,
                        (int) $item->id,
                        $mode,
                        $accId,
                        $request->paid_date,
                        $request->payment_ref
                    );
                }
            });

            return $this->successResponse($this->fetchPayrollSheet($tenantId, (int) $id), 'All pending salaries paid and deducted cleanly.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Reverse a salary payment & restore Cash/Bank account balance.
     * POST /api/v1/hr/payroll-items/{itemId}/reverse
     */
    public function reverseItem(Request $request, $itemId)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_pay')) {
            return $this->permissionDeniedResponse('reverse salary payments');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            HrPayrollService::reversePayrollItemPayment($tenantId, (int) $itemId);
            return $this->successResponse(null, 'Salary payment reversed and Cash/Bank account balance restored.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get single employee Salary Slip JSON (Earnings, Deductions, Net Salary, Transfer Account).
     * GET /api/v1/hr/payroll-items/{itemId}/slip
     */
    public function slip(Request $request, $itemId)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_view')) {
            return $this->permissionDeniedResponse('view salary slip');
        }

        $tenantId = $this->getTenantId($user, $request);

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
                'e.bank_name as emp_bank_name',
                'e.bank_account_title as emp_bank_title',
                'e.bank_account_number as emp_bank_account',
                'b.name as branch_name',
                'a.account_name',
                'a.bank_name as paid_bank_name'
            )
            ->first();

        if (!$item) {
            return $this->errorResponse('Salary slip not found.', 404);
        }

        $components = DB::table('hr_payroll_item_components')
            ->where('payroll_item_id', $item->id)
            ->orderBy('component_type', 'asc')
            ->get();

        $tenant = DB::table('tenants')->where('id', $tenantId)->select('id', 'name', 'phone', 'email', 'address', 'logo')->first();

        return $this->successResponse([
            'company' => $tenant,
            'slip' => $item,
            'allowances' => $components->where('component_type', 'allowance')->values(),
            'deductions' => $components->where('component_type', 'deduction')->values(),
        ]);
    }

    /**
     * Delete Payroll Run & safely reverse any Cash/Bank disbursements.
     * DELETE /api/v1/hr/payroll/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.payroll_delete')) {
            return $this->permissionDeniedResponse('delete payroll runs');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            DB::transaction(function () use ($tenantId, $id, $request, $user) {
                $payroll = DB::table('hr_payrolls')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$payroll) {
                    throw new \Exception('Payroll sheet not found.');
                }

                $items = DB::table('hr_payroll_items')->where('payroll_id', $id)->where('tenant_id', $tenantId)->get();
                foreach ($items as $item) {
                    if ($item->payment_status === 'paid') {
                        HrPayrollService::reversePayrollItemPayment($tenantId, (int) $item->id);
                    }
                }

                DB::table('hr_payrolls')->where('id', $id)->where('tenant_id', $tenantId)->delete();
                $this->logAudit($request, $user, $tenantId, $payroll->branch_id, 'delete', 'hr_payrolls', $id, [
                    'payroll_no' => $payroll->payroll_no,
                    'payroll_month' => $payroll->payroll_month,
                ], null);
            });

            return $this->successResponse(null, 'Payroll sheet deleted and Cash/Bank disbursements reversed.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    private function fetchPayrollSheet(int $tenantId, int $id)
    {
        $payroll = DB::table('hr_payrolls as p')
            ->leftJoin('branches as b', 'p.branch_id', '=', 'b.id')
            ->where('p.id', $id)
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'b.name as branch_name')
            ->first();

        if (!$payroll) {
            return null;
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

        $payroll->items = $items;
        return $payroll;
    }
}
