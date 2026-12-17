<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\SalePostingService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController as TenantSaleController;

class SaleReturnController extends BaseApiController
{
    /**
     * List Sale Returns.
     * GET /api/v1/sale-returns
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.return') && !$this->userHasPermission($user, 'sales.view')) {
            return $this->permissionDeniedResponse('view sale returns');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->join('branches as b', 'sr.branch_id', '=', 'b.id')
            ->leftJoin('sales as s', 'sr.sale_id', '=', 's.id')
            ->where('sr.tenant_id', $tenantId)
            ->select(
                'sr.*',
                'c.name as customer_name',
                'c.phone as customer_phone',
                'b.name as branch_name',
                's.invoice_no as sale_invoice_no',
                DB::raw('(SELECT COUNT(*) FROM sale_return_items WHERE sale_return_id = sr.id) as items_count')
            );

        if ($branchId && is_numeric($branchId)) {
            $query->where('sr.branch_id', (int) $branchId);
        }

        if ($customerId = $request->query('customer_id')) {
            $query->where('sr.customer_id', (int) $customerId);
        }

        if ($saleId = $request->query('sale_id')) {
            $query->where('sr.sale_id', (int) $saleId);
        }

        $dateFrom = $request->query('date_from') ?: $request->query('start_date');
        $dateTo = $request->query('date_to') ?: $request->query('end_date');
        if ($dateFrom) {
            $query->where('sr.return_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->where('sr.return_date', '<=', $dateTo);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('sr.return_no', 'like', "%{$search}%")
                  ->orWhere('s.invoice_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%");
            });
        }

        $query->orderBy('sr.return_date', 'desc')->orderBy('sr.id', 'desc');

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
     * Create Sale Return.
     * POST /api/v1/sale-returns
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.return')) {
            return $this->permissionDeniedResponse('create sale returns');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'sale_id' => 'nullable|integer',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.return_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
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

        $customer = DB::table('customers')->where('id', $request->customer_id)->where('tenant_id', $tenantId)->first();
        if (!$customer) {
            return $this->errorResponse('Invalid customer selected.', 422);
        }

        if ($request->filled('sale_id')) {
            $sale = DB::table('sales')->where('id', $request->sale_id)->where('tenant_id', $tenantId)->first();
            if (!$sale) {
                return $this->errorResponse('Referenced sale invoice not found.', 422);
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
                'customer_id' => $request->customer_id,
                'sale_id' => $request->sale_id ?: null,
                'return_date' => $request->return_date,
                'refunded_amount' => $request->refunded_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'reason' => $request->reason ?: 'Customer Return',
            ];

            $returnId = SalePostingService::postSaleReturn($returnData, $request->items);
            $returnRecord = $this->fetchSingleReturn($tenantId, $returnId);

            return $this->successResponse($returnRecord, 'Sales Return posted successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }

    /**
     * Get Single Sale Return Details.
     * GET /api/v1/sale-returns/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.return') && !$this->userHasPermission($user, 'sales.view')) {
            return $this->permissionDeniedResponse('view sale returns');
        }

        $tenantId = $this->getTenantId($user, $request);
        $returnRecord = $this->fetchSingleReturn($tenantId, $id, true);

        if (!$returnRecord) {
            return $this->errorResponse('Sale return record not found.', 404);
        }

        return $this->successResponse($returnRecord);
    }

    /**
     * Update Sale Return.
     * PUT /api/v1/sale-returns/{id}
     */
    public function update(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.return')) {
            return $this->permissionDeniedResponse('edit sale returns');
        }

        $items = $this->normalizeItems($request->items);
        if ($items !== null) {
            $request->merge(['items' => $items]);
        }

        $validator = Validator::make($request->all(), [
            'customer_id' => 'required|integer',
            'sale_id' => 'nullable|integer',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.return_qty' => 'nullable|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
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
                $return = DB::table('sale_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) {
                    throw new \Exception('Sale return record not found.');
                }

                $oldItems = DB::table('sale_return_items')->where('sale_return_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float) $return->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale_return', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();
                DB::table('sale_return_items')->where('sale_return_id', $id)->delete();

                TenantSaleController::recalculateCustomerLedger($tenantId, $return->customer_id);

                $returnData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $request->input('branch_id') ?: $return->branch_id,
                    'customer_id' => $request->customer_id,
                    'sale_id' => $request->sale_id ?: null,
                    'return_date' => $request->return_date,
                    'refunded_amount' => $request->refunded_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'reason' => $request->reason ?: 'Customer Return',
                    'old_audit_values' => $oldAuditValues,
                ];

                SalePostingService::postSaleReturn($returnData, $request->items, (int) $id, $return->return_no);
            });

            $updated = $this->fetchSingleReturn($tenantId, $id);
            return $this->successResponse($updated, 'Sales Return updated successfully.');
        } catch (\Exception $e) {
            $status = str_contains($e->getMessage(), 'not found') ? 404 : 400;
            return $this->errorResponse($e->getMessage(), $status);
        }
    }

    /**
     * Delete Sale Return.
     * DELETE /api/v1/sale-returns/{id}
     */
    public function destroy(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'sales.return')) {
            return $this->permissionDeniedResponse('delete sale returns');
        }

        $tenantId = $this->getTenantId($user, $request);

        try {
            $returnNo = null;
            DB::transaction(function () use ($id, $tenantId, &$returnNo) {
                $return = DB::table('sale_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) {
                    throw new \Exception('Sale return record not found.');
                }
                $returnNo = $return->return_no;

                $items = DB::table('sale_return_items')->where('sale_return_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float) $return->net_amount,
                    'item_count' => count($items),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale_return', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();

                TenantSaleController::recalculateCustomerLedger($tenantId, $return->customer_id);

                DB::table('sale_return_items')->where('sale_return_id', $id)->delete();
                DB::table('sale_returns')->where('id', $id)->delete();

                AuditService::log('delete', 'sale_returns', (int) $id, $oldAuditValues, null);
            });

            return $this->successResponse(null, "Sale return '{$returnNo}' deleted and inventory/ledger reversed!");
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
        $returnRecord = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->join('branches as b', 'sr.branch_id', '=', 'b.id')
            ->leftJoin('sales as s', 'sr.sale_id', '=', 's.id')
            ->where('sr.id', $id)
            ->where('sr.tenant_id', $tenantId)
            ->select('sr.*', 'c.name as customer_name', 'c.phone as customer_phone', 'b.name as branch_name', 's.invoice_no as sale_invoice_no')
            ->first();

        if (!$returnRecord) {
            return null;
        }

        $returnRecord->items = DB::table('sale_return_items as sri')
            ->join('products as p', 'sri.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('sri.sale_return_id', $id)
            ->select('sri.*', 'p.name as product_name', 'p.sku', 'p.category_id', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        if ($withExtras) {
            $returnRecord->financial_transactions = DB::table('financial_transactions')
                ->where('tenant_id', $tenantId)
                ->where('reference_type', 'sale_return')
                ->where('reference_id', $id)
                ->get();
        }

        return $returnRecord;
    }
}
