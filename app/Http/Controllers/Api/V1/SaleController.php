<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\SalePostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController as TenantSaleController;

class SaleController extends BaseApiController
{
    /**
     * List Sale Invoices.
     * GET /api/v1/sales
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.view')) {
            return $this->permissionDeniedResponse('view sales invoices');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->join('branches as b', 's.branch_id', '=', 'b.id')
            ->where('s.tenant_id', $tenantId)
            ->select(
                's.*',
                'c.name as customer_name',
                'c.customer_code',
                'c.phone as customer_phone',
                'b.name as branch_name',
                DB::raw('(SELECT COUNT(*) FROM sale_items WHERE sale_id = s.id) as items_count')
            );

        if ($branchId && is_numeric($branchId)) {
            $query->where('s.branch_id', (int) $branchId);
        }

        if ($customerId = $request->query('customer_id')) {
            $query->where('s.customer_id', (int) $customerId);
        }

        if ($status = $request->query('status')) {
            $query->where('s.payment_status', strtolower($status));
        }

        $dateFrom = $request->query('date_from') ?: $request->query('start_date');
        $dateTo = $request->query('date_to') ?: $request->query('end_date');
        if ($dateFrom) {
            $query->where('s.sale_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('s.sale_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('s.invoice_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%")
                  ->orWhere('c.phone', 'like', "%{$search}%");
            });
        }

        $query->orderBy('s.sale_date', 'desc')->orderBy('s.id', 'desc');

        $withItems = filter_var($request->query('with_items', false), FILTER_VALIDATE_BOOLEAN);
        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);

        if ($isAll) {
            $sales = $query->get();
            if ($withItems) {
                $this->attachItems($sales);
            }
            return $this->successResponse($sales);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $paginated = $query->paginate($perPage);
        $itemsCollection = collect($paginated->items());

        if ($withItems) {
            $this->attachItems($itemsCollection);
        }

        return $this->successResponse($itemsCollection->values(), null, 200, [
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    /**
     * Create Sale Invoice.
     * POST /api/v1/sales
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.create')) {
            return $this->permissionDeniedResponse('create sales invoices');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.sale_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'items.*.discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.discount_amount' => 'nullable|numeric|min:0',
            'items.*.extra_discount_percent' => 'nullable|numeric|min:0|max:100',
            'items.*.extra_discount_amount' => 'nullable|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'account_id' => 'nullable|integer',
            'notes' => 'nullable|string',
            'branch_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        // Verify customer belongs to tenant
        $customer = DB::table('customers')->where('id', $request->customer_id)->where('tenant_id', $tenantId)->first();
        if (!$customer) {
            return $this->errorResponse('Invalid customer selected.', 422);
        }

        // Verify account if provided
        if ($request->filled('account_id')) {
            $account = DB::table('accounts')->where('id', $request->account_id)->where('tenant_id', $tenantId)->first();
            if (!$account) {
                return $this->errorResponse('Invalid receiving account selected.', 422);
            }
        }

        // Verify all products belong to tenant
        $productIds = collect($request->items)->pluck('product_id')->unique()->values();
        $validProductsCount = DB::table('products')->where('tenant_id', $tenantId)->whereIn('id', $productIds)->count();
        if ($validProductsCount !== $productIds->count()) {
            return $this->errorResponse('One or more selected products are invalid.', 422);
        }

        try {
            $saleData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $request->customer_id,
                'sale_date' => $request->sale_date,
                'discount_amount' => $request->discount_amount ?: 0.00,
                'paid_amount' => $request->paid_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'notes' => $request->notes,
            ];

            $saleId = SalePostingService::postSale($saleData, $request->items);
            $sale = $this->fetchSingleSale($tenantId, $saleId);

            return $this->successResponse($sale, 'Sales Invoice posted successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Sale Invoice Details.
     * GET /api/v1/sales/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.view')) {
            return $this->permissionDeniedResponse('view sales invoices');
        }

        $tenantId = $this->getTenantId($user, $request);
        $sale = $this->fetchSingleSale($tenantId, $id, true);

        if (!$sale) {
            return $this->errorResponse('Sale invoice not found.', 404);
        }

        return $this->successResponse($sale);
    }

    /**
     * Update Sale Invoice.
     * PUT /api/v1/sales/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.edit')) {
            return $this->permissionDeniedResponse('edit sales invoices');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.sale_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
            'account_id' => 'nullable|integer',
            'notes' => 'nullable|string',
            'branch_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        $customer = DB::table('customers')->where('id', $request->customer_id)->where('tenant_id', $tenantId)->first();
        if (!$customer) {
            return $this->errorResponse('Invalid customer selected.', 422);
        }

        if ($request->filled('account_id')) {
            $account = DB::table('accounts')->where('id', $request->account_id)->where('tenant_id', $tenantId)->first();
            if (!$account) {
                return $this->errorResponse('Invalid receiving account selected.', 422);
            }
        }

        $productIds = collect($request->items)->pluck('product_id')->unique()->values();
        $validProductsCount = DB::table('products')->where('tenant_id', $tenantId)->whereIn('id', $productIds)->count();
        if ($validProductsCount !== $productIds->count()) {
            return $this->errorResponse('One or more selected products are invalid.', 422);
        }

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $sale = DB::table('sales')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$sale) {
                    throw new \Exception('Sale invoice not found.');
                }

                $oldItems = DB::table('sale_items')->where('sale_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $sale->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                if ($sale->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'sale')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id')
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->decrement('current_balance', $sale->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'invoice_no' => $sale->invoice_no,
                    'net_amount' => (float) $sale->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();
                DB::table('sale_items')->where('sale_id', $id)->delete();

                TenantSaleController::recalculateCustomerLedger($tenantId, $sale->customer_id);

                $saleData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $request->input('branch_id') ?: $sale->branch_id,
                    'invoice_no' => $sale->invoice_no,
                    'customer_id' => $request->customer_id,
                    'sale_date' => $request->sale_date,
                    'discount_amount' => $request->discount_amount ?: 0.00,
                    'paid_amount' => $request->paid_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'notes' => $request->notes,
                    'old_audit_values' => $oldAuditValues,
                ];

                SalePostingService::postSale($saleData, $request->items, [], (int) $id, $sale->invoice_no);
            });

            $updated = $this->fetchSingleSale($tenantId, $id);
            return $this->successResponse($updated, 'Sales Invoice updated successfully.');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Sale Invoice (and linked returns).
     * DELETE /api/v1/sales/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.delete')) {
            return $this->permissionDeniedResponse('delete sales invoices');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $invoiceNo = null;
            DB::transaction(function () use ($id, $tenantId, &$invoiceNo) {
                $sale = DB::table('sales')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$sale) {
                    throw new \Exception('Sale invoice not found.');
                }
                $invoiceNo = $sale->invoice_no;

                // 1. Delete linked sale returns first
                $returns = DB::table('sale_returns')->where('sale_id', $id)->where('tenant_id', $tenantId)->get();
                foreach ($returns as $ret) {
                    $retItems = DB::table('sale_return_items')->where('sale_return_id', $ret->id)->get();
                    foreach ($retItems as $rItem) {
                        DB::table('product_branch')
                            ->where('product_id', $rItem->product_id)
                            ->where('branch_id', $ret->branch_id)
                            ->where('tenant_id', $tenantId)
                            ->decrement('current_stock', $rItem->quantity);
                    }

                    if ($ret->refunded_amount > 0 && $ret->account_id) {
                        DB::table('accounts')->where('id', $ret->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $ret->refunded_amount);
                    }

                    DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $ret->id)->delete();
                    DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $ret->id)->delete();
                    DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $ret->id)->delete();
                    DB::table('sale_return_items')->where('sale_return_id', $ret->id)->delete();
                    DB::table('sale_returns')->where('id', $ret->id)->delete();
                }

                // 2. Reverse stock deductions
                $items = DB::table('sale_items')->where('sale_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $sale->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                // 3. Reverse account payment
                if ($sale->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'sale')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id')
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->decrement('current_balance', $sale->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'invoice_no' => $sale->invoice_no,
                    'net_amount' => (float) $sale->net_amount,
                    'item_count' => count($items),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();

                DB::table('sale_items')->where('sale_id', $id)->delete();
                DB::table('sales')->where('id', $id)->delete();

                TenantSaleController::recalculateCustomerLedger($tenantId, $sale->customer_id);
                AuditService::log('delete', 'sales', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Sale invoice '{$invoiceNo}' deleted cleanly and inventory/ledgers reversed!");
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    private function normalizeItems($items)
    {
        if (!is_array($items)) {
            return null;
        }
        foreach ($items as $k => $item) {
            if (!isset($item['quantity']) || $item['quantity'] === '') {
                $items[$k]['quantity'] = $item['total_qty'] ?? $item['sale_qty'] ?? 1.000;
            }
        }
        return $items;
    }

    private function attachItems($sales)
    {
        foreach ($sales as $sale) {
            $sale->items = DB::table('sale_items as si')
                ->join('products as p', 'si.product_id', '=', 'p.id')
                ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
                ->where('si.sale_id', $sale->id)
                ->select('si.*', 'p.name as product_name', 'p.sku', 'p.category_id', 'u.name as unit_name', 'u.short_name as unit_short_name')
                ->get();
        }
    }

    private function fetchSingleSale($tenantId, $id, $withExtras = false)
    {
        $sale = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->join('branches as b', 's.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 's.created_by', '=', 'u.id')
            ->where('s.id', $id)
            ->where('s.tenant_id', $tenantId)
            ->select(
                's.*',
                'c.name as customer_name',
                'c.phone as customer_phone',
                'c.address as customer_address',
                'c.customer_code',
                'b.name as branch_name',
                'b.address as branch_address',
                'b.phone as branch_phone',
                'u.name as cashier_name'
            )
            ->first();

        if (!$sale) {
            return null;
        }

        $sale->account_id = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'sale')
            ->where('reference_id', $id)
            ->whereNotNull('account_id')
            ->value('account_id');

        $this->attachItems([$sale]);

        if ($withExtras) {
            $sale->returns = DB::table('sale_returns')
                ->where('tenant_id', $tenantId)
                ->where('sale_id', $id)
                ->select('id', 'return_no', 'return_date', 'net_amount', 'refunded_amount')
                ->get();

            $sale->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'sale')
                ->where('reference_id', $id)
                ->get();
        }

        return $sale;
    }
}
