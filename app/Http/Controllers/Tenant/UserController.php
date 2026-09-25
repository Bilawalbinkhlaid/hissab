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
            ->select('u.*', 'b.name as branch_name', 'r.name as role_name')
            ->orderBy('u.id', 'desc')
            ->get();

        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
        $roles = DB::table('roles')->where('tenant_id', $tenantId)->orWhereNull('tenant_id')->get();

        return view('tenant.users.index', compact('users', 'branches', 'roles'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'branch_id' => 'nullable|numeric',
            'role_id' => 'required|numeric',
        ]);

        $userId = DB::table('users')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_id' => $request->branch_id,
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

        AuditService::log('create', 'users', $userId, null, ['name' => $request->name]);

        return back()->with('success', 'User created successfully with assigned role.');
    }
}
