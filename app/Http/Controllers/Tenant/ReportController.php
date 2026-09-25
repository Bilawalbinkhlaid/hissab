<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Sales Report
     */
    public function sales(Request $request)
    {
        $tenantId = active_tenant_id();

        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $customerId = $request->input('customer_id');
        $branchId = $request->input('branch_id');
        $paymentStatus = $request->input('payment_status');

        $query = DB::table('sales as s')
            ->leftJoin('customers as c', 's.customer_id', '=', 'c.id')
            ->leftJoin('branches as b', 's.branch_id', '=', 'b.id')
            ->select('s.*', 'c.name as customer_name', 'b.name as branch_name')
            ->where('s.tenant_id', $tenantId)
            ->whereBetween('s.sale_date', [$fromDate, $toDate]);

        if ($customerId) {
            $query->where('s.customer_id', $customerId);
        }
        if ($branchId) {
            $query->where('s.branch_id', $branchId);
        }
        if ($paymentStatus) {
            $query->where('s.payment_status', $paymentStatus);
        }

        $sales = $query->orderBy('s.sale_date', 'desc')->orderBy('s.id', 'desc')->get();

        $summary = [
            'total_invoices' => $sales->count(),
            'gross_sales' => $sales->sum('subtotal'),
            'total_discount' => $sales->sum('discount_amount'),
            'net_sales' => $sales->sum('net_amount'),
            'total_paid' => $sales->sum('paid_amount'),
            'total_due' => $sales->sum('due_amount'),
        ];

        // Export CSV if requested
        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportSalesCsv($sales);
        }

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.sales', compact('sales', 'summary', 'fromDate', 'toDate', 'customerId', 'branchId', 'paymentStatus', 'customers', 'branches'));
    }

    /**
     * Purchase Report
     */
    public function purchases(Request $request)
    {
        $tenantId = active_tenant_id();

        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $vendorId = $request->input('vendor_id');
        $branchId = $request->input('branch_id');
        $paymentStatus = $request->input('payment_status');

        $query = DB::table('purchases as p')
            ->leftJoin('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->leftJoin('branches as b', 'p.branch_id', '=', 'b.id')
            ->select('p.*', 'v.name as vendor_name', 'b.name as branch_name')
            ->where('p.tenant_id', $tenantId)
            ->whereBetween('p.purchase_date', [$fromDate, $toDate]);

        if ($vendorId) {
            $query->where('p.vendor_id', $vendorId);
        }
        if ($branchId) {
            $query->where('p.branch_id', $branchId);
        }
        if ($paymentStatus) {
            $query->where('p.payment_status', $paymentStatus);
        }

        $purchases = $query->orderBy('p.purchase_date', 'desc')->orderBy('p.id', 'desc')->get();

        $summary = [
            'total_orders' => $purchases->count(),
            'gross_purchases' => $purchases->sum('subtotal'),
            'total_discount' => $purchases->sum('discount_amount'),
            'net_purchases' => $purchases->sum('net_amount'),
            'total_paid' => $purchases->sum('paid_amount'),
            'total_due' => $purchases->sum('due_amount'),
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportPurchasesCsv($purchases);
        }

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.purchases', compact('purchases', 'summary', 'fromDate', 'toDate', 'vendorId', 'branchId', 'paymentStatus', 'vendors', 'branches'));
    }

    /**
     * Stock Valuation & Inventory Report
     */
    public function stock(Request $request)
    {
        $tenantId = active_tenant_id();
        $branchId = $request->input('branch_id', active_branch_id());
        $categoryId = $request->input('category_id');
        $brandId = $request->input('brand_id');
        $lowStockOnly = $request->boolean('low_stock_only');

        $stockSub = DB::table('product_branch')
            ->select('product_id', DB::raw('SUM(current_stock) as branch_stock'))
            ->where('tenant_id', $tenantId);

        if ($branchId) {
            $stockSub->where('branch_id', $branchId);
        }
        $stockSub->groupBy('product_id');

        $query = DB::table('products as p')
            ->leftJoinSub($stockSub, 'pb', function ($join) {
                $join->on('p.id', '=', 'pb.product_id');
            })
            ->leftJoin('categories as c', 'p.category_id', '=', 'c.id')
            ->leftJoin('brands as b', 'p.brand_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->select(
                'p.*',
                'c.name as category_name',
                'b.name as brand_name',
                'u.short_name as unit_short_name',
                DB::raw('COALESCE(pb.branch_stock, 0) as current_stock')
            )
            ->where('p.tenant_id', $tenantId);

        if ($categoryId) {
            $query->where('p.category_id', $categoryId);
        }
        if ($brandId) {
            $query->where('p.brand_id', $brandId);
        }
        if ($lowStockOnly) {
            $query->whereRaw('COALESCE(pb.branch_stock, 0) <= p.reorder_level');
        }

        $products = $query->orderBy('p.name', 'asc')->get();

        $summary = [
            'total_items' => $products->count(),
            'total_quantity' => $products->sum('current_stock'),
            'total_cost_valuation' => $products->sum(function ($p) {
                return $p->current_stock * $p->purchase_price;
            }),
            'total_retail_valuation' => $products->sum(function ($p) {
                return $p->current_stock * $p->sale_price;
            }),
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportStockCsv($products);
        }

        $categories = DB::table('categories')->where('tenant_id', $tenantId)->get();
        $brands = DB::table('brands')->where('tenant_id', $tenantId)->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.stock', compact('products', 'summary', 'branchId', 'categoryId', 'brandId', 'lowStockOnly', 'categories', 'brands', 'branches'));
    }

    /**
     * Customer Ledger Report
     */
    public function customerLedger(Request $request)
    {
        $tenantId = active_tenant_id();
        $customerId = $request->input('customer_id');
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        $selectedCustomer = null;
        $ledgerEntries = collect([]);
        $openingBalance = 0.00;

        if ($customerId) {
            $selectedCustomer = DB::table('customers')->where('id', $customerId)->where('tenant_id', $tenantId)->first();

            if ($selectedCustomer) {
                // Calculate opening balance prior to from_date
                $prevDebit = DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $customerId)
                    ->where('entry_date', '<', $fromDate)
                    ->sum('debit');

                $prevCredit = DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $customerId)
                    ->where('entry_date', '<', $fromDate)
                    ->sum('credit');

                $openingBalance = $prevDebit - $prevCredit;

                $ledgerEntries = DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $customerId)
                    ->whereBetween('entry_date', [$fromDate, $toDate])
                    ->orderBy('entry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
            }
        }

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        return view('tenant.reports.customer_ledger', compact('customers', 'selectedCustomer', 'customerId', 'fromDate', 'toDate', 'ledgerEntries', 'openingBalance'));
    }

    /**
     * Vendor Ledger Report
     */
    public function vendorLedger(Request $request)
    {
        $tenantId = active_tenant_id();
        $vendorId = $request->input('vendor_id');
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        $selectedVendor = null;
        $ledgerEntries = collect([]);
        $openingBalance = 0.00;

        if ($vendorId) {
            $selectedVendor = DB::table('vendors')->where('id', $vendorId)->where('tenant_id', $tenantId)->first();

            if ($selectedVendor) {
                // Calculate opening balance prior to from_date (Credit - Debit for payable)
                $prevCredit = DB::table('vendor_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('vendor_id', $vendorId)
                    ->where('entry_date', '<', $fromDate)
                    ->sum('credit');

                $prevDebit = DB::table('vendor_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('vendor_id', $vendorId)
                    ->where('entry_date', '<', $fromDate)
                    ->sum('debit');

                $openingBalance = $prevCredit - $prevDebit;

                $ledgerEntries = DB::table('vendor_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('vendor_id', $vendorId)
                    ->whereBetween('entry_date', [$fromDate, $toDate])
                    ->orderBy('entry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();
            }
        }

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        return view('tenant.reports.vendor_ledger', compact('vendors', 'selectedVendor', 'vendorId', 'fromDate', 'toDate', 'ledgerEntries', 'openingBalance'));
    }

    /**
     * Cash Book / Day Book Report
     */
    public function cashBook(Request $request)
    {
        $tenantId = active_tenant_id();
        $accountId = $request->input('account_id');
        $fromDate = $request->input('from_date', date('Y-m-d'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        $query = DB::table('financial_transactions as ft')
            ->leftJoin('accounts as a', 'ft.account_id', '=', 'a.id')
            ->select('ft.*', 'a.account_name')
            ->where('ft.tenant_id', $tenantId)
            ->whereNotNull('ft.account_id')
            ->whereBetween('ft.transaction_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('ft.account_id', $accountId);
        }

        $transactions = $query->orderBy('ft.transaction_date', 'asc')->orderBy('ft.id', 'asc')->get();

        // Calculate opening balance before from_date
        $opQuery = DB::table('financial_transactions')
            ->where('tenant_id', $tenantId)
            ->whereNotNull('account_id')
            ->where('transaction_date', '<', $fromDate);

        if ($accountId) {
            $opQuery->where('account_id', $accountId);
        }

        $openingDebit = $opQuery->sum('debit');
        $openingCredit = $opQuery->sum('credit');
        $openingBalance = $openingDebit - $openingCredit;

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.cash_book', compact('transactions', 'accounts', 'accountId', 'fromDate', 'toDate', 'openingBalance'));
    }

    /**
     * Profit & Loss / Income & Expense Statement
     */
    public function profitLoss(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $branchId = $request->input('branch_id');

        // 1. Total Sales Revenue
        $salesQuery = DB::table('sales')->where('tenant_id', $tenantId)->whereBetween('sale_date', [$fromDate, $toDate]);
        if ($branchId) {
            $salesQuery->where('branch_id', $branchId);
        }
        $grossSales = (float)$salesQuery->sum('net_amount');

        // 2. Sales Returns
        $returnQuery = DB::table('sale_returns')->where('tenant_id', $tenantId)->whereBetween('return_date', [$fromDate, $toDate]);
        if ($branchId) {
            $returnQuery->where('branch_id', $branchId);
        }
        $salesReturns = (float)$returnQuery->sum('net_amount');

        $netSalesRevenue = max(0, $grossSales - $salesReturns);

        // 3. Cost of Goods Sold (COGS)
        $cogsQuery = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->where('s.tenant_id', $tenantId)
            ->whereBetween('s.sale_date', [$fromDate, $toDate]);
        if ($branchId) {
            $cogsQuery->where('s.branch_id', $branchId);
        }
        $cogs = (float)$cogsQuery->selectRaw('SUM(si.quantity * si.cost_price) as total_cogs')->value('total_cogs') ?: 0.00;

        $grossProfit = $netSalesRevenue - $cogs;

        // 4. Expenses Breakdown by Head
        $expQuery = DB::table('expenses as e')
            ->join('expense_heads as eh', 'e.expense_head_id', '=', 'eh.id')
            ->select('eh.name as head_name', DB::raw('SUM(e.amount) as total_amount'))
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', 'posted')
            ->whereBetween('e.expense_date', [$fromDate, $toDate]);
        if ($branchId) {
            $expQuery->where('e.branch_id', $branchId);
        }
        $expenseBreakdown = $expQuery->groupBy('eh.name')->get();
        $totalOperatingExpenses = (float)$expenseBreakdown->sum('total_amount');

        $netProfit = $grossProfit - $totalOperatingExpenses;

        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.profit_loss', compact(
            'fromDate', 'toDate', 'branchId', 'branches',
            'grossSales', 'salesReturns', 'netSalesRevenue',
            'cogs', 'grossProfit', 'expenseBreakdown',
            'totalOperatingExpenses', 'netProfit'
        ));
    }

    private function exportSalesCsv($sales)
    {
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=sales_report_" . date('Y-m-d') . ".csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($sales) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Invoice #', 'Date', 'Customer', 'Branch', 'Subtotal', 'Discount', 'Net Amount', 'Paid Amount', 'Due Amount', 'Status']);

            foreach ($sales as $s) {
                fputcsv($file, [
                    $s->invoice_no,
                    $s->sale_date,
                    $s->customer_name,
                    $s->branch_name,
                    $s->subtotal,
                    $s->discount_amount,
                    $s->net_amount,
                    $s->paid_amount,
                    $s->due_amount,
                    ucfirst($s->payment_status),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportPurchasesCsv($purchases)
    {
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=purchases_report_" . date('Y-m-d') . ".csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($purchases) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Order #', 'Date', 'Vendor', 'Vendor Bill #', 'Branch', 'Subtotal', 'Discount', 'Net Amount', 'Paid Amount', 'Due Amount', 'Status']);

            foreach ($purchases as $p) {
                fputcsv($file, [
                    $p->purchase_no,
                    $p->purchase_date,
                    $p->vendor_name,
                    $p->vendor_invoice_no,
                    $p->branch_name,
                    $p->subtotal,
                    $p->discount_amount,
                    $p->net_amount,
                    $p->paid_amount,
                    $p->due_amount,
                    ucfirst($p->payment_status),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function exportStockCsv($products)
    {
        $headers = [
            "Content-type" => "text/csv",
            "Content-Disposition" => "attachment; filename=stock_valuation_report_" . date('Y-m-d') . ".csv",
            "Pragma" => "no-cache",
            "Cache-Control" => "must-revalidate, post-check=0, pre-check=0",
            "Expires" => "0"
        ];

        $callback = function () use ($products) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['SKU', 'Product Name', 'Category', 'Brand', 'Current Stock', 'Unit Cost', 'Cost Valuation', 'Unit Sale Price', 'Retail Valuation']);

            foreach ($products as $p) {
                fputcsv($file, [
                    $p->sku,
                    $p->name,
                    $p->category_name,
                    $p->brand_name,
                    $p->current_stock,
                    $p->purchase_price,
                    $p->current_stock * $p->purchase_price,
                    $p->sale_price,
                    $p->current_stock * $p->sale_price,
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
