<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use App\Services\StockService;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class StockTransferController extends BaseApiController
{
    /**
     * List Stock Transfers.
     * GET /api/v1/stock-transfers
     */
    public function index(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.transfer') && !$this->userHasPermission($user, 'inventory.manage')) {
            return $this->permissionDeniedResponse('view stock transfers');
        }

        $tenantId = $this->getTenantId($user, $request);

        $query = DB::table('stock_transfers as st')
            ->join('branches as fb', 'st.from_branch_id', '=', 'fb.id')
            ->join('branches as tb', 'st.to_branch_id', '=', 'tb.id')
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'fb.name as from_branch_name', 'tb.name as to_branch_name');

        if ($status = $request->query('status')) {
            $query->where('st.status', $status);
        }

        if ($fromBranchId = $request->query('from_branch_id')) {
            $query->where('st.from_branch_id', (int) $fromBranchId);
        }

        if ($toBranchId = $request->query('to_branch_id')) {
            $query->where('st.to_branch_id', (int) $toBranchId);
        }

        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(function ($q) use ($search) {
                $q->where('st.transfer_number', 'like', "%{$search}%")
                  ->orWhere('fb.name', 'like', "%{$search}%")
                  ->orWhere('tb.name', 'like', "%{$search}%");
            });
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
     * Create & Dispatch Stock Transfer.
     * POST /api/v1/stock-transfers
     */
    public function store(Request $request)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.transfer_create') && !$this->userHasPermission($user, 'inventory.transfer')) {
            return $this->permissionDeniedResponse('create stock transfers');
        }

        $validator = Validator::make($request->all(), [
            'from_branch_id' => 'required|integer',
            'to_branch_id' => 'required|integer|different:from_branch_id',
            'transfer_date' => 'required|date',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|integer',
            'products.*.quantity' => 'required|numeric|min:0.001',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse('Validation error', 422, $validator->errors());
        }

        $tenantId = $this->getTenantId($user, $request);

        foreach ($request->products as $item) {
            $available = StockService::checkStockAvailability($tenantId, $request->from_branch_id, $item['product_id'], $item['quantity']);
            if (!$available) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                $pName = $product ? $product->name : "Product #{$item['product_id']}";
                return $this->errorResponse("Insufficient stock for {$pName} in source branch.", 400);
            }
        }

        try {
            $transferId = DB::transaction(function () use ($tenantId, $user, $request) {
                $transferNumber = DocumentSequenceService::generateNextNumber($tenantId, 'stock_transfer');

                $id = DB::table('stock_transfers')->insertGetId([
                    'tenant_id' => $tenantId,
                    'transfer_number' => $transferNumber,
                    'from_branch_id' => $request->from_branch_id,
                    'to_branch_id' => $request->to_branch_id,
                    'transfer_date' => $request->transfer_date,
                    'status' => 'in_transit',
                    'notes' => $request->notes,
                    'created_by' => $user ? $user->id : 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                foreach ($request->products as $item) {
                    $product = DB::table('products')->where('id', $item['product_id'])->first();

                    DB::table('stock_transfer_items')->insert([
                        'stock_transfer_id' => $id,
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_cost' => $product->purchase_price,
                    ]);

                    StockService::adjustStock(
                        $tenantId,
                        $request->from_branch_id,
                        $item['product_id'],
                        0.000,
                        $item['quantity'],
                        $product->purchase_price,
                        'stock_transfer_out',
                        $id,
                        "Stock Transfer Out {$transferNumber} to Branch #{$request->to_branch_id}"
                    );
                }

                AuditService::log('create', 'stock_transfers', $id, null, ['transfer_number' => $transferNumber]);

                return $id;
            });

            $transfer = $this->fetchSingleTransfer($tenantId, $transferId);
            return $this->successResponse($transfer, 'Stock transfer dispatched successfully.', 201);
        } catch (\Exception $e) {
            return $this->errorResponse('Transfer failed: ' . $e->getMessage(), 400);
        }
    }

    /**
     * Get Single Stock Transfer Details.
     * GET /api/v1/stock-transfers/{id}
     */
    public function show(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.transfer') && !$this->userHasPermission($user, 'inventory.manage')) {
            return $this->permissionDeniedResponse('view stock transfers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $transfer = $this->fetchSingleTransfer($tenantId, $id);

        if (!$transfer) {
            return $this->errorResponse('Stock transfer not found.', 404);
        }

        return $this->successResponse($transfer);
    }

    /**
     * Receive In-Transit Stock Transfer at Destination Branch.
     * POST /api/v1/stock-transfers/{id}/receive
     */
    public function receive(Request $request, $id)
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, 'inventory.transfer_create') && !$this->userHasPermission($user, 'inventory.transfer')) {
            return $this->permissionDeniedResponse('receive stock transfers');
        }

        $tenantId = $this->getTenantId($user, $request);
        $transfer = DB::table('stock_transfers')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$transfer) {
            return $this->errorResponse('Stock transfer not found.', 404);
        }

        if ($transfer->status !== 'in_transit') {
            return $this->errorResponse('Transfer is not in transit or has already been received.', 400);
        }

        try {
            DB::transaction(function () use ($tenantId, $transfer, $id) {
                $items = DB::table('stock_transfer_items')->where('stock_transfer_id', $id)->get();

                foreach ($items as $item) {
                    StockService::adjustStock(
                        $tenantId,
                        $transfer->to_branch_id,
                        $item->product_id,
                        $item->quantity,
                        0.000,
                        $item->unit_cost,
                        'stock_transfer_in',
                        (int) $id,
                        "Stock Transfer In {$transfer->transfer_number} from Branch #{$transfer->from_branch_id}"
                    );
                }

                DB::table('stock_transfers')->where('id', $id)->update([
                    'status' => 'received',
                    'updated_at' => now(),
                ]);

                AuditService::log('receive', 'stock_transfers', (int) $id, ['status' => 'in_transit'], ['status' => 'received']);
            });

            $updated = $this->fetchSingleTransfer($tenantId, $id);
            return $this->successResponse($updated, 'Stock transfer received successfully into destination branch.');
        } catch (\Exception $e) {
            return $this->errorResponse('Failed to receive transfer: ' . $e->getMessage(), 400);
        }
    }

    private function fetchSingleTransfer($tenantId, $id)
    {
        $transfer = DB::table('stock_transfers as st')
            ->join('branches as fb', 'st.from_branch_id', '=', 'fb.id')
            ->join('branches as tb', 'st.to_branch_id', '=', 'tb.id')
            ->where('st.id', $id)
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'fb.name as from_branch_name', 'tb.name as to_branch_name')
            ->first();

        if (!$transfer) {
            return null;
        }

        $transfer->items = DB::table('stock_transfer_items as sti')
            ->join('products as p', 'sti.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('sti.stock_transfer_id', $id)
            ->select('sti.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        return $transfer;
    }
}
