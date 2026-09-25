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

        return view('super_admin.dashboard', compact('stats', 'recentTenants', 'recentLogs'));
    }
}
