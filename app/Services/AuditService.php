<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    /**
     * Log system action to audit_logs table.
     */
    public static function log($action, $module, $recordId = null, $oldValues = null, $newValues = null)
    {
        $user = Auth::user();
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        DB::table('audit_logs')->insert([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'user_id' => $user ? $user->id : null,
            'action' => $action,
            'module' => $module,
            'record_id' => $recordId,
            'old_values' => $oldValues ? json_encode($oldValues) : null,
            'new_values' => $newValues ? json_encode($newValues) : null,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
            'is_super_admin_override' => $user ? (bool) $user->is_super_admin : false,
            'created_at' => now(),
        ]);
    }
}
