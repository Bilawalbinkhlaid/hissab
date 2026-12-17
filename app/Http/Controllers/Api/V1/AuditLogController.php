<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogController extends BaseApiController
{
    /**
     * List System Audit & Trail Logs.
     * GET /api/v1/audit-logs
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'audit_logs.view') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view audit logs');
        }

        $tenantId = $this->getTenantId($user, $request);

        $fromDate = $request->query('date_from') ?: $request->query('from_date', date('Y-m-01'));
        $toDate = $request->query('date_to') ?: $request->query('to_date', date('Y-m-d'));

        $query = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'al.user_id', '=', 'u.id')
            ->leftJoin('branches as b', 'al.branch_id', '=', 'b.id')
            ->select('al.*', 'u.name as user_name', 'u.email as user_email', 'b.name as branch_name')
            ->where('al.tenant_id', $tenantId)
            ->whereBetween(DB::raw('DATE(al.created_at)'), [$fromDate, $toDate]);

        if ($action = $request->query('action')) {
            $query->where('al.action', $action);
        }

        if ($module = ($request->query('module') ?: $request->query('table_name'))) {
            $query->where('al.module', $module);
        }

        if ($userId = $request->query('user_id')) {
            $query->where('al.user_id', (int) $userId);
        }

        if ($branchId = $request->query('branch_id')) {
            $query->where('al.branch_id', (int) $branchId);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('al.module', 'like', "%{$search}%")
                  ->orWhere('al.action', 'like', "%{$search}%")
                  ->orWhere('u.name', 'like', "%{$search}%")
                  ->orWhere('u.email', 'like', "%{$search}%")
                  ->orWhere('al.ip_address', 'like', "%{$search}%");
            });
        }

        $query->orderBy('al.id', 'desc');

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $paginated = $query->paginate($perPage);

        $logs = collect($paginated->items())->map(function ($log) {
            $log->old_values = $log->old_values ? json_decode($log->old_values, true) : null;
            $log->new_values = $log->new_values ? json_decode($log->new_values, true) : null;
            return $log;
        });

        return $this->successResponse($logs->values(), null, 200, [
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    /**
     * Get Single Audit Log Entry.
     * GET /api/v1/audit-logs/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'audit_logs.view') && !$this->userHasPermission($user, 'settings.manage')) {
            return $this->permissionDeniedResponse('view audit logs');
        }

        $tenantId = $this->getTenantId($user, $request);

        $log = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'al.user_id', '=', 'u.id')
            ->leftJoin('branches as b', 'al.branch_id', '=', 'b.id')
            ->select('al.*', 'u.name as user_name', 'u.email as user_email', 'b.name as branch_name')
            ->where('al.id', $id)
            ->where('al.tenant_id', $tenantId)
            ->first();

        if (!$log) {
            return $this->errorResponse('Audit log entry not found.', 404);
        }

        $log->old_values = $log->old_values ? json_decode($log->old_values, true) : null;
        $log->new_values = $log->new_values ? json_decode($log->new_values, true) : null;

        return $this->successResponse($log);
    }
}
