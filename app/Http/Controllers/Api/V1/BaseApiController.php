<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Carbon;

class BaseApiController extends Controller
{
    /**
     * Resolve the authenticated user from request attributes or Auth guard.
     */
    protected function getAuthUser(Request $request)
    {
        return $request->attributes->get('auth_user') ?: Auth::user();
    }

    /**
     * Resolve tenant ID safely.
     */
    protected function getTenantId($user, Request $request = null)
    {
        if ($user && $user->tenant_id) {
            return $user->tenant_id;
        }

        if ($request && $request->header('X-Tenant-Id')) {
            return (int) $request->header('X-Tenant-Id');
        }

        return function_exists('active_tenant_id') ? active_tenant_id() : 1;
    }

    /**
     * Resolve active branch ID safely.
     */
    protected function getActiveBranchId(Request $request, $user)
    {
        // 1. Explicit query or header
        if ($request->has('branch_id') && is_numeric($request->query('branch_id'))) {
            return (int) $request->query('branch_id');
        }

        if ($request->header('X-Branch-Id')) {
            return (int) $request->header('X-Branch-Id');
        }

        // 2. Token attached branch
        $tokenRecord = $request->attributes->get('auth_token');
        if ($tokenRecord && $tokenRecord->branch_id) {
            return (int) $tokenRecord->branch_id;
        }

        // 3. User assigned branch
        if ($user && $user->branch_id) {
            return (int) $user->branch_id;
        }

        return function_exists('active_branch_id') ? active_branch_id() : null;
    }

    /**
     * Check if user has required permission slug.
     */
    protected function userHasPermission($user, $permissionSlug)
    {
        if (!$user) {
            return false;
        }

        // Super Admin bypass
        if (!empty($user->is_super_admin)) {
            return true;
        }

        // Check Tenant Owner role
        $roles = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $user->id)
            ->select('roles.slug', 'roles.name')
            ->get();

        foreach ($roles as $r) {
            if ($r->slug === 'tenant-owner' || strtolower($r->name) === 'tenant owner') {
                return true;
            }
        }

        // Check role permissions table
        return DB::table('user_roles')
            ->join('role_permissions', 'user_roles.role_id', '=', 'role_permissions.role_id')
            ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->where('user_roles.user_id', $user->id)
            ->where('permissions.slug', $permissionSlug)
            ->exists();
    }

    /**
     * Insert audit log entry for API operations.
     */
    protected function logAudit(Request $request, $user, $tenantId, $branchId, $action, $module, $recordId = null, $oldValues = null, $newValues = null)
    {
        try {
            DB::table('audit_logs')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId ?: ($user ? $user->branch_id : null),
                'user_id' => $user ? $user->id : null,
                'action' => $action,
                'module' => $module,
                'record_id' => $recordId,
                'old_values' => $oldValues ? json_encode($oldValues) : null,
                'new_values' => $newValues ? json_encode($newValues) : null,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'is_super_admin_override' => $user ? (bool) $user->is_super_admin : false,
                'created_at' => Carbon::now(),
            ]);
        } catch (\Exception $e) {
            \Log::warning("Audit log error in {$module} ({$action}): " . $e->getMessage());
        }
    }

    /**
     * Standard Success Response.
     */
    protected function successResponse($data = null, $message = null, $status = 200, array $extra = [])
    {
        $payload = ['success' => true];

        if ($message !== null) {
            $payload['message'] = $message;
        }

        if ($data !== null) {
            $payload['data'] = $data;
        }

        foreach ($extra as $key => $value) {
            $payload[$key] = $value;
        }

        return response()->json($payload, $status);
    }

    /**
     * Standard Error Response.
     */
    protected function errorResponse($message, $status = 400, $errors = null)
    {
        $payload = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    /**
     * Standard Permission Denied Response.
     */
    protected function permissionDeniedResponse($action = 'perform this action')
    {
        return $this->errorResponse("You do not have permission to {$action}.", 403);
    }
}
