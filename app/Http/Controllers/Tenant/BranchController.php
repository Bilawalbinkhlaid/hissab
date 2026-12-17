<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class BranchController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $branches = DB::table('branches')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.branches.index', compact('branches'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'branch_code' => 'required|string|max:20',
            'name' => 'required|string|max:150',
            'phone' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:100',
        ]);

        $id = DB::table('branches')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_code' => $request->branch_code,
            'name' => $request->name,
            'phone' => $request->phone,
            'email' => $request->email,
            'address' => $request->address,
            'city' => $request->city,
            'manager_name' => $request->manager_name,
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'branches', $id, null, ['name' => $request->name]);

        return back()->with('success', 'Branch created successfully.');
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
        ]);

        DB::table('branches')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $request->name,
                'phone' => $request->phone,
                'email' => $request->email,
                'address' => $request->address,
                'city' => $request->city,
                'manager_name' => $request->manager_name,
                'status' => $request->status ?? 'active',
                'updated_at' => now(),
            ]);

        AuditService::log('update', 'branches', $id, null, ['name' => $request->name]);

        return back()->with('success', 'Branch updated successfully.');
    }
}
