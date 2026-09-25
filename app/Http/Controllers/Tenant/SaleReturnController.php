<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SalePostingService;

class SaleReturnController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $query = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->join('branches as b', 'sr.branch_id', '=', 'b.id')
            ->where('sr.tenant_id', $tenantId)
            ->select('sr.*', 'c.name as customer_name', 'b.name as branch_name');

        if ($branchId) {
            $query->where('sr.branch_id', $branchId);
        }

        $returns = $query->orderBy('sr.id', 'desc')->get();

        return view('tenant.sale_returns.index', compact('returns'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $products = DB::table('products')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.sale_returns.create', compact('customers', 'products', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|numeric',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        try {
            $returnData = [
                'customer_id' => $request->customer_id,
                'sale_id' => $request->sale_id ?: null,
                'return_date' => $request->return_date,
                'refunded_amount' => $request->refunded_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'reason' => $request->reason ?: 'Customer Return',
            ];

            $returnId = SalePostingService::postSaleReturn($returnData, $request->items);

            return redirect()->route('tenant.sale-returns.show', $returnId)->with('success', 'Sales Return posted successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to post sale return: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $return = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->join('branches as b', 'sr.branch_id', '=', 'b.id')
            ->where('sr.id', $id)
            ->where('sr.tenant_id', $tenantId)
            ->select('sr.*', 'c.name as customer_name', 'c.phone as customer_phone', 'b.name as branch_name')
            ->first();

        if (!$return) abort(404);

        $items = DB::table('sale_return_items as sri')
            ->join('products as p', 'sri.product_id', '=', 'p.id')
            ->join('units as u', 'p.unit_id', '=', 'u.id')
            ->where('sri.sale_return_id', $id)
            ->select('sri.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        return view('tenant.sale_returns.show', compact('return', 'items'));
    }
}
