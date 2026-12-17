<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\PurchasePostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\PurchaseController as TenantPurchaseController;

class PurchaseReturnController extends BaseApiController
{
    /**
     * List Purchase Returns.
     * GET /api/v1/purchase-returns
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.return') && !$this->userHasPermission($user, 'purchases.view')) {
            return $this->permissionDeniedResponse('view purchase returns');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('purchase_returns as pr')
            ->join('vendors as v', 'pr.vendor_id', '=', 'v.id')
            ->join('branches as b', 'pr.branch_id', '=', 'b.id')
            ->leftJoin('purchases as p', 'pr.purchase_id', '=', 'p.id')
            ->where('pr.tenant_id', $tenantId)
            ->select(
                'pr.*',
                'v.name as vendor_name',
                'v.phone as vendor_phone',
                'b.name as branch_name',
                'p.purchase_no as purchase_order_no',
                DB::raw('(SELECT COUNT(*) FROM purchase_return_items WHERE purchase_return_id = pr.id) as items_count')
            );

        if ($branchId && is_numeric($branchId)) {
            $query->where('pr.branch_id', (int) $branchId);
        }

        if ($vendorId = $request->query('vendor_id')) {
            $query->where('pr.vendor_id', (int) $vendorId);
        }

        if ($purchaseId = $request->query('purchase_id')) {
            $query->where('pr.purchase_id', (int) $purchaseId);
        }

        $dateFrom = $request->query('date_from') ?: $request->query('start_date');
        $dateTo = $request->query('date_to') ?: $request->query('end_date');
        if ($dateFrom) {
            $query->where('pr.return_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('pr.return_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('pr.return_no', 'like', "%{$search}%")
                  ->orWhere('p.purchase_no', 'like', "%{$search}%")
                  ->orWhere('v.name', 'like', "%{$search}%");
            });
        }

        $query->orderBy('pr.return_date', 'desc')->orderBy('pr.id', 'desc');

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            return $this->successResponse($query->get());
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $paginated = $query->paginate($perPage);

        return $this->successResponse($paginated->items(), null, 200, [
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    /**
     * Create Purchase Return.
     * POST /api/v1/purchase-returns
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.return')) {
            return $this->permissionDeniedResponse('create purchase returns');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer',
            'purchase_id' => 'nullable|integer',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.return_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'refunded_amount' => 'nullable|numeric|min:0',
            'account_id' => 'nullable|integer',
            'reason' => 'nullable|string|max:255',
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

        if ($request->filled('purchase_id')) {
            $purchase = DB::table('purchases')->where('id', $request->purchase_id)->where('tenant_id', $tenantId)->first();
            if (!$purchase) {
                return $this->errorResponse('Referenced purchase invoice not found.', 422);
            }
        }

        if ($request->filled('account_id')) {
            $account = DB::table('accounts')->where('id', $request->account_id)->where('tenant_id', $tenantId)->first();
            if (!$account) {
                return $this->errorResponse('Invalid refund account selected.', 422);
            }
        }

        $productIds = collect($request->items)->pluck('product_id')->unique()->values();
        $validProductsCount = DB::table('products')->where('tenant_id', $tenantId)->whereIn('id', $productIds)->count();
        if ($validProductsCount !== $productIds->count()) {
            return $this->errorResponse('One or more selected products are invalid.', 422);
        }

        try {
            $returnData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_id' => $request->vendor_id,
                'purchase_id' => $request->purchase_id ?: null,
                'return_date' => $request->return_date,
                'refunded_amount' => $request->refunded_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'reason' => $request->reason ?: 'Return to Supplier',
            ];

            $returnId = PurchasePostingService::postPurchaseReturn($returnData, $request->items);
            $returnRecord = $this->fetchSingleReturn($tenantId, $returnId);

            return $this->successResponse($returnRecord, 'Purchase Return posted successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Purchase Return Details.
     * GET /api/v1/purchase-returns/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.return') && !$this->userHasPermission($user, 'purchases.view')) {
            return $this->permissionDeniedResponse('view purchase returns');
        }

        $tenantId = $this->getTenantId($user, $request);
        $returnRecord = $this->fetchSingleReturn($tenantId, $id, true);

        if (!$returnRecord) {
            return $this->errorResponse('Purchase return record not found.', 404);
        }

        return $this->successResponse($returnRecord);
    }

    /**
     * Update Purchase Return.
     * PUT /api/v1/purchase-returns/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.return')) {
            return $this->permissionDeniedResponse('edit purchase returns');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'vendor_id' => 'required|integer',
            'purchase_id' => 'nullable|integer',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.return_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'refunded_amount' => 'nullable|numeric|min:0',
            'account_id' => 'nullable|integer',
            'reason' => 'nullable|string|max:255',
            'branch_id' => 'nullable|integer',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $return = DB::table('purchase_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) {
                    throw new \Exception('Purchase return record not found.');
                }

                $oldItems = DB::table('purchase_return_items')->where('purchase_return_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float) $return->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase_return', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();
                DB::table('purchase_return_items')->where('purchase_return_id', $id)->delete();

                TenantPurchaseController::recalculateVendorLedger($tenantId, $return->vendor_id);

                $returnData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $request->input('branch_id') ?: $return->branch_id,
                    'vendor_id' => $request->vendor_id,
                    'purchase_id' => $request->purchase_id ?: null,
                    'return_date' => $request->return_date,
                    'refunded_amount' => $request->refunded_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'reason' => $request->reason ?: 'Return to Supplier',
                    'old_audit_values' => $oldAuditValues,
                ];

                PurchasePostingService::postPurchaseReturn($returnData, $request->items, (int) $id, $return->return_no);
            });

            $updated = $this->fetchSingleReturn($tenantId, $id);
            return $this->successResponse($updated, 'Purchase Return updated successfully.');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Purchase Return.
     * DELETE /api/v1/purchase-returns/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'purchases.return')) {
            return $this->permissionDeniedResponse('delete purchase returns');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $returnNo = null;
            DB::transaction(function () use ($id, $tenantId, &$returnNo) {
                $return = DB::table('purchase_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) {
                    throw new \Exception('Purchase return record not found.');
                }
                $returnNo = $return->return_no;

                $items = DB::table('purchase_return_items')->where('purchase_return_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float) $return->net_amount,
                    'item_count' => count($items),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase_return', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();

                TenantPurchaseController::recalculateVendorLedger($tenantId, $return->vendor_id);

                DB::table('purchase_return_items')->where('purchase_return_id', $id)->delete();
                DB::table('purchase_returns')->where('id', $id)->delete();

                AuditService::log('delete', 'purchase_returns', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Purchase return '{$returnNo}' deleted and inventory/ledger reversed!");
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
                $items[$k]['quantity'] = $item['total_qty'] ?? $item['return_qty'] ?? 1.000;
            }
        }
        return $items;
    }

    private function fetchSingleReturn($tenantId, $id, $withExtras = false)
    {
        $returnRecord = DB::table('purchase_returns as pr')
            ->join('vendors as v', 'pr.vendor_id', '=', 'v.id')
            ->join('branches as b', 'pr.branch_id', '=', 'b.id')
            ->leftJoin('purchases as p', 'pr.purchase_id', '=', 'p.id')
            ->where('pr.id', $id)
            ->where('pr.tenant_id', $tenantId)
            ->select('pr.*', 'v.name as vendor_name', 'v.phone as vendor_phone', 'b.name as branch_name', 'p.purchase_no as purchase_order_no')
            ->first();

        if (!$returnRecord) {
            return null;
        }

        $returnRecord->items = DB::table('purchase_return_items as pri')
            ->join('products as prd', 'pri.product_id', '=', 'prd.id')
            ->leftJoin('units as u', 'prd.unit_id', '=', 'u.id')
            ->where('pri.purchase_return_id', $id)
            ->select('pri.*', 'prd.name as product_name', 'prd.sku', 'prd.category_id', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        if ($withExtras) {
            $returnRecord->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'purchase_return')
                ->where('reference_id', $id)
                ->get();
        }

        return $returnRecord;
    }
}
