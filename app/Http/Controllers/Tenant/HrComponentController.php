<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\HrPayrollService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class HrComponentController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        HrPayrollService::ensureDefaultComponents($tenantId);

        $components = DB::table('hr_pay_components')
            ->where('tenant_id', $tenantId)
            ->orderBy('type', 'asc')
            ->orderBy('name', 'asc')
            ->get();

        $allowancesCount = $components->where('type', 'allowance')->count();
        $deductionsCount = $components->where('type', 'deduction')->count();

        return view('tenant.hr.components.index', compact('components', 'allowancesCount', 'deductionsCount'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();
        $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:allowance,deduction',
            'calculation_type' => 'required|in:fixed,percentage',
            'default_value' => 'nullable|numeric|min:0',
        ]);

        $id = DB::table('hr_pay_components')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'type' => $request->type,
            'calculation_type' => $request->calculation_type,
            'default_value' => (float)($request->default_value ?? 0),
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'hr_pay_components', $id, null, $request->only(['name', 'type', 'calculation_type', 'default_value']));

        return redirect()->route('tenant.hr.components.index')->with('success', ucfirst($request->type) . ' head created successfully!');
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();
        $request->validate([
            'name' => 'required|string|max:120',
            'type' => 'required|in:allowance,deduction',
            'calculation_type' => 'required|in:fixed,percentage',
            'default_value' => 'nullable|numeric|min:0',
        ]);

        $comp = DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$comp) {
            return redirect()->route('tenant.hr.components.index')->with('error', 'Component not found.');
        }

        DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->update([
            'name' => $request->name,
            'type' => $request->type,
            'calculation_type' => $request->calculation_type,
            'default_value' => (float)($request->default_value ?? 0),
            'status' => $request->status ?? 'active',
            'updated_at' => now(),
        ]);

        AuditService::log('update', 'hr_pay_components', $id, ['name' => $comp->name], $request->only(['name', 'type', 'calculation_type', 'default_value']));

        return redirect()->route('tenant.hr.components.index')->with('success', 'Allowance / Deduction updated successfully!');
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();
        $comp = DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$comp) {
            return redirect()->back()->with('error', 'Component not found.');
        }

        DB::table('hr_pay_components')->where('id', $id)->where('tenant_id', $tenantId)->delete();
        AuditService::log('delete', 'hr_pay_components', $id, ['name' => $comp->name], null);

        return redirect()->route('tenant.hr.components.index')->with('success', 'Allowance / Deduction removed successfully.');
    }
}
