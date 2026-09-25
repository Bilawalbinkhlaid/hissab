<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PurchasePostingService;

class PurchaseReturnController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $query = DB::table('purchase_returns as pr')
            ->join('vendors as v', 'pr.vendor_id', '=', 'v.id')
            ->join('branches as b', 'pr.branch_id', '=', 'b.id')
            ->where('pr.tenant_id', $tenantId)
            ->select('pr.*', 'v.name as vendor_name', 'b.name as branch_name');

        if ($branchId) {
            $query->where('pr.branch_id', $branchId);
        }

        $returns = $query->orderBy('pr.id', 'desc')->get();

        return view('tenant.purchase_returns.index', compact('returns'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $products = DB::table('products')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.purchase_returns.create', compact('vendors', 'products'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => 'required|numeric',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        try {
            $returnData = [
                'vendor_id' => $request->vendor_id,
                'purchase_id' => $request->purchase_id ?: null,
                'return_date' => $request->return_date,
                'reason' => $request->reason ?: 'Return to Supplier',
            ];

            $returnId = PurchasePostingService::postPurchaseReturn($returnData, $request->items);

            return redirect()->route('tenant.purchase-returns.show', $returnId)->with('success', 'Purchase Return posted successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to post purchase return: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $return = DB::table('purchase_returns as pr')
            ->join('vendors as v', 'pr.vendor_id', '=', 'v.id')
            ->join('branches as b', 'pr.branch_id', '=', 'b.id')
            ->where('pr.id', $id)
            ->where('pr.tenant_id', $tenantId)
            ->select('pr.*', 'v.name as vendor_name', 'v.phone as vendor_phone', 'b.name as branch_name')
            ->first();

        if (!$return) abort(404);

        $items = DB::table('purchase_return_items as pri')
            ->join('products as p', 'pri.product_id', '=', 'p.id')
            ->join('units as u', 'p.unit_id', '=', 'u.id')
            ->where('pri.purchase_return_id', $id)
            ->select('pri.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        return view('tenant.purchase_returns.show', compact('return', 'items'));
    }
}
