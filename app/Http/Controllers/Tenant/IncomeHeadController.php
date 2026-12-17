<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class IncomeHeadController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $incomeHeads = DB::table('income_heads')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.income_heads.index', compact('incomeHeads'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
        ]);

        $tenantId = active_tenant_id();

        $id = DB::table('income_heads')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'description' => $request->description,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'income_heads', $id, null, ['name' => $request->name]);

        if ($request->input('action') === 'save_and_new') {
            return redirect()->route('tenant.income-heads.index')
                ->with('success', "Income Head '{$request->name}' created successfully! Ready to add another.")
                ->with('open_modal', '#createIncomeHeadModal');
        }

        return redirect()->route('tenant.income-heads.index')->with('success', 'Income Head created successfully!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive',
        ]);

        $tenantId = active_tenant_id();

        DB::table('income_heads')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $request->name,
                'description' => $request->description,
                'status' => $request->status,
                'updated_at' => now(),
            ]);

        AuditService::log('update', 'income_heads', $id, null, ['name' => $request->name]);

        return redirect()->route('tenant.income-heads.index')->with('success', 'Income Head updated successfully!');
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();
        DB::table('income_heads')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        return redirect()->route('tenant.income-heads.index')->with('success', 'Income Head deleted.');
    }
}
