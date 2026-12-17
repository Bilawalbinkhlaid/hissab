<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SalePostingService;
use App\Services\WhatsAppService;
use App\Services\AuditService;

class SaleController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        $query = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->join('branches as b', 's.branch_id', '=', 'b.id')
            ->where('s.tenant_id', $tenantId)
            ->select('s.*', 'c.name as customer_name', 'c.customer_code', 'b.name as branch_name');

        if ($branchId) {
            $query->where('s.branch_id', $branchId);
        }

        if ($request->filled('customer_id')) {
            $query->where('s.customer_id', $request->customer_id);
        }

        if ($request->filled('status')) {
            $query->where('s.payment_status', strtolower($request->status));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('s.invoice_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%")
                  ->orWhere('c.phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('start_date') && $request->filled('end_date')) {
            $query->whereBetween('s.sale_date', [$request->start_date, $request->end_date]);
        }

        $sales = $query->orderBy('s.id', 'desc')->get();

        return view('tenant.sales.index', compact('sales', 'customers'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();

        $stockSubquery = DB::table('product_branch')
            ->select(DB::raw('COALESCE(SUM(current_stock), 0)'))
            ->whereColumn('product_id', 'p.id');

        if ($branchId) {
            $stockSubquery->where('branch_id', $branchId);
        }

        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'active')
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->selectSub($stockSubquery, 'current_stock')
            ->get();

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();

        return view('tenant.sales.create', compact('customers', 'categories', 'products', 'accounts'));
    }

    public function store(Request $request)
    {
        $items = $request->items;
        if (is_array($items)) {
            foreach ($items as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '') {
                    $items[$k]['quantity'] = $item['total_qty'] ?? $item['sale_qty'] ?? 1.000;
                }
            }
            $request->merge(['items' => $items]);
        }

        $request->validate([
            'customer_id' => 'required|numeric',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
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

            if ($request->input('action') === 'save_and_new') {
                return redirect()->route('tenant.sales.create')->with('success', 'Sales Invoice posted successfully! Form is ready for a new sale.');
            }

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

    public function edit($id)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $sale = DB::table('sales')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$sale) abort(404);

        $saleAccountId = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->where('reference_type', 'sale')
            ->where('reference_id', $id)
            ->whereNotNull('account_id')
            ->value('account_id');

        $sale->account_id = $saleAccountId;

        $saleItems = DB::table('sale_items as si')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('si.sale_id', $id)
            ->select('si.*', 'p.category_id', 'p.name as product_name', 'p.sku', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        $stockSubquery = DB::table('product_branch')
            ->select(DB::raw('COALESCE(SUM(current_stock), 0)'))
            ->whereColumn('product_id', 'p.id');

        if ($branchId) {
            $stockSubquery->where('branch_id', $branchId);
        }

        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->selectSub($stockSubquery, 'current_stock')
            ->get();

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->get();

        return view('tenant.sales.edit', compact('sale', 'saleItems', 'customers', 'categories', 'products', 'accounts'));
    }

    public function update(Request $request, $id)
    {
        $items = $request->items;
        if (is_array($items)) {
            foreach ($items as $k => $item) {
                if (!isset($item['quantity']) || $item['quantity'] === '') {
                    $items[$k]['quantity'] = $item['total_qty'] ?? $item['sale_qty'] ?? 1.000;
                }
            }
            $request->merge(['items' => $items]);
        }

        $request->validate([
            'customer_id' => 'required|numeric',
            'sale_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $sale = DB::table('sales')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$sale) throw new \Exception("Sale invoice not found.");

                $oldItems = DB::table('sale_items')->where('sale_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $sale->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                if ($sale->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'sale')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id') 
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->decrement('current_balance', $sale->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'invoice_no' => $sale->invoice_no,
                    'net_amount' => (float)$sale->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();
                DB::table('sale_items')->where('sale_id', $id)->delete();

                self::recalculateCustomerLedger($tenantId, $sale->customer_id);

                $saleData = [
                    'tenant_id' => $tenantId,
                    'branch_id' => $sale->branch_id,
                    'invoice_no' => $sale->invoice_no,
                    'customer_id' => $request->customer_id,
                    'sale_date' => $request->sale_date,
                    'discount_amount' => $request->discount_amount ?: 0.00,
                    'paid_amount' => $request->paid_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'notes' => $request->notes,
                    'old_audit_values' => $oldAuditValues,
                ];

                SalePostingService::postSale($saleData, $request->items, [], $id, $sale->invoice_no);
            });

            return redirect()->route('tenant.sales.index')->with('success', 'Sales Invoice updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update sale: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $sale = DB::table('sales')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$sale) throw new \Exception("Sale invoice not found.");

                // 1. Delete all linked sale returns first
                $returns = DB::table('sale_returns')->where('sale_id', $id)->where('tenant_id', $tenantId)->get();
                foreach ($returns as $ret) {
                    $retItems = DB::table('sale_return_items')->where('sale_return_id', $ret->id)->get();
                    foreach ($retItems as $rItem) {
                        DB::table('product_branch')
                            ->where('product_id', $rItem->product_id)
                            ->where('branch_id', $ret->branch_id)
                            ->where('tenant_id', $tenantId)
                            ->decrement('current_stock', $rItem->quantity);
                    }

                    if ($ret->refunded_amount > 0 && $ret->account_id) {
                        DB::table('accounts')->where('id', $ret->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $ret->refunded_amount);
                    }

                    DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $ret->id)->delete();
                    DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $ret->id)->delete();
                    DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $ret->id)->delete();
                    DB::table('sale_return_items')->where('sale_return_id', $ret->id)->delete();
                    DB::table('sale_returns')->where('id', $ret->id)->delete();
                }

                // 2. Reverse stock deductions for original sale items
                $items = DB::table('sale_items')->where('sale_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $sale->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_stock', $item->quantity);
                }

                // 3. Reverse account payment
                if ($sale->paid_amount > 0) {
                    $accountId = DB::table('financial_transactions')
                        ->where('tenant_id', $tenantId)
                        ->where('reference_type', 'sale')
                        ->where('reference_id', $id)
                        ->whereNotNull('account_id')
                        ->value('account_id') 
                        ?: DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');

                    if ($accountId) {
                        DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->decrement('current_balance', $sale->paid_amount);
                    }
                }

                $oldAuditValues = [
                    'invoice_no' => $sale->invoice_no,
                    'net_amount' => (float)$sale->net_amount,
                    'item_count' => count($items),
                ];

                // 4. Delete sale ledger, financial, and stock transaction entries
                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale', 'cash_receipt'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale')->where('reference_id', $id)->delete();

                DB::table('sale_items')->where('sale_id', $id)->delete();
                DB::table('sales')->where('id', $id)->delete();

                // 5. Recalculate customer running balance
                self::recalculateCustomerLedger($tenantId, $sale->customer_id);

                AuditService::log('delete', 'sales', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.sales.index')->with('success', 'Sale invoice and linked returns deleted cleanly. Inventory and ledgers reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public static function recalculateCustomerLedger($tenantId, $customerId)
    {
        $entries = DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $customerId)
            ->orderBy('id', 'asc')
            ->get();

        $running = 0.00;
        foreach ($entries as $e) {
            $running = $running + (float)$e->debit - (float)$e->credit;
            DB::table('customer_ledger')->where('id', $e->id)->update(['running_balance' => $running]);
        }
    }

    public function getSaleJson($id)
    {
        $tenantId = active_tenant_id();

        $sale = DB::table('sales')->where('tenant_id', $tenantId)->where('id', $id)->first();
        if (!$sale) {
            return response()->json(['error' => 'Invoice not found'], 404);
        }

        $items = DB::table('sale_items as si')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('si.sale_id', $id)
            ->select('si.*', 'p.category_id', 'p.name as product_name', 'p.sku', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        return response()->json([
            'sale' => $sale,
            'items' => $items
        ]);
    }
}
