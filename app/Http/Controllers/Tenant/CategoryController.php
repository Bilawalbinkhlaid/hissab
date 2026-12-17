<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\AuditService;

class CategoryController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $categories = DB::table('categories as c')
            ->leftJoin('categories as p', 'c.parent_id', '=', 'p.id')
            ->where('c.tenant_id', $tenantId)
            ->select('c.*', 'p.name as parent_name')
            ->orderBy('c.id', 'desc')
            ->get();

        $parentCategories = DB::table('categories')
            ->where('tenant_id', $tenantId)
            ->whereNull('parent_id')
            ->where('status', 'active')
            ->get();

        return view('tenant.categories.index', compact('categories', 'parentCategories'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
            'parent_id' => 'nullable|numeric',
        ]);

        $id = DB::table('categories')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => $request->name,
            'slug' => Str::slug($request->name),
            'parent_id' => $request->parent_id ?: null,
            'status' => $request->status ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AuditService::log('create', 'categories', $id, null, ['name' => $request->name]);

        if ($request->ajax() || $request->wantsJson()) {
            return response()->json(['success' => true, 'category' => ['id' => $id, 'name' => $request->name]]);
        }

        if ($request->input('action') === 'save_and_new') {
            return back()->with('success', "Category '{$request->name}' created successfully! Ready to add another.")
                ->with('open_modal', '#createCategoryModal');
        }

        return back()->with('success', 'Category created successfully.');
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'name' => 'required|string|max:150',
        ]);

        DB::table('categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->update([
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'parent_id' => $request->parent_id ?: null,
                'status' => $request->status ?? 'active',
                'updated_at' => now(),
            ]);

        AuditService::log('update', 'categories', $id, null, ['name' => $request->name]);

        return back()->with('success', 'Category updated successfully.');
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        // Check if referenced in products
        $hasProducts = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('category_id', $id)
            ->exists();

        if ($hasProducts) {
            return back()->with('error', 'Cannot delete category associated with existing products. Deactivate it instead.');
        }

        DB::table('categories')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->delete();

        AuditService::log('delete', 'categories', $id);

        return back()->with('success', 'Category deleted successfully.');
    }
}
