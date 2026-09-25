<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;

class TenantScopeMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Check user status
        if ($user->status !== 'active') {
            Auth::logout();
            Session::flush();
            return redirect()->route('login')->with('error', 'Your account has been deactivated or blocked.');
        }

        // For normal tenant users, check tenant status
        if (!$user->is_super_admin && $user->tenant_id) {
            $tenant = DB::table('tenants')->where('id', $user->tenant_id)->first();
            if (!$tenant || $tenant->status !== 'active') {
                Auth::logout();
                Session::flush();
                return redirect()->route('login')->with('error', 'Your organization account is currently suspended or inactive.');
            }

            // Default branch setup if not set in session
            if (!Session::has('active_branch_id')) {
                Session::put('active_branch_id', $user->branch_id);
            }
        }

        return $next($request);
    }
}
