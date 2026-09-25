<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PurchasePostingService;

class PurchaseController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $query = DB::table('purchases as p')
            ->join('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->join('branches as b', 'p.branch_id', '=', 'b.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'v.name as vendor_name', 'v.vendor_code', 'b.name as branch_name');

        if ($branchId) {
            $query->where('p.branch_id', $branchId);
        }

        $purchases = $query->orderBy('p.id', 'desc')->get();

        return view('tenant.purchases.index', compact('purchases'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $products = DB::table('products')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.purchases.create', compact('vendors', 'products', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vendor_id' => 'required|numeric',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'required|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $purchaseData = [
                'vendor_id' => $request->vendor_id,
                'vendor_invoice_no' => $request->vendor_invoice_no,
                'purchase_date' => $request->purchase_date,
                'discount_amount' => $request->discount_amount ?: 0.00,
                'paid_amount' => $request->paid_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
                'notes' => $request->notes,
            ];

            $purchaseId = PurchasePostingService::postPurchase($purchaseData, $request->items);

            return redirect()->route('tenant.purchases.show', $purchaseId)->with('success', 'Purchase Order posted successfully.');

        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to post purchase: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $tenantId = active_tenant_id();

        $purchase = DB::table('purchases as p')
            ->join('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->join('branches as b', 'p.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'p.created_by', '=', 'u.id')
            ->where('p.id', $id)
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'v.name as vendor_name', 'v.phone as vendor_phone', 'v.address as vendor_address', 'v.vendor_code', 'b.name as branch_name', 'b.address as branch_address', 'b.phone as branch_phone', 'u.name as buyer_name')
            ->first();

        if (!$purchase) abort(404);

        $items = DB::table('purchase_items as pi')
            ->join('products as pr', 'pi.product_id', '=', 'pr.id')
            ->join('units as u', 'pr.unit_id', '=', 'u.id')
            ->where('pi.purchase_id', $id)
            ->select('pi.*', 'pr.name as product_name', 'pr.sku', 'u.short_name as unit_short_name')
            ->get();

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();

        return view('tenant.purchases.show', compact('purchase', 'items', 'tenant'));
    }
}
