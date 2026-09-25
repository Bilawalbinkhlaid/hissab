<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\StockService;
use App\Services\AuditService;

class StockAdjustmentController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $query = DB::table('stock_transactions as st')
            ->join('products as p', 'st.product_id', '=', 'p.id')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->where('st.tenant_id', $tenantId)
            ->whereIn('st.reference_type', ['adjustment_in', 'adjustment_out', 'damage'])
            ->select('st.*', 'p.name as product_name', 'p.sku', 'b.name as branch_name');

        if ($branchId) {
            $query->where('st.branch_id', $branchId);
        }

        $adjustments = $query->orderBy('st.id', 'desc')->get();

        $products = DB::table('products')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.stock_adjustments.index', compact('adjustments', 'products', 'branches'));
    }

    public function store(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = $request->branch_id ?: active_branch_id();

        $request->validate([
            'branch_id' => 'required|numeric',
            'product_id' => 'required|numeric',
            'adjustment_type' => 'required|in:adjustment_in,adjustment_out,damage',
            'quantity' => 'required|numeric|min:0.001',
            'notes' => 'required|string|max:255',
        ]);

        $product = DB::table('products')->where('id', $request->product_id)->first();
        if (!$product) abort(404);

        DB::beginTransaction();
        try {
            $qtyIn = ($request->adjustment_type === 'adjustment_in') ? (float)$request->quantity : 0.000;
            $qtyOut = ($request->adjustment_type !== 'adjustment_in') ? (float)$request->quantity : 0.000;

            if ($qtyOut > 0) {
                $available = StockService::checkStockAvailability($tenantId, $branchId, $request->product_id, $qtyOut);
                if (!$available) {
                    return back()->withInput()->with('error', "Insufficient stock to perform deduction/damage entry for {$product->name}.");
                }
            }

            $newBalance = StockService::adjustStock(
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

            AuditService::log('create', 'stock_adjustment', $request->product_id, null, [
                'type' => $request->adjustment_type,
                'qty' => $request->quantity,
                'notes' => $request->notes
            ]);

            DB::commit();
            return back()->with('success', 'Stock adjustment / damage entry recorded successfully.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Adjustment failed: ' . $e->getMessage());
        }
    }
}
