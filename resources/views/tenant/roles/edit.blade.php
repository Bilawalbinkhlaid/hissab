@extends('layouts.app')

@section('title', 'Edit Role — ' . $role->name . ' — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.roles.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Roles List
    </a>
    <h3 class="fw-bold m-0">Edit Business Role: {{ $role->name }}</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.roles.update', $role->id) }}" method="POST">
            @csrf

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Role Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" value="{{ $role->name }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Role Description</label>
                    <input type="text" name="description" class="form-control" value="{{ $role->description }}">
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">Configure Module Permissions</h5>

            <div class="mb-3 d-flex justify-content-between align-items-center bg-light p-3 rounded">
                <span class="fw-bold text-dark"><i class="fa-solid fa-shield-halved me-1 text-primary"></i> Select All Module Privileges</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="selectAllBtn">Toggle All</button>
            </div>

            <div class="row g-4">
                @foreach($permissionsByModule as $module => $perms)
                    <div class="col-md-6 col-lg-4">
                        <div class="card h-100 border shadow-none">
                            <div class="card-header bg-light d-flex justify-content-between align-items-center py-2">
                                <strong class="text-dark">{{ $module }}</strong>
                                <span class="badge bg-secondary">{{ count($perms) }} Privileges</span>
                            </div>
                            <div class="card-body p-3">
                                @foreach($perms as $p)
                                    <div class="form-check mb-2">
                                        <input class="form-check-input perm-checkbox" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="perm_{{ $p->id }}" {{ in_array($p->id, $assignedPermissionIds) ? 'checked' : '' }}>
                                        <label class="form-check-label font-weight-bold" for="perm_{{ $p->id }}">
                                            {{ $p->name }}
                                            <div class="text-muted small"><code>{{ $p->slug }}</code></div>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('tenant.roles.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 fw-bold">
                    <i class="fa-solid fa-check-circle me-1"></i> Update Role Permissions
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let allChecked = false;
    $('#selectAllBtn').click(function() {
        allChecked = !allChecked;
        $('.perm-checkbox').prop('checked', allChecked);
    });
</script>
@endsection
