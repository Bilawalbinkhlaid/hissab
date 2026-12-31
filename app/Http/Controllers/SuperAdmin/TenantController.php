<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;
use App\Services\TenantService;
use App\Services\AuditService;

class TenantController extends Controller
{
    public function index()
    {
        $tenants = DB::table('tenants')
            ->select('tenants.*', 
                DB::raw('(SELECT COUNT(*) FROM branches WHERE tenant_id = tenants.id) as branch_count'),
                DB::raw('(SELECT COUNT(*) FROM users WHERE tenant_id = tenants.id) as user_count')
            )
            ->orderBy('id', 'desc')
            ->get();

        return view('super_admin.tenants.index', compact('tenants'));
    }

    public function create()
    {
        return view('super_admin.tenants.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'tenant_name' => 'required|string|max:150',
            'tenant_email' => 'required|email|max:150',
            'tenant_phone' => 'required|string|max:50',
            'currency' => 'required|string|max:10',
            'owner_name' => 'required|string|max:150',
            'owner_email' => 'required|email|unique:users,email',
            'owner_password' => 'required|string|min:6',
            'subscription_expires_at' => 'nullable|date',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        $logoPath = 'images/logo.png';
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/logos'), $filename);
            $logoPath = 'images/logos/' . $filename;
        }

        $tenantData = [
            'name' => $request->tenant_name,
            'legal_name' => $request->legal_name,
            'email' => $request->tenant_email,
            'phone' => $request->tenant_phone,
            'address' => $request->address,
            'tax_number' => $request->tax_number,
            'logo' => $logoPath,
            'currency' => $request->currency,
            'date_format' => $request->date_format ?? 'Y-m-d',
            'status' => 'active',
            'subscription_expires_at' => $request->filled('subscription_expires_at') ? Carbon::parse($request->subscription_expires_at)->endOfDay() : null,
        ];

        $ownerData = [
            'name' => $request->owner_name,
            'email' => $request->owner_email,
            'phone' => $request->owner_phone,
            'password' => $request->owner_password,
        ];

        $tenantId = TenantService::createTenant($tenantData, $ownerData);

        return redirect()->route('super-admin.tenants.index')->with('success', 'Tenant registered successfully.');
    }

    public function show($id)
    {
        $tenant = DB::table('tenants')->where('id', $id)->first();
        if (!$tenant) abort(404);

        $branches = DB::table('branches')->where('tenant_id', $id)->get();
        $users = DB::table('users')->where('tenant_id', $id)->get();
        $settings = DB::table('tenant_settings')->where('tenant_id', $id)->get();

        $stats = [
            'total_sales' => DB::table('sales')->where('tenant_id', $id)->where('status', 'posted')->sum('net_amount'),
            'total_purchases' => DB::table('purchases')->where('tenant_id', $id)->where('status', 'posted')->sum('net_amount'),
            'total_customers' => DB::table('customers')->where('tenant_id', $id)->count(),
            'total_vendors' => DB::table('vendors')->where('tenant_id', $id)->count(),
            'total_products' => DB::table('products')->where('tenant_id', $id)->count(),
        ];

        return view('super_admin.tenants.show', compact('tenant', 'branches', 'users', 'settings', 'stats'));
    }

    public function edit($id)
    {
        $tenant = DB::table('tenants')->where('id', $id)->first();
        if (!$tenant) abort(404);

        return view('super_admin.tenants.edit', compact('tenant'));
    }

    public function update(Request $request, $id)
    {
        $tenant = DB::table('tenants')->where('id', $id)->first();
        if (!$tenant) abort(404);

        $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150',
            'phone' => 'required|string|max:50',
            'currency' => 'required|string|max:10',
            'status' => 'required|in:pending,active,suspended,inactive',
            'subscription_expires_at' => 'nullable|date',
            'logo' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:2048',
        ]);

        $updateData = [
            'name' => $request->name,
            'legal_name' => $request->legal_name,
            'email' => $request->email,
            'phone' => $request->phone,
            'tax_number' => $request->tax_number,
            'website' => $request->website,
            'address' => $request->address,
            'currency' => $request->currency,
            'date_format' => $request->date_format ?? 'Y-m-d',
            'status' => $request->status,
            'subscription_expires_at' => $request->filled('subscription_expires_at') ? Carbon::parse($request->subscription_expires_at)->endOfDay() : null,
            'updated_at' => now(),
        ];

        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = 'logo_' . time() . '_' . Str::random(6) . '.' . $file->getClientOriginalExtension();
            $file->move(public_path('images/logos'), $filename);
            $updateData['logo'] = 'images/logos/' . $filename;
        }

        DB::table('tenants')->where('id', $id)->update($updateData);

        AuditService::log('update', 'tenants', $id, null, ['name' => $request->name, 'status' => $request->status]);

        return redirect()->route('super-admin.tenants.index')->with('success', 'Tenant details updated successfully.');
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,active,suspended,inactive',
        ]);

        DB::table('tenants')->where('id', $id)->update([
            'status' => $request->status,
            'updated_at' => now(),
        ]);

        AuditService::log('update_status', 'tenants', $id, null, ['status' => $request->status]);

        return back()->with('success', 'Tenant status updated to ' . ucfirst($request->status));
    }

    public function approve(Request $request, $id)
    {
        $request->validate([
            'subscription_expires_at' => 'required|date',
        ]);

        $tenant = DB::table('tenants')->where('id', $id)->first();
        if (!$tenant) abort(404);

        $expiry = Carbon::parse($request->subscription_expires_at)->endOfDay();

        DB::table('tenants')->where('id', $id)->update([
            'status' => 'active',
            'subscription_expires_at' => $expiry,
            'updated_at' => now(),
        ]);

        AuditService::log('approve', 'tenants', $id, ['status' => $tenant->status], ['status' => 'active', 'subscription_expires_at' => $expiry->toDateString()]);

        return back()->with('success', "Organization '{$tenant->name}' approved and active until " . $expiry->format('d M Y') . '.');
    }
}
