@extends('layouts.super_admin')

@section('title', 'Tenants Directory — Super Admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Registered Organizations / Tenants</h3>
        <p class="text-muted m-0">Manage multi-tenant client accounts, active branches, and access status</p>
    </div>
    <a href="{{ route('super-admin.tenants.create') }}" class="btn btn-danger font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> Register Tenant
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Organization</th>
                        <th>Contact Email</th>
                        <th>Phone</th>
                        <th>Branches</th>
                        <th>Users</th>
                        <th>Status</th>
                        <th>Expiry Date</th>
                        <th>Created</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($tenants as $tenant)
                        <tr>
                            <td>#{{ $tenant->id }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <img src="{{ asset($tenant->logo ?: 'images/logo.png') }}" alt="Logo" class="rounded border p-1 bg-white" style="width: 36px; height: 36px; object-fit: contain;">
                                    <div>
                                        <strong>{{ $tenant->name }}</strong>
                                        @if($tenant->legal_name)
                                            <div class="small text-muted">{{ $tenant->legal_name }}</div>
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td>{{ $tenant->email }}</td>
                            <td>{{ $tenant->phone }}</td>
                            <td><span class="badge bg-secondary">{{ $tenant->branch_count }} Branches</span></td>
                            <td><span class="badge bg-info text-dark">{{ $tenant->user_count }} Users</span></td>
                            <td>
                                <span class="badge bg-{{ $tenant->status == 'active' ? 'success' : ($tenant->status == 'pending' ? 'info text-dark' : ($tenant->status == 'suspended' ? 'warning text-dark' : 'danger')) }}">
                                    {{ ucfirst($tenant->status) }}
                                </span>
                            </td>
                            <td>
                                @if(!empty($tenant->subscription_expires_at))
                                    {{ \Carbon\Carbon::parse($tenant->subscription_expires_at)->format('Y-m-d') }}
                                @else
                                    <span class="text-muted small">Unlimited</span>
                                @endif
                            </td>
                            <td>{{ \Carbon\Carbon::parse($tenant->created_at)->format('Y-m-d') }}</td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('super-admin.tenants.show', $tenant->id) }}">
                                                <i class="fa-solid fa-eye me-2 text-primary"></i> View Tenant Details
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item py-2" href="{{ route('super-admin.tenants.edit', $tenant->id) }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-warning"></i> Edit Tenant Profile
                                            </a>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#statusModal{{ $tenant->id }}">
                                                <i class="fa-solid fa-gear me-2 text-secondary"></i> Change Status
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <!-- Status Modal -->
                        <div class="modal fade" id="statusModal{{ $tenant->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form action="{{ route('super-admin.tenants.status', $tenant->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Update Status — {{ $tenant->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Account Status</label>
                                                <select name="status" class="form-select">
                                                    <option value="pending" {{ $tenant->status == 'pending' ? 'selected' : '' }}>Pending Approval</option>
                                                    <option value="active" {{ $tenant->status == 'active' ? 'selected' : '' }}>Active (Full Access)</option>
                                                    <option value="suspended" {{ $tenant->status == 'suspended' ? 'selected' : '' }}>Suspended (Access Blocked)</option>
                                                    <option value="inactive" {{ $tenant->status == 'inactive' ? 'selected' : '' }}>Inactive (Archived)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-danger">Save Changes</button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
