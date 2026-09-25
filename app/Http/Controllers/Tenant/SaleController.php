<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SalePostingService;

class SaleController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $query = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->join('branches as b', 's.branch_id', '=', 'b.id')
            ->where('s.tenant_id', $tenantId)
            ->select('s.*', 'c.name as customer_name', 'c.customer_code', 'b.name as branch_name');

        if ($branchId) {
            $query->where('s.branch_id', $branchId);
        }

        $sales = $query->orderBy('s.id', 'desc')->get();

        return view('tenant.sales.index', compact('sales'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $stockSubquery = DB::table('product_branch')
            ->select(DB::raw('COALESCE(SUM(current_stock), 0)'))
            ->whereColumn('product_id', 'p.id');

        if ($branchId) {
            $stockSubquery->where('branch_id', $branchId);
        }

        $products = DB::table('products as p')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'active')
            ->select('p.*')
            ->selectSub($stockSubquery, 'current_stock')
            ->get();

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.sales.create', compact('customers', 'products', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_id' => 'required|numeric',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $saleData = [
                'customer_id' => $request->customer_id,
                'sale_date' => $request->sale_date,
                'discount_amount' => $request->discount_amount ?: 0.00,
                'paid_amount' => $request->paid_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'notes' => $request->notes,
            ];

            $saleId = SalePostingService::postSale($saleData, $request->items);

            return redirect()->route('tenant.sales.show', $saleId)->with('success', 'Sales Invoice posted successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to post sale: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $sale = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->join('branches as b', 's.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 's.created_by', '=', 'u.id')
            ->where('s.id', $id)
            ->where('s.tenant_id', $tenantId)
            ->select('s.*', 'c.name as customer_name', 'c.phone as customer_phone', 'c.address as customer_address', 'c.customer_code', 'b.name as branch_name', 'b.address as branch_address', 'b.phone as branch_phone', 'u.name as cashier_name')
            ->first();

        if (!$sale) abort(404);

        $items = DB::table('sale_items as si')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->join('units as u', 'p.unit_id', '=', 'u.id')
            ->where('si.sale_id', $id)
            ->select('si.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();

        return view('tenant.sales.show', compact('sale', 'items', 'tenant'));
    }
}
