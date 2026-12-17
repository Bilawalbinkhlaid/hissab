<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class PasswordResetController extends Controller
{
    /**
     * Display the form to request a password reset link.
     */
    public function showLinkRequestForm()
    {
        if (Auth::check()) {
            return Auth::user()->is_super_admin
                ? redirect()->route('super-admin.dashboard')
                : redirect()->route('tenant.dashboard');
        }

        return view('auth.forgot-password');
    }

    /**
     * Send a reset link to the given user.
     */
    public function sendResetLinkEmail(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
        ]);

        $user = DB::table('users')->where('email', $request->email)->first();

        if (!$user) {
            return back()->withErrors(['email' => 'We could not find an account associated with this email address.'])->withInput();
        }

        if ($user->status !== 'active') {
            return back()->withErrors(['email' => 'This account is currently inactive or suspended. Please contact support.'])->withInput();
        }

        $rawToken = Str::random(64);

        // Remove old reset records for this email
        DB::table('password_resets')->where('email', $request->email)->delete();

        // Store hashed token
        DB::table('password_resets')->insert([
            'email' => $request->email,
            'token' => Hash::make($rawToken),
            'created_at' => Carbon::now(),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $rawToken,
            'email' => $request->email,
        ]);

        try {
            Mail::send('emails.password_reset', [
                'user' => $user,
                'resetUrl' => $resetUrl,
                'expireMinutes' => 60,
            ], function ($message) use ($user) {
                $message->to($user->email, $user->name)
                        ->subject('Reset Your Password — ' . config('app.name', 'Hissab'));
            });

            return back()->with('status', 'A password reset link has been sent to your email (' . $request->email . '). Please check your inbox.');
        } catch (\Exception $e) {
            \Log::error('Password reset email failed: ' . $e->getMessage());
            return back()->withErrors(['email' => 'Failed to send reset email: ' . $e->getMessage()])->withInput();
        }
    }

    /**
     * Display the password reset view for the given token.
     */
    public function showResetForm(Request $request, $token = null)
    {
        if (Auth::check()) {
            return Auth::user()->is_super_admin
                ? redirect()->route('super-admin.dashboard')
                : redirect()->route('tenant.dashboard');
        }

        return view('auth.reset-password', [
            'token' => $token ?? $request->query('token'),
            'email' => $request->query('email'),
        ]);
    }

    /**
     * Reset the given user's password.
     */
    public function reset(Request $request)
    {
        $request->validate([
            'token' => 'required',
            'email' => 'required|email',
            'password' => 'required|min:6|confirmed',
        ], [
            'password.confirmed' => 'The password confirmation does not match.',
            'password.min' => 'The password must be at least 6 characters.',
        ]);

        $resetRecord = DB::table('password_resets')->where('email', $request->email)->first();

        if (!$resetRecord) {
            return back()->withErrors(['email' => 'Invalid or expired password reset request. Please request a new link.'])->withInput();
        }

        // Check 60-minute expiration
        $createdAt = Carbon::parse($resetRecord->created_at);
        if ($createdAt->addMinutes(60)->isPast()) {
            DB::table('password_resets')->where('email', $request->email)->delete();
            return back()->withErrors(['email' => 'This password reset link has expired (valid for 60 minutes). Please request a new one.'])->withInput();
        }

        // Validate token
        if (!Hash::check($request->token, $resetRecord->token)) {
            return back()->withErrors(['email' => 'Invalid password reset token. Please request a new password reset link.'])->withInput();
        }

        $user = DB::table('users')->where('email', $request->email)->first();
        if (!$user) {
            return back()->withErrors(['email' => 'User not found.'])->withInput();
        }

        // Update password
        DB::table('users')->where('email', $request->email)->update([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
            'updated_at' => Carbon::now(),
        ]);

        // Clean up reset record
        DB::table('password_resets')->where('email', $request->email)->delete();

        // Audit Trail Log
        try {
            DB::table('audit_logs')->insert([
                'tenant_id' => $user->tenant_id,
                'branch_id' => $user->branch_id,
                'user_id' => $user->id,
                'action' => 'password_reset',
                'module' => 'users',
                'record_id' => $user->id,
                'old_values' => null,
                'new_values' => json_encode(['email' => $user->email, 'event' => 'Password reset completed via email link']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'is_super_admin_override' => (bool)$user->is_super_admin,
                'created_at' => Carbon::now(),
            ]);
        } catch (\Exception $e) {
            \Log::warning('Audit log failed during password reset: ' . $e->getMessage());
        }

        return redirect()->route('login')->with('success', 'Your password has been reset successfully! You can now sign in with your new password.');
    }
}
