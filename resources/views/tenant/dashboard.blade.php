@extends('layouts.app')

@section('title', 'Executive Dashboard & Analytics — Hissab')

@section('content')
<!-- Header Banner -->
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0 text-dark">Executive Business Dashboard</h3>
        <p class="text-muted m-0">
            Real-time multi-tenant financial overview for 
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">{{ $activeBranch ? $activeBranch->name : 'All Branches' }}</span>
        </p>
    </div>
    <div class="d-flex gap-2 align-items-center">
        <span class="badge bg-white text-dark shadow-sm border px-3 py-2 fs-6">
            <i class="fa-solid fa-calendar-day text-primary me-2"></i> {{ date('l, d M Y') }}
        </span>
    </div>
</div>

<!-- Quick Action Shortcuts -->
<div class="card shadow-sm border-0 mb-4 bg-white">
    <div class="card-body p-3">
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="fw-bold text-muted small text-uppercase me-2"><i class="fa-solid fa-bolt text-warning me-1"></i> Quick Actions:</span>
            <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary btn-sm fw-bold">
                <i class="fa-solid fa-cart-plus me-1"></i> POS / New Sale
            </a>
            <a href="{{ route('tenant.purchases.create') }}" class="btn btn-outline-primary btn-sm fw-bold">
                <i class="fa-solid fa-cart-flatbed me-1"></i> New Purchase Order
            </a>
            <a href="{{ route('tenant.cash-receipts.create') }}" class="btn btn-outline-success btn-sm fw-bold">
                <i class="fa-solid fa-circle-arrow-down me-1"></i> Cash Receipt (CRV)
            </a>
            <a href="{{ route('tenant.cash-payments.create') }}" class="btn btn-outline-danger btn-sm fw-bold">
                <i class="fa-solid fa-circle-arrow-up me-1"></i> Cash Payment (CPV)
            </a>
            <a href="{{ route('tenant.expenses.create') }}" class="btn btn-outline-dark btn-sm fw-bold">
                <i class="fa-solid fa-receipt me-1"></i> Record Expense
            </a>
            <a href="{{ route('tenant.incomes.create') }}" class="btn btn-outline-info btn-sm fw-bold">
                <i class="fa-solid fa-circle-dollar-to-slot me-1"></i> Direct Income
            </a>
            <a href="{{ route('tenant.cash-accounts.index') }}" class="btn btn-outline-success btn-sm fw-bold ms-auto">
                <i class="fa-solid fa-money-bill-wave me-1"></i> Cash Accounts
            </a>
            <a href="{{ route('tenant.bank-accounts.index') }}" class="btn btn-outline-primary btn-sm fw-bold">
                <i class="fa-solid fa-building-columns me-1"></i> Bank Accounts
            </a>
        </div>
    </div>
</div>

<!-- Key Business Performance Metrics (4 Columns Grid) -->
<div class="row g-3 mb-4">
    <!-- Today's Sales -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small text-uppercase fw-bold">Today's Sales</span>
                <span class="badge bg-primary-subtle text-primary"><i class="fa-solid fa-cart-shopping me-1"></i> POS</span>
            </div>
            <h3 class="fw-bold text-dark m-0">PKR {{ number_format($stats['today_sales'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between small text-muted">
                <span>Monthly (MTD):</span>
                <strong class="text-primary">PKR {{ number_format($stats['month_sales'], 2) }}</strong>
            </div>
        </div>
    </div>

    <!-- Today's Purchases -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small text-uppercase fw-bold">Today's Purchases</span>
                <span class="badge bg-info-subtle text-info"><i class="fa-solid fa-bag-shopping me-1"></i> Orders</span>
            </div>
            <h3 class="fw-bold text-dark m-0">PKR {{ number_format($stats['today_purchases'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between small text-muted">
                <span>Total Acquired Inventory</span>
            </div>
        </div>
    </div>

    <!-- Operating Expenses & Direct Income -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-warning bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small text-uppercase fw-bold">Today's Expenses</span>
                <span class="badge bg-warning-subtle text-warning"><i class="fa-solid fa-receipt me-1"></i> Cost</span>
            </div>
            <h3 class="fw-bold text-dark m-0">PKR {{ number_format($stats['today_expenses'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between small text-muted">
                <span>Direct Income:</span>
                <strong class="text-success">PKR {{ number_format($stats['today_incomes'], 2) }}</strong>
            </div>
        </div>
    </div>

    <!-- Today's Net Operating Profit -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 {{ $stats['today_net_profit'] >= 0 ? 'border-success' : 'border-danger' }} bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small text-uppercase fw-bold">Today's Net Profit</span>
                <span class="badge bg-{{ $stats['today_net_profit'] >= 0 ? 'success' : 'danger' }}-subtle text-{{ $stats['today_net_profit'] >= 0 ? 'success' : 'danger' }}">
                    <i class="fa-solid fa-scale-balanced me-1"></i> Net
                </span>
            </div>
            <h3 class="fw-bold m-0 {{ $stats['today_net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">
                PKR {{ number_format($stats['today_net_profit'], 2) }}
            </h3>
            <div class="mt-2 pt-2 border-top d-flex justify-content-between small text-muted">
                <span>Sales + Income - (Purchases + Expenses)</span>
            </div>
        </div>
    </div>
</div>

<!-- Financial Balances & Total Outstanding Ledgers (4 Columns Grid) -->
<div class="row g-3 mb-4">
    <!-- Cash In Hand -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small text-uppercase fw-bold"><i class="fa-solid fa-money-bill-wave text-success me-1"></i> Cash In Hand</span>
                <a href="{{ route('tenant.cash-accounts.index') }}" class="btn btn-xs btn-outline-success py-0 px-2 fw-bold" style="font-size: 0.75rem;">Manage</a>
            </div>
            <h3 class="fw-bold text-success m-0">PKR {{ number_format($stats['cash_balance'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top">
                @forelse($cashAccountsList as $cAcc)
                    <div class="d-flex justify-content-between small text-muted">
                        <span class="text-truncate" style="max-width: 130px;">{{ $cAcc->account_name }}:</span>
                        <strong class="text-dark">PKR {{ number_format($cAcc->current_balance, 2) }}</strong>
                    </div>
                @empty
                    <span class="small text-muted">0 Cash Accounts</span>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Cash In Bank -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small text-uppercase fw-bold"><i class="fa-solid fa-building-columns text-primary me-1"></i> Cash In Bank</span>
                <a href="{{ route('tenant.bank-accounts.index') }}" class="btn btn-xs btn-outline-primary py-0 px-2 fw-bold" style="font-size: 0.75rem;">Manage</a>
            </div>
            <h3 class="fw-bold text-primary m-0">PKR {{ number_format($stats['bank_balance'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top">
                @forelse($bankAccountsList as $bAcc)
                    <div class="d-flex justify-content-between small text-muted">
                        <span class="text-truncate" style="max-width: 130px;">{{ $bAcc->account_name }}:</span>
                        <strong class="text-dark">PKR {{ number_format($bAcc->current_balance, 2) }}</strong>
                    </div>
                @empty
                    <span class="small text-muted">0 Bank Accounts</span>
                @endforelse
            </div>
        </div>
    </div>

    <!-- Total Receivables (Combined Customer & Vendor Receivables) -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small text-uppercase fw-bold"><i class="fa-solid fa-arrow-down-left-and-arrow-up-right text-info me-1"></i> Total Receivables</span>
                <a href="{{ route('tenant.reports.customer-ledger') }}" class="btn btn-xs btn-outline-info py-0 px-2 fw-bold" style="font-size: 0.75rem;">Report</a>
            </div>
            <h3 class="fw-bold text-dark m-0">PKR {{ number_format($stats['total_receivables'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top small text-muted">
                <span>Combined total money owed to business (Customer dues + Vendor advance)</span>
            </div>
        </div>
    </div>

    <!-- Total Payables (Combined Vendor & Customer Payables) -->
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger bg-white h-100">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span class="text-muted small text-uppercase fw-bold"><i class="fa-solid fa-hand-holding-dollar text-danger me-1"></i> Total Payables</span>
                <a href="{{ route('tenant.reports.vendor-ledger') }}" class="btn btn-xs btn-outline-danger py-0 px-2 fw-bold" style="font-size: 0.75rem;">Report</a>
            </div>
            <h3 class="fw-bold text-dark m-0">PKR {{ number_format($stats['total_payables'], 2) }}</h3>
            <div class="mt-2 pt-2 border-top small text-muted">
                <span>Combined total money owed by business (Vendor dues + Customer advance)</span>
            </div>
        </div>
    </div>
</div>

<!-- Analytical Charts Row 1 -->
<div class="row g-4 mb-4">
    <!-- Chart 1: 7-Day Revenue vs Collections Trend Multi-Line Chart -->
    <div class="col-md-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-primary"><i class="fa-solid fa-chart-line me-2"></i> 7-Day Revenue vs Collections Trend</h5>
                <span class="badge bg-light text-muted border">Daily Movement</span>
            </div>
            <div class="card-body p-3">
                <canvas id="sevenDaysTrendChart" style="max-height: 260px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 2: Operating Expenses Breakdown Doughnut -->
    <div class="col-md-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-pie-chart me-2"></i> Expenses Breakdown</h5>
                <span class="badge bg-light text-muted border">By Category</span>
            </div>
            <div class="card-body p-3">
                <canvas id="expenseDistributionChart" style="max-height: 260px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Analytical Charts Row 2 -->
<div class="row g-4 mb-4">
    <!-- Chart 3: Monthly Sales vs Purchases Grouped Bar -->
    <div class="col-md-7">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-success"><i class="fa-solid fa-chart-column me-2"></i> Monthly Sales vs Purchases (Last 6 Months)</h5>
            </div>
            <div class="card-body p-3">
                <canvas id="monthlyComparisonChart" style="max-height: 260px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 4: Top Best Selling Products Horizontal Bar -->
    <div class="col-md-5">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-info"><i class="fa-solid fa-trophy me-2 text-warning"></i> Top 5 Best-Selling Products</h5>
            </div>
            <div class="card-body p-3">
                <canvas id="topProductsChart" style="max-height: 260px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Operational Activity Stream & Low Stock Warning -->
<div class="row g-4">
    <!-- Low Stock Warning Table -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-danger"><i class="fa-solid fa-triangle-exclamation me-2"></i> Low Stock Warning</h5>
                <span class="badge bg-danger">{{ $stats['low_stock_count'] }} Alert</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Product</th>
                                <th>Stock</th>
                                <th>Reorder</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($lowStockProducts as $p)
                                <tr>
                                    <td>
                                        <div class="fw-bold">{{ $p->name }}</div>
                                        <code class="small text-muted">{{ $p->sku }}</code>
                                    </td>
                                    <td><span class="badge bg-danger fs-6">{{ number_format($p->current_stock, 2) }}</span></td>
                                    <td class="text-muted">{{ number_format($p->reorder_level, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">All product stocks are healthy!</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Sales Invoices -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-primary"><i class="fa-solid fa-file-invoice-dollar me-2"></i> Recent Sales</h5>
                <a href="{{ route('tenant.sales.index') }}" class="btn btn-outline-primary btn-xs py-0 px-2 fw-bold">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentSales as $s)
                                <tr>
                                    <td><a href="{{ route('tenant.sales.show', $s->id) }}" class="fw-bold text-decoration-none">{{ $s->invoice_no }}</a></td>
                                    <td class="small">{{ $s->customer_name }}</td>
                                    <td class="fw-bold text-primary">PKR {{ number_format($s->net_amount, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">No recent sales records.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Financial Ledger Activity Stream -->
    <div class="col-md-4">
        <div class="card shadow-sm border-0 h-100">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-receipt me-2 text-info"></i> Financial Activity Stream</h5>
                <a href="{{ route('tenant.reports.cash-book') }}" class="btn btn-outline-dark btn-xs py-0 px-2 fw-bold">Cash Book</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Voucher #</th>
                                <th>Account</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTransactions as $ft)
                                <tr>
                                    <td>
                                        <div class="fw-bold text-dark small">{{ $ft->voucher_no }}</div>
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ date('d M Y', strtotime($ft->transaction_date)) }}</div>
                                    </td>
                                    <td class="small text-truncate" style="max-width: 100px;">{{ $ft->account_name ?: 'Ledger' }}</td>
                                    <td>
                                        @if($ft->debit > 0)
                                            <span class="text-success fw-bold small">+PKR {{ number_format($ft->debit, 2) }}</span>
                                        @else
                                            <span class="text-danger fw-bold small">-PKR {{ number_format($ft->credit, 2) }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">No financial activity recorded yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // 1. 7-Day Revenue vs Collections Trend (Multi-Line Chart)
    const ctxTrend = document.getElementById('sevenDaysTrendChart').getContext('2d');
    new Chart(ctxTrend, {
        type: 'line',
        data: {
            labels: {!! json_encode($sevenDaysTrend['labels']) !!},
            datasets: [
                {
                    label: 'Net Sales Invoiced (PKR)',
                    data: {!! json_encode($sevenDaysTrend['sales']) !!},
                    borderColor: '#2563eb',
                    backgroundColor: 'rgba(37, 99, 235, 0.08)',
                    tension: 0.3,
                    fill: true,
                    pointRadius: 4
                },
                {
                    label: 'Cash Receipts Collected (PKR)',
                    data: {!! json_encode($sevenDaysTrend['receipts']) !!},
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    tension: 0.3,
                    fill: true,
                    pointRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });

    // 2. Expenses Breakdown Doughnut
    const ctxExp = document.getElementById('expenseDistributionChart').getContext('2d');
    new Chart(ctxExp, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($expenseDistribution->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($expenseDistribution->pluck('total_amount')) !!},
                backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#8b5cf6', '#64748b']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom' } }
        }
    });

    // 3. Monthly Sales vs Purchases Grouped Bar
    const ctxMonthly = document.getElementById('monthlyComparisonChart').getContext('2d');
    new Chart(ctxMonthly, {
        type: 'bar',
        data: {
            labels: {!! json_encode($monthlyComparison['labels']) !!},
            datasets: [
                {
                    label: 'Sales Revenue (PKR)',
                    data: {!! json_encode($monthlyComparison['sales']) !!},
                    backgroundColor: '#10b981',
                    borderRadius: 4
                },
                {
                    label: 'Purchases Cost (PKR)',
                    data: {!! json_encode($monthlyComparison['purchases']) !!},
                    backgroundColor: '#3b82f6',
                    borderRadius: 4
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { beginAtZero: true } }
        }
    });

    // 4. Top 5 Best-Selling Products Horizontal Bar
    const ctxTop = document.getElementById('topProductsChart').getContext('2d');
    new Chart(ctxTop, {
        type: 'bar',
        data: {
            labels: {!! json_encode($topProducts->pluck('name')) !!},
            datasets: [{
                label: 'Quantity Sold',
                data: {!! json_encode($topProducts->pluck('total_qty')) !!},
                backgroundColor: '#8b5cf6',
                borderRadius: 4
            }]
        },
        options: {
            indexAxis: 'y',
            responsive: true,
            maintainAspectRatio: false,
            scales: { x: { beginAtZero: true } }
        }
    });
</script>
@endsection
