<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use App\Services\AuditService;

class RoleController extends BaseApiController
{
    /**
     * List Roles (tenant custom roles + system default roles).
     * GET /api/v1/roles
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'roles.view') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view roles');
        }

        $tenantId = $this->getTenantId($user, $request);

        $roles = DB::table('roles')
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->orderBy('id', 'desc')
            ->get();

        foreach ($roles as $r) {
            $r->users_count = DB::table('user_roles')->where('role_id', $r->id)->count();
            $r->permissions_count = DB::table('role_permissions')->where('role_id', $r->id)->count();
            $r->is_system_default = is_null($r->tenant_id);
        }

        return $this->successResponse($roles);
    }

    /**
     * List all available System Permissions grouped by module.
     * GET /api/v1/roles/permissions
     */
    public function permissionsList(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'roles.view') && !$this->userHasPermission($user, 'roles.create') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view system permissions');
        }

        $permissions = DB::table('permissions')->orderBy('module')->orderBy('id')->get();
        $grouped = [];
        foreach ($permissions as $p) {
            $grouped[$p->module][] = $p;
        }

        return $this->successResponse([
            'grouped_by_module' => $grouped,
            'all_permissions' => $permissions,
            'total' => count($permissions),
        ]);
    }

    /**
     * Create Custom Role with Assigned Permissions.
     * POST /api/v1/roles
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'roles.create') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('create roles');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'required|integer|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $slug = Str::slug($request->name);

        $roleId = DB::transaction(function () use ($tenantId, $request, $slug) {
            $id = DB::table('roles')->insertGetId([
                'tenant_id' => $tenantId,
                'name' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach (array_unique($request->permissions) as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $permId,
                ]);
            }

            AuditService::log('create', 'roles', $id, null, ['role_name' => $request->name, 'permissions_count' => count($request->permissions)]);

            return $id;
        });

        $role = $this->fetchSingleRole($tenantId, $roleId);
        return $this->successResponse($role, "Role '{$request->name}' created successfully with assigned permissions!", 201);
    }

    /**
     * Get Single Role Details & Assigned Permissions.
     * GET /api/v1/roles/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'roles.view') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view roles');
        }

        $tenantId = $this->getTenantId($user, $request);
        $role = $this->fetchSingleRole($tenantId, $id);

        if (!$role) {
            return $this->errorResponse('Role not found.', 404);
        }

        return $this->successResponse($role);
    }

    /**
     * Update Role & Sync Permissions.
     * PUT /api/v1/roles/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'roles.edit') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('edit roles');
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'permissions' => 'required|array|min:1',
            'permissions.*' => 'required|integer|exists:permissions,id',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        $role = DB::table('roles')
            ->where('id', $id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->first();

        if (!$role) {
            return $this->errorResponse('Role not found.', 404);
        }

        DB::transaction(function () use ($id, $request) {
            DB::table('roles')->where('id', $id)->update([
                'name' => $request->name,
                'description' => $request->description,
                'updated_at' => now(),
            ]);

            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach (array_unique($request->permissions) as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $permId,
                ]);
            }

            AuditService::log('update', 'roles', (int) $id, null, ['role_name' => $request->name, 'permissions_count' => count($request->permissions)]);
        });

        $updated = $this->fetchSingleRole($tenantId, $id);
        return $this->successResponse($updated, "Role '{$request->name}' updated successfully!");
    }

    /**
     * Delete Custom Role.
     * DELETE /api/v1/roles/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'roles.delete') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('delete roles');
        }

        $tenantId = $this->getTenantId($user, $request);
        $role = DB::table('roles')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$role) {
            return $this->errorResponse('Cannot delete system default role or role not found.', 400);
        }

        DB::transaction(function () use ($id, $role) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            DB::table('user_roles')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
            AuditService::log('delete', 'roles', (int) $id, ['role_name' => $role->name], null);
        });

        return $this->successResponse(null, "Custom role '{$role->name}' deleted successfully.");
    }

    private function fetchSingleRole($tenantId, $id)
    {
        $role = DB::table('roles')
            ->where('id', $id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->first();

        if (!$role) {
            return null;
        }

        $role->is_system_default = is_null($role->tenant_id);
        $role->users_count = DB::table('user_roles')->where('role_id', $id)->count();
        $role->assigned_permission_ids = DB::table('role_permissions')
            ->where('role_id', $id)
            ->pluck('permission_id')
            ->toArray();

        $role->permissions = DB::table('role_permissions as rp')
            ->join('permissions as p', 'rp.permission_id', '=', 'p.id')
            ->where('rp.role_id', $id)
            ->select('p.id', 'p.name', 'p.slug', 'p.module')
            ->get();

        return $role;
    }
}
