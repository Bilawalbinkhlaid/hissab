<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Reports Directory & Analytics Hub
     */
    public function index()
    {
        $tenantId = active_tenant_id();

        $stats = [
            'sales_count' => DB::table('sales')->where('tenant_id', $tenantId)->count(),
            'customers_count' => DB::table('customers')->where('tenant_id', $tenantId)->count(),
            'purchases_count' => DB::table('purchases')->where('tenant_id', $tenantId)->count(),
            'vendors_count' => DB::table('vendors')->where('tenant_id', $tenantId)->count(),
            'products_count' => DB::table('products')->where('tenant_id', $tenantId)->count(),
            'cash_accounts_count' => DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->count(),
            'bank_accounts_count' => DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->count(),
        ];

        return view('tenant.reports.index', compact('stats'));
    }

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
        if ($branchId === 'all' || $branchId === '') {
            $branchId = null;
        }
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
        $totalDebit = 0.00;
        $totalCredit = 0.00;
        $closingBalance = 0.00;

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

                $openingBalance = (float)$prevDebit - (float)$prevCredit;

                $ledgerEntries = DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $customerId)
                    ->whereBetween('entry_date', [$fromDate, $toDate])
                    ->orderBy('entry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalDebit = (float)$ledgerEntries->sum('debit');
                $totalCredit = (float)$ledgerEntries->sum('credit');
                $closingBalance = $openingBalance + $totalDebit - $totalCredit;
            }
        }

        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        return view('tenant.reports.customer_ledger', compact('customers', 'selectedCustomer', 'customerId', 'fromDate', 'toDate', 'ledgerEntries', 'openingBalance', 'totalDebit', 'totalCredit', 'closingBalance'));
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
        $totalCredit = 0.00;
        $totalDebit = 0.00;
        $closingBalance = 0.00;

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

                $openingBalance = (float)$prevCredit - (float)$prevDebit;

                $ledgerEntries = DB::table('vendor_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('vendor_id', $vendorId)
                    ->whereBetween('entry_date', [$fromDate, $toDate])
                    ->orderBy('entry_date', 'asc')
                    ->orderBy('id', 'asc')
                    ->get();

                $totalCredit = (float)$ledgerEntries->sum('credit');
                $totalDebit = (float)$ledgerEntries->sum('debit');
                $closingBalance = $openingBalance + $totalCredit - $totalDebit;
            }
        }

        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();

        return view('tenant.reports.vendor_ledger', compact('vendors', 'selectedVendor', 'vendorId', 'fromDate', 'toDate', 'ledgerEntries', 'openingBalance', 'totalCredit', 'totalDebit', 'closingBalance'));
    }

    /**
     * Cash Book / Day Book Report (Cash in Hand)
     */
    public function cashBook(Request $request)
    {
        $tenantId = active_tenant_id();
        $accountId = $request->input('account_id');
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        $query = DB::table('financial_transactions as ft')
            ->join('accounts as a', 'ft.account_id', '=', 'a.id')
            ->select('ft.*', 'a.account_name')
            ->where('ft.tenant_id', $tenantId)
            ->where('a.account_type', 'cash')
            ->whereBetween('ft.transaction_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('ft.account_id', $accountId);
        }

        $transactions = $query->orderBy('ft.transaction_date', 'asc')->orderBy('ft.id', 'asc')->get();

        // Calculate opening balance before from_date for cash accounts
        $opQuery = DB::table('financial_transactions as ft')
            ->join('accounts as a', 'ft.account_id', '=', 'a.id')
            ->where('ft.tenant_id', $tenantId)
            ->where('a.account_type', 'cash')
            ->where('ft.transaction_date', '<', $fromDate);

        if ($accountId) {
            $opQuery->where('ft.account_id', $accountId);
        }

        $openingDebit = (float)$opQuery->sum('ft.debit');
        $openingCredit = (float)$opQuery->sum('ft.credit');
        $openingBalance = $openingDebit - $openingCredit;

        $totalDebit = (float)$transactions->sum('debit');
        $totalCredit = (float)$transactions->sum('credit');
        $closingBalance = $openingBalance + $totalDebit - $totalCredit;

        $selectedAccount = $accountId ? DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->where('account_type', 'cash')->first() : null;
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->get();

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportCashBookCsv($transactions, $openingBalance, $selectedAccount);
        }

        return view('tenant.reports.cash_book', compact('transactions', 'accounts', 'selectedAccount', 'accountId', 'fromDate', 'toDate', 'openingBalance', 'totalDebit', 'totalCredit', 'closingBalance'));
    }

    private function exportCashBookCsv($transactions, $openingBalance, $selectedAccount)
    {
        $filename = 'cash_book_' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($transactions, $openingBalance, $selectedAccount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'Voucher #', 'Cash Account', 'Ref Type', 'Description', 'Cash In (Debit)', 'Cash Out (Credit)', 'Cash Balance']);

            $running = (float)$openingBalance;
            fputcsv($file, [date('Y-m-d'), 'OPENING', $selectedAccount ? $selectedAccount->account_name : 'All Cash Accounts', 'OPENING', 'Opening Balance Prior to Date Range', 0, 0, number_format($running, 2, '.', '')]);

            foreach ($transactions as $t) {
                $running += ((float)$t->debit - (float)$t->credit);
                fputcsv($file, [
                    $t->transaction_date,
                    $t->voucher_no,
                    $t->account_name ?: 'Cash',
                    strtoupper(str_replace('_', ' ', $t->reference_type)),
                    $t->description,
                    number_format($t->debit, 2, '.', ''),
                    number_format($t->credit, 2, '.', ''),
                    number_format($running, 2, '.', '')
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bank Book Report (Cash at Bank)
     */
    public function bankBook(Request $request)
    {
        $tenantId = active_tenant_id();
        $accountId = $request->input('account_id');
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));

        $query = DB::table('financial_transactions as ft')
            ->join('accounts as a', 'ft.account_id', '=', 'a.id')
            ->select('ft.*', 'a.account_name', 'a.bank_name', 'a.account_number')
            ->where('ft.tenant_id', $tenantId)
            ->where('a.account_type', 'bank')
            ->whereBetween('ft.transaction_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('ft.account_id', $accountId);
        }

        $transactions = $query->orderBy('ft.transaction_date', 'asc')->orderBy('ft.id', 'asc')->get();

        // Calculate opening balance before from_date for bank accounts
        $opQuery = DB::table('financial_transactions as ft')
            ->join('accounts as a', 'ft.account_id', '=', 'a.id')
            ->where('ft.tenant_id', $tenantId)
            ->where('a.account_type', 'bank')
            ->where('ft.transaction_date', '<', $fromDate);

        if ($accountId) {
            $opQuery->where('ft.account_id', $accountId);
        }

        $openingDebit = (float)$opQuery->sum('ft.debit');
        $openingCredit = (float)$opQuery->sum('ft.credit');
        $openingBalance = $openingDebit - $openingCredit;

        $totalDebit = (float)$transactions->sum('debit');
        $totalCredit = (float)$transactions->sum('credit');
        $closingBalance = $openingBalance + $totalDebit - $totalCredit;

        $selectedAccount = $accountId ? DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->where('account_type', 'bank')->first() : null;
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->get();

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportBankBookCsv($transactions, $openingBalance, $selectedAccount);
        }

        return view('tenant.reports.bank_book', compact('transactions', 'accounts', 'selectedAccount', 'accountId', 'fromDate', 'toDate', 'openingBalance', 'totalDebit', 'totalCredit', 'closingBalance'));
    }

    private function exportBankBookCsv($transactions, $openingBalance, $selectedAccount)
    {
        $filename = 'bank_book_' . date('Y-m-d') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($transactions, $openingBalance, $selectedAccount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'Voucher #', 'Bank Name', 'Account Title', 'Account # / Cheque', 'Ref Type', 'Description', 'Deposits In (Debit)', 'Withdrawals Out (Credit)', 'Bank Balance']);

            $running = (float)$openingBalance;
            fputcsv($file, [date('Y-m-d'), 'OPENING', $selectedAccount ? $selectedAccount->bank_name : 'All Banks', $selectedAccount ? $selectedAccount->account_name : 'All Bank Accounts', $selectedAccount ? $selectedAccount->account_number : '-', 'OPENING', 'Opening Balance Prior to Date Range', 0, 0, number_format($running, 2, '.', '')]);

            foreach ($transactions as $t) {
                $running += ((float)$t->debit - (float)$t->credit);
                fputcsv($file, [
                    $t->transaction_date,
                    $t->voucher_no,
                    $t->bank_name ?: '-',
                    $t->account_name ?: 'Bank',
                    $t->account_number ?: '-',
                    strtoupper(str_replace('_', ' ', $t->reference_type)),
                    $t->description,
                    number_format($t->debit, 2, '.', ''),
                    number_format($t->credit, 2, '.', ''),
                    number_format($running, 2, '.', '')
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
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

        // Include Paid Staff Payroll Salaries in Operating Expenses breakdown
        $payrollQuery = DB::table('hr_payroll_items')
            ->where('tenant_id', $tenantId)
            ->where('payment_status', 'paid')
            ->whereBetween('paid_at', [$fromDate, $toDate]);
        if ($branchId) {
            $payrollQuery->where('branch_id', $branchId);
        }
        $payrollPaidTotal = (float)$payrollQuery->sum('net_salary');
        if ($payrollPaidTotal > 0) {
            $expenseBreakdown->push((object)[
                'head_name' => 'Staff Salaries & Payroll (HR)',
                'total_amount' => $payrollPaidTotal,
            ]);
        }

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

    /**
     * Receivables Summary Report
     */
    public function receivables(Request $request)
    {
        $tenantId = active_tenant_id();

        $customers = DB::table('customers as c')
            ->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as net_balance'))
            ->get();

        $vendorAdvances = DB::table('vendors as v')
            ->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(debit) - SUM(credit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as net_balance'))
            ->get()
            ->filter(function($v) { return $v->net_balance > 0; });

        $receivablesList = collect();

        foreach ($customers as $c) {
            if ($c->net_balance > 0) {
                $receivablesList->push((object)[
                    'type' => 'Customer',
                    'code' => $c->customer_code,
                    'name' => $c->name,
                    'phone' => $c->phone,
                    'amount' => $c->net_balance,
                    'ledger_url' => route('tenant.reports.customer-ledger', ['customer_id' => $c->id])
                ]);
            }
        }

        foreach ($vendorAdvances as $v) {
            $receivablesList->push((object)[
                'type' => 'Vendor (Advance)',
                'code' => $v->vendor_code,
                'name' => $v->name,
                'phone' => $v->phone,
                'amount' => $v->net_balance,
                'ledger_url' => route('tenant.reports.vendor-ledger', ['vendor_id' => $v->id])
            ]);
        }

        $totalReceivable = $receivablesList->sum('amount');

        return view('tenant.reports.receivables', compact('receivablesList', 'totalReceivable'));
    }

    /**
     * Payables Summary Report
     */
    public function payables(Request $request)
    {
        $tenantId = active_tenant_id();

        $vendors = DB::table('vendors as v')
            ->where('v.tenant_id', $tenantId)
            ->select('v.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM vendor_ledger WHERE vendor_id = v.id AND tenant_id = '.$tenantId.') as net_balance'))
            ->get();

        $customerAdvances = DB::table('customers as c')
            ->where('c.tenant_id', $tenantId)
            ->select('c.*', DB::raw('(SELECT COALESCE(SUM(credit) - SUM(debit), 0) FROM customer_ledger WHERE customer_id = c.id AND tenant_id = '.$tenantId.') as net_balance'))
            ->get()
            ->filter(function($c) { return $c->net_balance > 0; });

        $payablesList = collect();

        foreach ($vendors as $v) {
            if ($v->net_balance > 0) {
                $payablesList->push((object)[
                    'type' => 'Vendor',
                    'code' => $v->vendor_code,
                    'name' => $v->name,
                    'phone' => $v->phone,
                    'amount' => $v->net_balance,
                    'ledger_url' => route('tenant.reports.vendor-ledger', ['vendor_id' => $v->id])
                ]);
            }
        }

        foreach ($customerAdvances as $c) {
            $payablesList->push((object)[
                'type' => 'Customer (Advance)',
                'code' => $c->customer_code,
                'name' => $c->name,
                'phone' => $c->phone,
                'amount' => $c->net_balance,
                'ledger_url' => route('tenant.reports.customer-ledger', ['customer_id' => $c->id])
            ]);
        }

        $totalPayable = $payablesList->sum('amount');

        return view('tenant.reports.payables', compact('payablesList', 'totalPayable'));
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

    /**
     * Single Product Stock Ledger Report
     */
    public function productLedger(Request $request)
    {
        $tenantId = active_tenant_id();

        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $productId = $request->input('product_id');
        $branchId = $request->input('branch_id');
        $referenceType = $request->input('reference_type');

        $products = DB::table('products')->where('tenant_id', $tenantId)->orderBy('name', 'asc')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        $selectedProduct = null;
        if ($productId) {
            $selectedProduct = DB::table('products as p')
                ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
                ->where('p.id', $productId)
                ->where('p.tenant_id', $tenantId)
                ->select('p.*', 'u.name as unit_name', 'u.short_name as unit_short_name')
                ->first();
        }

        $query = DB::table('stock_transactions as st')
            ->join('products as p', 'st.product_id', '=', 'p.id')
            ->join('branches as b', 'st.branch_id', '=', 'b.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('st.tenant_id', $tenantId)
            ->select('st.*', 'p.name as product_name', 'p.sku', 'b.name as branch_name', 'u.short_name as unit_short_name');

        if ($productId) {
            $query->where('st.product_id', $productId);
        }

        if ($branchId) {
            $query->where('st.branch_id', $branchId);
        }

        if ($referenceType) {
            $query->where('st.reference_type', $referenceType);
        }

        $query->whereBetween('st.transaction_date', [$fromDate, $toDate]);

        $stockLogs = $query->orderBy('st.transaction_date', 'asc')->orderBy('st.id', 'asc')->get();

        // Calculate opening stock prior to $fromDate for selected product
        $openingStock = 0.000;
        if ($productId) {
            $prevQuery = DB::table('stock_transactions')
                ->where('tenant_id', $tenantId)
                ->where('product_id', $productId)
                ->where('transaction_date', '<', $fromDate);

            if ($branchId) {
                $prevQuery->where('branch_id', $branchId);
            }

            $openingStock = (float)$prevQuery->sum(DB::raw('quantity_in - quantity_out'));
        }

        // Summary calculations
        $totalIn = (float)$stockLogs->sum('quantity_in');
        $totalOut = (float)$stockLogs->sum('quantity_out');
        $closingStock = $openingStock + $totalIn - $totalOut;

        $summary = [
            'opening_stock' => $openingStock,
            'total_in' => $totalIn,
            'total_out' => $totalOut,
            'closing_stock' => $closingStock,
        ];

        // Export CSV if requested
        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportProductLedgerCsv($stockLogs, $selectedProduct, $summary);
        }

        return view('tenant.reports.product_ledger', compact(
            'products', 'branches', 'selectedProduct', 'stockLogs', 'summary',
            'fromDate', 'toDate', 'productId', 'branchId', 'referenceType'
        ));
    }

    private function exportProductLedgerCsv($stockLogs, $selectedProduct, $summary)
    {
        $fileName = 'Product_Ledger_' . ($selectedProduct ? $selectedProduct->sku : 'All') . '_' . date('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($stockLogs, $selectedProduct, $summary) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['Date', 'Branch', 'Product SKU', 'Product Name', 'Ref Type', 'Ref No / Notes', 'Qty In', 'Qty Out', 'Balance', 'Unit Cost']);

            $runningBalance = (float)$summary['opening_stock'];
            fputcsv($file, [date('Y-m-d'), 'ALL', $selectedProduct ? $selectedProduct->sku : '-', $selectedProduct ? $selectedProduct->name : '-', 'OPENING', 'Opening Balance Prior to Date Range', '0.000', '0.000', number_format($runningBalance, 3), '0.00']);

            foreach ($stockLogs as $log) {
                $runningBalance += ((float)$log->quantity_in - (float)$log->quantity_out);
                fputcsv($file, [
                    $log->transaction_date,
                    $log->branch_name,
                    $log->sku,
                    $log->product_name,
                    strtoupper($log->reference_type),
                    $log->notes ?: '-',
                    number_format($log->quantity_in, 3),
                    number_format($log->quantity_out, 3),
                    number_format($runningBalance, 3),
                    number_format($log->unit_cost, 2),
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * All Head-wise Expense Summary Report
     * Aggregates expenses by expense head between 2 dates.
     */
    public function expenseSummary(Request $request)
    {
        $tenantId = active_tenant_id();

        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');
        $includeZero = $request->boolean('include_zero', false);

        // Fetch all active expense heads for this tenant
        $heads = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        // Query aggregated expenses grouped by head
        $query = DB::table('expenses as e')
            ->leftJoin('expense_items as ei', 'e.id', '=', 'ei.expense_id')
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', '!=', 'cancelled')
            ->whereBetween('e.expense_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('e.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('e.branch_id', $branchId);
        }

        $expenseData = $query
            ->select(
                DB::raw('COALESCE(ei.expense_head_id, e.expense_head_id) as head_id'),
                DB::raw('COUNT(DISTINCT e.id) as voucher_count'),
                DB::raw('SUM(COALESCE(ei.amount, e.amount)) as total_amount')
            )
            ->groupBy(DB::raw('COALESCE(ei.expense_head_id, e.expense_head_id)'))
            ->get()
            ->keyBy('head_id');

        $totalExpenses = 0.0;
        $totalVouchers = 0;
        $summaryList = collect();

        foreach ($heads as $head) {
            $record = $expenseData->get($head->id);
            $amount = $record ? (float)$record->total_amount : 0.0;
            $count = $record ? (int)$record->voucher_count : 0;

            if ($amount > 0 || $includeZero) {
                $summaryList->push((object)[
                    'id' => $head->id,
                    'name' => $head->name,
                    'description' => $head->description,
                    'voucher_count' => $count,
                    'amount' => $amount,
                ]);
                $totalExpenses += $amount;
                $totalVouchers += $count;
            }
        }

        // Sort by amount descending (highest expense head first)
        $summaryList = $summaryList->sortByDesc('amount')->values();

        // Compute percentage share
        foreach ($summaryList as $item) {
            $item->percentage = ($totalExpenses > 0) ? round(($item->amount / $totalExpenses) * 100, 1) : 0;
        }

        // Export CSV if requested
        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportExpenseSummaryCsv($summaryList, $fromDate, $toDate, $totalExpenses);
        }

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.expense_summary', compact(
            'summaryList', 'totalExpenses', 'totalVouchers',
            'fromDate', 'toDate', 'accountId', 'branchId', 'includeZero',
            'accounts', 'branches'
        ));
    }

    private function exportExpenseSummaryCsv($summaryList, $fromDate, $toDate, $totalExpenses)
    {
        $fileName = 'Expense_Summary_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($summaryList, $fromDate, $toDate, $totalExpenses) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['EXPENSE HEAD-WISE SUMMARY REPORT']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Expenses (PKR):', number_format($totalExpenses, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['#', 'Expense Head', 'Description', 'Voucher Count', 'Total Amount (PKR)', 'Share (%)']);

            $i = 1;
            foreach ($summaryList as $row) {
                fputcsv($file, [
                    $i++,
                    $row->name,
                    $row->description ?: '-',
                    $row->voucher_count,
                    number_format($row->amount, 2),
                    $row->percentage . '%',
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', $summaryList->sum('voucher_count'), number_format($totalExpenses, 2), '100%']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Expense Head-wise Detailed Report
     * Lists detailed vouchers and line items under a selected expense head (or all heads) between 2 dates.
     */
    public function expenseHead(Request $request)
    {
        $tenantId = active_tenant_id();

        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $expenseHeadId = $request->input('expense_head_id');
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');

        $expenseHeads = DB::table('expense_heads')
            ->where('tenant_id', $tenantId)
            ->where('status', 'active')
            ->orderBy('name', 'asc')
            ->get();

        $selectedHead = null;
        if ($expenseHeadId) {
            $selectedHead = DB::table('expense_heads')
                ->where('id', $expenseHeadId)
                ->where('tenant_id', $tenantId)
                ->first();
        }

        $query = DB::table('expenses as e')
            ->leftJoin('expense_items as ei', 'e.id', '=', 'ei.expense_id')
            ->leftJoin('expense_heads as eh', DB::raw('COALESCE(ei.expense_head_id, e.expense_head_id)'), '=', 'eh.id')
            ->leftJoin('accounts as a', 'e.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'e.created_by', '=', 'u.id')
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', '!=', 'cancelled')
            ->whereBetween('e.expense_date', [$fromDate, $toDate]);

        if ($expenseHeadId) {
            $query->where(DB::raw('COALESCE(ei.expense_head_id, e.expense_head_id)'), $expenseHeadId);
        }
        if ($accountId) {
            $query->where('e.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('e.branch_id', $branchId);
        }

        $expenses = $query->select(
            'e.id as expense_id',
            'e.voucher_no',
            'e.expense_date',
            'eh.id as expense_head_id',
            'eh.name as expense_head_name',
            'a.account_name',
            'a.account_type',
            'a.bank_name',
            'b.name as branch_name',
            'u.name as creator_name',
            DB::raw('COALESCE(ei.amount, e.amount) as item_amount'),
            DB::raw('COALESCE(ei.description, e.description) as item_description')
        )->orderBy('e.expense_date', 'desc')->orderBy('e.id', 'desc')->get();

        $totalAmount = (float)$expenses->sum('item_amount');
        $cashAmount = (float)$expenses->where('account_type', 'cash')->sum('item_amount');
        $bankAmount = (float)$expenses->where('account_type', 'bank')->sum('item_amount');

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $expenses->count(),
            'cash_amount' => $cashAmount,
            'bank_amount' => $bankAmount,
        ];

        // Export CSV if requested
        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportExpenseHeadCsv($expenses, $selectedHead, $fromDate, $toDate, $totalAmount);
        }

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.expense_head', compact(
            'expenses', 'summary', 'expenseHeads', 'selectedHead',
            'fromDate', 'toDate', 'expenseHeadId', 'accountId', 'branchId',
            'accounts', 'branches'
        ));
    }

    private function exportExpenseHeadCsv($expenses, $selectedHead, $fromDate, $toDate, $totalAmount)
    {
        $headLabel = $selectedHead ? str_replace(' ', '_', $selectedHead->name) : 'All_Heads';
        $fileName = 'Expense_Headwise_' . $headLabel . '_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($expenses, $selectedHead, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['EXPENSE HEAD-WISE DETAILED REPORT']);
            fputcsv($file, ['Head:', $selectedHead ? $selectedHead->name : 'All Expense Heads']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Amount (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Voucher #', 'Expense Head', 'Paid Through', 'Branch', 'Description / Narration', 'Created By', 'Amount (PKR)']);

            foreach ($expenses as $e) {
                $paidThrough = $e->account_name ? ($e->account_name . ($e->bank_name ? ' (' . $e->bank_name . ')' : '')) : '-';
                fputcsv($file, [
                    $e->expense_date,
                    $e->voucher_no,
                    $e->expense_head_name ?: 'General',
                    $paidThrough,
                    $e->branch_name ?: '-',
                    $e->item_description ?: '-',
                    $e->creator_name ?: '-',
                    number_format($e->item_amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', count($expenses) . ' Vouchers', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Operating Expenses Report
     */
    public function expenses(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $expenseHeadId = $request->input('expense_head_id');
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');

        $query = DB::table('expenses as e')
            ->leftJoin('expense_items as ei', 'e.id', '=', 'ei.expense_id')
            ->leftJoin('expense_heads as eh', DB::raw('COALESCE(ei.expense_head_id, e.expense_head_id)'), '=', 'eh.id')
            ->leftJoin('accounts as a', 'e.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'e.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'e.created_by', '=', 'u.id')
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', '!=', 'cancelled')
            ->whereBetween('e.expense_date', [$fromDate, $toDate]);

        if ($expenseHeadId) {
            $query->where(DB::raw('COALESCE(ei.expense_head_id, e.expense_head_id)'), $expenseHeadId);
        }
        if ($accountId) {
            $query->where('e.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('e.branch_id', $branchId);
        }

        $expenses = $query->select(
            'e.id as expense_id',
            'e.voucher_no',
            'e.expense_date',
            'eh.name as expense_head_name',
            'a.account_name',
            'a.account_type',
            'a.bank_name',
            'b.name as branch_name',
            'u.name as creator_name',
            DB::raw('COALESCE(ei.amount, e.amount) as amount'),
            DB::raw('COALESCE(ei.description, e.description) as description')
        )->orderBy('e.expense_date', 'desc')->orderBy('e.id', 'desc')->get();

        $totalAmount = (float)$expenses->sum('amount');
        $totalCount = $expenses->count();
        $cashAmount = (float)$expenses->where('account_type', 'cash')->sum('amount');
        $bankAmount = (float)$expenses->where('account_type', 'bank')->sum('amount');

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $totalCount,
            'cash_amount' => $cashAmount,
            'bank_amount' => $bankAmount,
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportExpensesCsv($expenses, $fromDate, $toDate, $totalAmount);
        }

        $expenseHeads = DB::table('expense_heads')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.expenses', compact(
            'expenses', 'summary', 'expenseHeads', 'accounts', 'branches',
            'fromDate', 'toDate', 'expenseHeadId', 'accountId', 'branchId'
        ));
    }

    private function exportExpensesCsv($expenses, $fromDate, $toDate, $totalAmount)
    {
        $fileName = 'Operating_Expenses_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($expenses, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['OPERATING EXPENSES REPORT']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Expenses (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Voucher #', 'Expense Head', 'Paid Through', 'Branch', 'Description / Narration', 'Created By', 'Amount (PKR)']);

            foreach ($expenses as $e) {
                $paidThrough = $e->account_name ? ($e->account_name . ($e->bank_name ? ' (' . $e->bank_name . ')' : '')) : '-';
                fputcsv($file, [
                    $e->expense_date,
                    $e->voucher_no,
                    $e->expense_head_name ?: 'General',
                    $paidThrough,
                    $e->branch_name ?: '-',
                    $e->description ?: '-',
                    $e->creator_name ?: '-',
                    number_format($e->amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', count($expenses) . ' Vouchers', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Direct Income Report
     */
    public function incomes(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $incomeHeadId = $request->input('income_head_id');
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');

        $query = DB::table('incomes as i')
            ->leftJoin('income_heads as ih', 'i.income_head_id', '=', 'ih.id')
            ->leftJoin('accounts as a', 'i.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'i.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'i.created_by', '=', 'u.id')
            ->where('i.tenant_id', $tenantId)
            ->where('i.status', '!=', 'cancelled')
            ->whereBetween('i.income_date', [$fromDate, $toDate]);

        if ($incomeHeadId) {
            $query->where('i.income_head_id', $incomeHeadId);
        }
        if ($accountId) {
            $query->where('i.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('i.branch_id', $branchId);
        }

        $incomes = $query->select(
            'i.*',
            'ih.name as income_head_name',
            'a.account_name',
            'a.account_type',
            'a.bank_name',
            'b.name as branch_name',
            'u.name as creator_name'
        )->orderBy('i.income_date', 'desc')->orderBy('i.id', 'desc')->get();

        $totalAmount = (float)$incomes->sum('amount');
        $totalCount = $incomes->count();

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $totalCount,
            'cash_amount' => (float)$incomes->where('account_type', 'cash')->sum('amount'),
            'bank_amount' => (float)$incomes->where('account_type', 'bank')->sum('amount'),
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportIncomesCsv($incomes, $fromDate, $toDate, $totalAmount);
        }

        $incomeHeads = DB::table('income_heads')->where('tenant_id', $tenantId)->where('status', 'active')->orderBy('name', 'asc')->get();
        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();

        return view('tenant.reports.incomes', compact(
            'incomes', 'summary', 'incomeHeads', 'accounts', 'branches',
            'fromDate', 'toDate', 'incomeHeadId', 'accountId', 'branchId'
        ));
    }

    private function exportIncomesCsv($incomes, $fromDate, $toDate, $totalAmount)
    {
        $fileName = 'Direct_Incomes_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($incomes, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['DIRECT INCOME REPORT']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Incomes (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Voucher #', 'Income Head', 'Deposited Into', 'Branch', 'Description / Narration', 'Created By', 'Amount (PKR)']);

            foreach ($incomes as $i) {
                $depositedInto = $i->account_name ? ($i->account_name . ($i->bank_name ? ' (' . $i->bank_name . ')' : '')) : '-';
                fputcsv($file, [
                    $i->income_date,
                    $i->voucher_no,
                    $i->income_head_name ?: 'General',
                    $depositedInto,
                    $i->branch_name ?: '-',
                    $i->description ?: '-',
                    $i->creator_name ?: '-',
                    number_format($i->amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', count($incomes) . ' Vouchers', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Cash Receipts Report (CRV Report)
     */
    public function cashReceipts(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');
        $partyType = $request->input('party_type');
        $customerId = $request->input('customer_id');
        $vendorId = $request->input('vendor_id');

        $query = DB::table('cash_receipts as cr')
            ->leftJoin('accounts as a', 'cr.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'cr.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'cr.created_by', '=', 'u.id')
            ->where('cr.tenant_id', $tenantId)
            ->whereBetween('cr.receipt_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('cr.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('cr.branch_id', $branchId);
        }

        if ($customerId) {
            $query->where(function($q) use ($customerId) {
                $q->where(function($sub) use ($customerId) {
                    $sub->where('cr.party_type', 'customer')->where('cr.party_id', $customerId);
                })->orWhereExists(function($sub) use ($customerId) {
                    $sub->select(DB::raw(1))
                        ->from('cash_receipt_items as cri')
                        ->whereColumn('cri.cash_receipt_id', 'cr.id')
                        ->where('cri.party_type', 'customer')
                        ->where('cri.party_id', $customerId);
                });
            });
        }

        if ($vendorId) {
            $query->where(function($q) use ($vendorId) {
                $q->where(function($sub) use ($vendorId) {
                    $sub->where('cr.party_type', 'vendor')->where('cr.party_id', $vendorId);
                })->orWhereExists(function($sub) use ($vendorId) {
                    $sub->select(DB::raw(1))
                        ->from('cash_receipt_items as cri')
                        ->whereColumn('cri.cash_receipt_id', 'cr.id')
                        ->where('cri.party_type', 'vendor')
                        ->where('cri.party_id', $vendorId);
                });
            });
        }

        $receipts = $query->select(
            'cr.*',
            'a.account_name',
            'b.name as branch_name',
            'u.name as creator_name'
        )->orderBy('cr.receipt_date', 'desc')->orderBy('cr.id', 'desc')->get();

        foreach ($receipts as $r) {
            $items = DB::table('cash_receipt_items')->where('cash_receipt_id', $r->id)->get();
            foreach ($items as $item) {
                if ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } elseif ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } else {
                    $item->party_name = 'General / Direct Inflow';
                }
            }
            $r->items = $items;

            if (count($items) === 1) {
                $r->party_name = $items[0]->party_name;
                $r->resolved_party_type = $items[0]->party_type;
            } elseif (count($items) > 1) {
                $r->party_name = count($items) . ' Line Items (Multiple Parties)';
                $r->resolved_party_type = 'multiple';
            } else {
                if ($r->party_type === 'customer' && $r->party_id) {
                    $r->party_name = DB::table('customers')->where('id', $r->party_id)->value('name') ?: 'Customer #' . $r->party_id;
                } elseif ($r->party_type === 'vendor' && $r->party_id) {
                    $r->party_name = DB::table('vendors')->where('id', $r->party_id)->value('name') ?: 'Vendor #' . $r->party_id;
                } else {
                    $r->party_name = 'General / Direct Inflow';
                }
                $r->resolved_party_type = $r->party_type ?: 'customer';
            }
        }

        if ($partyType) {
            $receipts = $receipts->filter(function($r) use ($partyType) {
                return $r->resolved_party_type === $partyType;
            })->values();
        }

        $totalAmount = (float)$receipts->sum('amount');
        $totalCount = $receipts->count();

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $totalCount,
            'customer_amount' => (float)$receipts->where('resolved_party_type', 'customer')->sum('amount'),
            'other_amount' => (float)$receipts->where('resolved_party_type', '!=', 'customer')->sum('amount'),
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportCashReceiptsCsv($receipts, $fromDate, $toDate, $totalAmount);
        }

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name')->get();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name')->get();

        return view('tenant.reports.cash_receipts', compact(
            'receipts', 'summary', 'accounts', 'branches', 'customers', 'vendors',
            'fromDate', 'toDate', 'accountId', 'branchId', 'partyType', 'customerId', 'vendorId'
        ));
    }

    private function exportCashReceiptsCsv($receipts, $fromDate, $toDate, $totalAmount)
    {
        $fileName = 'Cash_Receipts_CRV_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($receipts, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['CASH RECEIPTS REPORT (CRV)']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Cash Receipts (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Receipt #', 'Cash Account', 'Received From', 'Party Type', 'Branch', 'Narration / Notes', 'Received By', 'Amount (PKR)']);

            foreach ($receipts as $r) {
                fputcsv($file, [
                    $r->receipt_date,
                    $r->receipt_no,
                    $r->account_name ?: 'Cash Account',
                    $r->party_name ?: '-',
                    ucfirst($r->resolved_party_type ?: 'customer'),
                    $r->branch_name ?: '-',
                    $r->notes ?: '-',
                    $r->creator_name ?: '-',
                    number_format($r->amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', '', count($receipts) . ' Receipts', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Cash Payments Report (CPV Report)
     */
    public function cashPayments(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');
        $partyType = $request->input('party_type');
        $customerId = $request->input('customer_id');
        $vendorId = $request->input('vendor_id');

        $query = DB::table('cash_payments as cp')
            ->leftJoin('accounts as a', 'cp.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'cp.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'cp.created_by', '=', 'u.id')
            ->where('cp.tenant_id', $tenantId)
            ->whereBetween('cp.payment_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('cp.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('cp.branch_id', $branchId);
        }

        if ($customerId) {
            $query->where(function($q) use ($customerId) {
                $q->where(function($sub) use ($customerId) {
                    $sub->where('cp.party_type', 'customer')->where('cp.party_id', $customerId);
                })->orWhereExists(function($sub) use ($customerId) {
                    $sub->select(DB::raw(1))
                        ->from('cash_payment_items as cpi')
                        ->whereColumn('cpi.cash_payment_id', 'cp.id')
                        ->where('cpi.party_type', 'customer')
                        ->where('cpi.party_id', $customerId);
                });
            });
        }

        if ($vendorId) {
            $query->where(function($q) use ($vendorId) {
                $q->where(function($sub) use ($vendorId) {
                    $sub->where('cp.party_type', 'vendor')->where('cp.party_id', $vendorId);
                })->orWhereExists(function($sub) use ($vendorId) {
                    $sub->select(DB::raw(1))
                        ->from('cash_payment_items as cpi')
                        ->whereColumn('cpi.cash_payment_id', 'cp.id')
                        ->where('cpi.party_type', 'vendor')
                        ->where('cpi.party_id', $vendorId);
                });
            });
        }

        $payments = $query->select(
            'cp.*',
            'a.account_name',
            'b.name as branch_name',
            'u.name as creator_name'
        )->orderBy('cp.payment_date', 'desc')->orderBy('cp.id', 'desc')->get();

        foreach ($payments as $p) {
            $items = DB::table('cash_payment_items')->where('cash_payment_id', $p->id)->get();
            foreach ($items as $item) {
                if ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } elseif ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } else {
                    $item->party_name = 'General / Direct Disbursement';
                }
            }
            $p->items = $items;

            if (count($items) === 1) {
                $p->party_name = $items[0]->party_name;
                $p->resolved_party_type = $items[0]->party_type;
            } elseif (count($items) > 1) {
                $p->party_name = count($items) . ' Line Items (Multiple Parties)';
                $p->resolved_party_type = 'multiple';
            } else {
                if ($p->party_type === 'vendor' && $p->party_id) {
                    $p->party_name = DB::table('vendors')->where('id', $p->party_id)->value('name') ?: 'Vendor #' . $p->party_id;
                } elseif ($p->party_type === 'customer' && $p->party_id) {
                    $p->party_name = DB::table('customers')->where('id', $p->party_id)->value('name') ?: 'Customer #' . $p->party_id;
                } else {
                    $p->party_name = 'General / Direct Disbursement';
                }
                $p->resolved_party_type = $p->party_type ?: 'vendor';
            }
        }

        if ($partyType) {
            $payments = $payments->filter(function($p) use ($partyType) {
                return $p->resolved_party_type === $partyType;
            })->values();
        }

        $totalAmount = (float)$payments->sum('amount');
        $totalCount = $payments->count();

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $totalCount,
            'vendor_amount' => (float)$payments->where('resolved_party_type', 'vendor')->sum('amount'),
            'other_amount' => (float)$payments->where('resolved_party_type', '!=', 'vendor')->sum('amount'),
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportCashPaymentsCsv($payments, $fromDate, $toDate, $totalAmount);
        }

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name')->get();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name')->get();

        return view('tenant.reports.cash_payments', compact(
            'payments', 'summary', 'accounts', 'branches', 'customers', 'vendors',
            'fromDate', 'toDate', 'accountId', 'branchId', 'partyType', 'customerId', 'vendorId'
        ));
    }

    private function exportCashPaymentsCsv($payments, $fromDate, $toDate, $totalAmount)
    {
        $fileName = 'Cash_Payments_CPV_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($payments, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['CASH PAYMENTS REPORT (CPV)']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Cash Payments (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Payment #', 'Cash Account', 'Paid To', 'Party Type', 'Branch', 'Narration / Notes', 'Paid By', 'Amount (PKR)']);

            foreach ($payments as $p) {
                fputcsv($file, [
                    $p->payment_date,
                    $p->payment_no,
                    $p->account_name ?: 'Cash Account',
                    $p->party_name ?: '-',
                    ucfirst($p->resolved_party_type ?: 'vendor'),
                    $p->branch_name ?: '-',
                    $p->notes ?: '-',
                    $p->creator_name ?: '-',
                    number_format($p->amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', '', count($payments) . ' Payments', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bank Receipts Report (BRV Report)
     */
    public function bankReceipts(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');
        $customerId = $request->input('customer_id');
        $vendorId = $request->input('vendor_id');

        $query = DB::table('bank_receipts as br')
            ->leftJoin('accounts as a', 'br.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'br.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'br.created_by', '=', 'u.id')
            ->where('br.tenant_id', $tenantId)
            ->whereBetween('br.receipt_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('br.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('br.branch_id', $branchId);
        }

        if ($customerId) {
            $query->where(function($q) use ($customerId) {
                $q->where(function($sub) use ($customerId) {
                    $sub->where('br.party_type', 'customer')->where('br.party_id', $customerId);
                })->orWhereExists(function($sub) use ($customerId) {
                    $sub->select(DB::raw(1))
                        ->from('bank_receipt_items as bri')
                        ->whereColumn('bri.bank_receipt_id', 'br.id')
                        ->where('bri.party_type', 'customer')
                        ->where('bri.party_id', $customerId);
                });
            });
        }

        if ($vendorId) {
            $query->where(function($q) use ($vendorId) {
                $q->where(function($sub) use ($vendorId) {
                    $sub->where('br.party_type', 'vendor')->where('br.party_id', $vendorId);
                })->orWhereExists(function($sub) use ($vendorId) {
                    $sub->select(DB::raw(1))
                        ->from('bank_receipt_items as bri')
                        ->whereColumn('bri.bank_receipt_id', 'br.id')
                        ->where('bri.party_type', 'vendor')
                        ->where('bri.party_id', $vendorId);
                });
            });
        }

        $receipts = $query->select(
            'br.*',
            'a.account_name',
            'a.bank_name',
            'b.name as branch_name',
            'u.name as creator_name'
        )->orderBy('br.receipt_date', 'desc')->orderBy('br.id', 'desc')->get();

        foreach ($receipts as $r) {
            $items = DB::table('bank_receipt_items')->where('bank_receipt_id', $r->id)->get();
            foreach ($items as $item) {
                if ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } elseif ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } elseif ($item->bank_account_id) {
                    $acc = DB::table('accounts')->where('id', $item->bank_account_id)->first();
                    $item->party_name = $acc ? ('Transfer: ' . $acc->account_name) : ('Account #' . $item->bank_account_id);
                } else {
                    $item->party_name = 'Direct Deposit / Inflow';
                }
            }
            $r->items = $items;

            if (count($items) === 1) {
                $r->party_name = $items[0]->party_name;
            } elseif (count($items) > 1) {
                $r->party_name = count($items) . ' Line Items (Multiple Parties)';
            } else {
                if ($r->party_type === 'customer' && $r->party_id) {
                    $r->party_name = DB::table('customers')->where('id', $r->party_id)->value('name') ?: 'Customer #' . $r->party_id;
                } elseif ($r->party_type === 'vendor' && $r->party_id) {
                    $r->party_name = DB::table('vendors')->where('id', $r->party_id)->value('name') ?: 'Vendor #' . $r->party_id;
                } else {
                    $r->party_name = 'Direct Deposit / Inflow';
                }
            }
        }

        $totalAmount = (float)$receipts->sum('amount');
        $totalCount = $receipts->count();

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $totalCount,
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportBankReceiptsCsv($receipts, $fromDate, $toDate, $totalAmount);
        }

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name')->get();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name')->get();

        return view('tenant.reports.bank_receipts', compact(
            'receipts', 'summary', 'accounts', 'branches', 'customers', 'vendors',
            'fromDate', 'toDate', 'accountId', 'branchId', 'customerId', 'vendorId'
        ));
    }

    private function exportBankReceiptsCsv($receipts, $fromDate, $toDate, $totalAmount)
    {
        $fileName = 'Bank_Receipts_BRV_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($receipts, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['BANK RECEIPTS REPORT (BRV)']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Bank Deposits (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Receipt #', 'Bank Account', 'Received From', 'Cheque / Ref #', 'Branch', 'Narration / Notes', 'Received By', 'Amount (PKR)']);

            foreach ($receipts as $r) {
                $bankDetails = $r->account_name ? ($r->account_name . ($r->bank_name ? ' (' . $r->bank_name . ')' : '')) : '-';
                fputcsv($file, [
                    $r->receipt_date,
                    $r->receipt_no,
                    $bankDetails,
                    $r->party_name ?: '-',
                    $r->cheque_no ?: '-',
                    $r->branch_name ?: '-',
                    $r->notes ?: '-',
                    $r->creator_name ?: '-',
                    number_format($r->amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', '', count($receipts) . ' Deposits', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Bank Payments Report (BPV Report)
     */
    public function bankPayments(Request $request)
    {
        $tenantId = active_tenant_id();
        $fromDate = $request->input('from_date', date('Y-m-01'));
        $toDate = $request->input('to_date', date('Y-m-d'));
        $accountId = $request->input('account_id');
        $branchId = $request->input('branch_id');
        $customerId = $request->input('customer_id');
        $vendorId = $request->input('vendor_id');

        $query = DB::table('bank_payments as bp')
            ->leftJoin('accounts as a', 'bp.account_id', '=', 'a.id')
            ->leftJoin('branches as b', 'bp.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'bp.created_by', '=', 'u.id')
            ->where('bp.tenant_id', $tenantId)
            ->whereBetween('bp.payment_date', [$fromDate, $toDate]);

        if ($accountId) {
            $query->where('bp.account_id', $accountId);
        }
        if ($branchId) {
            $query->where('bp.branch_id', $branchId);
        }

        if ($customerId) {
            $query->where(function($q) use ($customerId) {
                $q->where(function($sub) use ($customerId) {
                    $sub->where('bp.party_type', 'customer')->where('bp.party_id', $customerId);
                })->orWhereExists(function($sub) use ($customerId) {
                    $sub->select(DB::raw(1))
                        ->from('bank_payment_items as bpi')
                        ->whereColumn('bpi.bank_payment_id', 'bp.id')
                        ->where('bpi.party_type', 'customer')
                        ->where('bpi.party_id', $customerId);
                });
            });
        }

        if ($vendorId) {
            $query->where(function($q) use ($vendorId) {
                $q->where(function($sub) use ($vendorId) {
                    $sub->where('bp.party_type', 'vendor')->where('bp.party_id', $vendorId);
                })->orWhereExists(function($sub) use ($vendorId) {
                    $sub->select(DB::raw(1))
                        ->from('bank_payment_items as bpi')
                        ->whereColumn('bpi.bank_payment_id', 'bp.id')
                        ->where('bpi.party_type', 'vendor')
                        ->where('bpi.party_id', $vendorId);
                });
            });
        }

        $payments = $query->select(
            'bp.*',
            'a.account_name',
            'a.bank_name',
            'b.name as branch_name',
            'u.name as creator_name'
        )->orderBy('bp.payment_date', 'desc')->orderBy('bp.id', 'desc')->get();

        foreach ($payments as $p) {
            $items = DB::table('bank_payment_items')->where('bank_payment_id', $p->id)->get();
            foreach ($items as $item) {
                if ($item->party_type === 'vendor' && $item->party_id) {
                    $item->party_name = DB::table('vendors')->where('id', $item->party_id)->value('name') ?: 'Vendor #' . $item->party_id;
                } elseif ($item->party_type === 'customer' && $item->party_id) {
                    $item->party_name = DB::table('customers')->where('id', $item->party_id)->value('name') ?: 'Customer #' . $item->party_id;
                } elseif ($item->bank_account_id) {
                    $acc = DB::table('accounts')->where('id', $item->bank_account_id)->first();
                    $item->party_name = $acc ? ('Transfer: ' . $acc->account_name) : ('Account #' . $item->bank_account_id);
                } else {
                    $item->party_name = 'Direct / Self Use';
                }
            }
            $p->items = $items;

            if (count($items) === 1) {
                $p->party_name = $items[0]->party_name;
            } elseif (count($items) > 1) {
                $p->party_name = count($items) . ' Line Items (Multiple Parties)';
            } else {
                if ($p->party_type === 'vendor' && $p->party_id) {
                    $p->party_name = DB::table('vendors')->where('id', $p->party_id)->value('name') ?: 'Vendor #' . $p->party_id;
                } elseif ($p->party_type === 'customer' && $p->party_id) {
                    $p->party_name = DB::table('customers')->where('id', $p->party_id)->value('name') ?: 'Customer #' . $p->party_id;
                } else {
                    $p->party_name = 'Direct / Self Use';
                }
            }
        }

        $totalAmount = (float)$payments->sum('amount');
        $totalCount = $payments->count();

        $summary = [
            'total_amount' => $totalAmount,
            'voucher_count' => $totalCount,
        ];

        if ($request->has('export') && $request->export === 'csv') {
            return $this->exportBankPaymentsCsv($payments, $fromDate, $toDate, $totalAmount);
        }

        $accounts = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->where('status', 'active')->get();
        $branches = DB::table('branches')->where('tenant_id', $tenantId)->get();
        $customers = DB::table('customers')->where('tenant_id', $tenantId)->orderBy('name')->get();
        $vendors = DB::table('vendors')->where('tenant_id', $tenantId)->orderBy('name')->get();

        return view('tenant.reports.bank_payments', compact(
            'payments', 'summary', 'accounts', 'branches', 'customers', 'vendors',
            'fromDate', 'toDate', 'accountId', 'branchId', 'customerId', 'vendorId'
        ));
    }

    private function exportBankPaymentsCsv($payments, $fromDate, $toDate, $totalAmount)
    {
        $fileName = 'Bank_Payments_BPV_' . $fromDate . '_to_' . $toDate . '.csv';
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"$fileName\"",
        ];

        $callback = function() use ($payments, $fromDate, $toDate, $totalAmount) {
            $file = fopen('php://output', 'w');
            fputcsv($file, ['BANK PAYMENTS REPORT (BPV)']);
            fputcsv($file, ['Period:', $fromDate . ' to ' . $toDate]);
            fputcsv($file, ['Total Bank Withdrawals (PKR):', number_format($totalAmount, 2)]);
            fputcsv($file, []);
            fputcsv($file, ['Date', 'Payment #', 'Bank Account', 'Paid To', 'Cheque / Ref #', 'Branch', 'Narration / Notes', 'Paid By', 'Amount (PKR)']);

            foreach ($payments as $p) {
                $bankDetails = $p->account_name ? ($p->account_name . ($p->bank_name ? ' (' . $p->bank_name . ')' : '')) : '-';
                fputcsv($file, [
                    $p->payment_date,
                    $p->payment_no,
                    $bankDetails,
                    $p->party_name ?: '-',
                    $p->cheque_no ?: '-',
                    $p->branch_name ?: '-',
                    $p->notes ?: '-',
                    $p->creator_name ?: '-',
                    number_format($p->amount, 2),
                ]);
            }

            fputcsv($file, []);
            fputcsv($file, ['TOTAL', '', '', '', '', '', '', count($payments) . ' Payments', number_format($totalAmount, 2)]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Monthly Service Charges Matrix Report (Multi-Year + Remaining Months).
     */
    public function serviceCharges(Request $request)
    {
        $tenantId = active_tenant_id();
        $currentYear = (int) date('Y');
        $currentMonth = (int) date('n');

        $yearsInput = $request->input('years');
        if (empty($yearsInput)) {
            $singleYear = $request->input('year');
            $selectedYears = $singleYear ? [(int) $singleYear] : [$currentYear];
        } else {
            $selectedYears = array_values(array_unique(array_map('intval', (array) $yearsInput)));
        }
        rsort($selectedYears); // Latest year first (e.g. 2027, 2026, 2025)

        $primaryYear = $selectedYears[0];
        $olderYears = array_slice($selectedYears, 1);
        $customerId = $request->input('customer_id');

        $customersList = DB::table('customers')
            ->where('tenant_id', $tenantId)
            ->where('has_monthly_service_charges', 1)
            ->orderBy('name', 'asc')
            ->get();

        $targetQuery = DB::table('customers')
            ->where('tenant_id', $tenantId)
            ->where('has_monthly_service_charges', 1);

        if (!empty($customerId)) {
            $targetQuery->where('id', (int) $customerId);
        }

        $targetCustomers = $targetQuery->orderBy('name', 'asc')->get();

        // Fetch all paid service charge months for all selected years
        $receiptItems = DB::table('cash_receipt_items as cri')
            ->join('cash_receipts as cr', 'cri.cash_receipt_id', '=', 'cr.id')
            ->where('cr.tenant_id', $tenantId)
            ->where('cri.party_type', 'customer')
            ->whereNotNull('cri.service_charge_month')
            ->where(function ($q) use ($selectedYears) {
                foreach ($selectedYears as $y) {
                    $q->orWhere('cri.service_charge_month', 'like', $y . '-%');
                }
            })
            ->select('cri.party_id', 'cri.service_charge_month')
            ->get();

        $paidMap = [];
        foreach ($receiptItems as $ri) {
            $paidMap[$ri->party_id][$ri->service_charge_month] = true;
        }

        $monthNames = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'May', 6 => 'Jun', 7 => 'Jul', 8 => 'Aug', 9 => 'Sep', 10 => 'Oct', 11 => 'Nov', 12 => 'Dec'];

        // Determine which months to show for each older year (only months with at least 1 unpaid customer)
        $olderYearColumns = [];
        foreach ($olderYears as $oy) {
            $maxMonth = ($oy < $currentYear) ? 12 : (($oy == $currentYear) ? $currentMonth : 0);
            $remMonths = [];
            for ($m = 1; $m <= $maxMonth; $m++) {
                $ym = sprintf('%04d-%02d', $oy, $m);
                $hasRemaining = false;
                foreach ($targetCustomers as $cust) {
                    if (empty($paidMap[$cust->id][$ym])) {
                        $hasRemaining = true;
                        break;
                    }
                }
                if ($hasRemaining) {
                    $remMonths[] = $m;
                }
            }
            if (!empty($remMonths)) {
                $olderYearColumns[$oy] = $remMonths;
            }
        }

        $rows = [];
        foreach ($targetCustomers as $idx => $cust) {
            $primaryMonths = [];
            for ($m = 1; $m <= 12; $m++) {
                $ym = sprintf('%04d-%02d', $primaryYear, $m);
                if (!empty($paidMap[$cust->id][$ym])) {
                    $primaryMonths[$m] = 'paid';
                } elseif ($primaryYear < $currentYear || ($primaryYear == $currentYear && $m <= $currentMonth)) {
                    $primaryMonths[$m] = 'due';
                } else {
                    $primaryMonths[$m] = 'future';
                }
            }

            $olderMonths = [];
            foreach ($olderYearColumns as $oy => $remMonths) {
                foreach ($remMonths as $m) {
                    $ym = sprintf('%04d-%02d', $oy, $m);
                    $olderMonths[$oy][$m] = !empty($paidMap[$cust->id][$ym]) ? 'paid' : 'due';
                }
            }

            $rows[] = (object) [
                'sno' => $idx + 1,
                'customer_id' => $cust->id,
                'client_name' => $cust->name,
                'amount' => (float) $cust->monthly_service_charges,
                'primary_months' => $primaryMonths,
                'older_months' => $olderMonths,
            ];
        }

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();

        return view('tenant.reports.service_charges', compact(
            'customersList', 'rows', 'selectedYears', 'primaryYear', 'olderYearColumns', 'monthNames', 'customerId', 'tenant'
        ));
    }
}
