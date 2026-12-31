<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'HISSAB — Business Management & Accounting')</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/hissab-icon.png') }}">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- DataTables Bootstrap 5 -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">
    <!-- Select2 -->
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <!-- Custom Modern Theme CSS -->
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}?v={{ time() }}">
    <style>
        .swal2-container .swal2-select { display: none !important; }
        .swal-expiry-popup {
            border-radius: 20px !important;
            padding: 0 !important;
            overflow: hidden !important;
            border: 1px solid rgba(245, 158, 11, 0.25) !important;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35) !important;
        }
        .swal-expiry-popup .swal2-html-container {
            margin: 0 !important;
            padding: 0 !important;
        }
        .swal-expiry-popup .swal2-actions {
            padding: 0 24px 24px !important;
            margin-top: 8px !important;
        }
        .swal-expiry-btn {
            background: linear-gradient(135deg, #d97706 0%, #b45309 100%) !important;
            border: none !important;
            border-radius: 10px !important;
            padding: 10px 28px !important;
            font-weight: 700 !important;
            font-size: 0.92rem !important;
            box-shadow: 0 8px 18px rgba(217, 119, 6, 0.28) !important;
        }
    </style>

    @yield('styles')
</head>
<body>

<!-- Mobile Sidebar Backdrop Overlay -->
<div class="sidebar-backdrop" id="sidebarBackdrop"></div>

<!-- Sidebar Navigation matching Previous Version Structure -->
<nav id="sidebar">
    <div class="brand d-flex align-items-center justify-content-between">
        <a href="{{ route('tenant.dashboard') }}" class="d-flex align-items-center text-decoration-none">
            <div class="sidebar-logo-box bg-white rounded-3 px-2 py-1 shadow-sm d-flex align-items-center">
                <img src="{{ asset('images/hissab-logo.png') }}" alt="HISSAB" class="sidebar-logo-full" style="height: 32px; width: auto; object-fit: contain;">
                <img src="{{ asset('images/hissab-icon.png') }}" alt="HISSAB" class="sidebar-logo-icon d-none" style="height: 28px; width: auto; object-fit: contain;">
            </div>
        </a>
        <button type="button" class="btn-close btn-close-white d-lg-none" id="sidebarCloseBtn" aria-label="Close"></button>
    </div>

    @php
        $authUser = auth()->user();
    @endphp

    <div class="nav-header">Main Overview</div>
    <a href="{{ route('tenant.dashboard') }}" class="nav-link {{ request()->routeIs('tenant.dashboard') ? 'active' : '' }}" data-title="Executive Dashboard">
        <i class="fa-solid fa-chart-pie"></i> Executive Dashboard
    </a>

    <!-- Sales Engine Dropdown -->
    @if($authUser->hasAnyPermission(['sales.view', 'sales.create', 'sales.return']))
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
                    @if($authUser->hasPermission('sales.create'))
                        <a href="{{ route('tenant.sales.create') }}" class="nav-link {{ request()->routeIs('tenant.sales.create') ? 'active' : '' }}">
                            <i class="fa-solid fa-cart-plus me-1 text-success"></i> POS / New Sale
                        </a>
                    @endif
                    @if($authUser->hasPermission('sales.view'))
                        <a href="{{ route('tenant.sales.index') }}" class="nav-link {{ request()->routeIs('tenant.sales.index') || request()->routeIs('tenant.sales.show') ? 'active' : '' }}">
                            <i class="fa-solid fa-file-invoice-dollar me-1 text-primary"></i> Sales Invoices
                        </a>
                    @endif
                    @if($authUser->hasPermission('sales.return'))
                        <a href="{{ route('tenant.sale-returns.index') }}" class="nav-link {{ request()->routeIs('tenant.sale-returns.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-rotate-left me-1 text-warning"></i> Sales Returns
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Purchase Engine Dropdown -->
    @if($authUser->hasAnyPermission(['purchases.view', 'purchases.create', 'purchases.return']))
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
                    @if($authUser->hasPermission('purchases.create'))
                        <a href="{{ route('tenant.purchases.create') }}" class="nav-link {{ request()->routeIs('tenant.purchases.create') ? 'active' : '' }}">
                            <i class="fa-solid fa-bag-shopping me-1 text-primary"></i> New Purchase Order
                        </a>
                    @endif
                    @if($authUser->hasPermission('purchases.view'))
                        <a href="{{ route('tenant.purchases.index') }}" class="nav-link {{ request()->routeIs('tenant.purchases.index') || request()->routeIs('tenant.purchases.show') ? 'active' : '' }}">
                            <i class="fa-solid fa-file-invoice me-1 text-info"></i> Purchase Orders
                        </a>
                    @endif
                    @if($authUser->hasPermission('purchases.return'))
                        <a href="{{ route('tenant.purchase-returns.index') }}" class="nav-link {{ request()->routeIs('tenant.purchase-returns.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-arrow-rotate-left me-1 text-danger"></i> Purchase Returns
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Inventory Engine Dropdown -->
    @if($authUser->hasAnyPermission(['inventory.transfer', 'inventory.manage']))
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
                    @if($authUser->hasPermission('inventory.transfer'))
                        <a href="{{ route('tenant.stock-transfers.index') }}" class="nav-link {{ request()->routeIs('tenant.stock-transfers.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-right-left me-1 text-info"></i> Stock Transfers
                        </a>
                    @endif
                    @if($authUser->hasPermission('inventory.manage'))
                        <a href="{{ route('tenant.stock-adjustments.index') }}" class="nav-link {{ request()->routeIs('tenant.stock-adjustments.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-sliders me-1 text-warning"></i> Stock Adjustments
                        </a>
                        <a href="{{ route('tenant.stock-ledger.index') }}" class="nav-link {{ request()->routeIs('tenant.stock-ledger.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-warehouse me-1 text-success"></i> Stock Valuation & Ledger
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Setup Menu Dropdown -->
    @if($authUser->hasAnyPermission(['customers.view', 'vendors.view', 'products.view', 'accounts.view', 'accounts.manage', 'expenses.manage', 'income.manage']))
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
                    @if($authUser->hasPermission('customers.view'))
                        <a href="{{ route('tenant.customers.index') }}" class="nav-link {{ request()->routeIs('tenant.customers.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-users me-1 text-info"></i> Customers / Parties
                        </a>
                    @endif
                    @if($authUser->hasPermission('vendors.view'))
                        <a href="{{ route('tenant.vendors.index') }}" class="nav-link {{ request()->routeIs('tenant.vendors.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-truck-field me-1 text-warning"></i> Vendors
                        </a>
                    @endif
                    @if($authUser->hasPermission('products.view'))
                        <a href="{{ route('tenant.categories.index') }}" class="nav-link {{ request()->routeIs('tenant.categories.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-tags me-1 text-primary"></i> Categories
                        </a>
                        <a href="{{ route('tenant.products.index') }}" class="nav-link {{ request()->routeIs('tenant.products.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-boxes-packing me-1 text-success"></i> Products Catalog
                        </a>
                        <a href="{{ route('tenant.brands.index') }}" class="nav-link {{ request()->routeIs('tenant.brands.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-copyright me-1 text-secondary"></i> Brands
                        </a>
                        <a href="{{ route('tenant.units.index') }}" class="nav-link {{ request()->routeIs('tenant.units.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-ruler-combined me-1 text-danger"></i> Measurement Units
                        </a>
                    @endif

                    @if($authUser->hasAnyPermission(['accounts.view', 'accounts.manage', 'expenses.manage', 'income.manage']))
                        <div class="nav-dropdown mt-1">
                            <a class="nav-link nav-toggle text-success {{ $isAccountHeadsActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuAccountHeads" aria-expanded="{{ $isAccountHeadsActive ? 'true' : 'false' }}">
                                <span><i class="fa-solid fa-wallet me-1"></i> Account Heads</span>
                                <i class="fa-solid fa-chevron-right chevron-icon"></i>
                            </a>
                            <div class="collapse {{ $isAccountHeadsActive ? 'show' : '' }}" id="menuAccountHeads">
                                <div class="nav-sub-menu border-start border-success ms-2 ps-2">
                                    @if($authUser->hasAnyPermission(['accounts.view', 'accounts.manage']))
                                        <a href="{{ route('tenant.cash-accounts.index') }}" class="nav-link {{ request()->routeIs('tenant.cash-accounts.*') ? 'active' : '' }}">
                                            <i class="fa-solid fa-money-bill-wave text-success me-1"></i> Cash Accounts
                                        </a>
                                        <a href="{{ route('tenant.bank-accounts.index') }}" class="nav-link {{ request()->routeIs('tenant.bank-accounts.*') ? 'active' : '' }}">
                                            <i class="fa-solid fa-building-columns text-primary me-1"></i> Bank Accounts
                                        </a>
                                    @endif
                                    @if($authUser->hasPermission('expenses.manage'))
                                        <a href="{{ route('tenant.expense-heads.index') }}" class="nav-link {{ request()->routeIs('tenant.expense-heads.*') ? 'active' : '' }}">
                                            <i class="fa-solid fa-list-check me-1 text-warning"></i> Expense Heads
                                        </a>
                                    @endif
                                    @if($authUser->hasPermission('income.manage'))
                                        <a href="{{ route('tenant.income-heads.index') }}" class="nav-link {{ request()->routeIs('tenant.income-heads.*') ? 'active' : '' }}">
                                            <i class="fa-solid fa-hand-holding-dollar me-1 text-success"></i> Income Heads
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Vouchers Menu Dropdown -->
    @if($authUser->hasAnyPermission(['vouchers.view', 'vouchers.create', 'vouchers.crv_view', 'vouchers.cpv_view', 'vouchers.brv_view', 'vouchers.bpv_view', 'expenses.view', 'income.view']))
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
                    @if($authUser->hasAnyPermission(['vouchers.view', 'vouchers.crv_view']))
                        <a href="{{ route('tenant.cash-receipts.index') }}" class="nav-link {{ request()->routeIs('tenant.cash-receipts.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-arrow-down text-success me-1"></i> Cash Receipts (CRV)
                        </a>
                    @endif
                    @if($authUser->hasAnyPermission(['vouchers.view', 'vouchers.cpv_view']))
                        <a href="{{ route('tenant.cash-payments.index') }}" class="nav-link {{ request()->routeIs('tenant.cash-payments.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-arrow-up text-danger me-1"></i> Cash Payments (CPV)
                        </a>
                    @endif
                    @if($authUser->hasAnyPermission(['vouchers.view', 'vouchers.brv_view']))
                        <a href="{{ route('tenant.bank-receipts.index') }}" class="nav-link {{ request()->routeIs('tenant.bank-receipts.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-building-columns text-primary me-1"></i> Bank Receipts (BRV)
                        </a>
                    @endif
                    @if($authUser->hasAnyPermission(['vouchers.view', 'vouchers.bpv_view']))
                        <a href="{{ route('tenant.bank-payments.index') }}" class="nav-link {{ request()->routeIs('tenant.bank-payments.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-money-check-dollar text-warning me-1"></i> Bank Payments (BPV)
                        </a>
                    @endif
                    @if($authUser->hasPermission('expenses.view'))
                        <a href="{{ route('tenant.expenses.index') }}" class="nav-link {{ request()->routeIs('tenant.expenses.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-receipt text-danger me-1"></i> Operating Expenses
                        </a>
                    @endif
                    @if($authUser->hasPermission('income.view'))
                        <a href="{{ route('tenant.incomes.index') }}" class="nav-link {{ request()->routeIs('tenant.incomes.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-circle-dollar-to-slot text-success me-1"></i> Direct Income
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- HR & Payroll Dropdown -->
    @if($authUser->hasAnyPermission(['hr.employees_view', 'hr.employees_manage', 'hr.components_manage', 'hr.payroll_view', 'hr.payroll_generate']))
        @php
            $isHrActive = request()->routeIs('tenant.hr.*');
        @endphp
        <div class="nav-dropdown">
            <a class="nav-link nav-toggle {{ $isHrActive ? 'active' : '' }}" data-bs-toggle="collapse" data-bs-target="#menuHrPayroll" aria-expanded="{{ $isHrActive ? 'true' : 'false' }}">
                <span><i class="fa-solid fa-users-rectangle me-2"></i> HR &amp; Payroll</span>
                <i class="fa-solid fa-chevron-right chevron-icon"></i>
            </a>
            <div class="collapse {{ $isHrActive ? 'show' : '' }}" id="menuHrPayroll">
                <div class="nav-sub-menu">
                    @if($authUser->hasAnyPermission(['hr.employees_view', 'hr.employees_manage']))
                        <a href="{{ route('tenant.hr.employees.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.employees.index') || request()->routeIs('tenant.hr.employees.create') ? 'active' : '' }}">
                            <i class="fa-solid fa-id-card-clip text-info me-1"></i> Employees Directory
                        </a>
                    @endif
                    @if($authUser->hasPermission('hr.components_manage'))
                        <a href="{{ route('tenant.hr.components.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.components.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-sliders text-warning me-1"></i> Allowances &amp; Deductions
                        </a>
                    @endif
                    @if($authUser->hasPermission('hr.payroll_generate'))
                        <a href="{{ route('tenant.hr.payroll.create') }}" class="nav-link {{ request()->routeIs('tenant.hr.payroll.create') ? 'active' : '' }}">
                            <i class="fa-solid fa-calculator text-success me-1"></i> Generate Payroll
                        </a>
                    @endif
                    @if($authUser->hasPermission('hr.payroll_view'))
                        <a href="{{ route('tenant.hr.payroll.index') }}" class="nav-link {{ request()->routeIs('tenant.hr.payroll.index') || request()->routeIs('tenant.hr.payroll.show') || request()->routeIs('tenant.hr.payroll.slip') ? 'active' : '' }}">
                            <i class="fa-solid fa-file-invoice-dollar text-primary me-1"></i> Payroll Sheets &amp; Slips
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Administration Dropdown -->
    @if($authUser->hasAnyPermission(['branches.manage', 'users.manage', 'roles.manage', 'audit_logs.view', 'settings.manage']))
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
                    @if($authUser->hasPermission('branches.manage') || $authUser->hasPermission('settings.manage'))
                        <a href="{{ route('tenant.branches.index') }}" class="nav-link {{ request()->routeIs('tenant.branches.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-code-branch me-1 text-info"></i> Branches
                        </a>
                    @endif
                    @if($authUser->hasPermission('users.manage'))
                        <a href="{{ route('tenant.users.index') }}" class="nav-link {{ request()->routeIs('tenant.users.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-users-gear me-1 text-primary"></i> User Accounts
                        </a>
                    @endif
                    @if($authUser->hasPermission('roles.manage'))
                        <a href="{{ route('tenant.roles.index') }}" class="nav-link {{ request()->routeIs('tenant.roles.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-user-shield me-1 text-danger"></i> Custom Roles & Permissions
                        </a>
                    @endif
                    @if($authUser->hasPermission('audit_logs.view') || $authUser->hasPermission('settings.manage'))
                        <a href="{{ route('tenant.audit-logs.index') }}" class="nav-link {{ request()->routeIs('tenant.audit-logs.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-shield-halved me-1 text-warning"></i> System Audit Trail
                        </a>
                    @endif
                    @if($authUser->hasPermission('settings.manage'))
                        <a href="{{ route('tenant.settings.index') }}" class="nav-link {{ request()->routeIs('tenant.settings.*') ? 'active' : '' }}">
                            <i class="fa-solid fa-sliders me-1 text-secondary"></i> Settings
                        </a>
                    @endif
                    @if($authUser->hasPermission('settings.manage') || $authUser->is_super_admin)
                        <a href="{{ url('/api-docs') }}" target="_blank" class="nav-link">
                            <i class="fa-solid fa-code text-success me-1"></i> Mobile API Docs
                        </a>
                    @endif
                </div>
            </div>
        </div>
    @endif

    <!-- Reports & Analytics Directory -->
    @if($authUser->hasPermission('reports.view'))
        <div class="nav-item">
            <a href="{{ route('tenant.reports.index') }}" class="nav-link {{ request()->routeIs('tenant.reports.*') ? 'active' : '' }}">
                <i class="fa-solid fa-chart-line me-2 text-primary"></i>
                <span>Reports & Analytics</span>
            </a>
        </div>
    @endif

    <!-- Privacy Policy -->
    <div class="nav-item">
        <a href="{{ route('tenant.privacy-policy') }}" class="nav-link {{ request()->routeIs('tenant.privacy-policy') ? 'active' : '' }}">
            <i class="fa-solid fa-user-shield me-2 text-info"></i>
            <span>Privacy Policy</span>
        </a>
    </div>

    <!-- Delete Account -->
    <div class="nav-item">
        <a href="{{ route('tenant.delete-account') }}" class="nav-link {{ request()->routeIs('tenant.delete-account') ? 'active' : '' }}">
            <i class="fa-solid fa-user-xmark me-2 text-danger"></i>
            <span>Delete Account</span>
        </a>
    </div>

    <div class="nav-header">Session</div>
    <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="nav-link text-danger" data-title="Sign Out">
        <i class="fa-solid fa-arrow-right-from-bracket"></i> Sign Out
    </a>

    <!-- Tech Track Footer at Bottom of Sidebar -->
    <div class="mt-auto px-3 py-3 text-center" style="border-top: 1px solid rgba(255,255,255,0.06);">
        <span class="small text-muted" style="font-size: 0.75rem; color: #475569 !important;">Powered by <strong class="text-white">Tech Track</strong></span>
    </div>
</nav>

<!-- Main Wrapper -->
<div id="wrapper">
    <!-- Topbar -->
    <header id="topbar">
        <div class="d-flex align-items-center gap-2 gap-sm-3">
            <!-- Sidebar Hamburger Toggle Button -->
            <button class="btn btn-light btn-sm shadow-sm border" id="sidebarToggle" type="button" aria-label="Toggle Menu" title="Toggle Sidebar">
                <i class="fa-solid fa-bars fs-6 text-dark"></i>
            </button>

            @php
                $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
            @endphp
            <div class="tenant-pill shadow-sm">
                <i class="fa-solid fa-building text-teal"></i>
                <span class="d-none d-sm-inline fw-bold">{{ $tenant ? $tenant->name : 'Hissab Platform' }}</span>
                <span class="d-sm-none text-truncate fw-bold" style="max-width: 95px;">{{ $tenant ? $tenant->name : 'Hissab' }}</span>
            </div>

            <!-- Mobile Search Icon Toggle -->
            <button class="btn btn-light btn-sm shadow-sm border d-md-none" id="mobileSearchToggle" type="button" aria-label="Search" title="Search">
                <i class="fa-solid fa-magnifying-glass text-dark"></i>
            </button>
        </div>

        <!-- Center Search Bar (Desktop / Tablet) -->
        <div class="topbar-search flex-grow-1 mx-2 mx-lg-4 d-none d-md-block position-relative" style="max-width: 440px;">
            <div class="input-group input-group-sm">
                <span class="input-group-text bg-light border-end-0 rounded-start-pill text-muted ps-3"><i class="fa-solid fa-magnifying-glass"></i></span>
                <input type="text" id="globalSearchInput" class="form-control form-control-sm bg-light border-start-0 rounded-end-pill py-2 text-dark" placeholder="Search anything... (Invoice, Customer, Product...)" style="font-size: 0.8125rem;" autocomplete="off">
            </div>
            <div id="globalSearchResults" class="dropdown-menu shadow-lg border-0 w-100 mt-2 py-2" style="display: none; max-height: 400px; overflow-y: auto; z-index: 1050;">
                <!-- Results inserted dynamically via JS -->
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 gap-sm-3">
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
                    <div class="input-group input-group-sm shadow-sm rounded-pill border bg-white overflow-hidden" style="max-width: 170px;">
                        <span class="input-group-text bg-white text-teal border-0 pe-1"><i class="fa-solid fa-location-dot"></i></span>
                        <select name="branch_id" class="form-select form-select-sm border-0 ps-1 fw-semibold text-dark no-select2" onchange="this.form.submit()" style="cursor: pointer; font-size: 0.8rem; background-position: right 0.5rem center;">
                            @foreach($userBranches as $b)
                                <option value="{{ $b->id }}" {{ $activeBranchId == $b->id ? 'selected' : '' }}>
                                    {{ $b->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </form>
            @endif

            <!-- User Menu Dropdown -->
            <div class="dropdown">
                <button class="btn btn-link text-decoration-none p-0 dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown">
                    <span class="rounded-circle text-white d-inline-flex align-items-center justify-content-center fw-bold shadow-sm" style="width:36px; height:36px; font-size: 0.85rem; background: #011f3b; border: 2px solid #e71e25;">
                        {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                    </span>
                    <div class="d-none d-md-flex flex-column text-start" style="line-height: 1.2;">
                        <span class="fw-bold text-dark small">{{ auth()->user()->name }}</span>
                        <span class="text-muted" style="font-size: 0.7rem;">Administrator</span>
                    </div>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-lg border-0 mt-2">
                    <li class="px-3 py-2 bg-light border-bottom">
                        <div class="fw-bold text-dark">{{ auth()->user()->name }}</div>
                        <div class="text-muted small">{{ auth()->user()->email }}</div>
                    </li>
                    <li>
                        <a class="dropdown-item py-2 text-danger" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                            <i class="fa-solid fa-sign-out-alt me-2"></i> Sign Out
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </header>

    <!-- Mobile Search Panel (Toggled via Mobile Search Icon) -->
    <div id="mobileSearchCollapse" class="d-none bg-white border-bottom p-2 position-sticky shadow-sm" style="top: var(--topbar-height); z-index: 998;">
        <div class="input-group input-group-sm position-relative">
            <span class="input-group-text bg-light border-end-0 text-muted ps-3"><i class="fa-solid fa-magnifying-glass"></i></span>
            <input type="text" id="mobileGlobalSearchInput" class="form-control form-control-sm bg-light border-start-0 py-2 text-dark" placeholder="Search anything... (Invoice, Customer...)" autocomplete="off">
            <button class="btn btn-light border" id="mobileSearchClose" type="button"><i class="fa-solid fa-xmark"></i></button>
        </div>
        <div id="mobileGlobalSearchResults" class="dropdown-menu shadow-lg border-0 w-100 mt-1 py-2" style="display: none; max-height: 350px; overflow-y: auto; z-index: 1050;"></div>
    </div>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>

    <!-- Content Area -->
    <main class="main-content">
        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
                <div class="fw-bold mb-1"><i class="fa-solid fa-triangle-exclamation me-2"></i> Please correct the following input errors:</div>
                <ul class="mb-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm" role="alert">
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
<script>
    // Project-wide Dropdown Popper Configuration:
    // Force 'strategy: fixed' and 'boundary: window' on all Bootstrap dropdowns.
    // This prevents dropdown menus in tables/cards from being clipped by .table-responsive or triggering horizontal/vertical table scrollbars.
    if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown && bootstrap.Dropdown.Default) {
        bootstrap.Dropdown.Default.boundary = 'window';
        bootstrap.Dropdown.Default.popperConfig = function(defaultConfig) {
            return Object.assign({}, defaultConfig, {
                strategy: 'fixed'
            });
        };
    }
</script>
<script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.4/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        if ($.fn.dataTable) {
            $.fn.dataTable.ext.errMode = 'none';
        }
        $('.datatable').DataTable({
            order: [],
            language: {
                search: "_INPUT_",
                searchPlaceholder: "Search records..."
            }
        });
        // Project-wide Searchable Select2 Initialization
        window.initGlobalSelect2 = function(context) {
            let scope = context ? $(context) : $(document);
            scope.find('select:not(.no-select2):not(.dataTables_length select):not(.swal2-select):not(.swal2-container select)').each(function() {
                let $select = $(this);
                if ($select.closest('.swal2-container').length) return;
                if ($select.hasClass("select2-hidden-accessible")) return;

                let options = {
                    theme: 'bootstrap-5',
                    width: '100%',
                    minimumResultsForSearch: 0
                };

                let modalParent = $select.closest('.modal');
                if (modalParent.length) {
                    options.dropdownParent = modalParent;
                }

                $select.select2(options);
            });
        };

        window.initGlobalSelect2();

        $(document).on('shown.bs.modal', function(e) {
            window.initGlobalSelect2(e.target);
        });

        // Universal Select2 Search Autofocus:
        // Automatically focuses the search field as soon as any Select2 dropdown opens,
        // allowing immediate typing without needing to click the search textfield.
        $(document).on('select2:open', function(e) {
            window.requestAnimationFrame(function() {
                let openInput = document.querySelector('.select2-container--open .select2-search__field');
                if (openInput) {
                    openInput.focus();
                }
            });
            setTimeout(function() {
                let openInput = document.querySelector('.select2-container--open .select2-search__field');
                if (openInput && document.activeElement !== openInput) {
                    openInput.focus();
                }
            }, 30);
        });

        // MutationObserver to automatically initialize Select2 on any dynamically added select dropdown anywhere in the app!
        if (typeof MutationObserver !== 'undefined') {
            const select2Observer = new MutationObserver(function(mutations) {
                mutations.forEach(function(mutation) {
                    mutation.addedNodes.forEach(function(node) {
                        if (node.nodeType === 1) {
                            if (node.classList && node.classList.contains('swal2-container')) return;
                            if ($(node).closest('.swal2-container').length) return;
                            if ($(node).is('select:not(.swal2-select)')) {
                                window.initGlobalSelect2(node);
                            } else if ($(node).find('select:not(.swal2-select)').length) {
                                window.initGlobalSelect2(node);
                            }
                        }
                    });
                });
            });
            select2Observer.observe(document.body, { childList: true, subtree: true });
        }

        // Universal Sidebar Toggle Logic (Desktop collapse + Mobile drawer)
        $('#sidebarToggle').on('click', function() {
            if (window.innerWidth >= 992) {
                $('body').toggleClass('sidebar-toggled');
            } else {
                $('#sidebar').toggleClass('show');
                $('#sidebarBackdrop').toggleClass('show');
            }
        });

        $('#sidebarBackdrop, #sidebarCloseBtn').on('click', function() {
            $('#sidebar').removeClass('show');
            $('#sidebarBackdrop').removeClass('show');
        });

        // Close sidebar on mobile when navigating non-toggle links
        $(document).on('click', '#sidebar a.nav-link:not(.nav-toggle)', function() {
            if (window.innerWidth < 992) {
                $('#sidebar').removeClass('show');
                $('#sidebarBackdrop').removeClass('show');
            }
        });

        // Close overlay menus on Escape key
        $(document).on('keydown', function(e) {
            if (e.key === 'Escape') {
                $('#sidebar').removeClass('show');
                $('#sidebarBackdrop').removeClass('show');
                $('#mobileSearchCollapse').addClass('d-none');
                $('#globalSearchResults, #mobileGlobalSearchResults').hide();
            }
        });

        // Mobile Search Toggle & Auto-complete
        $('#mobileSearchToggle').on('click', function() {
            $('#mobileSearchCollapse').toggleClass('d-none');
            if (!$('#mobileSearchCollapse').hasClass('d-none')) {
                setTimeout(function() { $('#mobileGlobalSearchInput').focus(); }, 150);
            }
        });

        $('#mobileSearchClose').on('click', function() {
            $('#mobileSearchCollapse').addClass('d-none');
            $('#mobileGlobalSearchResults').hide();
        });

        // Global SweetAlert2 Delete Confirmation Handler
        $(document).on('submit', 'form.delete-form, form[data-confirm]', function(e) {
            let form = this;
            if ($(form).data('confirmed')) {
                return true;
            }
            e.preventDefault();
            let msg = $(form).data('confirm') || 'Are you sure you want to delete this record? All associated balances and entries will be reversed.';
            Swal.fire({
                title: 'Confirm Deletion',
                text: msg,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: '<i class="fa-solid fa-trash me-1"></i> Yes, Delete',
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    $(form).data('confirmed', true);
                    form.submit();
                }
            });
        });

        // Ensure any dynamically created dropdown instances maintain boundary: window and strategy: fixed
        $(document).on('show.bs.dropdown', function (e) {
            var toggleBtn = e.target;
            if (!toggleBtn.matches('[data-bs-toggle="dropdown"]')) {
                toggleBtn = toggleBtn.querySelector('[data-bs-toggle="dropdown"]') || toggleBtn;
            }
            if (toggleBtn && typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                var instance = bootstrap.Dropdown.getInstance(toggleBtn);
                if (instance && instance._config) {
                    instance._config.boundary = 'window';
                    instance._config.popperConfig = function(defaultConfig) {
                        return Object.assign({}, defaultConfig, {
                            strategy: 'fixed'
                        });
                    };
                }
            }
        });

        // Automatically close open dropdowns when the window or any container (such as .table-responsive) scrolls
        window.addEventListener('scroll', function (e) {
            if (e.target && (e.target.classList?.contains('dropdown-menu') || e.target.closest?.('.dropdown-menu'))) {
                return;
            }
            document.querySelectorAll('[data-bs-toggle="dropdown"][aria-expanded="true"]').forEach(function (toggle) {
                if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
                    var instance = bootstrap.Dropdown.getInstance(toggle);
                    if (instance) {
                        instance.hide();
                    }
                }
            });
        }, true);

        // Global Header & Mobile Search AJAX Auto-complete
        let searchTimer = null;
        $('#globalSearchInput, #mobileGlobalSearchInput').on('input focus', function() {
            clearTimeout(searchTimer);
            let inputEl = $(this);
            let isMobile = inputEl.attr('id') === 'mobileGlobalSearchInput';
            let resultsContainer = isMobile ? $('#mobileGlobalSearchResults') : $('#globalSearchResults');
            let query = inputEl.val().trim();

            if (query.length < 2) {
                resultsContainer.hide().empty();
                return;
            }
            searchTimer = setTimeout(function() {
                $.ajax({
                    url: "{{ route('tenant.global-search') }}",
                    type: "GET",
                    data: { q: query },
                    success: function(res) {
                        let html = '';
                        let hasResults = false;

                        const categories = [
                            { key: 'sales', name: 'Sales Invoices' },
                            { key: 'purchases', name: 'Purchase Orders' },
                            { key: 'products', name: 'Products' },
                            { key: 'customers', name: 'Customers' },
                            { key: 'vendors', name: 'Vendors' }
                        ];

                        categories.forEach(cat => {
                            if (res[cat.key] && res[cat.key].length > 0) {
                                hasResults = true;
                                html += `<div class="dropdown-header text-uppercase fw-bold text-muted small px-3 pt-2 pb-1 border-bottom bg-light" style="font-size:0.7rem;">${cat.name}</div>`;
                                res[cat.key].forEach(item => {
                                    html += `
                                        <a href="${item.url}" class="dropdown-item py-2 px-3 d-flex align-items-center gap-2 text-wrap">
                                            <i class="${item.icon}"></i>
                                            <div>
                                                <div class="fw-semibold text-dark small mb-0">${item.title}</div>
                                                <div class="text-muted extra-small" style="font-size:0.75rem;">${item.subtitle}</div>
                                            </div>
                                        </a>
                                    `;
                                });
                            }
                        });

                        if (!hasResults) {
                            html = `<div class="px-3 py-3 text-center text-muted small"><i class="fa-solid fa-circle-exclamation me-1"></i> No matching records found for "${query}"</div>`;
                        }

                        resultsContainer.html(html).show();
                    }
                });
            }, 250);
        });

        $(document).on('click', function(e) {
            if (!$(e.target).closest('.topbar-search, #mobileSearchCollapse').length) {
                $('#globalSearchResults, #mobileGlobalSearchResults').hide();
            }
        });

        function showExpiryPopup(expiryMsg) {
            var ackNotice = function() {
                fetch('{{ route('tenant.ack-expiry-notice') }}', {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Accept': 'application/json'
                    }
                }).catch(function(){});
            };
            if (typeof Swal !== 'undefined') {
                var esc = function(s) {
                    return $('<div>').text(s || '').html();
                };
                var htmlBody = `
                    <div style="background: linear-gradient(135deg, #013463 0%, #0f172a 100%); padding: 26px 24px 22px; color: #fff; text-align: center;">
                        <div style="width: 58px; height: 58px; border-radius: 16px; background: rgba(245, 158, 11, 0.2); border: 1px solid rgba(251, 191, 36, 0.45); display: inline-flex; align-items: center; justify-content: center; margin-bottom: 12px;">
                            <i class="fa-solid fa-hourglass-half" style="font-size: 1.6rem; color: #fbbf24;"></i>
                        </div>
                        <div style="font-size: 0.72rem; letter-spacing: 0.1em; text-transform: uppercase; font-weight: 700; color: #fcd34d; margin-bottom: 4px;">
                            Subscription Renewal Notice
                        </div>
                        <h4 style="margin: 0; font-weight: 800; font-size: 1.25rem; color: #ffffff;">Account Expiry Reminder</h4>
                    </div>
                    <div style="padding: 22px 26px 14px; text-align: center;">
                        <p style="color: #334155; font-size: 0.96rem; line-height: 1.6; margin-bottom: 14px;">
                            ${esc(expiryMsg)}
                        </p>
                        <div style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 12px; padding: 12px 14px; font-size: 0.83rem; color: #92400e; display: flex; align-items: center; justify-content: center; gap: 8px;">
                            <i class="fa-solid fa-headset"></i>
                            <span>Please reach out to your Hissab Administrator before expiration to avoid service interruption.</span>
                        </div>
                    </div>
                `;
                Swal.fire({
                    html: htmlBody,
                    width: 470,
                    confirmButtonText: '<i class="fa-solid fa-check me-1"></i> I Understand',
                    allowOutsideClick: false,
                    customClass: {
                        popup: 'swal-expiry-popup',
                        confirmButton: 'swal-expiry-btn'
                    },
                    didOpen: function(popup) {
                        $(popup).find('.swal2-select, .select2-container').remove();
                        ackNotice();
                    }
                });
            } else {
                ackNotice();
                alert('Account Expiry Reminder:\n\n' + expiryMsg);
            }
        }

        @if(!empty($expiryWarningPopup))
            showExpiryPopup(@json($expiryWarningPopup));
        @endif

        // Also check when date changes while user is already logged in (tab focus or midnight rollover)
        (function() {
            var loadedDate = new Date().toISOString().slice(0, 10);
            var checkDateRollover = function() {
                var today = new Date().toISOString().slice(0, 10);
                if (today !== loadedDate) {
                    loadedDate = today;
                    fetch('{{ route('tenant.check-expiry-notice') }}', {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(function(r) { return r.json(); })
                    .then(function(data) {
                        if (data && data.show && data.message) {
                            showExpiryPopup(data.message);
                        }
                    }).catch(function(){});
                }
            };
            window.addEventListener('focus', checkDateRollover);
            setInterval(checkDateRollover, 300000);
        })();

        @if(session('open_modal'))
            setTimeout(function() {
                var modalTarget = '{{ session('open_modal') }}';
                var modalEl = document.querySelector(modalTarget);
                if (modalEl && typeof bootstrap !== 'undefined') {
                    var bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                    bsModal.show();
                    setTimeout(function() {
                        $(modalEl).find('input:visible, select:visible').first().focus();
                    }, 400);
                }
            }, 200);
        @endif
    });
</script>
@include('partials.quick_add_modals')
@include('partials.whatsapp_modal')
@yield('scripts')
</body>
</html>
