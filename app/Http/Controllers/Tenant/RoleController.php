<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\AuditService;

class RoleController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $roles = DB::table('roles')
            ->where('tenant_id', $tenantId)
            ->orWhereNull('tenant_id')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($roles as $r) {
            $r->users_count = DB::table('user_roles')->where('role_id', $r->id)->count();
            $r->permissions_count = DB::table('role_permissions')->where('role_id', $r->id)->count();
        }

        return view('tenant.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissionsByModule = DB::table('permissions')
            ->get()
            ->groupBy('module');

        return view('tenant.roles.create', compact('permissionsByModule'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'permissions' => 'required|array|min:1',
        ]);

        $tenantId = active_tenant_id();
        $slug = Str::slug($request->name);

        return DB::transaction(function () use ($tenantId, $request, $slug) {
            $roleId = DB::table('roles')->insertGetId([
                'tenant_id' => $tenantId,
                'name' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($request->permissions as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }

            AuditService::log('create', 'roles', $roleId, null, ['role_name' => $request->name, 'permissions_count' => count($request->permissions)]);

            return redirect()->route('tenant.roles.index')->with('success', "Role '{$request->name}' created successfully with assigned permissions!");
        });
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $role = DB::table('roles')
            ->where('id', $id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->first();

        if (!$role) {
            abort(404, 'Role not found.');
        }

        $assignedPermissionIds = DB::table('role_permissions')
            ->where('role_id', $id)
            ->pluck('permission_id')
            ->toArray();

        $permissionsByModule = DB::table('permissions')
            ->get()
            ->groupBy('module');

        return view('tenant.roles.edit', compact('role', 'assignedPermissionIds', 'permissionsByModule'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'permissions' => 'required|array|min:1',
        ]);

        $tenantId = active_tenant_id();

        $role = DB::table('roles')
            ->where('id', $id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->first();

        if (!$role) {
            abort(404, 'Role not found.');
        }

        return DB::transaction(function () use ($id, $request) {
            DB::table('roles')->where('id', $id)->update([
                'name' => $request->name,
                'description' => $request->description,
                'updated_at' => now(),
            ]);

            // Sync permissions
            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach ($request->permissions as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $permId,
                ]);
            }

            AuditService::log('update', 'roles', $id, null, ['role_name' => $request->name, 'permissions_count' => count($request->permissions)]);

            return redirect()->route('tenant.roles.index')->with('success', "Role '{$request->name}' updated successfully!");
        });
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        $role = DB::table('roles')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$role) {
            return redirect()->back()->with('error', 'Cannot delete system default role or role not found.');
        }

        DB::transaction(function () use ($id) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            DB::table('user_roles')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
        });

        return redirect()->route('tenant.roles.index')->with('success', 'Custom role deleted successfully.');
    }
}
