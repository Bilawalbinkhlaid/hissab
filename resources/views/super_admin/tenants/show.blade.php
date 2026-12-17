@extends('layouts.super_admin')

@section('title', $tenant->name . ' — Tenant Overview')

@section('content')
<div class="mb-4">
    <a href="{{ route('super-admin.tenants.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Tenants Directory
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset($tenant->logo ?: 'images/logo.png') }}" alt="Logo" class="rounded border p-1 bg-white shadow-sm" style="height: 50px; width: auto; object-fit: contain;">
            <div>
                <h3 class="fw-bold m-0">{{ $tenant->name }}</h3>
                <p class="text-muted m-0">Tenant ID: #{{ $tenant->id }} | UUID: {{ $tenant->uuid }} | STRN/NTN: {{ $tenant->tax_number ?? 'N/A' }}</p>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('super-admin.tenants.edit', $tenant->id) }}" class="btn btn-warning btn-sm font-weight-bold">
                <i class="fa-solid fa-pen-to-square me-1"></i> Edit Tenant
            </a>
            <span class="badge bg-{{ $tenant->status == 'active' ? 'success' : 'warning' }} fs-6">
                {{ ucfirst($tenant->status) }}
            </span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Total Sales</span>
            <h4 class="fw-bold m-0">PKR {{ number_format($stats['total_sales'], 2) }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Total Purchases</span>
            <h4 class="fw-bold m-0">PKR {{ number_format($stats['total_purchases'], 2) }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Customers / Vendors</span>
            <h4 class="fw-bold m-0">{{ $stats['total_customers'] }} / {{ $stats['total_vendors'] }}</h4>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Catalog Products</span>
            <h4 class="fw-bold m-0">{{ $stats['total_products'] }}</h4>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Branches List -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-code-branch me-2 text-primary"></i> Branches ({{ $branches->count() }})</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach($branches as $b)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $b->name }}</strong> <span class="badge bg-secondary">{{ $b->branch_code }}</span>
                                <div class="small text-muted">{{ $b->city ?? 'No City' }} | Manager: {{ $b->manager_name ?? 'N/A' }}</div>
                            </div>
                            <span class="badge bg-{{ $b->status == 'active' ? 'success' : 'secondary' }}">{{ ucfirst($b->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <!-- Users List -->
    <div class="col-md-6">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-users me-2 text-success"></i> Users Roster ({{ $users->count() }})</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach($users as $u)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $u->name }}</strong>
                                <div class="small text-muted">{{ $u->email }}</div>
                            </div>
                            <span class="badge bg-{{ $u->status == 'active' ? 'success' : 'danger' }}">{{ ucfirst($u->status) }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</div>
@endsection
