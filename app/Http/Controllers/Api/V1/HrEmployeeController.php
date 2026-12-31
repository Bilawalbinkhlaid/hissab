<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\HrPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HrEmployeeController extends BaseApiController
{
    /**
     * List all employees with live salary setup summary.
     * GET /api/v1/hr/employees
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.employees_view') && !$this->userHasPermission($user, 'hr.employees_manage')) {
            return $this->permissionDeniedResponse('view employees');
        }

        $tenantId = $this->getTenantId($user, $request);
        HrPayrollService::ensureDefaultComponents($tenantId);

        $query = DB::table('hr_employees as e')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->leftJoin('accounts as a', 'e.default_account_id', '=', 'a.id')
            ->where('e.tenant_id', $tenantId)
            ->select(
                'e.*',
                'b.name as branch_name',
                'a.account_name as default_account_name',
                'a.bank_name as account_bank_name'
            );

        if ($request->filled('branch_id')) {
            $query->where('e.branch_id', (int) $request->query('branch_id'));
        }
        if ($request->filled('status')) {
            $query->where('e.status', $request->query('status'));
        }
        if ($request->filled('payment_mode')) {
            $query->where('e.payment_mode', $request->query('payment_mode'));
        }
        if ($request->filled('search')) {
            $s = trim($request->query('search'));
            $query->where(function ($q) use ($s) {
                $q->where('e.name', 'like', "%{$s}%")
                  ->orWhere('e.employee_code', 'like', "%{$s}%")
                  ->orWhere('e.phone', 'like', "%{$s}%")
                  ->orWhere('e.designation', 'like', "%{$s}%")
                  ->orWhere('e.department', 'like', "%{$s}%");
            });
        }

        $query->orderBy('e.id', 'desc');

        $attachBreakdown = function ($rows) use ($tenantId) {
            foreach ($rows as $emp) {
                $b = HrPayrollService::getEmployeePayrollBreakdown($tenantId, (int) $emp->id, (float) $emp->basic_salary);
                $emp->total_allowances = $b['total_allowances'];
                $emp->total_deductions = $b['total_deductions'];
                $emp->gross_salary = $b['gross_salary'];
                $emp->net_salary = $b['net_salary'];
            }
            return $rows;
        };

        if ($request->boolean('all')) {
            $employees = $attachBreakdown($query->get());
            return $this->successResponse($employees);
        }

        $perPage = max(1, min((int) $request->query('per_page', 15), 100));
        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $employees = $attachBreakdown($query->forPage($page, $perPage)->get());

        return $this->successResponse($employees, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Register a new employee.
     * POST /api/v1/hr/employees
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.employees_manage')) {
            return $this->permissionDeniedResponse('register employees');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'branch_id' => 'nullable|integer',
            'basic_salary' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,bank',
            'default_account_id' => 'nullable|integer',
            'employment_type' => 'nullable|in:full_time,part_time,contract',
            'status' => 'nullable|in:active,inactive',
            'components' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        try {
            $empId = DB::transaction(function () use ($tenantId, $branchId, $request, $user) {
                $count = DB::table('hr_employees')->where('tenant_id', $tenantId)->count();
                $code = 'EMP-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
                while (DB::table('hr_employees')->where('tenant_id', $tenantId)->where('employee_code', $code)->exists()) {
                    $count++;
                    $code = 'EMP-' . str_pad($count + 1, 5, '0', STR_PAD_LEFT);
                }

                $accountId = $request->input('default_account_id');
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
                    'basic_salary' => (float) $request->basic_salary,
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

                if (is_array($request->components)) {
                    foreach ($request->components as $row) {
                        $compId = (int) ($row['pay_component_id'] ?? 0);
                        $amt = (float) ($row['amount_or_rate'] ?? 0);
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

                $this->logAudit($request, $user, $tenantId, $branchId, 'create', 'hr_employees', $empId, null, [
                    'employee_code' => $code,
                    'name' => $request->name,
                    'basic_salary' => (float) $request->basic_salary,
                ]);

                return $empId;
            });

            $employee = $this->fetchEmployeeDetail($tenantId, $empId);
            return $this->successResponse($employee, 'Employee registered successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Show employee details + Payroll setup breakdown.
     * GET /api/v1/hr/employees/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.employees_view') && !$this->userHasPermission($user, 'hr.employees_manage')) {
            return $this->permissionDeniedResponse('view employee details');
        }

        $tenantId = $this->getTenantId($user, $request);
        $employee = $this->fetchEmployeeDetail($tenantId, (int) $id);
        if (!$employee) {
            return $this->errorResponse('Employee not found.', 404);
        }

        return $this->successResponse($employee);
    }

    /**
     * Update employee profile.
     * PUT /api/v1/hr/employees/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.employees_manage')) {
            return $this->permissionDeniedResponse('update employees');
        }

        $tenantId = $this->getTenantId($user, $request);
        $emp = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$emp) {
            return $this->errorResponse('Employee not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'phone' => 'required|string|max:50',
            'basic_salary' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,bank',
            'default_account_id' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $accountId = $request->input('default_account_id', $emp->default_account_id);
        if (!$accountId && $request->payment_mode === 'cash') {
            $accountId = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->value('id');
        }

        DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->update([
            'branch_id' => $request->input('branch_id', $emp->branch_id),
            'name' => $request->name,
            'father_name' => $request->input('father_name', $emp->father_name),
            'phone' => $request->phone,
            'cnic' => $request->input('cnic', $emp->cnic),
            'email' => $request->input('email', $emp->email),
            'department' => $request->input('department', $emp->department),
            'designation' => $request->input('designation', $emp->designation),
            'joining_date' => $request->input('joining_date', $emp->joining_date),
            'employment_type' => $request->input('employment_type', $emp->employment_type),
            'basic_salary' => (float) $request->basic_salary,
            'payment_mode' => $request->payment_mode,
            'default_account_id' => $accountId,
            'bank_name' => $request->input('bank_name', $emp->bank_name),
            'bank_account_title' => $request->input('bank_account_title', $emp->bank_account_title),
            'bank_account_number' => $request->input('bank_account_number', $emp->bank_account_number),
            'address' => $request->input('address', $emp->address),
            'notes' => $request->input('notes', $emp->notes),
            'status' => $request->input('status', $emp->status),
            'updated_at' => now(),
        ]);

        $this->logAudit($request, $user, $tenantId, $emp->branch_id, 'update', 'hr_employees', $id, ['name' => $emp->name], ['name' => $request->name]);

        return $this->successResponse($this->fetchEmployeeDetail($tenantId, (int) $id), 'Employee updated successfully.');
    }

    /**
     * Get or update employee Payroll Setup (Basic Salary, Allowances & Deductions, Transfer Mode).
     * GET/POST /api/v1/hr/employees/{id}/setup
     */
    public function setup(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        $tenantId = $this->getTenantId($user, $request);
        HrPayrollService::ensureDefaultComponents($tenantId);

        if ($request->isMethod('get')) {
            if (!$this->userHasPermission($user, 'hr.employees_view') && !$this->userHasPermission($user, 'hr.employees_manage')) {
                return $this->permissionDeniedResponse('view employee payroll setup');
            }
            $employee = $this->fetchEmployeeDetail($tenantId, (int) $id);
            if (!$employee) {
                return $this->errorResponse('Employee not found.', 404);
            }
            return $this->successResponse($employee);
        }

        if (!$this->userHasPermission($user, 'hr.employees_manage')) {
            return $this->permissionDeniedResponse('configure employee payroll setup');
        }

        $emp = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$emp) {
            return $this->errorResponse('Employee not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'basic_salary' => 'required|numeric|min:0',
            'payment_mode' => 'required|in:cash,bank',
            'default_account_id' => 'nullable|integer',
            'items' => 'nullable|array',
            'items.*.pay_component_id' => 'required|integer',
            'items.*.calculation_type' => 'required|in:fixed,percentage',
            'items.*.amount_or_rate' => 'required|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        try {
            DB::transaction(function () use ($tenantId, $id, $request, $user, $emp) {
                $accountId = $request->input('default_account_id');
                if (!$accountId && $request->payment_mode === 'cash') {
                    $accountId = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->value('id');
                }
                if ($request->payment_mode === 'bank' && !$accountId) {
                    throw new \Exception('default_account_id (active bank account) is required when payment_mode is bank.');
                }

                DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->update([
                    'basic_salary' => (float) $request->basic_salary,
                    'payment_mode' => $request->payment_mode,
                    'default_account_id' => $accountId,
                    'bank_name' => $request->input('bank_name', $emp->bank_name),
                    'bank_account_title' => $request->input('bank_account_title', $emp->bank_account_title),
                    'bank_account_number' => $request->input('bank_account_number', $emp->bank_account_number),
                    'updated_at' => now(),
                ]);

                DB::table('hr_employee_pay_components')->where('tenant_id', $tenantId)->where('employee_id', $id)->delete();

                if (is_array($request->items)) {
                    foreach ($request->items as $item) {
                        $compId = (int) $item['pay_component_id'];
                        $amt = (float) $item['amount_or_rate'];
                        if ($amt <= 0) continue;

                        $comp = DB::table('hr_pay_components')->where('id', $compId)->where('tenant_id', $tenantId)->first();
                        if ($comp) {
                            DB::table('hr_employee_pay_components')->insert([
                                'tenant_id' => $tenantId,
                                'employee_id' => $id,
                                'pay_component_id' => $compId,
                                'calculation_type' => $item['calculation_type'],
                                'amount_or_rate' => $amt,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ]);
                        }
                    }
                }

                $this->logAudit($request, $user, $tenantId, $emp->branch_id, 'update_payroll_setup', 'hr_employees', $id, null, [
                    'basic_salary' => (float) $request->basic_salary,
                    'payment_mode' => $request->payment_mode,
                    'default_account_id' => $accountId,
                ]);
            });

            return $this->successResponse($this->fetchEmployeeDetail($tenantId, (int) $id), 'Employee payroll setup updated successfully.');
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Delete employee (or mark inactive if payroll history exists).
     * DELETE /api/v1/hr/employees/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.employees_manage')) {
            return $this->permissionDeniedResponse('delete employees');
        }

        $tenantId = $this->getTenantId($user, $request);
        $emp = DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$emp) {
            return $this->errorResponse('Employee not found.', 404);
        }

        $hasPayroll = DB::table('hr_payroll_items')->where('employee_id', $id)->where('tenant_id', $tenantId)->exists();
        if ($hasPayroll) {
            DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->update(['status' => 'inactive', 'updated_at' => now()]);
            return $this->successResponse(null, 'Employee has payroll history so status was set to inactive.');
        }

        DB::table('hr_employees')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        $this->logAudit($request, $user, $tenantId, $emp->branch_id, 'delete', 'hr_employees', $id, ['name' => $emp->name], null);

        return $this->successResponse(null, 'Employee deleted successfully.');
    }

    private function fetchEmployeeDetail(int $tenantId, int $id)
    {
        $emp = DB::table('hr_employees as e')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->leftJoin('accounts as a', 'e.default_account_id', '=', 'a.id')
            ->where('e.id', $id)
            ->where('e.tenant_id', $tenantId)
            ->select('e.*', 'b.name as branch_name', 'a.account_name as default_account_name', 'a.bank_name as account_bank_name')
            ->first();

        if (!$emp) {
            return null;
        }

        $emp->payroll_setup = HrPayrollService::getEmployeePayrollBreakdown($tenantId, $emp->id, (float) $emp->basic_salary);
        return $emp;
    }
}
