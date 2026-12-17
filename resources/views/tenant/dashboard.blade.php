@extends('layouts.app')

@section('title', 'Executive Dashboard — Hissab')

@section('content')
<!-- Top Header & Quick Action Row -->
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold m-0 text-dark">Executive Dashboard</h2>
        <p class="text-muted m-0 small">
            Welcome back, <strong>{{ auth()->user()->name }}</strong>
            @if($activeBranch)
                | Active Branch: <span class="badge bg-teal" style="background-color: #007a78;">{{ $activeBranch->name }}</span>
            @endif
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('tenant.sales.create') }}" class="btn btn-sm btn-primary fw-bold">
            <i class="fa-solid fa-plus me-1"></i> New Sale
        </a>
        <a href="{{ route('tenant.purchases.create') }}" class="btn btn-sm btn-outline-primary fw-bold">
            <i class="fa-solid fa-cart-flatbed me-1"></i> New Purchase
        </a>
        <a href="{{ route('tenant.expenses.create') }}" class="btn btn-sm btn-outline-danger fw-bold">
            <i class="fa-solid fa-receipt me-1"></i> Add Expense
        </a>
        <a href="{{ route('tenant.reports.cash-book') }}" class="btn btn-sm btn-outline-dark fw-bold">
            <i class="fa-solid fa-book me-1"></i> Cash Book
        </a>
    </div>
</div>

<!-- 8 KPI Cards Grid (4x2) -->
<div class="row g-3 mb-4">
    <!-- 1. Total Sales -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-teal">
                    <i class="fa-solid fa-cart-shopping"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Monthly Sales</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['month_sales'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <span>Today's Sales:</span>
                <strong class="text-teal" style="color: #007a78;">PKR {{ number_format($stats['today_sales'], 0) }}</strong>
            </div>
        </div>
    </div>

    <!-- 2. Total Purchases -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-blue">
                    <i class="fa-solid fa-bag-shopping"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Today's Purchases</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['today_purchases'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <span>Purchase Bills</span>
                <a href="{{ route('tenant.purchases.index') }}" class="text-primary fw-bold text-decoration-none">View All</a>
            </div>
        </div>
    </div>

    <!-- 3. Receivables -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-yellow">
                    <i class="fa-solid fa-user-check"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Receivables</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['total_receivables'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <span>Customer Dues</span>
                <a href="{{ route('tenant.reports.receivables') }}" class="text-warning fw-bold text-decoration-none">Summary</a>
            </div>
        </div>
    </div>

    <!-- 4. Payables -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-red">
                    <i class="fa-solid fa-credit-card"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Payables</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['total_payables'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <span>Supplier Dues</span>
                <a href="{{ route('tenant.reports.payables') }}" class="text-danger fw-bold text-decoration-none">Summary</a>
            </div>
        </div>
    </div>

    <!-- 5. Cash In Hand -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-teal">
                    <i class="fa-solid fa-money-bill-wave"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Cash In Hand</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['cash_balance'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <a href="{{ route('tenant.cash-accounts.index') }}" class="text-muted text-decoration-none">Manage</a>
                <a href="{{ route('tenant.reports.cash-book') }}" class="text-primary fw-bold text-decoration-none">Cash Book</a>
            </div>
        </div>
    </div>

    <!-- 6. Cash In Bank -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-blue">
                    <i class="fa-solid fa-building-columns"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Cash In Bank</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['bank_balance'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <a href="{{ route('tenant.bank-accounts.index') }}" class="text-muted text-decoration-none">Manage</a>
                <a href="{{ route('tenant.reports.bank-book') }}" class="text-primary fw-bold text-decoration-none">Bank Book</a>
            </div>
        </div>
    </div>

    <!-- 7. Today's Expenses -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-yellow">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Today's Expenses</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['today_expenses'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <span>Direct Income:</span>
                <strong class="text-teal" style="color: #007a78;">PKR {{ number_format($stats['today_incomes'], 0) }}</strong>
            </div>
        </div>
    </div>

    <!-- 8. Today's Net Profit -->
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm h-100 p-3 bg-white rounded-3">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-circle kpi-icon-teal">
                    <i class="fa-solid fa-scale-balanced"></i>
                </div>
                <div>
                    <span class="text-muted small fw-bold">Today's Net Profit</span>
                    <h4 class="fw-bold text-dark m-0">PKR {{ number_format($stats['today_net_profit'], 0) }}</h4>
                </div>
            </div>
            <div class="mt-3 pt-2 border-top d-flex justify-content-between text-muted small">
                <span>(Sales + Inc) - (Pur + Exp)</span>
            </div>
        </div>
    </div>
</div>

<!-- Row 1: Primary Trends & Comparison Charts (3 Columns) -->
<div class="row g-3 mb-4">
    <!-- Chart 1: Monthly Sales vs Purchases Bar Chart (Col-5) -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0">Monthly Sales vs Purchases <span class="text-muted fw-normal small">(Last 6 Months)</span></h6>
                <div class="d-flex align-items-center gap-2 small">
                    <span class="d-inline-block rounded-circle" style="width: 8px; height: 8px; background-color: #007a78;"></span> Sales
                    <span class="d-inline-block rounded-circle ms-2" style="width: 8px; height: 8px; background-color: #38bdf8;"></span> Purchases
                </div>
            </div>
            <div class="card-body p-3">
                <canvas id="salesPurchasesChart" style="max-height: 220px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 2: 15-Day Daily Sales & Purchases Trend Line Chart (Col-4) -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0">Daily Sales & Purchases <span class="text-muted fw-normal small">(15 Days)</span></h6>
            </div>
            <div class="card-body p-3">
                <canvas id="dailyTrendChart" style="max-height: 220px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Chart 3: Income vs Expense Trend (Col-3) -->
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0">Income vs Expense</h6>
                <div class="d-flex align-items-center gap-2 small">
                    <span class="d-inline-block rounded-circle" style="width: 8px; height: 8px; background-color: #013463;"></span> Inc
                    <span class="d-inline-block rounded-circle ms-1" style="width: 8px; height: 8px; background-color: #e71e25;"></span> Exp
                </div>
            </div>
            <div class="card-body p-3">
                <canvas id="incomeExpenseChart" style="max-height: 220px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Row 2: Category Distribution & Top Products (3 Columns) -->
<div class="row g-3 mb-4">
    <!-- Chart 4: Category Sales Revenue Distribution -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0">Sales by Product Category</h6>
            </div>
            <div class="card-body p-3">
                @if(count($categorySales) > 0)
                    <canvas id="categorySalesChart" style="max-height: 210px;"></canvas>
                @else
                    <div class="text-center py-4 my-auto">
                        <i class="fa-solid fa-chart-pie text-muted opacity-50 display-6 mb-2"></i>
                        <p class="text-muted small m-0">No category sales recorded yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Chart 5: Expense Breakdown by Category -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0">Expenses by Category</h6>
            </div>
            <div class="card-body p-3">
                @if(count($expenseCategories) > 0)
                    <canvas id="expenseCategoryChart" style="max-height: 210px;"></canvas>
                @else
                    <div class="text-center py-4 my-auto">
                        <i class="fa-solid fa-chart-line text-muted opacity-50 display-6 mb-2"></i>
                        <p class="text-muted small m-0">No expense categories recorded yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Widget 1: Top Selling Products -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0">Top Products <span class="text-muted fw-normal small">(By Sales)</span></h6>
                <span class="text-muted small fw-bold">Amount</span>
            </div>
            <div class="card-body p-3 d-flex flex-column justify-content-center">
                @if(count($topProducts) > 0)
                    <div class="list-group list-group-flush">
                        @foreach($topProducts as $tp)
                            <div class="list-group-item px-0 d-flex justify-content-between align-items-center border-bottom-0 py-2">
                                <div>
                                    <strong class="text-dark small d-block">{{ $tp->name }}</strong>
                                    <span class="text-muted extra-small" style="font-size: 0.75rem;">Qty: {{ number_format($tp->total_qty, 2) }}</span>
                                </div>
                                <span class="fw-bold text-teal small" style="color: #007a78;">PKR {{ number_format($tp->total_amount, 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="text-center py-4 my-auto">
                        <i class="fa-solid fa-box-open text-muted opacity-50 display-6 mb-2"></i>
                        <p class="text-muted small m-0">No product sales recorded yet.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Row 3: Operations Data Tables & Activity Feeds (3 Columns) -->
<div class="row g-3">
    <!-- Feed 1: Recent Sales Invoices -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-file-invoice text-primary me-1"></i> Recent Sales Invoices</h6>
                <a href="{{ route('tenant.sales.index') }}" class="small fw-bold text-primary text-decoration-none">View All</a>
            </div>
            <div class="card-body p-3">
                @if(count($recentSales) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Invoice #</th>
                                    <th>Customer</th>
                                    <th class="text-end">Net Amt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentSales as $rs)
                                    <tr>
                                        <td><a href="{{ route('tenant.sales.show', $rs->id) }}" class="fw-bold text-decoration-none">{{ $rs->invoice_no }}</a></td>
                                        <td>{{ Str::limit($rs->customer_name, 15) }}</td>
                                        <td class="text-end fw-bold text-primary">PKR {{ number_format($rs->net_amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4">
                        <p class="text-muted small m-0">No sales invoices recorded.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Feed 2: Recent Purchase Orders -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-cart-flatbed text-info me-1"></i> Recent Purchases</h6>
                <a href="{{ route('tenant.purchases.index') }}" class="small fw-bold text-primary text-decoration-none">View All</a>
            </div>
            <div class="card-body p-3">
                @if(count($recentPurchases) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Order #</th>
                                    <th>Vendor</th>
                                    <th class="text-end">Net Amt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($recentPurchases as $rp)
                                    <tr>
                                        <td><a href="{{ route('tenant.purchases.show', $rp->id) }}" class="fw-bold text-decoration-none">{{ $rp->purchase_no }}</a></td>
                                        <td>{{ Str::limit($rp->vendor_name, 15) }}</td>
                                        <td class="text-end fw-bold text-danger">PKR {{ number_format($rp->net_amount, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4">
                        <p class="text-muted small m-0">No purchase orders recorded.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- Widget 2: Low Stock Inventory Alerts -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-white rounded-3">
            <div class="card-header bg-white border-0 pt-3 pb-0 px-3 d-flex justify-content-between align-items-center">
                <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-triangle-exclamation text-danger me-1"></i> Low Stock Alerts</h6>
                <a href="{{ route('tenant.reports.stock') }}?low_stock_only=1" class="small fw-bold text-danger text-decoration-none">Stock Report</a>
            </div>
            <div class="card-body p-3">
                @if(count($lowStockItems) > 0)
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0" style="font-size: 0.85rem;">
                            <thead class="table-light">
                                <tr>
                                    <th>Product</th>
                                    <th class="text-end">Stock</th>
                                    <th class="text-end">Reorder</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($lowStockItems as $lsi)
                                    <tr>
                                        <td><strong class="text-dark">{{ $lsi->name }}</strong></td>
                                        <td class="text-end text-danger fw-bold">{{ number_format($lsi->current_stock, 2) }} {{ $lsi->unit_name }}</td>
                                        <td class="text-end text-muted">{{ number_format($lsi->reorder_level, 2) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4">
                        <i class="fa-solid fa-circle-check text-success display-6 mb-2"></i>
                        <p class="text-muted small m-0">All stock levels are above reorder limits!</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@section('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // 1. Sales & Purchases Grouped Bar Chart (6 Months)
    const ctxSP = document.getElementById('salesPurchasesChart').getContext('2d');
    new Chart(ctxSP, {
        type: 'bar',
        data: {
            labels: {!! json_encode($monthlyComparison['labels']) !!},
            datasets: [
                {
                    label: 'Sales',
                    data: {!! json_encode($monthlyComparison['sales']) !!},
                    backgroundColor: '#007a78',
                    borderRadius: 4,
                    barPercentage: 0.6
                },
                {
                    label: 'Purchases',
                    data: {!! json_encode($monthlyComparison['purchases']) !!},
                    backgroundColor: '#38bdf8',
                    borderRadius: 4,
                    barPercentage: 0.6
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(val) {
                            return val >= 1000000 ? (val/1000000) + 'M' : (val >= 1000 ? (val/1000) + 'K' : val);
                        }
                    }
                }
            }
        }
    });

    // 2. 15-Day Daily Sales & Purchases Trend Line Chart
    const ctxDT = document.getElementById('dailyTrendChart').getContext('2d');
    new Chart(ctxDT, {
        type: 'line',
        data: {
            labels: {!! json_encode($dailyTrend['labels']) !!},
            datasets: [
                {
                    label: 'Daily Sales',
                    data: {!! json_encode($dailyTrend['sales']) !!},
                    borderColor: '#013463',
                    backgroundColor: 'rgba(1, 52, 99, 0.08)',
                    tension: 0.3,
                    pointRadius: 3
                },
                {
                    label: 'Daily Purchases',
                    data: {!! json_encode($dailyTrend['purchases']) !!},
                    borderColor: '#38bdf8',
                    backgroundColor: 'rgba(56, 189, 248, 0.05)',
                    tension: 0.3,
                    pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(val) {
                            return val >= 1000 ? (val/1000) + 'K' : val;
                        }
                    }
                }
            }
        }
    });

    // 3. Income vs Expense Line Chart
    const ctxIE = document.getElementById('incomeExpenseChart').getContext('2d');
    new Chart(ctxIE, {
        type: 'line',
        data: {
            labels: {!! json_encode($incomeVsExpense['labels']) !!},
            datasets: [
                {
                    label: 'Income',
                    data: {!! json_encode($incomeVsExpense['income']) !!},
                    borderColor: '#013463',
                    backgroundColor: 'rgba(1, 52, 99, 0.08)',
                    tension: 0.3,
                    pointRadius: 3
                },
                {
                    label: 'Expense',
                    data: {!! json_encode($incomeVsExpense['expense']) !!},
                    borderColor: '#e71e25',
                    backgroundColor: 'rgba(231, 30, 37, 0.08)',
                    tension: 0.3,
                    pointRadius: 3
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                x: { grid: { display: false } },
                y: {
                    beginAtZero: true,
                    grid: { color: '#f1f5f9' },
                    ticks: {
                        callback: function(val) {
                            return val >= 1000 ? (val/1000) + 'K' : val;
                        }
                    }
                }
            }
        }
    });

    // 4. Category-wise Sales Chart (Doughnut)
    @if(count($categorySales) > 0)
    const ctxCS = document.getElementById('categorySalesChart').getContext('2d');
    new Chart(ctxCS, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($categorySales->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($categorySales->pluck('total_amount')) !!},
                backgroundColor: ['#013463', '#e71e25', '#0284c7', '#f59e0b', '#8b5cf6', '#10b981']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });
    @endif

    // 5. Expenses by Category Chart (Doughnut)
    @if(count($expenseCategories) > 0)
    const ctxEC = document.getElementById('expenseCategoryChart').getContext('2d');
    new Chart(ctxEC, {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($expenseCategories->pluck('name')) !!},
            datasets: [{
                data: {!! json_encode($expenseCategories->pluck('total_amount')) !!},
                backgroundColor: ['#ef4444', '#f59e0b', '#3b82f6', '#10b981', '#6366f1', '#84cc16']
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 11 } } }
            }
        }
    });
    @endif
</script>
@endsection
