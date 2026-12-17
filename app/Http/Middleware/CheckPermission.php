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

        // 2. Check if user is Tenant Owner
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

        // 3. Check permission using User model helper (supports fine-grained & legacy permission mappings)
        if (!$user->hasPermission($permissionSlug)) {
            if ($request->expectsJson()) {
                return response()->json(['error' => 'Permission denied (' . $permissionSlug . ').'], 403);
            }
            return redirect()->back()->with('error', 'You do not have permission to perform this action.');
        }

        return $next($request);
    }
}
