<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\PurchasePostingService;
use App\Services\AuditService;

class PurchaseController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        $query = DB::table('purchases as p')
            ->join('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->join('branches as b', 'p.branch_id', '=', 'b.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'v.name as vendor_name', 'v.vendor_code', 'b.name as branch_name');

        if ($branchId) {
            $query->where('p.branch_id', $branchId);
        }

        if ($request->filled('vendor_id')) {
            $query->where('p.vendor_id', $request->vendor_id);
        }

        if ($request->filled('status')) {
            $query->where('p.payment_status', strtolower($request->status));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('p.purchase_no', 'like', "%{$search}%")
                  ->orWhere('v.name', 'like', "%{$search}%")
                  ->orWhere('v.phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('p.purchase_date', [$request->start_date, $request->end_date]);
        }

        $purchases = $query->orderBy('p.id', 'desc')->get();

        return view('tenant.purchases.index', compact('purchases', 'vendors'));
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

        return view('tenant.purchases.create', compact('vendors', 'categories', 'products', 'accounts'));
    }

    public function store(Request $request)
    {
        $items = $request->items;
        if (is_array($items)) {
            foreach ($items as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '') {
                    $items[$k]['quantity'] = $item['total_qty'] ?? $item['purchase_qty'] ?? 1.000;
                }
            }
            $request->merge(['items' => $items]);
        }

        $request->validate([
            'vendor_id' => 'required|numeric',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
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

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.purchases.create')->with('success', 'Purchase Order posted successfully! Form is ready for a new purchase.');
            }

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

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $purchase = DB::table('purchases')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$purchase) abort(404);

        $purchaseAccountId = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'purchase')
            ->where('reference_id', $id)
            ->whereNotNull('account_id')
            ->value('account_id');

        $purchase->account_id = $purchaseAccountId;

        $purchaseItems = DB::table('purchase_items as pi')
            ->join('products as p', 'pi.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('pi.purchase_id', $id)
            ->select('pi.*', 'p.category_id', 'p.name as product_name', 'p.sku', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->get();

        return view('tenant.purchases.edit', compact('purchase', 'purchaseItems', 'vendors', 'categories', 'products', 'accounts'));
    }

    public function update(Request $request, $id)
    {
        $items = $request->items;
        if (is_array($items)) {
            foreach ($items as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '') {
                    $items[$k]['quantity'] = $item['total_qty'] ?? $item['purchase_qty'] ?? 1.000;
                }
            }
            $request->merge(['items' => $items]);
        }

        $request->validate([
            'vendor_id' => 'required|numeric',
            'purchase_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.unit_cost' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $purchase = DB::table('purchases')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$purchase) throw new \Exception("Purchase order not found.");

                $oldItems = DB::table('purchase_items')->where('purchase_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $purchase->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($purchase->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'purchase')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id') 
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->increment('current_balance', $purchase->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'purchase_no' => $purchase->purchase_no,
                    'net_amount' => (float)$purchase->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();
                DB::table('purchase_items')->where('purchase_id', $id)->delete();

                self::recalculateVendorLedger($tenantId, $purchase->vendor_id);

                $purchaseData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $purchase->branch_id,
                    'purchase_no' => $purchase->purchase_no,
                    'vendor_id' => $request->vendor_id,
                    'vendor_invoice_no' => $request->vendor_invoice_no,
                    'purchase_date' => $request->purchase_date,
                    'discount_amount' => $request->discount_amount ?: 0.00,
                    'paid_amount' => $request->paid_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'notes' => $request->notes,
                    'old_audit_values' => $oldAuditValues,
                ];

                PurchasePostingService::postPurchase($purchaseData, $request->items, $id, $purchase->purchase_no);
            });

            return redirect()->route('tenant.purchases.index')->with('success', 'Purchase Order updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update purchase: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $purchase = DB::table('purchases')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$purchase) throw new \Exception("Purchase order not found.");

                // 1. Delete all linked purchase returns first
                $returns = DB::table('purchase_returns')->where('purchase_id', $id)->where('tenant_id', $tenantId)->get();
                foreach ($returns as $ret) {
                    $retItems = DB::table('purchase_return_items')->where('purchase_return_id', $ret->id)->get();
                    foreach ($retItems as $rItem) {
                        DB::table('product_branch')
                            ->where('product_id', $rItem->product_id)
                            ->where('branch_id', $ret->branch_id)
                            ->where('tenant_id', $tenantId)
                            ->increment('current_stock', $rItem->quantity);
                    }

                    if ($ret->refunded_amount > 0 && $ret->account_id) {
                        DB::table('accounts')->where('id', $ret->account_id)->where('tenant_id', $tenantId)->decrement('current_balance', $ret->refunded_amount);
                    }

                    DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $ret->id)->delete();
                    DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $ret->id)->delete();
                    DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase_return')->where('reference_id', $ret->id)->delete();
                    DB::table('purchase_return_items')->where('purchase_return_id', $ret->id)->delete();
                    DB::table('purchase_returns')->where('id', $ret->id)->delete();
                }

                // 2. Reverse stock additions for original purchase items
                $items = DB::table('purchase_items')->where('purchase_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $purchase->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                // 3. Reverse account payment
                if ($purchase->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'purchase')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id') 
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->increment('current_balance', $purchase->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'purchase_no' => $purchase->purchase_no,
                    'net_amount' => (float)$purchase->net_amount,
                    'item_count' => count($items),
                ];

                // 4. Delete purchase ledger, financial, and stock transaction entries
                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();
                DB::table('vendor_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['purchase', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'purchase')->where('reference_id', $id)->delete();

                DB::table('purchase_items')->where('purchase_id', $id)->delete();
                DB::table('purchases')->where('id', $id)->delete();

                // 5. Recalculate vendor running balance
                self::recalculateVendorLedger($tenantId, $purchase->vendor_id);

                AuditService::log('delete', 'purchases', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.purchases.index')->with('success', 'Purchase order and linked returns deleted cleanly. Inventory and ledgers reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public static function recalculateVendorLedger($tenantId, $vendorId)
    {
        $entries = DB::table('vendor_ledger')
            ->where('tenant_id', $tenantId)
            ->where('vendor_id', $vendorId)
            ->orderBy('id', 'asc')
            ->get();

        $running = 0.00;
        foreach ($entries as $e) {
            $running = $running + (float)$e->credit - (float)$e->debit;
            DB::table('vendor_ledger')->where('id', $e->id)->update(['running_balance' => $running]);
        }
    }

    public function getPurchaseJson($id)
    {
        $tenantId = active_tenant_id();

        $purchase = DB::table('purchases')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (!$purchase) {
            return response()->json(['error' => 'Purchase order not found'], 404);
        }

        $items = DB::table('purchase_items as pi')
            ->join('products as p', 'pi.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('pi.purchase_id', $id)
            ->select('pi.*', 'p.category_id', 'p.name as product_name', 'p.sku', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        return response()->json([
            'purchase' => $purchase,
            'items' => $items
        ]);
    }
}
