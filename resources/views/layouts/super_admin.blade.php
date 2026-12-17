<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Super Admin — Hissab SaaS Control Center')</title>
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/hissab-icon.png') }}">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/dataTables.bootstrap5.min.css">

    <style>
        :root {
            --sidebar-width: 250px;
            --topbar-height: 60px;
            --super-primary: #e71e25;
            --dark-sidebar: #011f3b;
        }
        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background-color: #f8fafc;
            margin: 0;
        }
        #sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background-color: var(--dark-sidebar);
            color: #94a3b8;
            z-index: 1000;
        }
        #sidebar .brand {
            height: var(--topbar-height);
            display: flex;
            align-items: center;
            padding: 0 20px;
            background: #01162b;
            color: #ffffff;
            font-weight: 700;
            font-size: 1.1rem;
        }
        #sidebar .nav-link {
            color: #94a3b8;
            padding: 12px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.9rem;
            border-left: 3px solid transparent;
        }
        #sidebar .nav-link:hover, #sidebar .nav-link.active {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.05);
            border-left-color: var(--super-primary);
        }
        #wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }
        #topbar {
            height: var(--topbar-height);
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 24px;
        }
        .main-content {
            padding: 24px;
        }
    </style>
    @yield('styles')
</head>
<body>

<nav id="sidebar">
    <div class="brand d-flex align-items-center justify-content-between">
        <a href="{{ route('super-admin.dashboard') }}" class="d-flex align-items-center text-decoration-none">
            <div class="bg-white rounded-3 px-2 py-1 shadow-sm d-flex align-items-center">
                <img src="{{ asset('images/hissab-logo.png') }}" alt="HISSAB" style="height: 30px; width: auto; object-fit: contain;">
            </div>
        </a>
        <span class="badge ms-auto" style="font-size: 0.65rem; background-color: #e71e25; color: #ffffff;">SUPER ADMIN</span>
    </div>

    <div class="p-3 text-uppercase text-muted fw-bold small">Platform Overview</div>
    <a href="{{ route('super-admin.dashboard') }}" class="nav-link {{ request()->routeIs('super-admin.dashboard') ? 'active' : '' }}">
        <i class="fa-solid fa-chart-pie"></i> Platform Metrics
    </a>
    <a href="{{ route('super-admin.tenants.index') }}" class="nav-link {{ request()->routeIs('super-admin.tenants.*') ? 'active' : '' }}">
        <i class="fa-solid fa-building"></i> Tenants Management
    </a>
    <a href="{{ route('super-admin.tenants.create') }}" class="nav-link">
        <i class="fa-solid fa-plus-circle"></i> Register New Tenant
    </a>

    <div class="p-3 text-uppercase text-muted fw-bold small">System</div>
    <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="nav-link text-danger">
        <i class="fa-solid fa-sign-out-alt"></i> Logout
    </a>
</nav>

<div id="wrapper">
    <header id="topbar">
        <span class="badge bg-danger text-uppercase px-3 py-2 fs-6">Global Super Admin Mode</span>
        <div class="d-flex align-items-center gap-3">
            <span class="fw-semibold text-dark">{{ auth()->user()->name }}</span>
        </div>
    </header>

    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">@csrf</form>

    <main class="main-content">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show">
                <i class="fa-solid fa-circle-check me-2"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </main>
</div>

<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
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
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
    $(document).ready(function() {
        $('.datatable').DataTable({
            order: []
        });

        // Automatically close open dropdowns on scroll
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
    });
</script>
@yield('scripts')
</body>
</html>
