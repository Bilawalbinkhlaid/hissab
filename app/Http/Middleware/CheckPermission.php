<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class CheckPermission
{
    public function handle(Request $request, Closure $next, $permissionSlug)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // 1. Super Admin bypasses all checks
        if ($user->is_super_admin) {
            return $next($request);
        }

        // 2. Check if user is Tenant Owner (by role slug, role name, or tenant owner status)
        $isOwner = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $user->id)
            ->where(function ($q) {
                $q->where('roles.slug', 'tenant-owner')
                  ->orWhere('roles.name', 'Tenant Owner');
            })
            ->exists();

        if ($isOwner) {
            return $next($request);
        }

        // 3. Check if user has explicit permission via role_permissions
        $hasPermission = DB::table('user_roles')
            ->join('role_permissions', 'user_roles.role_id', '=', 'role_permissions.role_id')
            ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->where('user_roles.user_id', $user->id)
            ->where('permissions.slug', $permissionSlug)
            ->exists();

        if (!$hasPermission) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Permission denied (' . $permissionSlug . ').'], 403);
            }
            return redirect()->back()->with('error', 'You do not have permission to perform this action (' . $permissionSlug . ').');
        }

        return $next($request);
    }
}
