<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'total_tenants' => DB::table('tenants')->count(),
            'pending_tenants' => DB::table('tenants')->where('status', 'pending')->count(),
            'active_tenants' => DB::table('tenants')->where('status', 'active')->count(),
            'suspended_tenants' => DB::table('tenants')->where('status', 'suspended')->count(),
            'total_branches' => DB::table('branches')->count(),
            'total_users' => DB::table('users')->where('is_super_admin', false)->count(),
            'total_customers' => DB::table('customers')->count(),
            'total_vendors' => DB::table('vendors')->count(),
            'total_products' => DB::table('products')->count(),
            'total_sales' => DB::table('sales')->where('status', 'posted')->sum('net_amount'),
            'total_purchases' => DB::table('purchases')->where('status', 'posted')->sum('net_amount'),
            'total_expenses' => DB::table('expenses')->where('status', 'posted')->sum('amount'),
        ];

        $pendingTenants = DB::table('tenants as t')
            ->leftJoin('users as u', function ($join) {
                $join->on('u.tenant_id', '=', 't.id');
            })
            ->where('t.status', 'pending')
            ->select('t.*', DB::raw('MIN(u.name) as owner_name'), DB::raw('MIN(u.email) as owner_email'), DB::raw('MIN(u.phone) as owner_phone'))
            ->groupBy('t.id', 't.uuid', 't.name', 't.legal_name', 't.email', 't.phone', 't.address', 't.logo', 't.website', 't.tax_number', 't.registration_no', 't.currency', 't.date_format', 't.status', 't.subscription_expires_at', 't.created_at', 't.updated_at')
            ->orderBy('t.id', 'desc')
            ->get();

        $recentTenants = DB::table('tenants')
            ->orderBy('id', 'desc')
            ->limit(5)
            ->get();

        $recentLogs = DB::table('audit_logs')
            ->leftJoin('users', 'audit_logs.user_id', '=', 'users.id')
            ->leftJoin('tenants', 'audit_logs.tenant_id', '=', 'tenants.id')
            ->select('audit_logs.*', 'users.name as user_name', 'tenants.name as tenant_name')
            ->orderBy('audit_logs.id', 'desc')
            ->limit(10)
            ->get();

        return view('super_admin.dashboard', compact('stats', 'pendingTenants', 'recentTenants', 'recentLogs'));
    }
}
