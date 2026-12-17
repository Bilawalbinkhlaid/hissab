@extends('layouts.app')

@section('title', 'Branch Management — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Organization Branches</h3>
        <p class="text-muted m-0">Create and manage multi-branch physical locations</p>
    </div>
    <button type="button" class="btn btn-primary font-weight-bold" data-bs-toggle="modal" data-bs-target="#createBranchModal">
        <i class="fa-solid fa-plus me-1"></i> Add New Branch
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Branch Name</th>
                        <th>City</th>
                        <th>Phone</th>
                        <th>Manager</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($branches as $b)
                        <tr>
                            <td><code>{{ $b->branch_code }}</code></td>
                            <td><strong>{{ $b->name }}</strong></td>
                            <td>{{ $b->city ?? '-' }}</td>
                            <td>{{ $b->phone ?? '-' }}</td>
                            <td>{{ $b->manager_name ?? 'Unassigned' }}</td>
                            <td>
                                <span class="badge bg-{{ $b->status == 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($b->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editBranchModal{{ $b->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Branch
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Branch Modal -->
                        <div class="modal fade" id="editBranchModal{{ $b->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form action="{{ route('tenant.branches.update', $b->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Branch — {{ $b->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Branch Name</label>
                                                <input type="text" name="name" class="form-control" value="{{ $b->name }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Phone</label>
                                                <input type="text" name="phone" class="form-control" value="{{ $b->phone }}">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">City</label>
                                                <input type="text" name="city" class="form-control" value="{{ $b->city }}">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Manager Name</label>
                                                <input type="text" name="manager_name" class="form-control" value="{{ $b->manager_name }}">
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Changes</button>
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

<!-- Create Branch Modal -->
<div class="modal fade" id="createBranchModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tenant.branches.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Branch</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Branch Code <span class="text-danger">*</span></label>
                        <input type="text" name="branch_code" class="form-control" placeholder="e.g. BR-003" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Branch Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Saddar Branch" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">City</label>
                        <input type="text" name="city" class="form-control" placeholder="Karachi">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Phone</label>
                        <input type="text" name="phone" class="form-control" placeholder="+92 300 0000000">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Branch Manager</label>
                        <input type="text" name="manager_name" class="form-control" placeholder="Manager Name">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" class="btn btn-primary">Create Branch</button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
