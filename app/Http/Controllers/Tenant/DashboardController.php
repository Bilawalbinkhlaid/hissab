<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();
        $today = date('Y-m-d');
        $startOfMonth = date('Y-m-01');

        // Today & Monthly queries
        $querySalesToday = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('sale_date', $today);
        $querySalesMonth = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('sale_date', [$startOfMonth, $today]);
        $queryPurchasesToday = DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('purchase_date', $today);
        $queryExpensesToday = DB::table('expenses')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('expense_date', $today);
        $queryIncomesToday = DB::table('incomes')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('income_date', $today);
        $queryReceiptsToday = DB::table('cash_receipts')->where('tenant_id', $tenantId)->whereDate('receipt_date', $today);
        $queryPaymentsToday = DB::table('cash_payments')->where('tenant_id', $tenantId)->whereDate('payment_date', $today);

        if ($branchId) {
            $querySalesToday->where('branch_id', $branchId);
            $querySalesMonth->where('branch_id', $branchId);
            $queryPurchasesToday->where('branch_id', $branchId);
            $queryExpensesToday->where('branch_id', $branchId);
            $queryIncomesToday->where('branch_id', $branchId);
            $queryReceiptsToday->where('branch_id', $branchId);
            $queryPaymentsToday->where('branch_id', $branchId);
        }

        $todaySalesVal = (float)$querySalesToday->sum('net_amount');
        $todayPurchasesVal = (float)$queryPurchasesToday->sum('net_amount');
        $todayExpensesVal = (float)$queryExpensesToday->sum('amount');
        $todayIncomesVal = (float)$queryIncomesToday->sum('amount');
        $todayNetEstProfit = ($todaySalesVal + $todayIncomesVal) - ($todayPurchasesVal + $todayExpensesVal);

        // 1. Calculate Customer Balances (Positive = Receivable debt, Negative = Customer advance payable)
        $customerLedgers = DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->groupBy('customer_id')
            ->select('customer_id', DB::raw('SUM(debit) - SUM(credit) as net_balance'))
            ->get();

        $customerReceivables = 0.00;
        $customerPayables = 0.00;
        foreach ($customerLedgers as $cl) {
            $bal = (float)$cl->net_balance;
            if ($bal > 0) {
                $customerReceivables += $bal;
            } elseif ($bal < 0) {
                $customerPayables += abs($bal);
            }
        }

        // 2. Calculate Vendor Balances (Positive = Vendor payable debt, Negative = Vendor advance receivable)
        $vendorLedgers = DB::table('vendor_ledger')
            ->where('tenant_id', $tenantId)
            ->groupBy('vendor_id')
            ->select('vendor_id', DB::raw('SUM(credit) - SUM(debit) as net_balance'))
            ->get();

        $vendorPayables = 0.00;
        $vendorReceivables = 0.00;
        foreach ($vendorLedgers as $vl) {
            $bal = (float)$vl->net_balance;
            if ($bal > 0) {
                $vendorPayables += $bal;
            } elseif ($bal < 0) {
                $vendorReceivables += abs($bal);
            }
        }

        // Combine into Total Receivables (Customer dues + Vendor advances) and Total Payables (Vendor dues + Customer advances)
        $totalReceivables = $customerReceivables + $vendorReceivables;
        $totalPayables = $vendorPayables + $customerPayables;

        $stats = [
            'today_sales' => $todaySalesVal,
            'month_sales' => (float)$querySalesMonth->sum('net_amount'),
            'today_purchases' => $todayPurchasesVal,
            'today_expenses' => $todayExpensesVal,
            'today_incomes' => $todayIncomesVal,
            'today_net_profit' => $todayNetEstProfit,
            'today_receipts' => (float)$queryReceiptsToday->sum('amount'),
            'today_payments' => (float)$queryPaymentsToday->sum('amount'),
            
            'total_receivables' => $totalReceivables,
            'total_payables' => $totalPayables,
            
            'cash_balance' => (float)DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->sum('current_balance'),
            'bank_balance' => (float)DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->sum('current_balance'),
        ];

        // Specific Cash & Bank accounts list
        $cashAccountsList = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'cash')
            ->get();

        $bankAccountsList = DB::table('accounts')
            ->where('tenant_id', $tenantId)
            ->where('account_type', 'bank')
            ->get();

        // Low stock products query
        $lowStockQuery = DB::table('product_branch')
            ->join('products', 'product_branch.product_id', '=', 'products.id')
            ->where('product_branch.tenant_id', $tenantId)
            ->whereRaw('product_branch.current_stock <= products.reorder_level');

        if ($branchId) {
            $lowStockQuery->where('product_branch.branch_id', $branchId);
        }

        $stats['low_stock_count'] = $lowStockQuery->count();
        $lowStockProducts = $lowStockQuery->select('products.name', 'products.sku', 'product_branch.current_stock', 'products.reorder_level')->limit(5)->get();

        // Recent sales
        $recentSalesQuery = DB::table('sales')
            ->join('customers', 'sales.customer_id', '=', 'customers.id')
            ->where('sales.tenant_id', $tenantId)
            ->select('sales.*', 'customers.name as customer_name');

        if ($branchId) {
            $recentSalesQuery->where('sales.branch_id', $branchId);
        }

        $recentSales = $recentSalesQuery->orderBy('sales.id', 'desc')->limit(5)->get();

        // Recent Financial Ledger Activity
        $recentTransactions = DB::table('financial_transactions as ft')
            ->leftJoin('accounts as a', 'ft.account_id', '=', 'a.id')
            ->where('ft.tenant_id', $tenantId)
            ->select('ft.*', 'a.account_name')
            ->orderBy('ft.id', 'desc')
            ->limit(6)
            ->get();

        // Chart Data 1: Last 7 Days Sales & Cash Receipts Trend
        $sevenDaysTrend = ['labels' => [], 'sales' => [], 'receipts' => []];
        for ($i = 6; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $sevenDaysTrend['labels'][] = date('d M', strtotime($d));
            
            $sQ = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('sale_date', $d);
            $rQ = DB::table('cash_receipts')->where('tenant_id', $tenantId)->whereDate('receipt_date', $d);
            
            if ($branchId) {
                $sQ->where('branch_id', $branchId);
                $rQ->where('branch_id', $branchId);
            }
            
            $sevenDaysTrend['sales'][] = (float)$sQ->sum('net_amount');
            $sevenDaysTrend['receipts'][] = (float)$rQ->sum('amount');
        }

        // Chart Data 2: Monthly Sales vs Purchases Comparison (Last 6 Months)
        $monthlyComparison = ['labels' => [], 'sales' => [], 'purchases' => []];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-{$i} months"));
            $monthEnd = date('Y-m-t', strtotime("-{$i} months"));
            $monthlyComparison['labels'][] = date('M Y', strtotime($monthStart));

            $msQ = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('sale_date', [$monthStart, $monthEnd]);
            $mpQ = DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('purchase_date', [$monthStart, $monthEnd]);

            if ($branchId) {
                $msQ->where('branch_id', $branchId);
                $mpQ->where('branch_id', $branchId);
            }

            $monthlyComparison['sales'][] = (float)$msQ->sum('net_amount');
            $monthlyComparison['purchases'][] = (float)$mpQ->sum('net_amount');
        }

        // Chart Data 3: Top 5 Selling Products
        $topProductsQuery = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->select('p.name', DB::raw('SUM(si.quantity) as total_qty'))
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'posted');

        if ($branchId) {
            $topProductsQuery->where('s.branch_id', $branchId);
        }

        $topProducts = $topProductsQuery->groupBy('p.id', 'p.name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        // Chart Data 4: Expenses Breakdown
        $expenseDistribution = DB::table('expenses as e')
            ->join('expense_heads as eh', 'e.expense_head_id', '=', 'eh.id')
            ->select('eh.name', DB::raw('SUM(e.amount) as total_amount'))
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', 'posted')
            ->groupBy('eh.name')
            ->get();

        $activeBranch = $branchId ? DB::table('branches')->where('id', $branchId)->first() : null;

        return view('tenant.dashboard', compact(
            'stats', 'lowStockProducts', 'recentSales', 'activeBranch',
            'sevenDaysTrend', 'monthlyComparison', 'topProducts', 'expenseDistribution',
            'cashAccountsList', 'bankAccountsList', 'recentTransactions'
        ));
    }
}
