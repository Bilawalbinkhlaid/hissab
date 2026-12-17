<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PurchasePostingService;
use App\Services\AuditService;

class PurchaseReturnController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        $query = DB::table('purchase_returns as pr')
            ->join('vendors as v', 'pr.vendor_id', '=', 'v.id')
            ->join('branches as b', 'pr.branch_id', '=', 'b.id')
            ->where('pr.tenant_id', $tenantId)
            ->select('pr.*', 'v.name as vendor_name', 'b.name as branch_name');

        if ($branchId) {
            $query->where('pr.branch_id', $branchId);
        }

        if ($request->filled('vendor_id')) {
            $query->where('pr.vendor_id', $request->vendor_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('pr.return_no', 'like', "%{$search}%")
                  ->orWhere('v.name', 'like', "%{$search}%");
            });
        }

        $returns = $query->orderBy('pr.id', 'desc')->get();

        return view('tenant.purchase_returns.index', compact('returns', 'vendors'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'active')
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $purchases = DB::table('purchases')->where('tenant_id', $tenantId)->orderBy('id', 'desc')->get();

        return view('tenant.purchase_returns.create', compact('vendors', 'categories', 'products', 'accounts', 'purchases'));
    }

    public function store(Request $request)
    {
        $items = $request->items;
        if (is_array($items)) {
            foreach ($items as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '') {
                    $items[$k]['quantity'] = $item['total_qty'] ?? $item['return_qty'] ?? 1.000;
                }
            }
            $request->merge(['items' => $items]);
        }

        $request->validate([
            'vendor_id' => 'required|numeric',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        try {
            $returnData = [
                'vendor_id' => $request->vendor_id,
                'purchase_id' => $request->purchase_id ?: null,
                'return_date' => $request->return_date,
                'refunded_amount' => $request->refunded_amount ?: 0.00,
                'account_id' => $request->account_id ?: null,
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

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $return = DB::table('purchase_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$return) abort(404);

        $returnItems = DB::table('purchase_return_items as pri')
            ->join('products as p', 'pri.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('pri.purchase_return_id', $id)
            ->select('pri.*', 'p.category_id', 'p.name as product_name', 'p.sku', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->get();
        $purchases = DB::table('purchases')->where('tenant_id', $tenantId)->orderBy('id', 'desc')->get();

        return view('tenant.purchase_returns.edit', compact('return', 'returnItems', 'vendors', 'categories', 'products', 'accounts', 'purchases'));
    }

    public function update(Request $request, $id)
    {
        $items = $request->items;
        if (is_array($items)) {
            foreach ($items as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '') {
                    $items[$k]['quantity'] = $item['total_qty'] ?? $item['return_qty'] ?? 1.000;
                }
            }
            $request->merge(['items' => $items]);
        }

        $request->validate([
            'vendor_id' => 'required|numeric',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $return = DB::table('purchase_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) throw new \Exception("Purchase return record not found.");

                $oldItems = DB::table('purchase_return_items')->where('purchase_return_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float)$return->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase_return', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();
                DB::table('purchase_return_items')->where('purchase_return_id', $id)->delete();

                PurchaseController::recalculateVendorLedger($tenantId, $return->vendor_id);

                $returnData = [
                    'vendor_id' => $request->vendor_id,
                    'purchase_id' => $request->purchase_id ?: null,
                    'return_date' => $request->return_date,
                    'refunded_amount' => $request->refunded_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'reason' => $request->reason ?: 'Return to Supplier',
                    'old_audit_values' => $oldAuditValues,
                ];

                PurchasePostingService::postPurchaseReturn($returnData, $request->items, $id, $return->return_no);
            });

            return redirect()->route('tenant.purchase-returns.index')->with('success', 'Purchase Return updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update purchase return: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $return = DB::table('purchase_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) throw new \Exception("Purchase return record not found.");

                $items = DB::table('purchase_return_items')->where('purchase_return_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float)$return->net_amount,
                    'item_count' => count($items),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase_return', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $id)->delete();

                PurchaseController::recalculateVendorLedger($tenantId, $return->vendor_id);

                DB::table('purchase_return_items')->where('purchase_return_id', $id)->delete();
                DB::table('purchase_returns')->where('id', $id)->delete();

                AuditService::log('delete', 'purchase_returns', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.purchase-returns.index')->with('success', 'Purchase return deleted and inventory/ledger reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
