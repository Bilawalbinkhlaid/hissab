<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\AuditService;

class BranchController extends BaseApiController
{
    /**
     * List Branches.
     * GET /api/v1/branches
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'branches.view') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view branches');
        }

        $tenantId = $this->getTenantId($user, $request);

        $query = DB::table('branches')
            ->where('tenant_id', $tenantId);

        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('branch_code', 'like', "%{$search}%")
                  ->orWhere('city', 'like', "%{$search}%")
                  ->orWhere('manager_name', 'like', "%{$search}%");
            });
        }

        $query->orderBy('id', 'desc');

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            return $this->successResponse($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $paginated = $query->paginate($perPage);

        return $this->successResponse($paginated->items(), null, 200, [
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    /**
     * Create Branch.
     * POST /api/v1/branches
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'branches.create') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('create branches');
        }

        $validator = Validator::make($request->all(), [
            'branch_code' => 'required|string|max:20',
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'manager_name' => 'nullable|string|max:150',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        $exists = DB::table('branches')
            ->where('tenant_id', $tenantId)
            ->where('branch_code', $request->branch_code)
            ->exists();

        if ($exists) {
            return $this->errorResponse("Branch code '{$request->branch_code}' already exists.", 422);
        }

        $id = DB::table('branches')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_code' => $request->branch_code,
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'city' => $request->city,
            'manager_name' => $request->manager_name,
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'branches', $id, null, ['name' => $request->name, 'branch_code' => $request->branch_code]);

        $branch = DB::table('branches')->where('id', $id)->first();
        return $this->successResponse($branch, 'Branch created successfully.', 201);
    }

    /**
     * Get Single Branch Details.
     * GET /api/v1/branches/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'branches.view') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view branches');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branch = DB::table('branches')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$branch) {
            return $this->errorResponse('Branch not found.', 404);
        }

        $branch->users_count = DB::table('users')->where('tenant_id', $tenantId)->where('branch_id', $id)->count();

        return $this->successResponse($branch);
    }

    /**
     * Update Branch.
     * PUT /api/v1/branches/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'branches.edit') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('edit branches');
        }

        $validator = Validator::make($request->all(), [
            'branch_code' => 'nullable|string|max:20',
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:150',
            'address' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:100',
            'manager_name' => 'nullable|string|max:150',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branch = DB::table('branches')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$branch) {
            return $this->errorResponse('Branch not found.', 404);
        }

        if ($request->filled('branch_code') && $request->branch_code !== $branch->branch_code) {
            $exists = DB::table('branches')
                ->where('tenant_id', $tenantId)
                ->where('branch_code', $request->branch_code)
                ->where('id', '!=', $id)
                ->exists();
            if ($exists) {
                return $this->errorResponse("Branch code '{$request->branch_code}' already exists.", 422);
            }
        }

        DB::table('branches')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'branch_code' => $request->branch_code ?: $branch->branch_code,
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'city' => $request->city,
                'manager_name' => $request->manager_name,
                'status' => $request->status ?? $branch->status,
                'updated_at' => now(),
            ]);

        AuditService::log('update', 'branches', (int) $id, ['name' => $branch->name], ['name' => $request->name]);

        $updated = DB::table('branches')->where('id', $id)->first();
        return $this->successResponse($updated, 'Branch updated successfully.');
    }

    /**
     * Delete Branch.
     * DELETE /api/v1/branches/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'branches.delete') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('delete branches');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branch = DB::table('branches')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$branch) {
            return $this->errorResponse('Branch not found.', 404);
        }

        $totalBranches = DB::table('branches')->where('tenant_id', $tenantId)->count();
        if ($totalBranches <= 1) {
            return $this->errorResponse('Cannot delete the only remaining branch of the organization.', 400);
        }

        if (DB::table('users')->where('tenant_id', $tenantId)->where('branch_id', $id)->exists()) {
            return $this->errorResponse('Cannot delete branch because users are assigned to it.', 400);
        }

        if (DB::table('sales')->where('tenant_id', $tenantId)->where('branch_id', $id)->exists() ||
            DB::table('purchases')->where('tenant_id', $tenantId)->where('branch_id', $id)->exists()) {
            return $this->errorResponse('Cannot delete branch because sales or purchase transactions exist for it.', 400);
        }

        DB::table('branches')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        AuditService::log('delete', 'branches', (int) $id, ['name' => $branch->name], null);

        return $this->successResponse(null, "Branch '{$branch->name}' deleted successfully.");
    }
}
