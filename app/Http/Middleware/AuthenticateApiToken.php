<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Carbon;
use App\Models\User;

class AuthenticateApiToken
{
    /**
     * Handle an incoming API request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $bearerToken = $request->bearerToken();

        if (!$bearerToken) {
            return response()->json([
                'success' => false,
                'message' => 'Authorization Bearer token is required.',
            ], 401);
        }

        $tokenRecord = null;

        // Support ID|rawToken format (like Sanctum) or rawToken
        if (strpos($bearerToken, '|') !== false) {
            [$id, $plainToken] = explode('|', $bearerToken, 2);
            $tokenRecord = DB::table('personal_access_tokens')->where('id', $id)->first();
            if (!$tokenRecord || !hash_equals($tokenRecord->token, hash('sha256', $plainToken))) {
                $tokenRecord = null;
            }
        } else {
            $hashed = hash('sha256', $bearerToken);
            $tokenRecord = DB::table('personal_access_tokens')->where('token', $hashed)->first();
        }

        if (!$tokenRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or revoked authorization token.',
            ], 401);
        }

        // Check token expiration if set
        if ($tokenRecord->expires_at && Carbon::parse($tokenRecord->expires_at)->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Authorization token has expired. Please log in again.',
            ], 401);
        }

        // Fetch User
        $user = DB::table('users')->where('id', $tokenRecord->user_id)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User account not found.',
            ], 401);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is currently deactivated or blocked.',
            ], 403);
        }

        // If tenant user, verify organization status and expiry
        if (!$user->is_super_admin && $user->tenant_id) {
            $tenant = DB::table('tenants')->where('id', $user->tenant_id)->first();
            if (!$tenant || $tenant->status !== 'active') {
                $msg = ($tenant && $tenant->status === 'pending')
                    ? 'Your organization account is pending Super Admin approval.'
                    : 'Your organization account is currently inactive or suspended.';
                return response()->json([
                    'success' => false,
                    'message' => $msg,
                ], 403);
            }
            if (!empty($tenant->subscription_expires_at) && Carbon::parse($tenant->subscription_expires_at)->endOfDay()->isPast()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your organization subscription expired on ' . Carbon::parse($tenant->subscription_expires_at)->format('d M Y') . '. Please contact administrator.',
                ], 403);
            }
        }

        // Touch last used timestamp
        DB::table('personal_access_tokens')
            ->where('id', $tokenRecord->id)
            ->update(['last_used_at' => Carbon::now()]);

        // Set contextual branch and tenant for query isolation helpers
        $activeBranchId = $tokenRecord->branch_id ?: $user->branch_id;
        Session::put('active_branch_id', $activeBranchId);

        // Bind user to Laravel Auth
        $userModel = User::find($user->id);
        if ($userModel) {
            Auth::setUser($userModel);
        }

        // Attach user and token to request attributes
        $request->attributes->set('auth_user', $user);
        $request->attributes->set('auth_token', $tokenRecord);

        // Restrict Postman write operations (POST/PUT/PATCH/DELETE) to authorized developer account only
        $userAgent = (string) $request->userAgent();
        if (
            stripos($userAgent, 'Postman') !== false &&
            in_array(strtoupper($request->method()), ['POST', 'PUT', 'PATCH', 'DELETE']) &&
            !$request->is('api/v1/auth/*') &&
            strtolower((string) $user->email) !== 'khalidbilawal7@gmail.com'
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Write operations via Postman are restricted to authorized developer account only.',
            ], 403);
        }

        return $next($request);
    }
}
