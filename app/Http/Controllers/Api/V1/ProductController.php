<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;

class ProductController extends BaseApiController
{
    /**
     * List all products in catalog with stock and category/brand details.
     * GET /api/v1/products
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'products.view')) {
            return $this->permissionDeniedResponse('view product catalog');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        // Branch-specific or tenant-wide current stock subquery
        $stockSubquery = DB::table('product_branch')
            ->select(DB::raw('COALESCE(SUM(current_stock), 0.000)'))
            ->whereColumn('product_id', 'p.id')
            ->where('tenant_id', $tenantId);

        if ($branchId && !$request->boolean('all_branches')) {
            $stockSubquery->where('branch_id', $branchId);
        }

        $query = DB::table('products as p')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select(
                'p.id',
                'p.sku',
                'p.barcode',
                'p.name',
                'p.category_id',
                'c.name as category_name',
                'p.brand_id',
                'b.name as brand_name',
                'p.unit_id',
                'u.name as unit_name',
                'u.short_name as unit_short_name',
                'p.unit_qty',
                'p.purchase_price',
                'p.sale_price',
                'p.wholesale_price',
                'p.min_sale_price',
                'p.tax_percent',
                'p.reorder_level',
                'p.image',
                'p.status',
                'p.created_at',
                'p.updated_at'
            )
            ->selectSub($stockSubquery, 'current_stock');

        // Filter by category
        if ($request->filled('category_id')) {
            $query->where('p.category_id', (int) $request->query('category_id'));
        }

        // Filter by brand
        if ($request->filled('brand_id')) {
            $query->where('p.brand_id', (int) $request->query('brand_id'));
        }

        // Filter by status (active / inactive)
        if ($request->filled('status')) {
            $query->where('p.status', $request->query('status'));
        }

        // Exact barcode lookup
        if ($request->filled('barcode')) {
            $query->where('p.barcode', trim($request->query('barcode')));
        }

        // Low stock filter (current_stock <= reorder_level)
        if ($request->boolean('low_stock')) {
            $query->whereRaw("COALESCE((SELECT SUM(current_stock) FROM product_branch WHERE product_id = p.id AND tenant_id = ? " . ($branchId ? "AND branch_id = ?" : "") . "), 0) <= p.reorder_level", $branchId ? [$tenantId, $branchId] : [$tenantId]);
        }

        // General search by name, SKU, or barcode
        if ($request->filled('search')) {
            $search = trim($request->query('search'));
            $query->where(function ($q) use ($search) {
                $q->where('p.name', 'like', "%{$search}%")
                  ->orWhere('p.sku', 'like', "%{$search}%")
                  ->orWhere('p.barcode', 'like', "%{$search}%");
            });
        }

        $query->orderBy('p.name', 'asc');

        if ($request->boolean('all')) {
            $products = $query->get();
            return $this->successResponse($products);
        }

        $perPage = (int) $request->query('per_page', 15);
        $perPage = max(1, min($perPage, 100));

        $total = $query->count();
        $page = (int) $request->query('page', 1);
        $products = $query->forPage($page, $perPage)->get();

        return $this->successResponse($products, null, 200, [
            'pagination' => [
                'total' => $total,
                'per_page' => $perPage,
                'current_page' => $page,
                'last_page' => (int) ceil($total / $perPage),
            ]
        ]);
    }

    /**
     * Get single product details with branch stock distribution and stock history.
     * GET /api/v1/products/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'products.view')) {
            return $this->permissionDeniedResponse('view product details');
        }

        $tenantId = $this->getTenantId($user, $request);

        $product = DB::table('products as p')
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.id', $id)
            ->where('p.tenant_id', $tenantId)
            ->select(
                'p.*',
                'c.name as category_name',
                'b.name as brand_name',
                'u.name as unit_name',
                'u.short_name as unit_short_name'
            )
            ->first();

        if (!$product) {
            return $this->errorResponse('Product not found.', 404);
        }

        // Branch-wise stock breakdown
        $branchStocks = DB::table('product_branch as pb')
            ->join('branches as b', 'pb.branch_id', '=', 'b.id')
            ->where('pb.product_id', $id)
            ->where('pb.tenant_id', $tenantId)
            ->select(
                'b.id as branch_id',
                'b.name as branch_name',
                'b.branch_code',
                'pb.current_stock',
                'pb.rack_location'
            )
            ->get();

        $product->branch_stocks = $branchStocks;
        $product->total_stock = (float) $branchStocks->sum('current_stock');

        // Recent 10 stock transactions
        $stockHistory = DB::table('stock_transactions as st')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->where('st.product_id', $id)
            ->where('st.tenant_id', $tenantId)
            ->select(
                'st.id',
                'st.transaction_date',
                'st.reference_type',
                'st.reference_id',
                'st.quantity_in',
                'st.quantity_out',
                'st.unit_cost',
                'st.balance_after',
                'st.notes',
                'b.name as branch_name'
            )
            ->orderBy('st.id', 'desc')
            ->limit(10)
            ->get();

        $product->recent_stock_transactions = $stockHistory;

        return $this->successResponse($product);
    }

    /**
     * Create a new product in catalog.
     * POST /api/v1/products
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'products.create')) {
            return $this->permissionDeniedResponse('create products');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $validator = Validator::make($request->all(), [
            'sku' => 'required|string|max:100',
            'name' => 'required|string|max:190',
            'unit_id' => 'required|integer',
            'unit_qty' => 'nullable|numeric|min:0.001',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'category_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer',
            'barcode' => 'nullable|string|max:100',
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_sale_price' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'reorder_level' => 'nullable|numeric|min:0',
            'opening_stock' => 'nullable|numeric|min:0',
            'branch_id' => 'nullable|integer',
            'status' => 'nullable|in:active,inactive',
        ], [
            'unit_qty.min' => 'Unit Quantity (Pcs/Pack) must be at least 0.001.',
            'unit_qty.numeric' => 'Unit Quantity (Pcs/Pack) must be a valid number.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $targetBranchId = $request->filled('branch_id') ? (int) $request->branch_id : $branchId;
        $sku = trim($request->sku);

        // Check SKU uniqueness per tenant
        $skuExists = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('sku', $sku)
            ->exists();

        if ($skuExists) {
            return $this->errorResponse("Product SKU '{$sku}' already exists in your catalog.", 422, [
                'sku' => ['Product SKU must be unique within your organization.']
            ]);
        }

        // Verify Unit exists for tenant
        $unitExists = DB::table('units')
            ->where('id', $request->unit_id)
            ->where('tenant_id', $tenantId)
            ->exists();

        if (!$unitExists) {
            return $this->errorResponse('Invalid measurement unit selected.', 422, [
                'unit_id' => ['Selected measurement unit does not exist.']
            ]);
        }

        // Verify Category if provided
        if ($request->filled('category_id')) {
            $catExists = DB::table('categories')
                ->where('id', $request->category_id)
                ->where('tenant_id', $tenantId)
                ->exists();
            if (!$catExists) {
                return $this->errorResponse('Selected category does not exist.', 422, [
                    'category_id' => ['Selected category does not exist.']
                ]);
            }
        }

        // Verify Brand if provided
        if ($request->filled('brand_id')) {
            $brandExists = DB::table('brands')
                ->where('id', $request->brand_id)
                ->where('tenant_id', $tenantId)
                ->exists();
            if (!$brandExists) {
                return $this->errorResponse('Selected brand does not exist.', 422, [
                    'brand_id' => ['Selected brand does not exist.']
                ]);
            }
        }

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            $productId = DB::table('products')->insertGetId([
                'tenant_id' => $tenantId,
                'category_id' => $request->category_id ?: null,
                'brand_id' => $request->brand_id ?: null,
                'unit_id' => $request->unit_id,
                'unit_qty' => (float) ($request->unit_qty ?: 1.000),
                'sku' => $sku,
                'barcode' => $request->barcode ? trim($request->barcode) : null,
                'name' => trim($request->name),
                'purchase_price' => (float) $request->purchase_price,
                'sale_price' => (float) $request->sale_price,
                'wholesale_price' => $request->filled('wholesale_price') ? (float) $request->wholesale_price : null,
                'min_sale_price' => $request->filled('min_sale_price') ? (float) $request->min_sale_price : null,
                'tax_percent' => (float) ($request->tax_percent ?: 0.00),
                'reorder_level' => (float) ($request->reorder_level ?: 0.000),
                'status' => $request->input('status', 'active'),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $unitQty = (float) ($request->unit_qty ?: 1.000);
            $openingStockInput = (float) ($request->opening_stock ?: 0.000);
            $baseOpeningStock = $openingStockInput * $unitQty;

            // Setup stock in product_branch for all branches
            $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
            foreach ($branches as $b) {
                $stock = ($b->id == $targetBranchId) ? $baseOpeningStock : 0.000;

                DB::table('product_branch')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $b->id,
                    'product_id' => $productId,
                    'current_stock' => $stock,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // Post stock transaction if opening stock > 0
            if ($baseOpeningStock > 0 && $targetBranchId) {
                DB::table('stock_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $targetBranchId,
                    'product_id' => $productId,
                    'transaction_date' => date('Y-m-d'),
                    'reference_type' => 'opening_stock',
                    'reference_id' => $productId,
                    'quantity_in' => $baseOpeningStock,
                    'quantity_out' => 0.000,
                    'unit_cost' => (float) $request->purchase_price,
                    'balance_after' => $baseOpeningStock,
                    'notes' => 'Opening Stock Setup via Mobile API',
                    'created_by' => $user->id,
                    'created_at' => $now,
                ]);
            }

            $product = DB::table('products')->where('id', $productId)->first();
            $product->current_stock = $baseOpeningStock;

            $this->logAudit($request, $user, $tenantId, $targetBranchId, 'api_create', 'products', $productId, null, [
                'sku' => $product->sku,
                'name' => $product->name,
                'purchase_price' => $product->purchase_price,
                'sale_price' => $product->sale_price,
                'opening_stock' => $baseOpeningStock,
            ]);

            DB::commit();

            return $this->successResponse($product, 'Product created and catalog stock initialized successfully.', 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to create product: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Update an existing product.
     * PUT/PATCH /api/v1/products/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'products.edit')) {
            return $this->permissionDeniedResponse('edit products');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $this->getActiveBranchId($request, $user);

        $product = DB::table('products')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$product) {
            return $this->errorResponse('Product not found.', 404);
        }

        $validator = Validator::make($request->all(), [
            'sku' => 'required|string|max:100',
            'name' => 'required|string|max:190',
            'unit_id' => 'required|integer',
            'unit_qty' => 'nullable|numeric|min:0.001',
            'purchase_price' => 'required|numeric|min:0',
            'sale_price' => 'required|numeric|min:0',
            'category_id' => 'nullable|integer',
            'brand_id' => 'nullable|integer',
            'barcode' => 'nullable|string|max:100',
            'wholesale_price' => 'nullable|numeric|min:0',
            'min_sale_price' => 'nullable|numeric|min:0',
            'tax_percent' => 'nullable|numeric|min:0|max:100',
            'reorder_level' => 'nullable|numeric|min:0',
            'opening_stock' => 'nullable|numeric|min:0',
            'status' => 'nullable|in:active,inactive',
        ], [
            'unit_qty.min' => 'Unit Quantity (Pcs/Pack) must be at least 0.001.',
            'unit_qty.numeric' => 'Unit Quantity (Pcs/Pack) must be a valid number.',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $sku = trim($request->sku);

        // Check SKU uniqueness ignoring current record
        $skuExists = DB::table('products')
            ->where('tenant_id', $tenantId)
            ->where('id', '!=', $id)
            ->where('sku', $sku)
            ->exists();

        if ($skuExists) {
            return $this->errorResponse("Product SKU '{$sku}' is already assigned to another item.", 422, [
                'sku' => ['Product SKU must be unique within your organization.']
            ]);
        }

        $oldValues = (array) $product;

        DB::beginTransaction();
        try {
            $now = Carbon::now();
            DB::table('products')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->update([
                    'category_id' => $request->category_id ?: null,
                    'brand_id' => $request->brand_id ?: null,
                    'unit_id' => $request->unit_id,
                    'unit_qty' => (float) ($request->unit_qty ?: 1.000),
                    'sku' => $sku,
                    'barcode' => $request->barcode ? trim($request->barcode) : null,
                    'name' => trim($request->name),
                    'purchase_price' => (float) $request->purchase_price,
                    'sale_price' => (float) $request->sale_price,
                    'wholesale_price' => $request->filled('wholesale_price') ? (float) $request->wholesale_price : null,
                    'min_sale_price' => $request->filled('min_sale_price') ? (float) $request->min_sale_price : null,
                    'tax_percent' => (float) ($request->tax_percent ?: 0.00),
                    'reorder_level' => (float) ($request->reorder_level ?: 0.000),
                    'status' => $request->input('status', $product->status),
                    'updated_at' => $now,
                ]);

            // Sync opening stock if provided
            if ($request->filled('opening_stock') && $branchId) {
                $unitQty = (float) ($request->unit_qty ?: $product->unit_qty ?: 1.000);
                $openingStockInput = (float) $request->opening_stock;
                $baseOpeningStock = $openingStockInput * $unitQty;

                $pb = DB::table('product_branch')
                    ->where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->where('product_id', $id)
                    ->first();

                if ($pb) {
                    DB::table('product_branch')->where('id', $pb->id)->update([
                        'current_stock' => $baseOpeningStock,
                        'updated_at' => $now,
                    ]);
                } else {
                    DB::table('product_branch')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'product_id' => $id,
                        'current_stock' => $baseOpeningStock,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }

                $st = DB::table('stock_transactions')
                    ->where('tenant_id', $tenantId)
                    ->where('branch_id', $branchId)
                    ->where('product_id', $id)
                    ->where('reference_type', 'opening_stock')
                    ->first();

                if ($st) {
                    if ($baseOpeningStock > 0) {
                        DB::table('stock_transactions')->where('id', $st->id)->update([
                            'quantity_in' => $baseOpeningStock,
                            'unit_cost' => (float) $request->purchase_price,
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
                        'unit_cost' => (float) $request->purchase_price,
                        'balance_after' => $baseOpeningStock,
                        'notes' => 'Opening Stock Setup via Mobile API',
                        'created_by' => $user->id,
                        'created_at' => $now,
                    ]);
                }
            }

            $updatedProduct = DB::table('products')->where('id', $id)->first();

            $this->logAudit($request, $user, $tenantId, $branchId, 'api_update', 'products', $id, $oldValues, [
                'sku' => $updatedProduct->sku,
                'name' => $updatedProduct->name,
                'sale_price' => $updatedProduct->sale_price,
            ]);

            DB::commit();

            return $this->successResponse($updatedProduct, 'Product details updated successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Failed to update product: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Delete a product from catalog.
     * DELETE /api/v1/products/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'products.delete')) {
            return $this->permissionDeniedResponse('delete products');
        }

        $tenantId = $this->getTenantId($user, $request);

        $product = DB::table('products')
            ->where('id', $id)
            ->where('tenant_id', $tenantId)
            ->first();

        if (!$product) {
            return $this->errorResponse('Product not found.', 404);
        }

        // Safety 1: check if product exists in sales
        $hasSales = DB::table('sale_items')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->where('sales.tenant_id', $tenantId)
            ->where('sale_items.product_id', $id)
            ->exists();

        if ($hasSales) {
            return $this->errorResponse('Cannot delete product because sales invoices are recorded with this item. Please mark status as inactive instead.', 400);
        }

        // Safety 2: check if product exists in purchases
        $hasPurchases = DB::table('purchase_items')
            ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
            ->where('purchases.tenant_id', $tenantId)
            ->where('purchase_items.product_id', $id)
            ->exists();

        if ($hasPurchases) {
            return $this->errorResponse('Cannot delete product because purchase bills are recorded with this item. Please mark status as inactive instead.', 400);
        }

        // Safety 3: check if active stock movements exist beyond opening stock
        $hasActiveStockMovements = DB::table('stock_transactions')
            ->where('tenant_id', $tenantId)
            ->where('product_id', $id)
            ->where('reference_type', '!=', 'opening_stock')
            ->exists();

        if ($hasActiveStockMovements) {
            return $this->errorResponse('Cannot delete product with historical inventory transfer or adjustment movements. Please mark status as inactive instead.', 400);
        }

        DB::beginTransaction();
        try {
            DB::table('product_branch')
                ->where('product_id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            DB::table('stock_transactions')
                ->where('product_id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            DB::table('products')
                ->where('id', $id)
                ->where('tenant_id', $tenantId)
                ->delete();

            $this->logAudit($request, $user, $tenantId, null, 'api_delete', 'products', $id, [
                'sku' => $product->sku,
                'name' => $product->name,
            ], null);

            DB::commit();

            return $this->successResponse(null, "Product '{$product->name}' deleted successfully.");

        } catch (\Exception $e) {
            DB::rollBack();
            return $this->errorResponse('Cannot delete product: ' . $e->getMessage(), 500);
        }
    }
}
