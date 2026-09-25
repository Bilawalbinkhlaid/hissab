<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Hissab — Multi-Tenant Business Management')</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <!-- Custom Theme CSS -->
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">

    @yield('styles')
</head>
<body>

<!-- Sidebar -->
<nav id="sidebar">
    <div class="brand d-flex align-items-center gap-2">
        <div class="brand-icon">
            <i class="fa-solid fa-calculator"></i>
        </div>
        <span class="fs-5 fw-bold text-white tracking-tight">HISSAB</span>
        <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-auto small">SaaS</span>
    </div>

    <div class="nav-header">Main</div>
    <a href="{{ route('tenant.dashboard') }}" class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}">
        <i class="fa-solid fa-chart-pie"></i> Executive Dashboard
    </a>

    <!-- Sales Engine Dropdown -->
    @php
        $isSalesActive = request()->routeIs('tenant.sales.*') || request()->routeIs('tenant.sale-returns.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isSalesActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuSales" aria-expanded="{{ $isSalesActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-cash-register me-2"></i> Sales Engine</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isSalesActive ? 'show' : '' }}" id="menuSales">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.sales.create') }}" class="nav-link {{ request()->routeIs('tenant.sales.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-cart-plus me-1"></i> POS / New Sale
                </a>
                <a href="{{ route('tenant.sales.index') }}" class="nav-link {{ request()->routeIs('tenant.sales.index') || request()->routeIs('tenant.sales.show') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice-dollar me-1"></i> Sales Invoices
                </a>
                <a href="{{ route('tenant.sale-returns.index') }}" class="nav-link {{ request()->routeIs('tenant.sale-returns.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-rotate-left me-1"></i> Sales Returns
                </a>
            </div>
        </div>
    </div>

    <!-- Purchase Engine Dropdown -->
    @php
        $isPurchaseActive = request()->routeIs('tenant.purchases.*') || request()->routeIs('tenant.purchase-returns.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isPurchaseActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuPurchases" aria-expanded="{{ $isPurchaseActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-cart-flatbed me-2"></i> Purchase Engine</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isPurchaseActive ? 'show' : '' }}" id="menuPurchases">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.purchases.create') }}" class="nav-link {{ request()->routeIs('tenant.purchases.create') ? 'active' : '' }}">
                    <i class="fa-solid fa-bag-shopping me-1"></i> New Purchase Order
                </a>
                <a href="{{ route('tenant.purchases.index') }}" class="nav-link {{ request()->routeIs('tenant.purchases.index') || request()->routeIs('tenant.purchases.show') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-invoice me-1"></i> Purchase Orders
                </a>
                <a href="{{ route('tenant.purchase-returns.index') }}" class="nav-link {{ request()->routeIs('tenant.purchase-returns.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-arrow-rotate-left me-1"></i> Purchase Returns
                </a>
            </div>
        </div>
    </div>

    <!-- Inventory Engine Dropdown -->
    @php
        $isInventoryActive = request()->routeIs('tenant.stock-transfers.*') || request()->routeIs('tenant.stock-adjustments.*') || request()->routeIs('tenant.stock-ledger.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isInventoryActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuInventory" aria-expanded="{{ $isInventoryActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-boxes-stacked me-2"></i> Inventory Engine</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isInventoryActive ? 'show' : '' }}" id="menuInventory">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.stock-transfers.index') }}" class="nav-link {{ request()->routeIs('tenant.stock-transfers.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-right-left me-1"></i> Stock Transfers
                </a>
                <a href="{{ route('tenant.stock-adjustments.index') }}" class="nav-link {{ request()->routeIs('tenant.stock-adjustments.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-sliders me-1"></i> Stock Adjustments
                </a>
                <a href="{{ route('tenant.stock-ledger.index') }}" class="nav-link {{ request()->routeIs('tenant.stock-ledger.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-warehouse me-1"></i> Stock Valuation & Ledger
                </a>
            </div>
        </div>
    </div>

    <!-- Setup Menu Dropdown -->
    @php
        $isSetupActive = request()->routeIs('tenant.customers.*') || request()->routeIs('tenant.vendors.*') || request()->routeIs('tenant.categories.*') || request()->routeIs('tenant.products.*') || request()->routeIs('tenant.brands.*') || request()->routeIs('tenant.units.*') || request()->routeIs('tenant.accounts.*') || request()->routeIs('tenant.cash-accounts.*') || request()->routeIs('tenant.bank-accounts.*') || request()->routeIs('tenant.expense-heads.*') || request()->routeIs('tenant.income-heads.*');
        $isAccountHeadsActive = request()->routeIs('tenant.accounts.*') || request()->routeIs('tenant.cash-accounts.*') || request()->routeIs('tenant.bank-accounts.*') || request()->routeIs('tenant.expense-heads.*') || request()->routeIs('tenant.income-heads.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isSetupActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuSetup" aria-expanded="{{ $isSetupActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-gears me-2"></i> Setup Menu</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isSetupActive ? 'show' : '' }}" id="menuSetup">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.customers.index') }}" class="nav-link {{ request()->routeIs('tenant.customers.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users me-1"></i> Customers / Parties
                </a>
                <a href="{{ route('tenant.vendors.index') }}" class="nav-link {{ request()->routeIs('tenant.vendors.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-truck-field me-1"></i> Vendors
                </a>
                <a href="{{ route('tenant.categories.index') }}" class="nav-link {{ request()->routeIs('tenant.categories.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-tags me-1"></i> Categories
                </a>
                <a href="{{ route('tenant.products.index') }}" class="nav-link {{ request()->routeIs('tenant.products.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-boxes-packing me-1"></i> Products Catalog
                </a>
                <a href="{{ route('tenant.brands.index') }}" class="nav-link {{ request()->routeIs('tenant.brands.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-copyright me-1"></i> Brands
                </a>
                <a href="{{ route('tenant.units.index') }}" class="nav-link {{ request()->routeIs('tenant.units.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-ruler-combined me-1"></i> Measurement Units
                </a>

                <!-- Account Heads Nested Sub-Dropdown -->
                <div class="nav-dropdown mt-1">
                    <a class="nav-link nav-toggle text-info {{ $isAccountHeadsActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuAccountHeads" aria-expanded="{{ $isAccountHeadsActive ? 'true' : 'false' }}">
                        <span><i class="fa-solid fa-wallet me-1"></i> Account Heads</span>
                        <i class="fa-solid fa-chevron-right chevron-icon"></i>
                    </a>
                    <div class="collapse {{ $isAccountHeadsActive ? 'show' : '' }}" id="menuAccountHeads">
                        <div class="nav-sub-menu border-start border-info ms-2 ps-2">
                            <a href="{{ route('tenant.cash-accounts.index') }}" class="nav-link {{ request()->routeIs('tenant.cash-accounts.*') ? 'active' : '' }}">
                                <i class="fa-solid fa-money-bill-wave text-success me-1"></i> Cash Accounts
                            </a>
                            <a href="{{ route('tenant.bank-accounts.index') }}" class="nav-link {{ request()->routeIs('tenant.bank-accounts.*') ? 'active' : '' }}">
                                <i class="fa-solid fa-building-columns text-primary me-1"></i> Bank Accounts
                            </a>
                            <a href="{{ route('tenant.expense-heads.index') }}" class="nav-link {{ request()->routeIs('tenant.expense-heads.*') ? 'active' : '' }}">
                                <i class="fa-solid fa-list-check me-1"></i> Expense Heads
                            </a>
                            <a href="{{ route('tenant.income-heads.index') }}" class="nav-link {{ request()->routeIs('tenant.income-heads.*') ? 'active' : '' }}">
                                <i class="fa-solid fa-hand-holding-dollar me-1"></i> Income Heads
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Vouchers Menu Dropdown -->
    @php
        $isVouchersActive = request()->routeIs('tenant.cash-receipts.*') || request()->routeIs('tenant.cash-payments.*') || request()->routeIs('tenant.bank-receipts.*') || request()->routeIs('tenant.bank-payments.*') || request()->routeIs('tenant.expenses.*') || request()->routeIs('tenant.incomes.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isVouchersActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuVouchers" aria-expanded="{{ $isVouchersActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-money-bill-transfer me-2"></i> Vouchers Menu</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isVouchersActive ? 'show' : '' }}" id="menuVouchers">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.cash-receipts.index') }}" class="nav-link {{ request()->routeIs('tenant.cash-receipts.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-arrow-down text-success me-1"></i> Cash Receipts (CRV)
                </a>
                <a href="{{ route('tenant.cash-payments.index') }}" class="nav-link {{ request()->routeIs('tenant.cash-payments.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-arrow-up text-danger me-1"></i> Cash Payments (CPV)
                </a>
                <a href="{{ route('tenant.bank-receipts.index') }}" class="nav-link {{ request()->routeIs('tenant.bank-receipts.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-building-columns text-primary me-1"></i> Bank Receipts (BRV)
                </a>
                <a href="{{ route('tenant.bank-payments.index') }}" class="nav-link {{ request()->routeIs('tenant.bank-payments.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-money-check-dollar text-warning me-1"></i> Bank Payments (BPV)
                </a>
                <a href="{{ route('tenant.expenses.index') }}" class="nav-link {{ request()->routeIs('tenant.expenses.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-receipt text-danger me-1"></i> Operating Expenses
                </a>
                <a href="{{ route('tenant.incomes.index') }}" class="nav-link {{ request()->routeIs('tenant.incomes.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-dollar-to-slot text-success me-1"></i> Direct Income
                </a>
            </div>
        </div>
    </div>

    <!-- Reports & Analytics Dropdown -->
    @php
        $isReportsActive = request()->routeIs('tenant.reports.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isReportsActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuReports" aria-expanded="{{ $isReportsActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-chart-pie me-2"></i> Reports & Analytics</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isReportsActive ? 'show' : '' }}" id="menuReports">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.reports.sales') }}" class="nav-link {{ request()->routeIs('tenant.reports.sales') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-pie me-1"></i> Sales Report
                </a>
                <a href="{{ route('tenant.reports.purchases') }}" class="nav-link {{ request()->routeIs('tenant.reports.purchases') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-column me-1"></i> Purchase Report
                </a>
                <a href="{{ route('tenant.reports.stock') }}" class="nav-link {{ request()->routeIs('tenant.reports.stock') ? 'active' : '' }}">
                    <i class="fa-solid fa-boxes-packing me-1"></i> Stock Valuation
                </a>
                <a href="{{ route('tenant.reports.customer-ledger') }}" class="nav-link {{ request()->routeIs('tenant.reports.customer-ledger') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-check me-1"></i> Customer Ledger
                </a>
                <a href="{{ route('tenant.reports.vendor-ledger') }}" class="nav-link {{ request()->routeIs('tenant.reports.vendor-ledger') ? 'active' : '' }}">
                    <i class="fa-solid fa-truck-ramp-box me-1"></i> Vendor Ledger
                </a>
                <a href="{{ route('tenant.reports.cash-book') }}" class="nav-link {{ request()->routeIs('tenant.reports.cash-book') ? 'active' : '' }}">
                    <i class="fa-solid fa-book me-1"></i> Cash & Day Book
                </a>
                <a href="{{ route('tenant.reports.profit-loss') }}" class="nav-link {{ request()->routeIs('tenant.reports.profit-loss') ? 'active' : '' }}">
                    <i class="fa-solid fa-scale-balanced me-1"></i> Profit & Loss (P&L)
                </a>
            </div>
        </div>
    </div>

    <!-- Administration Dropdown -->
    @php
        $isAdminActive = request()->routeIs('tenant.branches.*') || request()->routeIs('tenant.users.*') || request()->routeIs('tenant.roles.*') || request()->routeIs('tenant.audit-logs.*') || request()->routeIs('tenant.settings.*');
    @endphp
    <div class="nav-dropdown">
        <a class="nav-link nav-toggle {{ $isAdminActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuAdmin" aria-expanded="{{ $isAdminActive ? 'true' : 'false' }}">
            <span><i class="fa-solid fa-sliders me-2"></i> Administration</span>
            <i class="fa-solid fa-chevron-right chevron-icon"></i>
        </a>
        <div class="collapse {{ $isAdminActive ? 'show' : '' }}" id="menuAdmin">
            <div class="nav-sub-menu">
                <a href="{{ route('tenant.branches.index') }}" class="nav-link {{ request()->routeIs('tenant.branches.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-code-branch me-1"></i> Branches
                </a>
                <a href="{{ route('tenant.users.index') }}" class="nav-link {{ request()->routeIs('tenant.users.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users-gear me-1"></i> User Accounts
                </a>
                <a href="{{ route('tenant.roles.index') }}" class="nav-link {{ request()->routeIs('tenant.roles.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-shield me-1"></i> Custom Roles & Permissions
                </a>
                <a href="{{ route('tenant.audit-logs.index') }}" class="nav-link {{ request()->routeIs('tenant.audit-logs.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-shield-halved me-1"></i> System Audit Trail
                </a>
                <a href="{{ route('tenant.settings.index') }}" class="nav-link {{ request()->routeIs('tenant.settings.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-sliders me-1"></i> Settings
                </a>
            </div>
        </div>
    </div>

    <div class="nav-header">Session & Account</div>
    <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="nav-link text-danger">
        <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out
    </a>
</nav>

<!-- Main Wrapper -->
<div id="wrapper">
    <!-- Topbar -->
    <header id="topbar">
        <div class="d-flex align-items-center gap-3">
            @php
                $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
            @endphp
            <div class="tenant-pill">
                <i class="fa-solid fa-building text-primary"></i>
                <span>{{ $tenant ? $tenant->name : 'Hissab Platform' }}</span>
            </div>
        </div>

        <div class="d-flex align-items-center gap-3">
            <!-- Active Branch Switcher -->
            @php
                $user = auth()->user();
                $userBranches = \Illuminate\Support\Facades\DB::table('branches')
                    ->where('tenant_id', active_tenant_id())
                    ->get();
                $activeBranchId = active_branch_id();
            @endphp

            @if($userBranches->count() > 0)
                <form action="{{ route('branch.switch') }}" method="POST" class="d-flex align-items-center m-0">
                    @csrf
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-primary border-end-0"><i class="fa-solid fa-location-dot"></i></span>
                        <select name="branch_id" class="form-select form-select-sm border-start-0 fw-semibold" onchange="this.form.submit()">
                            @foreach($userBranches as $b)
                                <option value="{{ $b->id }}" {{ $activeBranchId == $b->id ? 'selected' : '' }}>
                                    {{ $b->name }} ({{ $b->branch_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif

            <!-- User Menu -->
            <div class="dropdown">
                <button class="btn btn-light btn-sm dropdown-toggle fw-bold d-flex align-items-center gap-2 border shadow-sm" type="button" data-bs-toggle="dropdown">
                    <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center" style="width:26px; height:26px; font-size: 0.75rem;">
                        {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <span>{{ auth()->user()->name }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                    <li class="px-3 py-2 bg-light border-bottom">
                        <div class="fw-bold text-dark">{{ auth()->user()->name }}</div>
                        <div class="text-muted small">{{ auth()->user()->email }}</div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fa-solid fa-sign-out-alt me-2"></i> Logout Session
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>

    <!-- Content Area -->
    <main class="main-content">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<!-- JS Dependencies -->
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        if ($.fn.dataTable) {
            $.fn.dataTable.ext.errMode = 'none';
        }
        $('.datatable').DataTable({
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records..."
            }
        });
        $('.select2').select2({ theme: 'bootstrap-5' });
    });
</script>
@yield('scripts')
</body>
</html>
