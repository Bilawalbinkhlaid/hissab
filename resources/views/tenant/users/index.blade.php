@extends('layouts.app')

@section('title', 'Users Management — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Users & Access Control</h3>
        <p class="text-muted m-0">Manage organization staff accounts, assigned branches, and custom RBAC roles</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('tenant.roles.index') }}" class="btn btn-outline-primary fw-bold">
            <i class="fa-solid fa-shield-halved me-1"></i> Manage Custom Roles
        </a>
        <button type="button" class="btn btn-primary fw-bold" data-bs-toggle="modal" data-bs-target="#createUserModal">
            <i class="fa-solid fa-user-plus me-1"></i> Add New User
        </button>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>User Name</th>
                        <th>Email</th>
                        <th>Assigned Role</th>
                        <th>Assigned Branch</th>
                        <th>All Branches Access</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td><strong>{{ $u->name }}</strong></td>
                            <td>{{ $u->email }}</td>
                            <td>
                                <span class="badge bg-primary text-uppercase">
                                    <i class="fa-solid fa-user-shield me-1"></i> {{ $u->role_name ?: 'No Role Assigned' }}
                                </span>
                            </td>
                            <td>{{ $u->branch_name ?? 'All Branches' }}</td>
                            <td>
                                <span class="badge bg-{{ $u->all_branches_access ? 'success' : 'secondary' }}">
                                    {{ $u->all_branches_access ? 'Yes' : 'No' }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $u->status == 'active' ? 'success' : 'danger' }}">
                                    {{ ucfirst($u->status) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tenant.users.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Create New User Account</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="John Doe" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="user@company.com" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Assign Role <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select" required>
                            <option value="">Select Role</option>
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Can't find desired role? <a href="{{ route('tenant.roles.create') }}" target="_blank">Create a new custom role</a></small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Branch Assignment</label>
                        <select name="branch_id" class="form-select">
                            <option value="">Default Main Branch</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name }} ({{ $b->branch_code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-check mb-3">
                        <input type="checkbox" name="all_branches_access" class="form-check-input" id="allBranch">
                        <label class="form-check-label" for="allBranch">Grant Access to All Branches</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create User Account</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
