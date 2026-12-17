<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class ProductController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $stockSubquery = DB::table('product_branch')
            ->select(DB::raw('COALESCE(SUM(current_stock), 0)'))
            ->whereColumn('product_id', 'p.id');

        if ($branchId) {
            $stockSubquery->where('branch_id', $branchId);
        }

        $products = DB::table('products as p')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select(
                'p.*',
                'c.name as category_name',
                'b.name as brand_name',
                'u.short_name as unit_short_name'
            )
            ->selectSub($stockSubquery, 'current_stock')
            ->orderBy('p.id', 'desc')
            ->get();

        $categories = DB::table('categories')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $brands = DB::table('brands')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $units = DB::table('units')->where('tenant_id', $tenantId)->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.products.index', compact('products', 'categories', 'brands', 'units', 'branches'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $brands = DB::table('brands')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $units = DB::table('units')->where('tenant_id', $tenantId)->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.products.create', compact('categories', 'brands', 'units', 'branches'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = $request->branch_id ?: active_branch_id();

        $request->validate([
            'sku' => 'required|string|max:100',
            'name' => 'required|string|max:190',
            'unit_id' => 'required|numeric',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'opening_stock' => 'nullable|numeric|min:0',
        ]);

        // Verify SKU unique per tenant
        $exists = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('sku', $request->sku)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Product SKU already exists in catalog.');
        }

        DB::beginTransaction();
        try {
            $productId = DB::table('products')->insertGetId([
                'tenant_id' => $tenantId,
                'category_id' => $request->category_id ?: null,
                'brand_id' => $request->brand_id ?: null,
                'unit_id' => $request->unit_id,
                'unit_qty' => $request->unit_qty ?: 1.000,
                'sku' => $request->sku,
                'barcode' => $request->barcode ?: null,
                'name' => $request->name,
                'purchase_price' => $request->purchase_price,
                'sale_price' => $request->sale_price,
                'wholesale_price' => $request->wholesale_price ?: null,
                'min_sale_price' => $request->min_sale_price ?: null,
                'tax_percent' => $request->tax_percent ?: 0.00,
                'reorder_level' => $request->reorder_level ?: 0.000,
                'status' => $request->status ?? 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $unitQty = (float) ($request->unit_qty ?: 1.000);
            $openingStockInput = (float) ($request->opening_stock ?: 0.000);
            $baseOpeningStock = $openingStockInput * $unitQty;

            // Setup stock in product_branch for all branches, assigning opening stock to target branch
            $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
            foreach ($branches as $b) {
                $stock = ($b->id == $branchId) ? $baseOpeningStock : 0.000;

                DB::table('product_branch')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $b->id,
                    'product_id' => $productId,
                    'current_stock' => $stock,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // Post stock transaction if opening stock > 0
            if ($baseOpeningStock > 0 && $branchId) {
                DB::table('stock_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'product_id' => $productId,
                    'transaction_date' => date('Y-m-d'),
                    'reference_type' => 'opening_stock',
                    'reference_id' => $productId,
                    'quantity_in' => $baseOpeningStock,
                    'quantity_out' => 0.000,
                    'unit_cost' => $request->purchase_price,
                    'balance_after' => $baseOpeningStock,
                    'notes' => 'Opening Stock Setup',
                    'created_by' => auth()->id(),
                    'created_at' => now(),
                ]);
            }

            AuditService::log('create', 'products', $productId, null, ['sku' => $request->sku, 'name' => $request->name]);

            DB::commit();

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.products.create')->with('success', "Product '{$request->name}' registered successfully! Form is ready for a new product.");
            }

            return redirect()->route('tenant.products.index')->with('success', 'Product registered successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Failed to register product: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $product = DB::table('products as p')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.id', $id)
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'c.name as category_name', 'b.name as brand_name', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->first();

        if (!$product) abort(404);

        $branchStocks = DB::table('product_branch as pb')
            ->join('branches as b', 'pb.branch_id', '=', 'b.id')
            ->where('pb.product_id', $id)
            ->where('pb.tenant_id', $tenantId)
            ->select('b.name as branch_name', 'b.branch_code', 'pb.current_stock', 'pb.rack_location')
            ->get();

        $stockHistory = DB::table('stock_transactions as st')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->where('st.product_id', $id)
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'b.name as branch_name')
            ->orderBy('st.id', 'desc')
            ->limit(20)
            ->get();

        return view('tenant.products.show', compact('product', 'branchStocks', 'stockHistory'));
    }

    public function update(Request $request, $id)
    {
        $tenantId = active_tenant_id();

        $request->validate([
            'sku' => 'required|string|max:100',
            'name' => 'required|string|max:190',
            'unit_id' => 'required|numeric',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
        ]);

        $exists = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('sku', $request->sku)
            ->where('id', '!=', $id)
            ->exists();

        if ($exists) {
            return back()->withInput()->with('error', 'Product SKU already exists for another item.');
        }

        DB::transaction(function() use ($id, $tenantId, $request) {
            DB::table('products')->where('id', $id)->where('tenant_id', $tenantId)->update([
                'category_id' => $request->category_id ?: null,
                'brand_id' => $request->brand_id ?: null,
                'unit_id' => $request->unit_id,
                'unit_qty' => $request->unit_qty ?: 1.000,
                'sku' => $request->sku,
                'barcode' => $request->barcode ?: null,
                'name' => $request->name,
                'purchase_price' => $request->purchase_price,
                'sale_price' => $request->sale_price,
                'reorder_level' => $request->reorder_level ?: 0.000,
                'status' => $request->status ?? 'active',
                'updated_at' => now(),
            ]);

            if ($request->has('opening_stock')) {
                $unitQty = (float)($request->unit_qty ?: 1.000);
                $openingStockInput = (float)($request->opening_stock ?: 0.000);
                $baseOpeningStock = $openingStockInput * $unitQty;
                $branchId = active_branch_id();
                
                if ($branchId) {
                    $pb = DB::table('product_branch')->where('tenant_id', $tenantId)->where('branch_id', $branchId)->where('product_id', $id)->first();
                    if ($pb) {
                        DB::table('product_branch')->where('id', $pb->id)->update(['current_stock' => $baseOpeningStock, 'updated_at' => now()]);
                    } else {
                        DB::table('product_branch')->insert([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branchId,
                            'product_id' => $id,
                            'current_stock' => $baseOpeningStock,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                    }

                    $st = DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('branch_id', $branchId)->where('product_id', $id)->where('reference_type', 'opening_stock')->first();
                    if ($st) {
                        if ($baseOpeningStock > 0) {
                            DB::table('stock_transactions')->where('id', $st->id)->update([
                                'quantity_in' => $baseOpeningStock,
                                'unit_cost' => $request->purchase_price,
                                'balance_after' => $baseOpeningStock,
                            ]);
                        } else {
                            DB::table('stock_transactions')->where('id', $st->id)->delete();
                        }
                    } elseif ($baseOpeningStock > 0) {
                        DB::table('stock_transactions')->insert([
                            'tenant_id' => $tenantId,
                            'branch_id' => $branchId,
                            'product_id' => $id,
                            'transaction_date' => date('Y-m-d'),
                            'reference_type' => 'opening_stock',
                            'reference_id' => $id,
                            'quantity_in' => $baseOpeningStock,
                            'quantity_out' => 0.000,
                            'unit_cost' => $request->purchase_price,
                            'balance_after' => $baseOpeningStock,
                            'notes' => 'Opening Stock Setup',
                            'created_by' => auth()->id() ?: 1,
                            'created_at' => now(),
                        ]);
                    }
                }
            }
        });

        AuditService::log('update', 'products', $id, null, ['sku' => $request->sku, 'name' => $request->name]);

        return redirect()->route('tenant.products.index')->with('success', 'Product details updated successfully.');
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                DB::table('product_branch')->where('product_id', $id)->where('tenant_id', $tenantId)->delete();
                DB::table('stock_transactions')->where('product_id', $id)->where('tenant_id', $tenantId)->delete();
                DB::table('products')->where('id', $id)->where('tenant_id', $tenantId)->delete();
            });

            return redirect()->route('tenant.products.index')->with('success', 'Product deleted from catalog.');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Cannot delete product: ' . $e->getMessage());
        }
    }
}
