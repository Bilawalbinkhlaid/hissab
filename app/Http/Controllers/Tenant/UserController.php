<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use App\Services\AuditService;

class UserController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $users = DB::table('users as u')
            ->leftJoin('branches as b', 'u.branch_id', '=', 'b.id')
            ->leftJoin('user_roles as ur', 'u.id', '=', 'ur.user_id')
            ->leftJoin('roles as r', 'ur.role_id', '=', 'r.id')
            ->where('u.tenant_id', $tenantId)
            ->select('u.*', 'b.name as branch_name', 'r.id as role_id', 'r.name as role_name')
            ->orderBy('u.id', 'desc')
            ->get();

        $branches = DB::table('branches')->where('tenant_id', $tenantId)->orderBy('id', 'desc')->get();
        $roles = DB::table('roles')
            ->where(function($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.users.index', compact('users', 'branches', 'roles'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'branch_id' => 'nullable',
            'role_id' => 'required|numeric',
        ]);

        $defaultBranchId = active_branch_id() ?: DB::table('branches')->where('tenant_id', $tenantId)->value('id');
        $branchId = !empty($request->branch_id) ? (int)$request->branch_id : $defaultBranchId;

        try {
            return DB::transaction(function () use ($tenantId, $branchId, $request) {
                $userId = DB::table('users')->insertGetId([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'password' => Hash::make($request->password),
                    'is_super_admin' => false,
                    'all_branches_access' => $request->has('all_branches_access'),
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                DB::table('user_roles')->insert([
                    'user_id' => $userId,
                    'role_id' => $request->role_id,
                ]);

                AuditService::log('create', 'users', $userId, null, ['name' => $request->name, 'email' => $request->email]);

                return back()->with('success', 'User account created successfully with assigned role!');
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to create user: ' . $e->getMessage());
        }
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $user = DB::table('users')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$user) {
            return back()->with('error', 'User not found.');
        }

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email,' . $id,
            'branch_id' => 'nullable',
            'role_id' => 'required|numeric',
            'status' => 'required|in:active,inactive',
        ]);

        $defaultBranchId = active_branch_id() ?: DB::table('branches')->where('tenant_id', $tenantId)->value('id');
        $branchId = !empty($request->branch_id) ? (int)$request->branch_id : $defaultBranchId;

        try {
            return DB::transaction(function () use ($id, $branchId, $request) {
                $updateData = [
                    'branch_id' => $branchId,
                    'name' => $request->name,
                    'email' => $request->email,
                    'phone' => $request->phone,
                    'all_branches_access' => $request->has('all_branches_access'),
                    'status' => $request->status,
                    'updated_at' => now(),
                ];

                if (!empty($request->password)) {
                    $updateData['password'] = Hash::make($request->password);
                }

                DB::table('users')->where('id', $id)->update($updateData);

                // Update Role Assignment
                DB::table('user_roles')->where('user_id', $id)->delete();
                DB::table('user_roles')->insert([
                    'user_id' => $id,
                    'role_id' => $request->role_id,
                ]);

                AuditService::log('update', 'users', $id, null, ['name' => $request->name, 'status' => $request->status]);

                return back()->with('success', 'User account updated successfully!');
            });
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update user: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        $user = DB::table('users')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$user) {
            return back()->with('error', 'User not found.');
        }

        if ($user->id == auth()->id()) {
            return back()->with('error', 'You cannot delete your own logged-in account.');
        }

        // Check if user has Tenant Owner role
        $isOwner = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $id)
            ->where(function ($q) {
                $q->where('roles.slug', 'tenant-owner')->orWhere('roles.name', 'Tenant Owner');
            })
            ->exists();

        if ($isOwner) {
            return back()->with('error', 'Tenant Owner account cannot be deleted.');
        }

        DB::table('user_roles')->where('user_id', $id)->delete();
        DB::table('users')->where('id', $id)->delete();

        AuditService::log('delete', 'users', $id, null, ['name' => $user->name]);

        return back()->with('success', 'User account deleted successfully.');
    }

    /**
 * Show the delete account confirmation page.
 */
public function showDeleteAccount()
{
    return view('tenant.users.delete-account');
}

/**
 * Delete the currently logged-in user's own account.
 */
public function deleteOwnAccount(Request $request)
{
    $tenantId = active_tenant_id();
    $userId = auth()->id();

    $user = DB::table('users')->where('id', $userId)->where('tenant_id', $tenantId)->first();
    if (!$user) {
        return back()->with('error', 'User account not found.');
    }

    try {
        DB::transaction(function () use ($userId, $user) {
            // 1. Audit first (FK valid because user still exists)
            AuditService::log('delete', 'users', $userId, null, [
                'name' => $user->name,
                'self_deleted' => true,
            ]);

            // 2. Remove role assignments
            DB::table('user_roles')->where('user_id', $userId)->delete();

            // 3. Hard-delete the user row
            DB::table('users')->where('id', $userId)->delete();
        });

        // 4. Log out + kill session + clear remember cookie (outside transaction)
        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')
            ->with('success', 'Your account has been deleted successfully.');
    } catch (\Exception $e) {
        return back()->with('error', 'Failed to delete account: ' . $e->getMessage());
    }
}
}
