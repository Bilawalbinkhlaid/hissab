<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockLedgerController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $query = DB::table('stock_transactions as st')
            ->join('products as p', 'st.product_id', '=', 'p.id')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->join('units as u', 'p.unit_id', '=', 'u.id')
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'p.name as product_name', 'p.sku', 'b.name as branch_name', 'u.short_name as unit_short_name');

        if ($request->filled('branch_id')) {
            $query->where('st.branch_id', $request->branch_id);
        } elseif ($branchId) {
            $query->where('st.branch_id', $branchId);
        }

        if ($request->filled('product_id')) {
            $query->where('st.product_id', $request->product_id);
        }

        if ($request->filled('reference_type')) {
            $query->where('st.reference_type', $request->reference_type);
        }

        $stockLogs = $query->orderBy('st.id', 'desc')->get();

        // Calculate Stock Valuation Summary
        $stockValuationQuery = DB::table('product_branch as pb')
            ->join('products as p', 'pb.product_id', '=', 'p.id')
            ->join('branches as b', 'pb.branch_id', '=', 'b.id')
            ->where('pb.tenant_id', $tenantId);

        if ($branchId) {
            $stockValuationQuery->where('pb.branch_id', $branchId);
        }

        $stockValuation = $stockValuationQuery->select(
            DB::raw('SUM(pb.current_stock) as total_qty'),
            DB::raw('SUM(pb.current_stock * p.purchase_price) as total_valuation')
        )->first();

        $products = DB::table('products')->where('tenant_id', $tenantId)->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.stock_ledger.index', compact('stockLogs', 'stockValuation', 'products', 'branches'));
    }
}
