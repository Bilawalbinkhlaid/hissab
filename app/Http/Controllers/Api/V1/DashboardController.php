<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    /**
     * Mobile Dashboard Home Page Data
     * GET /api/v1/dashboard
     */
    public function index(Request $request)
    {
        $user = $request->attributes->get('auth_user') ?: auth()->user();
        $tokenRecord = $request->attributes->get('auth_token');

        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated',
            ], 401);
        }

        $tenantId = $user->tenant_id ?: ($request->query('tenant_id') ?: 1);

        // Branch filtering
        // Priority: 1. Query parameter ?branch_id=... 2. Token branch_id 3. User default branch_id
        $requestedBranchId = $request->query('branch_id');
        $branchId = null;

        if ($requestedBranchId !== null) {
            if ($requestedBranchId !== 'all' && $requestedBranchId !== '0') {
                $branchId = (int)$requestedBranchId;
            }
        } else {
            $branchId = $tokenRecord->branch_id ?? $user->branch_id;
        }

        // If user does not have all_branches_access, enforce their assigned branch
        if (!$user->is_super_admin && !$user->all_branches_access && $user->branch_id) {
            $branchId = $user->branch_id;
        }

        $today = date('Y-m-d');
        $startOfMonth = date('Y-m-01');

        // Tenant Info
        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $currency = $tenant->currency ?? 'PKR';

        // Active Branch Info
        $activeBranch = null;
        if ($branchId) {
            $activeBranch = DB::table('branches')
                ->where('tenant_id', $tenantId)
                ->where('id', $branchId)
                ->select('id', 'name', 'branch_code', 'city')
                ->first();
        }

        // Accessible branches for branch-switcher dropdown on mobile
        $accessibleBranches = [];
        if ($user->all_branches_access || $user->is_super_admin) {
            $accessibleBranches = DB::table('branches')
                ->where('tenant_id', $tenantId)
                ->where('status', 'active')
                ->select('id', 'name', 'branch_code', 'city')
                ->get();
        } elseif ($activeBranch) {
            $accessibleBranches = [$activeBranch];
        }

        // 1. KPI Calculations (Today & Month)
        $qSalesToday = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('sale_date', $today);
        $qSalesMonth = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('sale_date', [$startOfMonth, $today]);
        $qSaleReturnsToday = DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $today);
        $qSaleReturnsMonth = DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereBetween('return_date', [$startOfMonth, $today]);

        $qPurchasesToday = DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('purchase_date', $today);
        $qPurchaseReturnsToday = DB::table('purchase_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $today);

        $qExpensesToday = DB::table('expenses')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('expense_date', $today);
        $qIncomesToday = DB::table('incomes')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('income_date', $today);
        $qReceiptsToday = DB::table('cash_receipts')->where('tenant_id', $tenantId)->whereDate('receipt_date', $today);
        $qPaymentsToday = DB::table('cash_payments')->where('tenant_id', $tenantId)->whereDate('payment_date', $today);

        if ($branchId) {
            $qSalesToday->where('branch_id', $branchId);
            $qSalesMonth->where('branch_id', $branchId);
            $qSaleReturnsToday->where('branch_id', $branchId);
            $qSaleReturnsMonth->where('branch_id', $branchId);
            $qPurchasesToday->where('branch_id', $branchId);
            $qPurchaseReturnsToday->where('branch_id', $branchId);
            $qExpensesToday->where('branch_id', $branchId);
            $qIncomesToday->where('branch_id', $branchId);
            $qReceiptsToday->where('branch_id', $branchId);
            $qPaymentsToday->where('branch_id', $branchId);
        }

        $todaySalesVal = max(0, (float)$qSalesToday->sum('net_amount') - (float)$qSaleReturnsToday->sum('net_amount'));
        $monthSalesVal = max(0, (float)$qSalesMonth->sum('net_amount') - (float)$qSaleReturnsMonth->sum('net_amount'));
        $todayPurchasesVal = max(0, (float)$qPurchasesToday->sum('net_amount') - (float)$qPurchaseReturnsToday->sum('net_amount'));
        $todayExpensesVal = (float)$qExpensesToday->sum('amount');
        $todayIncomesVal = (float)$qIncomesToday->sum('amount');
        $todayReceiptsVal = (float)$qReceiptsToday->sum('amount');
        $todayPaymentsVal = (float)$qPaymentsToday->sum('amount');
        $todayNetProfit = ($todaySalesVal + $todayIncomesVal) - ($todayPurchasesVal + $todayExpensesVal);

        // 2. Receivables and Payables
        $customerLedgers = DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->groupBy('customer_id')
            ->select('customer_id', DB::raw('SUM(debit) - SUM(credit) as net_balance'))
            ->get();

        $customerReceivables = 0.0;
        $customerPayables = 0.0;
        foreach ($customerLedgers as $cl) {
            $bal = (float)$cl->net_balance;
            if ($bal > 0) {
                $customerReceivables += $bal;
            } elseif ($bal < 0) {
                $customerPayables += abs($bal);
            }
        }

        $vendorLedgers = DB::table('vendor_ledger')
            ->where('tenant_id', $tenantId)
            ->groupBy('vendor_id')
            ->select('vendor_id', DB::raw('SUM(credit) - SUM(debit) as net_balance'))
            ->get();

        $vendorPayables = 0.0;
        $vendorReceivables = 0.0;
        foreach ($vendorLedgers as $vl) {
            $bal = (float)$vl->net_balance;
            if ($bal > 0) {
                $vendorPayables += $bal;
            } elseif ($bal < 0) {
                $vendorReceivables += abs($bal);
            }
        }

        $totalReceivables = round($customerReceivables + $vendorReceivables, 2);
        $totalPayables = round($vendorPayables + $customerPayables, 2);

        // 3. Cash & Bank Balances
        $cashBalance = (float)DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->sum('current_balance');
        $bankBalance = (float)DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'bank')->sum('current_balance');

        // Master entity counts
        $customerCount = DB::table('customers')->where('tenant_id', $tenantId)->where('status', 'active')->count();
        $vendorCount = DB::table('vendors')->where('tenant_id', $tenantId)->where('status', 'active')->count();
        $productCount = DB::table('products')->where('tenant_id', $tenantId)->where('status', 'active')->count();

        // 4. Daily Trend (Last 14 Days) for Mobile Charts
        $dailyTrend = [];
        for ($d = 13; $d >= 0; $d--) {
            $dt = date('Y-m-d', strtotime("-{$d} days"));
            $label = date('d M', strtotime($dt));

            $dsQ = DB::table('sales')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('sale_date', $dt);
            $dsrQ = DB::table('sale_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $dt);
            $dpQ = DB::table('purchases')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('purchase_date', $dt);
            $dprQ = DB::table('purchase_returns')->where('tenant_id', $tenantId)->where('status', 'posted')->whereDate('return_date', $dt);

            if ($branchId) {
                $dsQ->where('branch_id', $branchId);
                $dsrQ->where('branch_id', $branchId);
                $dpQ->where('branch_id', $branchId);
                $dprQ->where('branch_id', $branchId);
            }

            $dailySales = max(0, (float)$dsQ->sum('net_amount') - (float)$dsrQ->sum('net_amount'));
            $dailyPurchases = max(0, (float)$dpQ->sum('net_amount') - (float)$dprQ->sum('net_amount'));

            $dailyTrend[] = [
                'date' => $dt,
                'label' => $label,
                'sales' => round($dailySales, 2),
                'purchases' => round($dailyPurchases, 2),
            ];
        }

        // 5. Monthly Comparison (Last 6 Months)
        $monthlyComparison = [];
        for ($i = 5; $i >= 0; $i--) {
            $monthStart = date('Y-m-01', strtotime("-{$i} months"));
            $monthEnd = date('Y-m-t', strtotime("-{$i} months"));
            $label = date('M Y', strtotime($monthStart));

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

            $monthlySales = max(0, (float)$msQ->sum('net_amount') - (float)$msrQ->sum('net_amount'));
            $monthlyPurchases = max(0, (float)$mpQ->sum('net_amount') - (float)$mprQ->sum('net_amount'));

            $monthlyComparison[] = [
                'month' => $monthStart,
                'label' => $label,
                'sales' => round($monthlySales, 2),
                'purchases' => round($monthlyPurchases, 2),
            ];
        }

        // 6. Top 5 Selling Products
        $topProductsQuery = DB::table('sale_items as si')
            ->join('sales as s', 'si.sale_id', '=', 's.id')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->select('p.id', 'p.name', 'p.sku', DB::raw('SUM(si.quantity) as total_qty'), DB::raw('SUM(si.subtotal) as total_revenue'))
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'posted');

        if ($branchId) {
            $topProductsQuery->where('s.branch_id', $branchId);
        }

        $topProducts = $topProductsQuery->groupBy('p.id', 'p.name', 'p.sku')
            ->orderByDesc('total_revenue')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'quantity_sold' => (float)$item->total_qty,
                    'revenue' => round((float)$item->total_revenue, 2),
                ];
            });

        // 7. Recent 5 Sales Invoices
        $recentSalesQuery = DB::table('sales as s')
            ->leftJoin('customers as c', 's.customer_id', '=', 'c.id')
            ->select('s.id', 's.invoice_no', 's.sale_date', 's.net_amount', 's.paid_amount', 's.due_amount', 's.payment_status', 's.status', 'c.name as customer_name')
            ->where('s.tenant_id', $tenantId)
            ->where('s.status', 'posted');

        if ($branchId) {
            $recentSalesQuery->where('s.branch_id', $branchId);
        }

        $recentSales = $recentSalesQuery->orderByDesc('s.id')
            ->limit(5)
            ->get()
            ->map(function ($s) {
                return [
                    'id' => $s->id,
                    'invoice_no' => $s->invoice_no,
                    'customer_name' => $s->customer_name ?: 'Walk-in Customer',
                    'date' => $s->sale_date,
                    'amount' => round((float)$s->net_amount, 2),
                    'paid_amount' => round((float)$s->paid_amount, 2),
                    'due_amount' => round((float)$s->due_amount, 2),
                    'payment_status' => $s->payment_status,
                ];
            });

        // 8. Recent 5 Purchase Orders
        $recentPurchasesQuery = DB::table('purchases as p')
            ->leftJoin('vendors as v', 'p.vendor_id', '=', 'v.id')
            ->select('p.id', 'p.purchase_no', 'p.purchase_date', 'p.net_amount', 'p.paid_amount', 'p.due_amount', 'p.payment_status', 'p.status', 'v.name as vendor_name')
            ->where('p.tenant_id', $tenantId)
            ->where('p.status', 'posted');

        if ($branchId) {
            $recentPurchasesQuery->where('p.branch_id', $branchId);
        }

        $recentPurchases = $recentPurchasesQuery->orderByDesc('p.id')
            ->limit(5)
            ->get()
            ->map(function ($p) {
                return [
                    'id' => $p->id,
                    'purchase_no' => $p->purchase_no,
                    'vendor_name' => $p->vendor_name ?: 'Unknown Vendor',
                    'date' => $p->purchase_date,
                    'amount' => round((float)$p->net_amount, 2),
                    'paid_amount' => round((float)$p->paid_amount, 2),
                    'due_amount' => round((float)$p->due_amount, 2),
                    'payment_status' => $p->payment_status,
                ];
            });

        // 9. Low Stock Alert Items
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
            ->where('p.status', 'active')
            ->whereRaw('COALESCE(pb.branch_stock, 0) <= p.reorder_level')
            ->limit(5)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'sku' => $item->sku,
                    'reorder_level' => (float)$item->reorder_level,
                    'current_stock' => (float)$item->current_stock,
                    'unit' => $item->unit_name ?: 'Units',
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'currency' => $currency,
                'active_branch' => $activeBranch ? [
                    'id' => $activeBranch->id,
                    'name' => $activeBranch->name,
                    'code' => $activeBranch->branch_code,
                    'city' => $activeBranch->city,
                ] : null,
                'is_all_branches' => ($branchId === null),
                'accessible_branches' => $accessibleBranches,
                'kpis' => [
                    'today_sales' => round($todaySalesVal, 2),
                    'month_sales' => round($monthSalesVal, 2),
                    'today_purchases' => round($todayPurchasesVal, 2),
                    'today_expenses' => round($todayExpensesVal, 2),
                    'today_incomes' => round($todayIncomesVal, 2),
                    'today_net_profit' => round($todayNetProfit, 2),
                    'today_receipts' => round($todayReceiptsVal, 2),
                    'today_payments' => round($todayPaymentsVal, 2),
                    'total_receivables' => $totalReceivables,
                    'total_payables' => $totalPayables,
                    'cash_balance' => round($cashBalance, 2),
                    'bank_balance' => round($bankBalance, 2),
                ],
                'counts' => [
                    'customers' => $customerCount,
                    'vendors' => $vendorCount,
                    'products' => $productCount,
                ],
                'charts' => [
                    'daily_trend' => $dailyTrend,
                    'monthly_comparison' => $monthlyComparison,
                ],
                'top_products' => $topProducts,
                'recent_sales' => $recentSales,
                'recent_purchases' => $recentPurchases,
                'low_stock_alerts' => $lowStockItems,
            ]
        ], 200);
    }
}
