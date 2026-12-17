<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Services\AuditService;

class UserController extends BaseApiController
{
    /**
     * List Users.
     * GET /api/v1/users
     */
    public function index(Request $request)
    {
        $authUser = $this->getAuthUser($request);
        if (!$this->userHasPermission($authUser, 'users.view') && !$this->userHasPermission($authUser, 'settings.manage')) {
            return $this->permissionDeniedResponse('view users');
        }

        $tenantId = $this->getTenantId($authUser, $request);

        $query = DB::table('users as u')
            ->leftJoin('branches as b', 'u.branch_id', '=', 'b.id')
            ->leftJoin('user_roles as ur', 'u.id', '=', 'ur.user_id')
            ->leftJoin('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('u.tenant_id', $tenantId)
            ->select(
                'u.id',
                'u.tenant_id',
                'u.branch_id',
                'u.name',
                'u.email',
                'u.phone',
                'u.is_super_admin',
                'u.all_branches_access',
                'u.status',
                'u.created_at',
                'u.updated_at',
                'b.name as branch_name',
                'r.id as role_id',
                'r.name as role_name',
                'r.slug as role_slug'
            );

        if ($branchId = $request->query('branch_id')) {
            $query->where('u.branch_id', (int) $branchId);
        }

        if ($roleId = $request->query('role_id')) {
            $query->where('r.id', (int) $roleId);
        }

        if ($status = $request->query('status')) {
            $query->where('u.status', $status);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('u.name', 'like', "%{$search}%")
                  ->orWhere('u.email', 'like', "%{$search}%")
                  ->orWhere('u.phone', 'like', "%{$search}%");
            });
        }

        $query->orderBy('u.id', 'desc');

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
     * Create User.
     * POST /api/v1/users
     */
    public function store(Request $request)
    {
        $authUser = $this->getAuthUser($request);
        if (!$this->userHasPermission($authUser, 'users.create') && !$this->userHasPermission($authUser, 'settings.manage')) {
            return $this->permissionDeniedResponse('create users');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'phone' => 'nullable|string|max:50',
            'branch_id' => 'nullable|integer',
            'role_id' => 'required|integer',
            'all_branches_access' => 'nullable|boolean',
            'status' => 'nullable|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($authUser, $request);
        $defaultBranchId = $this->getActiveBranchId($request, $authUser) ?: DB::table('branches')->where('tenant_id', $tenantId)->value('id');
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $defaultBranchId;

        $roleExists = DB::table('roles')
            ->where('id', $request->role_id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->exists();

        if (!$roleExists) {
            return $this->errorResponse('Invalid role selected.', 422);
        }

        try {
            $userId = DB::transaction(function () use ($tenantId, $branchId, $request) {
                $id = DB::table('users')->insertGetId([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                    'is_super_admin' => false,
                    'all_branches_access' => filter_var($request->input('all_branches_access', false), FILTER_VALIDATE_BOOLEAN),
                    'status' => $request->status ?? 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('user_roles')->insert([
                    'user_id' => $id,
                    'role_id' => $request->role_id,
                ]);

                AuditService::log('create', 'users', $id, null, ['name' => $request->name, 'email' => $request->email]);

                return $id;
            });

            $created = $this->fetchSingleUser($tenantId, $userId);
            return $this->successResponse($created, 'User account created successfully with assigned role!', 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to create user: ' . $e->getMessage(), 400);
        }
    }

    /**
     * Get Single User Details.
     * GET /api/v1/users/{id}
     */
    public function show(Request $request, $id)
    {
        $authUser = $this->getAuthUser($request);
        if (!$this->userHasPermission($authUser, 'users.view') && !$this->userHasPermission($authUser, 'settings.manage')) {
            return $this->permissionDeniedResponse('view users');
        }

        $tenantId = $this->getTenantId($authUser, $request);
        $userRecord = $this->fetchSingleUser($tenantId, $id);

        if (!$userRecord) {
            return $this->errorResponse('User not found.', 404);
        }

        return $this->successResponse($userRecord);
    }

    /**
     * Update User.
     * PUT /api/v1/users/{id}
     */
    public function update(Request $request, $id)
    {
        $authUser = $this->getAuthUser($request);
        if (!$this->userHasPermission($authUser, 'users.edit') && !$this->userHasPermission($authUser, 'settings.manage')) {
            return $this->permissionDeniedResponse('edit users');
        }

        $tenantId = $this->getTenantId($authUser, $request);
        $userRecord = DB::table('users')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$userRecord) {
            return $this->errorResponse('User not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email,' . $id,
            'password' => 'nullable|string|min:6',
            'phone' => 'nullable|string|max:50',
            'branch_id' => 'nullable|integer',
            'role_id' => 'required|integer',
            'all_branches_access' => 'nullable|boolean',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $defaultBranchId = $this->getActiveBranchId($request, $authUser) ?: DB::table('branches')->where('tenant_id', $tenantId)->value('id');
        $branchId = $request->filled('branch_id') ? (int) $request->branch_id : $defaultBranchId;

        $roleExists = DB::table('roles')
            ->where('id', $request->role_id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->exists();

        if (!$roleExists) {
            return $this->errorResponse('Invalid role selected.', 422);
        }

        try {
            DB::transaction(function () use ($id, $branchId, $request) {
                $updateData = [
                    'branch_id' => $branchId,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'all_branches_access' => filter_var($request->input('all_branches_access', false), FILTER_VALIDATE_BOOLEAN),
                    'status' => $request->status,
                    'updated_at' => now(),
                ];

                if (!empty($request->password)) {
                    $updateData['password'] = Hash::make($request->password);
                }

                DB::table('users')->where('id', $id)->update($updateData);

                DB::table('user_roles')->where('user_id', $id)->delete();
                DB::table('user_roles')->insert([
                    'user_id' => $id,
                    'role_id' => $request->role_id,
                ]);

                AuditService::log('update', 'users', (int) $id, null, ['name' => $request->name, 'status' => $request->status]);
            });

            $updated = $this->fetchSingleUser($tenantId, $id);
            return $this->successResponse($updated, 'User account updated successfully!');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to update user: ' . $e->getMessage(), 400);
        }
    }

    /**
     * Delete User.
     * DELETE /api/v1/users/{id}
     */
    public function destroy(Request $request, $id)
    {
        $authUser = $this->getAuthUser($request);
        if (!$this->userHasPermission($authUser, 'users.delete') && !$this->userHasPermission($authUser, 'settings.manage')) {
            return $this->permissionDeniedResponse('delete users');
        }

        $tenantId = $this->getTenantId($authUser, $request);
        $userRecord = DB::table('users')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$userRecord) {
            return $this->errorResponse('User not found.', 404);
        }

        if ((int) $userRecord->id === (int) $authUser->id) {
            return $this->errorResponse('You cannot delete your own logged-in account.', 400);
        }

        $isOwner = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $id)
            ->where(function ($q) {
                $q->where('roles.slug', 'tenant-owner')->orWhere('roles.name', 'Tenant Owner');
            })
            ->exists();

        if ($isOwner) {
            return $this->errorResponse('Tenant Owner account cannot be deleted.', 400);
        }

        DB::transaction(function () use ($id, $userRecord) {
            DB::table('personal_access_tokens')->where('user_id', $id)->delete();
            DB::table('user_roles')->where('user_id', $id)->delete();
            DB::table('users')->where('id', $id)->delete();
            AuditService::log('delete', 'users', (int) $id, ['name' => $userRecord->name, 'email' => $userRecord->email], null);
        });

        return $this->successResponse(null, "User '{$userRecord->name}' deleted successfully.");
    }

    private function fetchSingleUser($tenantId, $id)
    {
        return DB::table('users as u')
            ->leftJoin('branches as b', 'u.branch_id', '=', 'b.id')
            ->leftJoin('user_roles as ur', 'u.id', '=', 'ur.user_id')
            ->leftJoin('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('u.id', $id)
            ->where('u.tenant_id', $tenantId)
            ->select(
                'u.id',
                'u.tenant_id',
                'u.branch_id',
                'u.name',
                'u.email',
                'u.phone',
                'u.is_super_admin',
                'u.all_branches_access',
                'u.status',
                'u.created_at',
                'u.updated_at',
                'b.name as branch_name',
                'r.id as role_id',
                'r.name as role_name',
                'r.slug as role_slug'
            )
            ->first();
    }
}
