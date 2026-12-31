<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class LoginController extends Controller
{
    public function showLoginForm()
    {
        if (Auth::check()) {
            return Auth::user()->is_super_admin
                ? redirect()->route('super-admin.dashboard')
                : redirect()->route('tenant.dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $credentials = $request->only('email', 'password');

        if (Auth::attempt($credentials, $request->has('remember'))) {
            $user = Auth::user();

            if ($user->status !== 'active') {
                Auth::logout();
                return back()->withErrors(['email' => 'Your account is deactivated or blocked.']);
            }

            if (!$user->is_super_admin && $user->tenant_id) {
                $tenant = DB::table('tenants')->where('id', $user->tenant_id)->first();
                if (!$tenant) {
                    Auth::logout();
                    return back()->withErrors(['email' => 'Organization record not found.']);
                }
                if ($tenant->status === 'pending') {
                    Auth::logout();
                    return back()->withErrors(['email' => 'Your organization account is pending Super Admin approval. You will be able to sign in once approved.']);
                }
                if ($tenant->status !== 'active') {
                    Auth::logout();
                    return back()->withErrors(['email' => 'Your organization account is currently suspended or inactive.']);
                }
                if (!empty($tenant->subscription_expires_at) && Carbon::parse($tenant->subscription_expires_at)->endOfDay()->isPast()) {
                    Auth::logout();
                    return back()->withErrors(['email' => 'Your organization subscription expired on ' . Carbon::parse($tenant->subscription_expires_at)->format('d M Y') . '. Please contact administrator to renew.']);
                }

                Session::put('active_branch_id', $user->branch_id);
            }

            $request->session()->regenerate();

            return $user->is_super_admin
                ? redirect()->route('super-admin.dashboard')
                : redirect()->route('tenant.dashboard');
        }

        return back()->withErrors([
            'email' => 'The provided credentials do not match our records.',
        ]);
    }

    public function switchBranch(Request $request)
    {
        $request->validate([
            'branch_id' => 'required|numeric',
        ]);

        $user = Auth::user();
        if ($user->is_super_admin) {
            Session::put('active_branch_id', $request->branch_id);
            return back()->with('success', 'Switched active branch.');
        }

        if ($user->all_branches_access) {
            $valid = DB::table('branches')
                ->where('id', $request->branch_id)
                ->where('tenant_id', $user->tenant_id)
                ->exists();

            if ($valid) {
                Session::put('active_branch_id', $request->branch_id);
                return back()->with('success', 'Switched active branch successfully.');
            }
        }

        return back()->with('error', 'You are not authorized to switch to this branch.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
