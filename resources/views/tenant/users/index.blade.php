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

@if($errors->any())
    <div class="alert alert-danger mb-4">
        <ul class="m-0 ps-3">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>User Name</th>
                        <th>Email / Phone</th>
                        <th>Assigned Role</th>
                        <th>Assigned Branch</th>
                        <th>All Branches Access</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $u)
                        <tr>
                            <td>
                                <strong>{{ $u->name }}</strong>
                                @if($u->id == auth()->id())
                                    <span class="badge bg-info text-dark ms-1">You</span>
                                @endif
                            </td>
                            <td>
                                {{ $u->email }}
                                @if($u->phone)
                                    <div class="small text-muted">{{ $u->phone }}</div>
                                @endif
                            </td>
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
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editUserModal{{ $u->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit User Profile
                                            </button>
                                        </li>
                                        @if($u->id != auth()->id() && strtolower($u->role_name ?? '') !== 'tenant owner')
                                            <li><hr class="dropdown-divider my-1"></li>
                                            <li>
                                                <form action="{{ route('tenant.users.destroy', $u->id) }}" method="POST" class="delete-form" data-confirm="Are you sure you want to delete this user account? Access will be revoked immediately.">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item py-2 text-danger">
                                                        <i class="fa-solid fa-trash me-2"></i> Revoke & Delete User
                                                    </button>
                                                </form>
                                            </li>
                                        @endif
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit User Modal -->
                        <div class="modal fade" id="editUserModal{{ $u->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form action="{{ route('tenant.users.update', $u->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content text-start">
                                        <div class="modal-header bg-primary text-white">
                                            <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-pen me-2"></i>Edit User Account — {{ $u->name }}</h5>
                                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Full Name <span class="text-danger">*</span></label>
                                                <input type="text" name="name" class="form-control" value="{{ old('name', $u->name) }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Email Address <span class="text-danger">*</span></label>
                                                <input type="email" name="email" class="form-control" value="{{ old('email', $u->email) }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Phone Number</label>
                                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $u->phone) }}">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">New Password (Leave blank to keep existing)</label>
                                                <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Assign Role <span class="text-danger">*</span></label>
                                                <select name="role_id" class="form-select" required>
                                                    <option value="">Select Role</option>
                                                    @foreach($roles as $r)
                                                        <option value="{{ $r->id }}" {{ $u->role_id == $r->id ? 'selected' : '' }}>{{ $r->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Branch Assignment</label>
                                                <select name="branch_id" class="form-select">
                                                    <option value="">Default Main Branch</option>
                                                    @foreach($branches as $b)
                                                        <option value="{{ $b->id }}" {{ $u->branch_id == $b->id ? 'selected' : '' }}>{{ $b->name }} ({{ $b->branch_code }})</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Account Status <span class="text-danger">*</span></label>
                                                <select name="status" class="form-select" required>
                                                    <option value="active" {{ $u->status == 'active' ? 'selected' : '' }}>Active</option>
                                                    <option value="inactive" {{ $u->status == 'inactive' ? 'selected' : '' }}>Inactive / Blocked</option>
                                                </select>
                                            </div>
                                            <div class="form-check mb-3">
                                                <input type="checkbox" name="all_branches_access" class="form-check-input" id="allBranchEdit{{ $u->id }}" {{ $u->all_branches_access ? 'checked' : '' }}>
                                                <label class="form-check-label" for="allBranchEdit{{ $u->id }}">Grant Access to All Branches</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                            <button type="submit" class="btn btn-primary font-weight-bold">Save Changes</button>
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

<!-- Create User Modal -->
<div class="modal fade" id="createUserModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tenant.users.store') }}" method="POST">
            @csrf
            <div class="modal-content text-start">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Create New User Account</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Full Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="John Doe" value="{{ old('name') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Email Address <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control" placeholder="user@company.com" value="{{ old('email') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone Number</label>
                        <input type="text" name="phone" class="form-control" placeholder="+92 300 0000000" value="{{ old('phone') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Password <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control" placeholder="Minimum 6 characters" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Assign Role <span class="text-danger">*</span></label>
                        <select name="role_id" class="form-select" required>
                            <option value="">Select Role</option>
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->name }}</option>
                            @endforeach
                        </select>
                        <small class="text-muted">Can't find desired role? <a href="{{ route('tenant.roles.create') }}" target="_blank">Create custom role</a></small>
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
                        <input type="checkbox" name="all_branches_access" class="form-check-input" id="allBranch" checked>
                        <label class="form-check-label" for="allBranch">Grant Access to All Branches</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary font-weight-bold">Create User Account</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
