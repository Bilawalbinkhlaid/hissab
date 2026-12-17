<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\AuditService;

class BrandController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $brands = DB::table('brands')
            ->where('tenant_id', $tenantId)
            ->orderBy('id', 'desc')
            ->get();

        return view('tenant.brands.index', compact('brands'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $id = DB::table('brands')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'brands', $id, null, ['name' => $request->name]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'brand' => ['id' => $id, 'name' => $request->name]]);
        }

        if ($request->input('action') === 'save_and_new') {
            return back()->with('success', "Brand '{$request->name}' created successfully! Ready to add another.")
                ->with('open_modal', '#createBrandModal');
        }

        return back()->with('success', 'Brand created successfully.');
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
        ]);

        DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'status' => $request->status ?? 'active',
                'updated_at' => now(),
            ]);

        AuditService::log('update', 'brands', $id, null, ['name' => $request->name]);

        return back()->with('success', 'Brand updated successfully.');
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        $hasProducts = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('brand_id', $id)
            ->exists();

        if ($hasProducts) {
            return back()->with('error', 'Cannot delete brand associated with existing products. Deactivate it instead.');
        }

        DB::table('brands')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        AuditService::log('delete', 'brands', $id);

        return back()->with('success', 'Brand deleted successfully.');
    }
}
