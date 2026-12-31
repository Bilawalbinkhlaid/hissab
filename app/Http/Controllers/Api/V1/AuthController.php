<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class AuthController extends Controller
{
    /**
     * Mobile API Login
     * POST /api/v1/auth/login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = trim($request->email);
        $password = $request->password;
        $deviceName = $request->input('device_name', 'Mobile App');

        // Look up user
        $user = DB::table('users')->where('email', $email)->first();

        if (!$user || !Hash::check($password, $user->password)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid email or password.',
            ], 401);
        }

        // Account status check
        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'Your account is deactivated or blocked. Please contact your administrator.',
            ], 403);
        }

        // Tenant organization check
        $tenant = null;
        if (!$user->is_super_admin && $user->tenant_id) {
            $tenant = DB::table('tenants')->where('id', $user->tenant_id)->first();
            if (!$tenant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Organization record not found.',
                ], 403);
            }
            if ($tenant->status === 'pending') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your organization account is pending Super Admin approval.',
                ], 403);
            }
            if ($tenant->status !== 'active') {
                return response()->json([
                    'success' => false,
                    'message' => 'Your organization account is currently suspended or inactive.',
                ], 403);
            }
            if (!empty($tenant->subscription_expires_at) && Carbon::parse($tenant->subscription_expires_at)->endOfDay()->isPast()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Your organization subscription expired on ' . Carbon::parse($tenant->subscription_expires_at)->format('d M Y') . '. Please contact administrator.',
                ], 403);
            }
        }

        // Generate Plain Bearer Token
        $plainToken = Str::random(64);
        $hashedToken = hash('sha256', $plainToken);

        // Store personal access token
        $tokenId = DB::table('personal_access_tokens')->insertGetId([
            'user_id' => $user->id,
            'tenant_id' => $user->tenant_id,
            'branch_id' => $user->branch_id,
            'name' => $deviceName,
            'token' => $hashedToken,
            'abilities' => json_encode(['*']),
            'last_used_at' => Carbon::now(),
            'expires_at' => null, // Permanent until logged out or revoked
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ]);

        $bearerToken = "{$tokenId}|{$plainToken}";

        // Audit Trail Log
        try {
            DB::table('audit_logs')->insert([
                'tenant_id' => $user->tenant_id,
                'branch_id' => $user->branch_id,
                'user_id' => $user->id,
                'action' => 'api_login',
                'module' => 'users',
                'record_id' => $user->id,
                'old_values' => null,
                'new_values' => json_encode([
                    'email' => $user->email,
                    'device' => $deviceName,
                    'channel' => 'mobile_api',
                ]),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'is_super_admin_override' => (bool)$user->is_super_admin,
                'created_at' => Carbon::now(),
            ]);
        } catch (\Exception $e) {
            \Log::warning('Audit log failed for mobile API login: ' . $e->getMessage());
        }

        // Fetch User Roles & Permissions
        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $user->id)
            ->select('roles.id', 'roles.name', 'roles.slug')
            ->get();

        $roleNames = $roles->pluck('name')->toArray();
        $primaryRole = $roles->first() ? $roles->first()->name : ($user->is_super_admin ? 'Super Admin' : 'User');

        // Resolve Permissions & Accessible Modules
        $permData = $this->resolveUserPermissionsAndModules($user, $roles);

        // Branches
        $activeBranch = null;
        $accessibleBranches = [];
        if ($user->tenant_id) {
            $activeBranch = DB::table('branches')
                ->where('id', $user->branch_id)
                ->select('id', 'name', 'branch_code', 'phone', 'address', 'city')
                ->first();

            if ($user->all_branches_access || $user->is_super_admin) {
                $accessibleBranches = DB::table('branches')
                    ->where('tenant_id', $user->tenant_id)
                    ->where('status', 'active')
                    ->select('id', 'name', 'branch_code', 'city')
                    ->get();
            } else if ($activeBranch) {
                $accessibleBranches = [$activeBranch];
            }
        }

        $tenantPayload = null;
        if ($tenant) {
            $tenantPayload = [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'company_code' => $tenant->uuid ?? ('TEN-' . str_pad($tenant->id, 4, '0', STR_PAD_LEFT)),
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'currency' => $tenant->currency ?? 'PKR',
                'logo_url' => $tenant->logo ? asset($tenant->logo) : asset('images/hissab-logo.png'),
            ];
        }

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'data' => [
                'token' => $bearerToken,
                'token_type' => 'Bearer',
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'is_super_admin' => (bool)$user->is_super_admin,
                    'all_branches_access' => (bool)$user->all_branches_access,
                    'primary_role' => $primaryRole,
                    'roles' => $roleNames,
                    'tenant' => $tenantPayload,
                    'branch' => $activeBranch,
                    'branches' => $accessibleBranches,
                    'permissions' => $permData['permissions'],
                    'modules' => $permData['modules'],
                    'module_permissions' => $permData['module_permissions'],
                ]
            ]
        ], 200);
    }

    /**
     * Mobile API Forgot Password
     * POST /api/v1/auth/forgot-password
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = trim($request->email);
        $user = DB::table('users')->where('email', $email)->first();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'We could not find an account with that email address.',
            ], 404);
        }

        if ($user->status !== 'active') {
            return response()->json([
                'success' => false,
                'message' => 'This account is currently deactivated or suspended. Please contact your administrator.',
            ], 403);
        }

        $rawToken = Str::random(64);

        // Delete previous tokens for this email
        DB::table('password_resets')->where('email', $email)->delete();

        // Save hashed token
        DB::table('password_resets')->insert([
            'email' => $email,
            'token' => Hash::make($rawToken),
            'created_at' => Carbon::now(),
        ]);

        $resetUrl = route('password.reset', [
            'token' => $rawToken,
            'email' => $email,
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

            return response()->json([
                'success' => true,
                'message' => 'A password reset link has been emailed to ' . $email . '. Please check your inbox.',
                'data' => [
                    'email' => $email,
                    'reset_token' => $rawToken, // Included in response for seamless mobile-app integration
                    'expires_in_minutes' => 60,
                ]
            ], 200);
        } catch (\Exception $e) {
            \Log::error('API Forgot Password mail failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to send reset email: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Mobile API Reset Password
     * POST /api/v1/auth/reset-password
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'token' => 'required|string',
            'password' => 'required|string|min:6|confirmed',
        ], [
            'password.confirmed' => 'Password confirmation does not match.',
            'password.min' => 'Password must be at least 6 characters.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors(),
            ], 422);
        }

        $email = trim($request->email);
        $resetRecord = DB::table('password_resets')->where('email', $email)->first();

        if (!$resetRecord) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired password reset request. Please request a new link.',
            ], 400);
        }

        // Expiration check (60 minutes)
        $createdAt = Carbon::parse($resetRecord->created_at);
        if ($createdAt->addMinutes(60)->isPast()) {
            DB::table('password_resets')->where('email', $email)->delete();
            return response()->json([
                'success' => false,
                'message' => 'This password reset request has expired. Please request a new one.',
            ], 400);
        }

        // Token check
        if (!Hash::check($request->token, $resetRecord->token)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid password reset token.',
            ], 400);
        }

        $user = DB::table('users')->where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User account not found.',
            ], 404);
        }

        // Update password
        DB::table('users')->where('email', $email)->update([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
            'updated_at' => Carbon::now(),
        ]);

        // Clean up reset token
        DB::table('password_resets')->where('email', $email)->delete();

        // Revoke all existing mobile tokens for security
        DB::table('personal_access_tokens')->where('user_id', $user->id)->delete();

        // Audit Trail Log
        try {
            DB::table('audit_logs')->insert([
                'tenant_id' => $user->tenant_id,
                'branch_id' => $user->branch_id,
                'user_id' => $user->id,
                'action' => 'api_password_reset',
                'module' => 'users',
                'record_id' => $user->id,
                'old_values' => null,
                'new_values' => json_encode(['email' => $user->email, 'event' => 'Password reset via mobile API']),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'is_super_admin_override' => (bool)$user->is_super_admin,
                'created_at' => Carbon::now(),
            ]);
        } catch (\Exception $e) {
            \Log::warning('Audit log failed for mobile API password reset: ' . $e->getMessage());
        }

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. Please log in with your new password.',
        ], 200);
    }

    /**
     * Get Current Authenticated User Profile
     * GET /api/v1/auth/me
     */
    public function me(Request $request)
    {
        $user = $request->attributes->get('auth_user');

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $tenant = null;
        if ($user->tenant_id) {
            $tenant = DB::table('tenants')->where('id', $user->tenant_id)->first();
        }

        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $user->id)
            ->select('roles.id', 'roles.name', 'roles.slug')
            ->get();

        $roleNames = $roles->pluck('name')->toArray();
        $primaryRole = $roles->first() ? $roles->first()->name : ($user->is_super_admin ? 'Super Admin' : 'User');

        // Resolve Permissions & Accessible Modules
        $permData = $this->resolveUserPermissionsAndModules($user, $roles);

        $activeBranch = null;
        $accessibleBranches = [];
        if ($user->tenant_id) {
            $activeBranch = DB::table('branches')
                ->where('id', $user->branch_id)
                ->select('id', 'name', 'branch_code', 'phone', 'address', 'city')
                ->first();

            if ($user->all_branches_access || $user->is_super_admin) {
                $accessibleBranches = DB::table('branches')
                    ->where('tenant_id', $user->tenant_id)
                    ->where('status', 'active')
                    ->select('id', 'name', 'branch_code', 'city')
                    ->get();
            } else if ($activeBranch) {
                $accessibleBranches = [$activeBranch];
            }
        }

        $tenantPayload = null;
        if ($tenant) {
            $tenantPayload = [
                'id' => $tenant->id,
                'name' => $tenant->name,
                'company_code' => $tenant->uuid ?? ('TEN-' . str_pad($tenant->id, 4, '0', STR_PAD_LEFT)),
                'email' => $tenant->email,
                'phone' => $tenant->phone,
                'currency' => $tenant->currency ?? 'PKR',
                'logo_url' => $tenant->logo ? asset($tenant->logo) : asset('images/hissab-logo.png'),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'is_super_admin' => (bool)$user->is_super_admin,
                    'all_branches_access' => (bool)$user->all_branches_access,
                    'primary_role' => $primaryRole,
                    'roles' => $roleNames,
                    'tenant' => $tenantPayload,
                    'branch' => $activeBranch,
                    'branches' => $accessibleBranches,
                    'permissions' => $permData['permissions'],
                    'modules' => $permData['modules'],
                    'module_permissions' => $permData['module_permissions'],
                ]
            ]
        ], 200);
    }

    /**
     * Mobile API Logout
     * POST /api/v1/auth/logout
     */
    public function logout(Request $request)
    {
        $tokenRecord = $request->attributes->get('auth_token');

        if ($tokenRecord) {
            DB::table('personal_access_tokens')->where('id', $tokenRecord->id)->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully.',
        ], 200);
    }

    /**
     * Get Current User Permissions & Accessible Modules
     * GET /api/v1/auth/permissions
     */
    public function permissions(Request $request)
    {
        $user = $request->attributes->get('auth_user') ?: auth()->user();

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $user->id)
            ->select('roles.id', 'roles.name', 'roles.slug')
            ->get();

        $permData = $this->resolveUserPermissionsAndModules($user, $roles);

        // Group all system permissions by module for mobile settings or UI reflection
        $allPermissions = DB::table('permissions')
            ->orderBy('module')
            ->orderBy('id')
            ->get()
            ->groupBy('module')
            ->map(function ($items) {
                return $items->map(function ($p) {
                    return [
                        'id' => $p->id,
                        'name' => $p->name,
                        'slug' => $p->slug,
                    ];
                });
            });

        return response()->json([
            'success' => true,
            'data' => [
                'permissions' => $permData['permissions'],
                'modules' => $permData['modules'],
                'module_permissions' => $permData['module_permissions'],
                'all_system_permissions' => $allPermissions,
            ]
        ], 200);
    }

    /**
     * Resolve permissions array, accessible module keys, and granular module map.
     */
    private function resolveUserPermissionsAndModules($user, $roles)
    {
        $isOwner = false;
        foreach ($roles as $r) {
            if ($r->slug === 'tenant-owner' || strtolower($r->name) === 'tenant owner') {
                $isOwner = true;
                break;
            }
        }

        if ($user->is_super_admin || $isOwner) {
            $permissions = DB::table('permissions')->orderBy('id')->pluck('slug')->toArray();
        } else {
            $permissions = [];
            $roleIds = $roles->pluck('id')->toArray();
            if (!empty($roleIds)) {
                $permissions = DB::table('role_permissions')
                    ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
                    ->whereIn('role_permissions.role_id', $roleIds)
                    ->pluck('permissions.slug')
                    ->unique()
                    ->values()
                    ->toArray();
            }
        }

        $hasPerm = function (...$patterns) use ($permissions, $user, $isOwner) {
            if ($user->is_super_admin || $isOwner) return true;
            foreach ($patterns as $pattern) {
                if (in_array($pattern, $permissions)) return true;
                foreach ($permissions as $p) {
                    if (strpos($p, $pattern) === 0) return true;
                }
            }
            return false;
        };

        // Determine accessible high-level modules for mobile navigation
        $modules = ['dashboard'];

        if ($hasPerm('sales.')) {
            $modules[] = 'sales';
        }
        if ($hasPerm('purchases.')) {
            $modules[] = 'purchases';
        }
        if ($hasPerm('products.', 'categories.', 'brands.', 'units.')) {
            $modules[] = 'products';
        }
        if ($hasPerm('inventory.')) {
            $modules[] = 'inventory';
        }
        if ($hasPerm('customers.')) {
            $modules[] = 'customers';
        }
        if ($hasPerm('vendors.')) {
            $modules[] = 'vendors';
        }
        if ($hasPerm('vouchers.', 'accounts.', 'financials.')) {
            $modules[] = 'vouchers';
        }
        if ($hasPerm('expenses.')) {
            $modules[] = 'expenses';
        }
        if ($hasPerm('income.')) {
            $modules[] = 'incomes';
        }
        if ($hasPerm('reports.')) {
            $modules[] = 'reports';
        }
        if ($hasPerm('settings.', 'users.', 'roles.', 'branches.', 'audit_logs.')) {
            $modules[] = 'settings';
        }
        if ($hasPerm('hr.')) {
            $modules[] = 'hr_payroll';
        }

        // Granular boolean flags per module
        $modulePermissions = [
            'dashboard' => [
                'view' => true,
            ],
            'sales' => [
                'view' => $hasPerm('sales.view'),
                'create' => $hasPerm('sales.create'),
                'edit' => $hasPerm('sales.edit'),
                'delete' => $hasPerm('sales.delete'),
                'return' => $hasPerm('sales.return', 'sale_returns.'),
            ],
            'purchases' => [
                'view' => $hasPerm('purchases.view'),
                'create' => $hasPerm('purchases.create'),
                'edit' => $hasPerm('purchases.edit'),
                'delete' => $hasPerm('purchases.delete'),
                'return' => $hasPerm('purchases.return', 'purchase_returns.'),
            ],
            'products' => [
                'view' => $hasPerm('products.view'),
                'create' => $hasPerm('products.create'),
                'edit' => $hasPerm('products.edit'),
                'delete' => $hasPerm('products.delete'),
            ],
            'inventory' => [
                'manage' => $hasPerm('inventory.manage'),
                'transfer' => $hasPerm('inventory.transfer', 'inventory.transfer_create'),
                'adjustment' => $hasPerm('inventory.adjustment_create'),
            ],
            'customers' => [
                'view' => $hasPerm('customers.view'),
                'create' => $hasPerm('customers.create'),
                'edit' => $hasPerm('customers.edit'),
                'delete' => $hasPerm('customers.delete'),
            ],
            'vendors' => [
                'view' => $hasPerm('vendors.view'),
                'create' => $hasPerm('vendors.create'),
                'edit' => $hasPerm('vendors.edit'),
                'delete' => $hasPerm('vendors.delete'),
            ],
            'vouchers' => [
                'view' => $hasPerm('vouchers.view', 'vouchers.crv_view', 'vouchers.cpv_view', 'vouchers.brv_view', 'vouchers.bpv_view'),
                'create' => $hasPerm('vouchers.create', 'vouchers.crv_create', 'vouchers.cpv_create', 'vouchers.brv_create', 'vouchers.bpv_create'),
                'edit' => $hasPerm('vouchers.edit', 'vouchers.crv_edit', 'vouchers.cpv_edit', 'vouchers.brv_edit', 'vouchers.bpv_edit'),
                'delete' => $hasPerm('vouchers.delete', 'vouchers.crv_delete', 'vouchers.cpv_delete', 'vouchers.brv_delete', 'vouchers.bpv_delete'),
                'crv' => $hasPerm('vouchers.crv_view', 'vouchers.crv_create'),
                'cpv' => $hasPerm('vouchers.cpv_view', 'vouchers.cpv_create'),
                'brv' => $hasPerm('vouchers.brv_view', 'vouchers.brv_create'),
                'bpv' => $hasPerm('vouchers.bpv_view', 'vouchers.bpv_create'),
            ],
            'expenses' => [
                'view' => $hasPerm('expenses.view'),
                'create' => $hasPerm('expenses.create'),
                'edit' => $hasPerm('expenses.edit'),
                'delete' => $hasPerm('expenses.delete'),
            ],
            'incomes' => [
                'view' => $hasPerm('income.view'),
                'create' => $hasPerm('income.create'),
                'edit' => $hasPerm('income.edit'),
                'delete' => $hasPerm('income.delete'),
            ],
            'reports' => [
                'view' => $hasPerm('reports.view'),
                'sales' => $hasPerm('reports.sales'),
                'purchases' => $hasPerm('reports.purchases'),
                'stock' => $hasPerm('reports.stock'),
                'customer_ledger' => $hasPerm('reports.customer_ledger'),
                'vendor_ledger' => $hasPerm('reports.vendor_ledger'),
                'receivables' => $hasPerm('reports.receivables'),
                'payables' => $hasPerm('reports.payables'),
                'cash_book' => $hasPerm('reports.cash_book'),
                'profit_loss' => $hasPerm('reports.profit_loss'),
            ],
            'settings' => [
                'manage' => $hasPerm('settings.manage'),
                'branches' => $hasPerm('branches.manage', 'branches.view'),
                'users' => $hasPerm('users.manage', 'users.view'),
                'roles' => $hasPerm('roles.manage', 'roles.view'),
                'audit_logs' => $hasPerm('audit_logs.view'),
            ],
            'hr_payroll' => [
                'employees_view' => $hasPerm('hr.employees_view'),
                'employees_manage' => $hasPerm('hr.employees_manage'),
                'components_manage' => $hasPerm('hr.components_manage'),
                'payroll_view' => $hasPerm('hr.payroll_view'),
                'payroll_generate' => $hasPerm('hr.payroll_generate'),
                'payroll_pay' => $hasPerm('hr.payroll_pay'),
                'payroll_delete' => $hasPerm('hr.payroll_delete'),
            ],
        ];

        return [
            'permissions' => $permissions,
            'modules' => $modules,
            'module_permissions' => $modulePermissions,
        ];
    }
}
