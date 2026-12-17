<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SalePostingService;
use App\Services\WhatsAppService;
use App\Services\AuditService;

class SaleReturnController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        $query = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->join('branches as b', 'sr.branch_id', '=', 'b.id')
            ->where('sr.tenant_id', $tenantId)
            ->select('sr.*', 'c.name as customer_name', 'b.name as branch_name');

        if ($branchId) {
            $query->where('sr.branch_id', $branchId);
        }

        if ($request->filled('customer_id')) {
            $query->where('sr.customer_id', $request->customer_id);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('sr.return_no', 'like', "%{$search}%")
                  ->orWhere('c.name', 'like', "%{$search}%");
            });
        }

        $returns = $query->orderBy('sr.id', 'desc')->get();

        return view('tenant.sale_returns.index', compact('returns', 'customers'));
    }

    public function create()
    {
        $tenantId = active_tenant_id();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'active')
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $sales = DB::table('sales')->where('tenant_id', $tenantId)->orderBy('id', 'desc')->get();

        return view('tenant.sale_returns.create', compact('customers', 'categories', 'products', 'accounts', 'sales'));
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
            'customer_id' => 'required|numeric',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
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

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $return = DB::table('sale_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
        if (!$return) abort(404);

        $returnItems = DB::table('sale_return_items as sri')
            ->join('products as p', 'sri.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('sri.sale_return_id', $id)
            ->select('sri.*', 'p.category_id', 'p.name as product_name', 'p.sku', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->get();
        $categories = DB::table('categories')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $products = DB::table('products as p')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('p.tenant_id', $tenantId)
            ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
            ->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->get();
        $sales = DB::table('sales')->where('tenant_id', $tenantId)->orderBy('id', 'desc')->get();

        return view('tenant.sale_returns.edit', compact('return', 'returnItems', 'customers', 'categories', 'products', 'accounts', 'sales'));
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
            'customer_id' => 'required|numeric',
            'return_date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|numeric',
            'items.*.quantity' => 'nullable|numeric|min:0.001',
            'items.*.unit_price' => 'required|numeric|min:0',
        ]);

        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId, $request) {
                $return = DB::table('sale_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) throw new \Exception("Sale return record not found.");

                $oldItems = DB::table('sale_return_items')->where('sale_return_id', $id)->get();
                foreach ($oldItems as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float)$return->net_amount,
                    'item_count' => count($oldItems),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale_return', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();
                DB::table('sale_return_items')->where('sale_return_id', $id)->delete();

                SaleController::recalculateCustomerLedger($tenantId, $return->customer_id);

                $returnData = [
                    'customer_id' => $request->customer_id,
                    'sale_id' => $request->sale_id ?: null,
                    'return_date' => $request->return_date,
                    'refunded_amount' => $request->refunded_amount ?: 0.00,
                    'account_id' => $request->account_id ?: null,
                    'reason' => $request->reason ?: 'Customer Return',
                    'old_audit_values' => $oldAuditValues,
                ];

                SalePostingService::postSaleReturn($returnData, $request->items, $id, $return->return_no);
            });

            return redirect()->route('tenant.sale-returns.index')->with('success', 'Sales Return updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update sale return: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        try {
            DB::transaction(function () use ($id, $tenantId) {
                $return = DB::table('sale_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                if (!$return) throw new \Exception("Sale return record not found.");

                $items = DB::table('sale_return_items')->where('sale_return_id', $id)->get();
                foreach ($items as $item) {
                    DB::table('product_branch')
                        ->where('product_id', $item->product_id)
                        ->where('branch_id', $return->branch_id)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_stock', $item->quantity);
                }

                if ($return->refunded_amount > 0 && $return->account_id) {
                    DB::table('accounts')->where('id', $return->account_id)->where('tenant_id', $tenantId)->increment('current_balance', $return->refunded_amount);
                }

                $oldAuditValues = [
                    'return_no' => $return->return_no,
                    'net_amount' => (float)$return->net_amount,
                    'item_count' => count($items),
                ];

                DB::table('stock_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();
                DB::table('customer_ledger')->where('tenant_id', $tenantId)->where('reference_id', $id)->whereIn('reference_type', ['sale_return', 'cash_payment'])->delete();
                DB::table('financial_transactions')->where('tenant_id', $tenantId)->where('reference_type', 'sale_return')->where('reference_id', $id)->delete();

                SaleController::recalculateCustomerLedger($tenantId, $return->customer_id);

                DB::table('sale_return_items')->where('sale_return_id', $id)->delete();
                DB::table('sale_returns')->where('id', $id)->delete();

                AuditService::log('delete', 'sale_returns', $id, $oldAuditValues, null);
            });

            return redirect()->route('tenant.sale-returns.index')->with('success', 'Sale return deleted and inventory/ledger reversed!');
        } catch (\Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
