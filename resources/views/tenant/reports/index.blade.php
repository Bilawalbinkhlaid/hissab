@extends('layouts.app')

@section('title', 'Reports & Analytics Directory — Hissab')

@section('styles')
<style>
    /* ==========================================================================
       Reports Section & Pill Layout Styles (Polished & Improvised Grid Design)
       ========================================================================== */

    /* Main Container Card */
    .report-main-card {
        border: 1px solid #cfe6f0;
        border-radius: 12px;
        box-shadow: 0 4px 16px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
        background: #ffffff;
        overflow: hidden;
    }
    
    .report-main-header {
        background: #ffffff;
        border-bottom: 1px solid #e1edf3;
        padding: 18px 24px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 16px;
    }

    /* Quick Filter Tab Pills */
    .quick-filter-bar {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        align-items: center;
        padding-top: 12px;
        border-top: 1px solid #f1f5f9;
        margin-top: 14px;
    }

    .btn-quick-tab {
        border-radius: 50px;
        padding: 5px 14px;
        font-size: 0.82rem;
        font-weight: 600;
        border: 1px solid #cbd5e1;
        background: #ffffff;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        transition: all 0.15s ease;
        cursor: pointer;
        text-decoration: none;
    }

    .btn-quick-tab:hover {
        background: #f8fafc;
        border-color: #94a3b8;
        color: #0f172a;
    }

    .btn-quick-tab.active {
        background: #013463;
        border-color: #013463;
        color: #ffffff;
        box-shadow: 0 2px 6px rgba(1, 52, 99, 0.25);
    }

    /* Accordion Category Bar (Seamless Connection to Body) */
    .report-accordion-group {
        margin-bottom: 16px;
        transition: all 0.2s ease;
    }

    .report-category-bar {
        background: linear-gradient(180deg, #dff2f8 0%, #d1edf6 100%);
        color: #0d4e66;
        font-weight: 700;
        font-size: 1.02rem;
        border: 1px solid #bce1ed;
        border-radius: 8px;
        padding: 13px 22px;
        cursor: pointer;
        display: flex;
        justify-content: space-between;
        align-items: center;
        transition: all 0.2s ease-in-out;
        user-select: none;
    }

    /* When expanded, attach smoothly to the body below it */
    .report-category-bar[aria-expanded="true"] {
        border-radius: 8px 8px 0 0;
        border-bottom: 1px solid #bce1ed;
        background: linear-gradient(180deg, #d8eef6 0%, #c9e8f2 100%);
    }

    .report-category-bar:hover {
        background: linear-gradient(180deg, #d4edf6 0%, #c4e5f0 100%);
        color: #073a4d;
    }

    .cat-icon-circle {
        width: 30px;
        height: 30px;
        border-radius: 6px;
        background: rgba(255, 255, 255, 0.65);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.95rem;
        color: #0d546f;
        margin-right: 10px;
    }

    .category-badge-count {
        background-color: #c5e7f2;
        color: #0b495e;
        border: 1px solid #b2dde9;
        font-size: 0.78rem;
        font-weight: 700;
        padding: 3px 11px;
        border-radius: 50px;
    }

    .report-category-bar .chevron-icon {
        transition: transform 0.25s ease;
        font-size: 0.9rem;
        color: #176582;
    }

    .report-category-bar[aria-expanded="false"] .chevron-icon {
        transform: rotate(-90deg);
    }

    .report-category-bar[aria-expanded="true"] .chevron-icon {
        transform: rotate(0deg);
    }

    /* Category Body Container (Sits seamlessly below header) */
    .report-category-body {
        background: linear-gradient(180deg, #f2fafe 0%, #ebf7fc 100%);
        border: 1px solid #bce1ed;
        border-top: none;
        border-radius: 0 0 8px 8px;
        padding: 22px 24px;
    }

    /* 4-Column Responsive Grid (Uniform Alignment matching Reference) */
    .report-pills-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 16px 20px;
        align-items: center;
    }

    @media (max-width: 1400px) {
        .report-pills-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 992px) {
        .report-pills-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 14px 16px;
        }
    }

    @media (max-width: 576px) {
        .report-category-bar {
            padding: 10px 14px;
            font-size: 0.92rem;
        }
        .report-category-body {
            padding: 14px 12px;
        }
        .report-pills-grid {
            grid-template-columns: 1fr;
            gap: 10px;
        }
        .btn-report-pill {
            padding: 10px 16px !important;
            font-size: 0.88rem !important;
            min-height: 44px !important;
        }
    }

    /* Improvised Pill Buttons (matching reference image, perfected) */
    .btn-report-pill {
        width: 100%;
        min-height: 48px;
        border-radius: 50px;
        padding: 11px 20px;
        font-weight: 600;
        font-size: 0.92rem;
        letter-spacing: 0.2px;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-align: center;
        border: none;
        color: #ffffff !important;
        box-shadow: 0 3px 8px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.28);
        transition: all 0.18s cubic-bezier(0.4, 0, 0.2, 1);
        white-space: normal;
        line-height: 1.25;
        position: relative;
    }

    .btn-report-pill i {
        font-size: 0.95rem;
        margin-right: 8px;
        opacity: 0.95;
        transition: transform 0.15s ease;
    }

    .btn-report-pill:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.18), inset 0 1px 0 rgba(255, 255, 255, 0.38);
        filter: brightness(1.04);
        opacity: 0.98;
    }

    .btn-report-pill:hover i {
        transform: scale(1.15);
    }

    .btn-report-pill:active {
        transform: translateY(0);
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.12);
    }

    /* Vibrant, Saturated Pill Palettes (Harmonized with Reference Screenshot) */
    .pill-blue {
        background: linear-gradient(180deg, #378dbd 0%, #2976a1 100%);
    }
    .pill-blue:hover {
        background: linear-gradient(180deg, #3081ad 0%, #236c96 100%);
    }

    .pill-cyan {
        background: linear-gradient(180deg, #00b8dc 0%, #009ebc 100%);
    }
    .pill-cyan:hover {
        background: linear-gradient(180deg, #00a9cb 0%, #008fa9 100%);
    }

    .pill-green {
        background: linear-gradient(180deg, #05a761 0%, #038c50 100%);
    }
    .pill-green:hover {
        background: linear-gradient(180deg, #049b5b 0%, #027d48 100%);
    }

    .pill-red {
        background: linear-gradient(180deg, #df4a3b 0%, #c4382a 100%);
    }
    .pill-red:hover {
        background: linear-gradient(180deg, #d33f30 0%, #b82f21 100%);
    }

    .pill-teal {
        background: linear-gradient(180deg, #109f98 0%, #0a847e 100%);
    }
    .pill-teal:hover {
        background: linear-gradient(180deg, #0e8d87 0%, #08746e 100%);
    }

    .pill-orange {
        background: linear-gradient(180deg, #ea7e26 0%, #d16917 100%);
    }
    .pill-orange:hover {
        background: linear-gradient(180deg, #d9711c 0%, #bd5c0f 100%);
    }

    .pill-purple {
        background: linear-gradient(180deg, #784cc5 0%, #633aaa 100%);
    }
    .pill-purple:hover {
        background: linear-gradient(180deg, #6c41b8 0%, #58309c 100%);
    }

    .pill-dark {
        background: linear-gradient(180deg, #4f5865 0%, #3d4551 100%);
    }
    .pill-dark:hover {
        background: linear-gradient(180deg, #444c57 0%, #323943 100%);
    }

    /* Live Search Box */
    .report-search-box {
        position: relative;
        max-width: 380px;
        width: 100%;
    }
    .report-search-box input {
        border-radius: 50px;
        padding-left: 38px;
        padding-right: 36px;
        height: 40px;
        border: 1px solid #cbd5e1;
        font-size: 0.88rem;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
    }
    .report-search-box input:focus {
        border-color: #013463;
        box-shadow: 0 0 0 3px rgba(1, 52, 99, 0.18);
    }
    .report-search-box .search-icon {
        position: absolute;
        top: 50%;
        left: 14px;
        transform: translateY(-50%);
        color: #8da4b5;
        pointer-events: none;
    }
    .report-search-box .clear-icon {
        position: absolute;
        top: 50%;
        right: 12px;
        transform: translateY(-50%);
        background: #e2e8f0;
        border-radius: 50%;
        width: 20px;
        height: 20px;
        display: none;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        color: #475569;
        cursor: pointer;
    }
    .report-search-box .clear-icon:hover {
        background: #cbd5e1;
        color: #0f172a;
    }

    /* Empty state */
    #reportEmptyState {
        display: none;
        padding: 50px 20px;
        text-align: center;
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 8px;
        margin-top: 10px;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-0">

    <!-- Top Breadcrumb & Actions Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
        <div>
            <h3 class="fw-bold m-0 text-dark d-flex align-items-center">
                <i class="fa-solid fa-chart-line text-primary me-2"></i>Reports & Analytics
            </h3>
            <p class="text-muted small m-0">Centralized hub for financial statements, ledger accounts, cash flow, stock audit, and executive reporting</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <!-- Live Report Filter -->
            <div class="report-search-box">
                <i class="fa-solid fa-magnifying-glass search-icon"></i>
                <input type="text" id="reportSearchInput" class="form-control" placeholder="Search reports (e.g. Sales, Bank, P&L, Ledger)..." autocomplete="off">
                <span class="clear-icon" id="clearSearchBtn"><i class="fa-solid fa-xmark"></i></span>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm fw-bold px-3 py-2 text-nowrap" id="toggleAllSectionsBtn">
                <i class="fa-solid fa-arrows-up-down me-1"></i> <span id="toggleBtnText">Collapse All</span>
            </button>
        </div>
    </div>

    <!-- Main Card Container -->
    <div class="card report-main-card border-0 mb-4">
        <div class="report-main-header">
            <div class="d-flex align-items-center gap-2">
                <div style="width: 38px; height: 38px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 1.15rem;">
                    <i class="fa-solid fa-folder-tree"></i>
                </div>
                <div>
                    <h5 class="fw-bold m-0 text-dark">Report Section</h5>
                    <span class="text-muted small">Select any report pill to generate, inspect, or print official statements</span>
                </div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-primary border px-3 py-2 fw-bold" id="totalReportsCounter">
                    <i class="fa-solid fa-file-lines me-1"></i> 21 Financial Reports
                </span>
            </div>

            <!-- Quick Category Tabs Filter -->
            <div class="w-100 quick-filter-bar">
                <button type="button" class="btn-quick-tab active" data-filter="all">
                    <i class="fa-solid fa-layer-group"></i> All Reports
                </button>
                <button type="button" class="btn-quick-tab" data-filter="sales">
                    <i class="fa-solid fa-cart-shopping text-primary"></i> Customer & Sales
                </button>
                <button type="button" class="btn-quick-tab" data-filter="purchases">
                    <i class="fa-solid fa-truck-ramp-box text-warning"></i> Vendor & Purchase
                </button>
                <button type="button" class="btn-quick-tab" data-filter="cash-bank">
                    <i class="fa-solid fa-money-bill-transfer text-success"></i> Cash & Banking
                </button>
                <button type="button" class="btn-quick-tab" data-filter="stock">
                    <i class="fa-solid fa-boxes-stacked text-info"></i> Inventory & Stock
                </button>
                <button type="button" class="btn-quick-tab" data-filter="expenses">
                    <i class="fa-solid fa-receipt text-danger"></i> Expense & Income
                </button>
                <button type="button" class="btn-quick-tab" data-filter="financials">
                    <i class="fa-solid fa-scale-balanced text-purple"></i> Financial Statements
                </button>
            </div>
        </div>
        
        <div class="card-body p-4">

            <!-- Empty Search State -->
            <div id="reportEmptyState">
                <i class="fa-solid fa-folder-open text-muted mb-2" style="font-size: 2.5rem; opacity: 0.5;"></i>
                <h6 class="fw-bold text-dark mb-1">No Matching Reports Found</h6>
                <p class="text-muted small mb-2">No statements match your current search query. Check your spelling or reset the filter.</p>
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold px-3" id="resetSearchBtn">
                    <i class="fa-solid fa-rotate-left me-1"></i> Reset Search Filter
                </button>
            </div>

            <!-- 1. Customer & Sales Reports -->
            <div class="report-accordion-group" data-category="sales" id="groupSales">
                <div class="report-category-bar" data-bs-toggle="collapse" data-bs-target="#collapseSalesReports" aria-expanded="true">
                    <div class="d-flex align-items-center">
                        <div class="cat-icon-circle"><i class="fa-solid fa-cart-shopping"></i></div>
                        <span>Customer & Sales Reports</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="category-badge-count">3 Reports</span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </div>
                </div>
                <div class="collapse show" id="collapseSalesReports">
                    <div class="report-category-body">
                        <div class="report-pills-grid">
                            <a href="{{ route('tenant.reports.sales') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Sales Invoices Report
                            </a>
                            <a href="{{ route('tenant.reports.service-charges') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-calendar-check"></i> Service Charges Report
                            </a>
                            <a href="{{ route('tenant.reports.receivables') }}" class="btn-report-pill pill-cyan report-item">
                                <i class="fa-solid fa-print"></i> Receivable Summary Report
                            </a>
                            <a href="{{ route('tenant.reports.customer-ledger') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Customer Ledger Statement
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. Vendor & Purchase Reports -->
            <div class="report-accordion-group" data-category="purchases" id="groupPurchases">
                <div class="report-category-bar" data-bs-toggle="collapse" data-bs-target="#collapsePurchaseReports" aria-expanded="true">
                    <div class="d-flex align-items-center">
                        <div class="cat-icon-circle"><i class="fa-solid fa-truck-ramp-box"></i></div>
                        <span>Vendor & Purchase Reports</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="category-badge-count">3 Reports</span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </div>
                </div>
                <div class="collapse show" id="collapsePurchaseReports">
                    <div class="report-category-body">
                        <div class="report-pills-grid">
                            <a href="{{ route('tenant.reports.purchases') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Purchase Orders Report
                            </a>
                            <a href="{{ route('tenant.reports.payables') }}" class="btn-report-pill pill-red report-item">
                                <i class="fa-solid fa-print"></i> Payable Summary Report
                            </a>
                            <a href="{{ route('tenant.reports.vendor-ledger') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Vendor Ledger Statement
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Cash & Bank Reports -->
            <div class="report-accordion-group" data-category="cash-bank" id="groupCashBank">
                <div class="report-category-bar" data-bs-toggle="collapse" data-bs-target="#collapseCashReports" aria-expanded="true">
                    <div class="d-flex align-items-center">
                        <div class="cat-icon-circle"><i class="fa-solid fa-money-bill-transfer"></i></div>
                        <span>Cash, Banking & Treasury Reports</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="category-badge-count">6 Reports</span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </div>
                </div>
                <div class="collapse show" id="collapseCashReports">
                    <div class="report-category-body">
                        <div class="report-pills-grid">
                            <a href="{{ route('tenant.reports.cash-book') }}" class="btn-report-pill pill-green report-item">
                                <i class="fa-solid fa-print"></i> Cash Book & Day Book
                            </a>
                            <a href="{{ route('tenant.reports.bank-book') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Bank Book Statement
                            </a>
                            <a href="{{ route('tenant.reports.cash-receipts') }}" class="btn-report-pill pill-teal report-item">
                                <i class="fa-solid fa-print"></i> Cash Receipts Report (CRV)
                            </a>
                            <a href="{{ route('tenant.reports.cash-payments') }}" class="btn-report-pill pill-orange report-item">
                                <i class="fa-solid fa-print"></i> Cash Payments Report (CPV)
                            </a>
                            <a href="{{ route('tenant.reports.bank-receipts') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Bank Receipts Report (BRV)
                            </a>
                            <a href="{{ route('tenant.reports.bank-payments') }}" class="btn-report-pill pill-red report-item">
                                <i class="fa-solid fa-print"></i> Bank Payments Report (BPV)
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. Inventory & Stock Reports -->
            <div class="report-accordion-group" data-category="stock" id="groupStock">
                <div class="report-category-bar" data-bs-toggle="collapse" data-bs-target="#collapseStockReports" aria-expanded="true">
                    <div class="d-flex align-items-center">
                        <div class="cat-icon-circle"><i class="fa-solid fa-boxes-stacked"></i></div>
                        <span>Inventory & Stock Reports</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="category-badge-count">2 Reports</span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </div>
                </div>
                <div class="collapse show" id="collapseStockReports">
                    <div class="report-category-body">
                        <div class="report-pills-grid">
                            <a href="{{ route('tenant.reports.stock') }}" class="btn-report-pill pill-green report-item">
                                <i class="fa-solid fa-print"></i> Stock Valuation Report
                            </a>
                            <a href="{{ route('tenant.reports.product-ledger') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> Product Stock Ledger
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. Expense & Operating Reports -->
            <div class="report-accordion-group" data-category="expenses" id="groupExpenses">
                <div class="report-category-bar" data-bs-toggle="collapse" data-bs-target="#collapseExpenseReports" aria-expanded="true">
                    <div class="d-flex align-items-center">
                        <div class="cat-icon-circle"><i class="fa-solid fa-receipt"></i></div>
                        <span>Expense & Income Reports</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="category-badge-count">4 Reports</span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </div>
                </div>
                <div class="collapse show" id="collapseExpenseReports">
                    <div class="report-category-body">
                        <div class="report-pills-grid">
                            <a href="{{ route('tenant.reports.expense-summary') }}" class="btn-report-pill pill-blue report-item">
                                <i class="fa-solid fa-print"></i> All Head-wise Expense Summary
                            </a>
                            <a href="{{ route('tenant.reports.expense-head') }}" class="btn-report-pill pill-cyan report-item">
                                <i class="fa-solid fa-print"></i> Expense Head-wise Detail Report
                            </a>
                            <a href="{{ route('tenant.reports.expenses') }}" class="btn-report-pill pill-red report-item">
                                <i class="fa-solid fa-print"></i> Operating Expenses Report
                            </a>
                            <a href="{{ route('tenant.reports.incomes') }}" class="btn-report-pill pill-green report-item">
                                <i class="fa-solid fa-print"></i> Direct Income Report
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. Financial Statements & Executive Reports -->
            <div class="report-accordion-group" data-category="financials" id="groupFinancials">
                <div class="report-category-bar" data-bs-toggle="collapse" data-bs-target="#collapseFinancialReports" aria-expanded="true">
                    <div class="d-flex align-items-center">
                        <div class="cat-icon-circle"><i class="fa-solid fa-scale-balanced"></i></div>
                        <span>Financial Statements & Executive Reports</span>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                        <span class="category-badge-count">3 Reports</span>
                        <i class="fa-solid fa-chevron-down chevron-icon"></i>
                    </div>
                </div>
                <div class="collapse show" id="collapseFinancialReports">
                    <div class="report-category-body">
                        <div class="report-pills-grid">
                            <a href="{{ route('tenant.reports.profit-loss') }}" class="btn-report-pill pill-purple report-item">
                                <i class="fa-solid fa-print"></i> Profit And Loss (P&L)
                            </a>
                            <a href="{{ route('tenant.reports.receivables') }}" class="btn-report-pill pill-cyan report-item">
                                <i class="fa-solid fa-print"></i> Overall Receivables Audit
                            </a>
                            <a href="{{ route('tenant.reports.payables') }}" class="btn-report-pill pill-red report-item">
                                <i class="fa-solid fa-print"></i> Overall Payables Audit
                            </a>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </div>

</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        const totalPills = $('.report-item').length;

        // Unified Filter & Search
        function applyFilter() {
            let query = $('#reportSearchInput').val().toLowerCase().trim();
            let selectedCategory = $('.btn-quick-tab.active').data('filter');

            if (query.length > 0) {
                $('#clearSearchBtn').css('display', 'flex');
            } else {
                $('#clearSearchBtn').hide();
            }

            let totalVisible = 0;

            $('.report-accordion-group').each(function() {
                let $group = $(this);
                let groupCategory = $group.data('category');

                // Category filter check
                if (selectedCategory !== 'all' && groupCategory !== selectedCategory) {
                    $group.hide();
                    return;
                }

                let groupHasMatch = false;

                $group.find('.report-item').each(function() {
                    let text = $(this).text().toLowerCase();
                    if (query === '' || text.indexOf(query) > -1) {
                        $(this).show();
                        groupHasMatch = true;
                        totalVisible++;
                    } else {
                        $(this).hide();
                    }
                });

                if (groupHasMatch) {
                    $group.show();
                    if (query !== '') {
                        $group.find('.collapse').collapse('show');
                        $group.find('.report-category-bar').attr('aria-expanded', 'true');
                    }
                } else {
                    $group.hide();
                }
            });

            if (totalVisible === 0) {
                $('#reportEmptyState').show();
                $('#totalReportsCounter').html('<i class="fa-solid fa-file-lines me-1"></i> 0 Reports Found');
            } else {
                $('#reportEmptyState').hide();
                if (query !== '' || selectedCategory !== 'all') {
                    $('#totalReportsCounter').html('<i class="fa-solid fa-file-lines me-1"></i> ' + totalVisible + ' Matching Reports');
                } else {
                    $('#totalReportsCounter').html('<i class="fa-solid fa-file-lines me-1"></i> ' + totalPills + ' Business Reports');
                }
            }
        }

        // Search Events
        $('#reportSearchInput').on('input keyup', function() {
            applyFilter();
        });

        $('#clearSearchBtn').on('click', function() {
            $('#reportSearchInput').val('').focus();
            applyFilter();
        });

        $('#resetSearchBtn').on('click', function() {
            $('#reportSearchInput').val('');
            $('.btn-quick-tab[data-filter="all"]').click();
        });

        // Quick Category Tabs
        $('.btn-quick-tab').on('click', function() {
            $('.btn-quick-tab').removeClass('active');
            $(this).addClass('active');
            applyFilter();
        });

        // Keyboard Shortcut: press "/" to focus search
        $(document).on('keydown', function(e) {
            if (e.key === '/' && !$(e.target).is('input, textarea, select')) {
                e.preventDefault();
                $('#reportSearchInput').focus().select();
            }
        });

        // Toggle All Accordions
        let allExpanded = true;
        $('#toggleAllSectionsBtn').on('click', function() {
            allExpanded = !allExpanded;
            if (allExpanded) {
                $('.report-accordion-group .collapse').collapse('show');
                $('.report-category-bar').attr('aria-expanded', 'true');
                $('#toggleBtnText').text('Collapse All');
            } else {
                $('.report-accordion-group .collapse').collapse('hide');
                $('.report-category-bar').attr('aria-expanded', 'false');
                $('#toggleBtnText').text('Expand All');
            }
        });

        // Sync individual accordion toggle with chevron state & seamless border
        $('.report-accordion-group .collapse').on('show.bs.collapse', function() {
            $(this).prev('.report-category-bar').attr('aria-expanded', 'true');
        }).on('hide.bs.collapse', function() {
            $(this).prev('.report-category-bar').attr('aria-expanded', 'false');
        });
    });
</script>
@endsection
