<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();

        $actionFilter = $request->input('action');
        $moduleFilter = $request->input('module', $request->input('table_name'));
        $userIdFilter = $request->input('user_id');
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        $query = DB::table('audit_logs as al')
            ->leftJoin('users as u', 'al.user_id', '=', 'u.id')
            ->select('al.*', 'u.name as user_name', 'u.email as user_email')
            ->where('al.tenant_id', $tenantId)
            ->whereBetween(DB::raw('DATE(al.created_at)'), [$fromDate, $toDate]);

        if ($actionFilter) {
            $query->where('al.action', $actionFilter);
        }
        if ($moduleFilter) {
            $query->where('al.module', $moduleFilter);
        }
        if ($userIdFilter) {
            $query->where('al.user_id', $userIdFilter);
        }

        $logs = $query->orderBy('al.id', 'desc')->paginate(25);

        $users = DB::table('users')->where('tenant_id', $tenantId)->get();
        $modules = DB::table('audit_logs')
            ->where('tenant_id', $tenantId)
            ->whereNotNull('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module');

        $tableFilter = $moduleFilter; // Backward compatibility for views referencing tableFilter

        return view('tenant.audit_logs.index', compact('logs', 'users', 'modules', 'actionFilter', 'moduleFilter', 'tableFilter', 'userIdFilter', 'fromDate', 'toDate'));
    }
}
