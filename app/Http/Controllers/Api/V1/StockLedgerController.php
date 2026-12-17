<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockLedgerController extends BaseApiController
{
    /**
     * Stock Ledger & Valuation Summary.
     * GET /api/v1/stock-ledger
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.ledger_view') && !$this->userHasPermission($user, 'inventory.manage')) {
            return $this->permissionDeniedResponse('view stock ledger');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('stock_transactions as st')
            ->join('products as p', 'st.product_id', '=', 'p.id')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'p.name as product_name', 'p.sku', 'b.name as branch_name', 'u.short_name as unit_short_name');

        if ($branchId && is_numeric($branchId)) {
            $query->where('st.branch_id', (int) $branchId);
        }

        if ($productId = $request->query('product_id')) {
            $query->where('st.product_id', (int) $productId);
        }

        if ($refType = $request->query('reference_type')) {
            $query->where('st.reference_type', $refType);
        }

        if ($dateFrom = $request->query('date_from')) {
            $query->whereDate('st.created_at', '>=', $dateFrom);
        }

        if ($dateTo = $request->query('date_to')) {
            $query->whereDate('st.created_at', '<=', $dateTo);
        }

        $query->orderBy('st.id', 'desc');

        // Stock Valuation Summary
        $valuationQuery = DB::table('product_branch as pb')
            ->join('products as p', 'pb.product_id', '=', 'p.id')
            ->where('pb.tenant_id', $tenantId);

        if ($branchId && is_numeric($branchId)) {
            $valuationQuery->where('pb.branch_id', (int) $branchId);
        }

        $valuation = $valuationQuery->select(
            DB::raw('COALESCE(SUM(pb.current_stock), 0) as total_qty'),
            DB::raw('COALESCE(SUM(pb.current_stock * p.purchase_price), 0) as total_valuation')
        )->first();

        $isAll = filter_var($request->query('all', false), FILTER_VALIDATE_BOOLEAN);
        if ($isAll) {
            return $this->successResponse([
                'stock_valuation' => $valuation,
                'transactions' => $query->get(),
            ]);
        }

        $perPage = min(max((int) $request->query('per_page', 25), 1), 100);
        $paginated = $query->paginate($perPage);

        return $this->successResponse([
            'stock_valuation' => $valuation,
            'transactions' => $paginated->items(),
        ], null, 200, [
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    /**
     * Product-wise & Branch-wise Stock Valuation Breakdown.
     * GET /api/v1/stock-ledger/valuation
     */
    public function valuation(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.ledger_view') && !$this->userHasPermission($user, 'inventory.manage')) {
            return $this->permissionDeniedResponse('view stock valuation');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('product_branch as pb')
            ->join('products as p', 'pb.product_id', '=', 'p.id')
            ->join('branches as b', 'pb.branch_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('pb.tenant_id', $tenantId)
            ->select(
                'pb.product_id',
                'p.name as product_name',
                'p.sku',
                'u.short_name as unit_short_name',
                'pb.branch_id',
                'b.name as branch_name',
                'pb.current_stock',
                'p.purchase_price',
                'p.sale_price',
                DB::raw('(pb.current_stock * p.purchase_price) as cost_valuation'),
                DB::raw('(pb.current_stock * p.sale_price) as retail_valuation')
            );

        if ($branchId && is_numeric($branchId)) {
            $query->where('pb.branch_id', (int) $branchId);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('p.name', 'like', "%{$search}%")
                  ->orWhere('p.sku', 'like', "%{$search}%");
            });
        }

        $items = $query->orderBy('p.name', 'asc')->get();

        return $this->successResponse([
            'summary' => [
                'total_items' => count($items),
                'total_qty' => (float) $items->sum('current_stock'),
                'total_cost_valuation' => (float) $items->sum('cost_valuation'),
                'total_retail_valuation' => (float) $items->sum('retail_valuation'),
            ],
            'items' => $items,
        ]);
    }
}
