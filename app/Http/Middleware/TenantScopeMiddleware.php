<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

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

        // For normal tenant users, check tenant status and expiry
        if (!$user->is_super_admin && $user->tenant_id) {
            $tenant = DB::table('tenants')->where('id', $user->tenant_id)->first();
            if (!$tenant) {
                Auth::logout();
                Session::flush();
                return redirect()->route('login')->with('error', 'Organization record not found.');
            }
            if ($tenant->status === 'pending') {
                Auth::logout();
                Session::flush();
                return redirect()->route('login')->with('error', 'Your organization account is pending Super Admin approval.');
            }
            if ($tenant->status !== 'active') {
                Auth::logout();
                Session::flush();
                return redirect()->route('login')->with('error', 'Your organization account is currently suspended or inactive.');
            }
            if (!empty($tenant->subscription_expires_at) && Carbon::parse($tenant->subscription_expires_at)->endOfDay()->isPast()) {
                Auth::logout();
                Session::flush();
                return redirect()->route('login')->with('error', 'Your organization subscription expired on ' . Carbon::parse($tenant->subscription_expires_at)->format('d M Y') . '. Please contact administrator.');
            }

            // Show expiry warning popup once per day when <= 7 days remain (actual UI renders mark it via /app/ack-expiry-notice)
            if (!$request->ajax() && !$request->wantsJson() && $request->isMethod('get') && !empty($tenant->subscription_expires_at)) {
                $expiryDate = Carbon::parse($tenant->subscription_expires_at)->startOfDay();
                $daysRemaining = Carbon::today()->diffInDays($expiryDate, false);
                if ($daysRemaining >= 0 && $daysRemaining <= 7 && ($user->last_expiry_notice_date !== date('Y-m-d'))) {
                    $msg = "Your organization account will expire on " . $expiryDate->format('d M Y') . " ({$daysRemaining} day(s) remaining). Kindly contact administrator to renew.";
                    view()->share('expiryWarningPopup', $msg);
                    view()->share('expiryNoticeDate', date('Y-m-d'));
                }
            }

            // Default branch setup if not set in session
            if (!Session::has('active_branch_id')) {
                Session::put('active_branch_id', $user->branch_id);
            }
        }

        return $next($request);
    }
}
