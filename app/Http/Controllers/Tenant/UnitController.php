<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class UnitController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $units = DB::table('units')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.units.index', compact('units'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:50',
            'short_name' => 'required|string|max:20',
        ]);

        $id = DB::table('units')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'short_name' => $request->short_name,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'units', $id, null, ['name' => $request->name]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'unit' => ['id' => $id, 'name' => $request->name, 'short_name' => $request->short_name]]);
        }

        if ($request->input('action') === 'save_and_new') {
            return back()->with('success', "Unit '{$request->name}' created successfully! Ready to add another.")
                ->with('open_modal', '#createUnitModal');
        }

        return back()->with('success', 'Unit created successfully.');
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:50',
            'short_name' => 'required|string|max:20',
        ]);

        DB::table('units')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $request->name,
                'short_name' => $request->short_name,
                'updated_at' => now(),
            ]);

        AuditService::log('update', 'units', $id, null, ['name' => $request->name]);

        return back()->with('success', 'Unit updated successfully.');
    }
}
