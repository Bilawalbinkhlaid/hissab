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
        $querySaleReturnsToday = DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $today);
        $querySaleReturnsMonth = DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('return_date', [$startOfMonth, $today]);

        $queryPurchasesToday = DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('purchase_date', $today);
        $queryPurchaseReturnsToday = DB::table('purchase_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $today);

        $queryExpensesToday = DB::table('expenses')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('expense_date', $today);
        $queryIncomesToday = DB::table('incomes')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('income_date', $today);
        $queryReceiptsToday = DB::table('cash_receipts')->where('tenant_id', $tenantId)->whereDate('receipt_date', $today);
        $queryPaymentsToday = DB::table('cash_payments')->where('tenant_id', $tenantId)->whereDate('payment_date', $today);

        if ($branchId) {
            $querySalesToday->where('branch_id', $branchId);
            $querySalesMonth->where('branch_id', $branchId);
            $querySaleReturnsToday->where('branch_id', $branchId);
            $querySaleReturnsMonth->where('branch_id', $branchId);
            $queryPurchasesToday->where('branch_id', $branchId);
            $queryPurchaseReturnsToday->where('branch_id', $branchId);
            $queryExpensesToday->where('branch_id', $branchId);
            $queryIncomesToday->where('branch_id', $branchId);
            $queryReceiptsToday->where('branch_id', $branchId);
            $queryPaymentsToday->where('branch_id', $branchId);
        }

        $todaySalesVal = max(0, (float)$querySalesToday->sum('net_amount') - (float)$querySaleReturnsToday->sum('net_amount'));
        $monthSalesVal = max(0, (float)$querySalesMonth->sum('net_amount') - (float)$querySaleReturnsMonth->sum('net_amount'));
        $todayPurchasesVal = max(0, (float)$queryPurchasesToday->sum('net_amount') - (float)$queryPurchaseReturnsToday->sum('net_amount'));
        $todayExpensesVal = (float)$queryExpensesToday->sum('amount');
        $todayIncomesVal = (float)$queryIncomesToday->sum('amount');
        $todayNetEstProfit = ($todaySalesVal + $todayIncomesVal) - ($todayPurchasesVal + $todayExpensesVal);

        // 1. Calculate Customer Balances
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

        // 2. Calculate Vendor Balances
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

        $totalReceivables = $customerReceivables + $vendorReceivables;
        $totalPayables = $vendorPayables + $customerPayables;

        $stats = [
            'today_sales' => $todaySalesVal,
            'month_sales' => $monthSalesVal,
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

        // Chart 1: Monthly Sales vs Purchases Comparison (Last 6 Months)
        $monthlyComparison = ['labels' => [], 'sales' => [], 'purchases' => []];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-{$i} months"));
            $monthEnd = date('Y-m-t', strtotime("-{$i} months"));
            $monthlyComparison['labels'][] = date('M Y', strtotime($monthStart));

            $msQ = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('sale_date', [$monthStart, $monthEnd]);
            $msrQ = DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('return_date', [$monthStart, $monthEnd]);

            $mpQ = DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('purchase_date', [$monthStart, $monthEnd]);
            $mprQ = DB::table('purchase_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('return_date', [$monthStart, $monthEnd]);

            if ($branchId) {
                $msQ->where('branch_id', $branchId);
                $msrQ->where('branch_id', $branchId);
                $mpQ->where('branch_id', $branchId);
                $mprQ->where('branch_id', $branchId);
            }

            $monthlyComparison['sales'][] = max(0, (float)$msQ->sum('net_amount') - (float)$msrQ->sum('net_amount'));
            $monthlyComparison['purchases'][] = max(0, (float)$mpQ->sum('net_amount') - (float)$mprQ->sum('net_amount'));
        }

        // Chart 2: Income vs Expense Trend (Last 6 Months)
        $incomeVsExpense = ['labels' => [], 'income' => [], 'expense' => []];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-{$i} months"));
            $monthEnd = date('Y-m-t', strtotime("-{$i} months"));
            $incomeVsExpense['labels'][] = date('M Y', strtotime($monthStart));

            $incQ = DB::table('incomes')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('income_date', [$monthStart, $monthEnd]);
            $expQ = DB::table('expenses')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('expense_date', [$monthStart, $monthEnd]);

            if ($branchId) {
                $incQ->where('branch_id', $branchId);
                $expQ->where('branch_id', $branchId);
            }

            $incomeVsExpense['income'][] = (float)$incQ->sum('amount');
            $incomeVsExpense['expense'][] = (float)$expQ->sum('amount');
        }

        // Chart 3: 30-Day Daily Sales & Purchases Trend
        $dailyTrend = ['labels' => [], 'sales' => [], 'purchases' => []];
        for ($d = 14; $d >= 0; $d--) {
            $dt = date('Y-m-d', strtotime("-{$d} days"));
            $dailyTrend['labels'][] = date('d M', strtotime($dt));
            
            $ds = (float)DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('sale_date', $dt)->sum('net_amount');
            $dsr = (float)DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $dt)->sum('net_amount');
            $dp = (float)DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('purchase_date', $dt)->sum('net_amount');
            $dpr = (float)DB::table('purchase_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $dt)->sum('net_amount');

            if ($branchId) {
                // If branch filter applies
            }

            $dailyTrend['sales'][] = max(0, $ds - $dsr);
            $dailyTrend['purchases'][] = max(0, $dp - $dpr);
        }

        // Chart 4: Expenses by Category (Top Expense Heads)
        $expenseCategories = DB::table('expenses as e')
            ->join('expense_heads as eh', 'e.expense_head_id', '=', 'eh.id')
            ->select('eh.name', DB::raw('SUM(e.amount) as total_amount'))
            ->where('e.tenant_id', $tenantId)
            ->where('e.status', 'posted')
            ->groupBy('eh.id', 'eh.name')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get();

        // Chart 5: Category-wise Sales Revenue
        $categorySales = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->join('categories as c', 'p.category_id', '=', 'c.id')
            ->select('c.name', DB::raw('SUM(si.subtotal) as total_amount'))
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'posted')
            ->groupBy('c.id', 'c.name')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get();

        // Data Widget 1: Top 5 Selling Products
        $topProductsQuery = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->select('p.name', DB::raw('SUM(si.quantity) as total_qty'), DB::raw('SUM(si.subtotal) as total_amount'))
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'posted');

        if ($branchId) {
            $topProductsQuery->where('s.branch_id', $branchId);
        }

        $topProducts = $topProductsQuery->groupBy('p.id', 'p.name')
            ->orderByDesc('total_amount')
            ->limit(5)
            ->get();

        // Data Widget 2: Recent 5 Sales Invoices
        $recentSalesQuery = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->select('s.*', 'c.name as customer_name')
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'posted');
        if ($branchId) {
            $recentSalesQuery->where('s.branch_id', $branchId);
        }
        $recentSales = $recentSalesQuery->orderByDesc('s.id')->limit(5)->get();

        // Data Widget 3: Recent 5 Purchase Orders
        $recentPurchasesQuery = DB::table('purchases as p')
            ->join('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->select('p.*', 'v.name as vendor_name')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'posted');
        if ($branchId) {
            $recentPurchasesQuery->where('p.branch_id', $branchId);
        }
        $recentPurchases = $recentPurchasesQuery->orderByDesc('p.id')->limit(5)->get();

        // Data Widget 4: Low Stock Alert Items
        $stockSub = DB::table('product_branch')
            ->select('product_id', DB::raw('SUM(current_stock) as branch_stock'))
            ->where('tenant_id', $tenantId);
        if ($branchId) {
            $stockSub->where('branch_id', $branchId);
        }
        $stockSub->groupBy('product_id');

        $lowStockItems = DB::table('products as p')
            ->leftJoinSub($stockSub, 'pb', function ($join) {
                $join->on('p.id', '=', 'pb.product_id');
            })
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->select('p.id', 'p.name', 'p.sku', 'p.reorder_level', DB::raw('COALESCE(pb.branch_stock, 0) as current_stock'), 'u.short_name as unit_name')
            ->where('p.tenant_id', $tenantId)
            ->whereRaw('COALESCE(pb.branch_stock, 0) <= p.reorder_level')
            ->limit(5)
            ->get();

        $activeBranch = $branchId ? DB::table('branches')->where('id', $branchId)->first() : null;

        return view('tenant.dashboard', compact(
            'stats',
            'activeBranch',
            'monthlyComparison',
            'incomeVsExpense',
            'dailyTrend',
            'expenseCategories',
            'categorySales',
            'topProducts',
            'recentSales',
            'recentPurchases',
            'lowStockItems'
        ));
    }
}
