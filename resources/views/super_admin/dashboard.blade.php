@extends('layouts.super_admin')

@section('title', 'Platform Metrics — Super Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Platform Overview & Metrics</h3>
        <p class="text-muted m-0">System-wide monitoring across all registered tenants and branches</p>
    </div>
    <a href="{{ route('super-admin.tenants.create') }}" class="btn btn-danger font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> Add New Tenant
    </a>
</div>

<!-- KPI Cards Grid -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card bg-primary text-white p-3 shadow-sm border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase small m-0">Total Tenants</h6>
                    <h2 class="fw-bold m-0 mt-1">{{ $stats['total_tenants'] }}</h2>
                </div>
                <i class="fa-solid fa-building fa-2x text-white-50"></i>
            </div>
            <div class="small mt-2">
                <span class="badge bg-light text-dark">{{ $stats['active_tenants'] }} Active</span>
                <span class="badge bg-warning text-dark">{{ $stats['suspended_tenants'] }} Suspended</span>
            </div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-success text-white p-3 shadow-sm border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase small m-0">Total Branches</h6>
                    <h2 class="fw-bold m-0 mt-1">{{ $stats['total_branches'] }}</h2>
                </div>
                <i class="fa-solid fa-code-branch fa-2x text-white-50"></i>
            </div>
            <div class="small mt-2 text-white-50">Active locations across organizations</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-info text-white p-3 shadow-sm border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase small m-0">System Users</h6>
                    <h2 class="fw-bold m-0 mt-1">{{ $stats['total_users'] }}</h2>
                </div>
                <i class="fa-solid fa-users fa-2x text-white-50"></i>
            </div>
            <div class="small mt-2 text-white-50">Registered tenant accounts</div>
        </div>
    </div>

    <div class="col-md-3">
        <div class="card bg-dark text-white p-3 shadow-sm border-0">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="text-white-50 text-uppercase small m-0">Gross Platform Sales</h6>
                    <h2 class="fw-bold m-0 mt-1">PKR {{ number_format($stats['total_sales'], 2) }}</h2>
                </div>
                <i class="fa-solid fa-money-bill-wave fa-2x text-white-50"></i>
            </div>
            <div class="small mt-2 text-white-50">Total transaction volume</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Recent Tenants -->
    <div class="col-md-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-building me-2 text-danger"></i> Recently Registered Tenants</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0">
                        <thead class="table-light">
                            <tr>
                                <th>Tenant Name</th>
                                <th>Email</th>
                                <th>Status</th>
                                <th>Registered</th>
                                <th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($recentTenants as $tenant)
                                <tr>
                                    <td class="fw-bold">{{ $tenant->name }}</td>
                                    <td>{{ $tenant->email }}</td>
                                    <td>
                                        <span class="badge bg-{{ $tenant->status == 'active' ? 'success' : ($tenant->status == 'suspended' ? 'warning' : 'danger') }}">
                                            {{ ucfirst($tenant->status) }}
                                        </span>
                                    </td>
                                    <td>{{ \Carbon\Carbon::parse($tenant->created_at)->format('Y-m-d') }}</td>
                                    <td class="text-end">
                                        <a href="{{ route('super-admin.tenants.show', $tenant->id) }}" class="btn btn-sm btn-outline-primary">
                                            <i class="fa-solid fa-eye"></i> View
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-muted">No tenants registered yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Audit Logs -->
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-clock-rotate-left me-2 text-primary"></i> Live Audit Activity</h5>
            </div>
            <div class="card-body p-3">
                <ul class="list-group list-group-flush">
                    @forelse($recentLogs as $log)
                        <li class="list-group-item px-0 py-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <strong class="small text-dark">{{ $log->user_name ?? 'System' }}</strong>
                                <span class="badge bg-secondary text-uppercase" style="font-size: 0.65rem;">{{ $log->action }}</span>
                            </div>
                            <div class="small text-muted">
                                {{ $log->tenant_name ? '['.$log->tenant_name.'] ' : '' }} {{ $log->module }} #{{ $log->record_id }}
                            </div>
                            <div class="text-muted" style="font-size: 0.75rem;">
                                {{ \Carbon\Carbon::parse($log->created_at)->diffForHumans() }}
                            </div>
                        </li>
                    @empty
                        <li class="list-group-item text-center text-muted">No activity logs recorded.</li>
                    @endforelse
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
