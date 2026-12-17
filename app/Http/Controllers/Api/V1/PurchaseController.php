<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\PurchasePostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\PurchaseController as TenantPurchaseController;

class PurchaseController extends BaseApiController
{
    /**
     * List Purchase Invoices / Orders.
     * GET /api/v1/purchases
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.view')) {
            return $this->permissionDeniedResponse('view purchase invoices');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('purchases as p')
            ->join('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->join('branches as b', 'p.branch_id', '=', 'b.id')
            ->where('p.tenant_id', $tenantId)
            ->select(
                'p.*',
                'v.name as vendor_name',
                'v.vendor_code',
                'v.phone as vendor_phone',
                'b.name as branch_name',
                DB::raw('(SELECT COUNT(*) FROM purchase_items WHERE purchase_id = p.id) as items_count')
            );

        if ($branchId && is_numeric($branchId)) {
            $query->where('p.branch_id', (int) $branchId);
        }

        if ($vendorId = $request->query('vendor_id')) {
            $query->where('p.vendor_id', (int) $vendorId);
        }

        if ($status = $request->query('status')) {
            $query->where('p.payment_status', strtolower($status));
        }

        $dateFrom = $request->query('date_from') ?: $request->query('start_date');
        $dateTo = $request->query('date_to') ?: $request->query('end_date');
        if ($dateFrom) {
            $query->where('p.purchase_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('p.purchase_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('p.purchase_no', 'like', "%{$search}%")
                  ->orWhere('p.vendor_invoice_no', 'like', "%{$search}%")
                  ->orWhere('v.name', 'like', "%{$search}%")
                  ->orWhere('v.phone', 'like', "%{$search}%");
            });
        }

        $query->orderBy('p.purchase_date', 'desc')->orderBy('p.id', 'desc');

        $withItems = filter_var($request->query('with_items', false), FILTER_VALIDATE_BOOLEAN);
        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);

        if ($isAll) {
            $purchases = $query->get();
            if ($withItems) {
                $this->attachItems($purchases);
            }
            return $this->successResponse($purchases);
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
     * Create Purchase Invoice / Order.
     * POST /api/v1/purchases
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.create')) {
            return $this->permissionDeniedResponse('create purchase invoices');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer',
            'vendor_invoice_no' => 'nullable|string|max:100',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.purchase_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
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

        $vendor = DB::table('vendors')->where('id', $request->vendor_id)->where('tenant_id', $tenantId)->first();
        if (!$vendor) {
            return $this->errorResponse('Invalid vendor selected.', 422);
        }

        if ($request->filled('account_id')) {
            $account = DB::table('accounts')->where('id', $request->account_id)->where('tenant_id', $tenantId)->first();
            if (!$account) {
                return $this->errorResponse('Invalid payment account selected.', 422);
            }
        }

        $productIds = collect($request->items)->pluck('product_id')->unique()->values();
        $validProductsCount = DB::table('products')->where('tenant_id', $tenantId)->whereIn('id', $productIds)->count();
        if ($validProductsCount !== $productIds->count()) {
            return $this->errorResponse('One or more selected products are invalid.', 422);
        }

        try {
            $purchaseData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_id' => $request->vendor_id,
                'vendor_invoice_no' => $request->vendor_invoice_no,
                'purchase_date' => $request->purchase_date,
                'discount_amount' => $request->discount_amount ?: 0.00,
                'paid_amount' => $request->paid_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'notes' => $request->notes,
            ];

            $purchaseId = PurchasePostingService::postPurchase($purchaseData, $request->items);
            $purchase = $this->fetchSinglePurchase($tenantId, $purchaseId);

            return $this->successResponse($purchase, 'Purchase Order posted successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Purchase Invoice Details.
     * GET /api/v1/purchases/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.view')) {
            return $this->permissionDeniedResponse('view purchase invoices');
        }

        $tenantId = $this->getTenantId($user, $request);
        $purchase = $this->fetchSinglePurchase($tenantId, $id, true);

        if (!$purchase) {
            return $this->errorResponse('Purchase invoice not found.', 404);
        }

        return $this->successResponse($purchase);
    }

    /**
     * Update Purchase Invoice.
     * PUT /api/v1/purchases/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.edit')) {
            return $this->permissionDeniedResponse('edit purchase invoices');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer',
            'vendor_invoice_no' => 'nullable|string|max:100',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.purchase_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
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

        $vendor = DB::table('vendors')->where('id', $request->vendor_id)->where('tenant_id', $tenantId)->first();
        if (!$vendor) {
            return $this->errorResponse('Invalid vendor selected.', 422);
        }

        if ($request->filled('account_id')) {
            $account = DB::table('accounts')->where('id', $request->account_id)->where('tenant_id', $tenantId)->first();
            if (!$account) {
                return $this->errorResponse('Invalid payment account selected.', 422);
            }
        }

        $productIds = collect($request->items)->pluck('product_id')->unique()->values();
        $validProductsCount = DB::table('products')->where('tenant_id', $tenantId)->whereIn('id', $productIds)->count();
        if ($validProductsCount !== $productIds->count()) {
            return $this->errorResponse('One or more selected products are invalid.', 422);
        }

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $purchase = DB::table('purchases')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$purchase) {
                    throw new \Exception('Purchase invoice not found.');
                }

                $oldItems = DB::table('purchase_items')->where('purchase_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $purchase->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($purchase->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'purchase')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id')
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->increment('current_balance', $purchase->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'purchase_no' => $purchase->purchase_no,
                    'net_amount' => (float) $purchase->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();
                DB::table('purchase_items')->where('purchase_id', $id)->delete();

                TenantPurchaseController::recalculateVendorLedger($tenantId, $purchase->vendor_id);

                $purchaseData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $request->input('branch_id') ?: $purchase->branch_id,
                    'purchase_no' => $purchase->purchase_no,
                    'vendor_id' => $request->vendor_id,
                    'vendor_invoice_no' => $request->vendor_invoice_no,
                    'purchase_date' => $request->purchase_date,
                    'discount_amount' => $request->discount_amount ?: 0.00,
                    'paid_amount' => $request->paid_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'notes' => $request->notes,
                    'old_audit_values' => $oldAuditValues,
                ];

                PurchasePostingService::postPurchase($purchaseData, $request->items, (int) $id, $purchase->purchase_no);
            });

            $updated = $this->fetchSinglePurchase($tenantId, $id);
            return $this->successResponse($updated, 'Purchase Order updated successfully.');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Purchase Invoice (and linked returns).
     * DELETE /api/v1/purchases/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.delete')) {
            return $this->permissionDeniedResponse('delete purchase invoices');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $purchaseNo = null;
            DB::transaction(function () use ($id, $tenantId, &$purchaseNo) {
                $purchase = DB::table('purchases')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$purchase) {
                    throw new \Exception('Purchase invoice not found.');
                }
                $purchaseNo = $purchase->purchase_no;

                // 1. Delete linked purchase returns first
                $returns = DB::table('purchase_returns')->where('purchase_id', $id)->where('tenant_id', $tenantId)->get();
                foreach ($returns as $ret) {
                    $retItems = DB::table('purchase_return_items')->where('purchase_return_id', $ret->id)->get();
                    foreach ($retItems as $rItem) {
                        DB::table('product_branch')
                            ->where('product_id', $rItem->product_id)
                            ->where('branch_id', $ret->branch_id)
                            ->where('tenant_id', $tenantId)
                            ->increment('current_stock', $rItem->quantity);
                    }

                    if ($ret->refunded_amount > 0 && $ret->account_id) {
                        DB::table('accounts')->where('id', $ret->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $ret->refunded_amount);
                    }

                    DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $ret->id)->delete();
                    DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $ret->id)->delete();
                    DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $ret->id)->delete();
                    DB::table('purchase_return_items')->where('purchase_return_id', $ret->id)->delete();
                    DB::table('purchase_returns')->where('id', $ret->id)->delete();
                }

                // 2. Reverse stock additions
                $items = DB::table('purchase_items')->where('purchase_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $purchase->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                // 3. Reverse account payment
                if ($purchase->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'purchase')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id')
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->increment('current_balance', $purchase->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'purchase_no' => $purchase->purchase_no,
                    'net_amount' => (float) $purchase->net_amount,
                    'item_count' => count($items),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();

                DB::table('purchase_items')->where('purchase_id', $id)->delete();
                DB::table('purchases')->where('id', $id)->delete();

                TenantPurchaseController::recalculateVendorLedger($tenantId, $purchase->vendor_id);
                AuditService::log('delete', 'purchases', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Purchase order '{$purchaseNo}' deleted cleanly and inventory/ledgers reversed!");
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
                $items[$k]['quantity'] = $item['total_qty'] ?? $item['purchase_qty'] ?? 1.000;
            }
        }
        return $items;
    }

    private function attachItems($purchases)
    {
        foreach ($purchases as $purchase) {
            $purchase->items = DB::table('purchase_items as pi')
                ->join('products as pr', 'pi.product_id', '=', 'pr.id')
                ->leftJoin('units as u', 'pr.unit_id', '=', 'u.id')
                ->where('pi.purchase_id', $purchase->id)
                ->select('pi.*', 'pr.name as product_name', 'pr.sku', 'pr.category_id', 'u.name as unit_name', 'u.short_name as unit_short_name')
                ->get();
        }
    }

    private function fetchSinglePurchase($tenantId, $id, $withExtras = false)
    {
        $purchase = DB::table('purchases as p')
            ->join('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->join('branches as b', 'p.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'p.created_by', '=', 'u.id')
            ->where('p.id', $id)
            ->where('p.tenant_id', $tenantId)
            ->select(
                'p.*',
                'v.name as vendor_name',
                'v.phone as vendor_phone',
                'v.address as vendor_address',
                'v.vendor_code',
                'b.name as branch_name',
                'b.address as branch_address',
                'b.phone as branch_phone',
                'u.name as buyer_name'
            )
            ->first();

        if (!$purchase) {
            return null;
        }

        $purchase->account_id = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'purchase')
            ->where('reference_id', $id)
            ->whereNotNull('account_id')
            ->value('account_id');

        $this->attachItems([$purchase]);

        if ($withExtras) {
            $purchase->returns = DB::table('purchase_returns')
                ->where('tenant_id', $tenantId)
                ->where('purchase_id', $id)
                ->select('id', 'return_no', 'return_date', 'net_amount', 'refunded_amount')
                ->get();

            $purchase->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'purchase')
                ->where('reference_id', $id)
                ->get();
        }

        return $purchase;
    }
}
