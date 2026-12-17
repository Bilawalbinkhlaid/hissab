<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\StockService;
use App\Services\AuditService;

class StockAdjustmentController extends BaseApiController
{
    /**
     * List Stock Adjustments & Damage Entries.
     * GET /api/v1/stock-adjustments
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.manage') && !$this->userHasPermission($user, 'inventory.adjustment_create')) {
            return $this->permissionDeniedResponse('view stock adjustments');
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->query('branch_id');

        $query = DB::table('stock_transactions as st')
            ->join('products as p', 'st.product_id', '=', 'p.id')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->where('st.tenant_id', $tenantId)
            ->whereIn('st.reference_type', ['adjustment_in', 'adjustment_out', 'damage'])
            ->select('st.*', 'p.name as product_name', 'p.sku', 'b.name as branch_name');

        if ($branchId && is_numeric($branchId)) {
            $query->where('st.branch_id', (int) $branchId);
        }

        if ($productId = $request->query('product_id')) {
            $query->where('st.product_id', (int) $productId);
        }

        if ($adjType = $request->query('adjustment_type')) {
            $query->where('st.reference_type', $adjType);
        }

        $query->orderBy('st.id', 'desc');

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
     * Create Stock Adjustment / Damage Entry.
     * POST /api/v1/stock-adjustments
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.adjustment_create') && !$this->userHasPermission($user, 'inventory.manage')) {
            return $this->permissionDeniedResponse('create stock adjustments');
        }

        $validator = Validator::make($request->all(), [
            'branch_id' => 'nullable|integer',
            'product_id' => 'required|integer',
            'adjustment_type' => 'required|in:adjustment_in,adjustment_out,damage',
            'quantity' => 'required|numeric|min:0.001',
            'notes' => 'required|string|max:255',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);
        $branchId = $request->input('branch_id') ?: $this->getActiveBranchId($request, $user);

        $product = DB::table('products')->where('id', $request->product_id)->where('tenant_id', $tenantId)->first();
        if (!$product) {
            return $this->errorResponse('Product not found.', 404);
        }

        try {
            $newBalance = DB::transaction(function () use ($tenantId, $branchId, $product, $request) {
                $qtyIn = ($request->adjustment_type === 'adjustment_in') ? (float) $request->quantity : 0.000;
                $qtyOut = ($request->adjustment_type !== 'adjustment_in') ? (float) $request->quantity : 0.000;

                if ($qtyOut > 0) {
                    $available = StockService::checkStockAvailability($tenantId, $branchId, $request->product_id, $qtyOut);
                    if (!$available) {
                        throw new \Exception("Insufficient stock to perform deduction/damage entry for {$product->name}.");
                    }
                }

                $balance = StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $request->product_id,
                    $qtyIn,
                    $qtyOut,
                    $product->purchase_price,
                    $request->adjustment_type,
                    0,
                    $request->notes
                );

                AuditService::log('create', 'stock_adjustment', (int) $request->product_id, null, [
                    'type' => $request->adjustment_type,
                    'qty' => $request->quantity,
                    'notes' => $request->notes,
                ]);

                return $balance;
            });

            return $this->successResponse([
                'product_id' => (int) $request->product_id,
                'branch_id' => (int) $branchId,
                'adjustment_type' => $request->adjustment_type,
                'quantity' => (float) $request->quantity,
                'new_stock_balance' => (float) $newBalance,
            ], 'Stock adjustment / damage entry recorded successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse($e->getMessage(), 400);
        }
    }
}
