<?php

namespace App\Http\Controllers\Api\V1;

use App\Services\HrPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class HrComponentController extends BaseApiController
{
    /**
     * List all Allowances & Deductions heads.
     * GET /api/v1/hr/allowances-deductions
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.components_manage') && !$this->userHasPermission($user, 'hr.employees_view')) {
            return $this->permissionDeniedResponse('view allowances and deductions');
        }

        $tenantId = $this->getTenantId($user, $request);
        HrPayrollService::ensureDefaultComponents($tenantId);

        $query = DB::table('hr_pay_components')->where('tenant_id', $tenantId);

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        $components = $query->orderBy('type', 'asc')->orderBy('name', 'asc')->get();

        return $this->successResponse($components);
    }

    /**
     * Create Allowance or Deduction head.
     * POST /api/v1/hr/allowances-deductions
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.components_manage')) {
            return $this->permissionDeniedResponse('create allowance or deduction');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'type' => 'required|in:allowance,deduction',
            'calculation_type' => 'required|in:fixed,percentage',
            'default_value' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        $id = DB::table('hr_pay_components')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'type' => $request->type,
            'calculation_type' => $request->calculation_type,
            'default_value' => (float) ($request->default_value ?? 0),
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->logAudit($request, $user, $tenantId, null, 'create', 'hr_pay_components', $id, null, $request->only(['name', 'type', 'calculation_type', 'default_value']));

        $record = DB::table('hr_pay_components')->where('id', $id)->first();
        return $this->successResponse($record, 'Allowance / Deduction created successfully.', 201);
    }

    /**
     * Show single Allowance / Deduction head.
     * GET /api/v1/hr/allowances-deductions/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.components_manage') && !$this->userHasPermission($user, 'hr.employees_view')) {
            return $this->permissionDeniedResponse('view allowance or deduction');
        }

        $tenantId = $this->getTenantId($user, $request);
        $record = DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$record) {
            return $this->errorResponse('Allowance / Deduction not found.', 404);
        }

        return $this->successResponse($record);
    }

    /**
     * Update Allowance / Deduction head.
     * PUT /api/v1/hr/allowances-deductions/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.components_manage')) {
            return $this->permissionDeniedResponse('update allowance or deduction');
        }

        $tenantId = $this->getTenantId($user, $request);
        $record = DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$record) {
            return $this->errorResponse('Allowance / Deduction not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:120',
            'type' => 'required|in:allowance,deduction',
            'calculation_type' => 'required|in:fixed,percentage',
            'default_value' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation failed.', 422, $validator->errors());
        }

        DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->update([
            'name' => $request->name,
            'type' => $request->type,
            'calculation_type' => $request->calculation_type,
            'default_value' => (float) ($request->default_value ?? $record->default_value),
            'status' => $request->status ?? $record->status,
            'updated_at' => now(),
        ]);

        $this->logAudit($request, $user, $tenantId, null, 'update', 'hr_pay_components', $id, ['name' => $record->name], $request->only(['name', 'type']));

        return $this->successResponse(DB::table('hr_pay_components')->where('id', $id)->first(), 'Allowance / Deduction updated successfully.');
    }

    /**
     * Delete Allowance / Deduction head.
     * DELETE /api/v1/hr/allowances-deductions/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'hr.components_manage')) {
            return $this->permissionDeniedResponse('delete allowance or deduction');
        }

        $tenantId = $this->getTenantId($user, $request);
        $record = DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$record) {
            return $this->errorResponse('Allowance / Deduction not found.', 404);
        }

        DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        $this->logAudit($request, $user, $tenantId, null, 'delete', 'hr_pay_components', $id, ['name' => $record->name], null);

        return $this->successResponse(null, 'Allowance / Deduction deleted successfully.');
    }
}
