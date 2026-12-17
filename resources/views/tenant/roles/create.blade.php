@extends('layouts.app')

@section('title', 'Create Custom Role — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.roles.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Roles List
    </a>
    <h3 class="fw-bold m-0">Create Custom Business Role</h3>
    <p class="text-muted small m-0">Configure fine-grained module access and granular View, Create, Edit, Delete privileges</p>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        @if($errors->any())
            <div class="alert alert-danger mb-4">
                <ul class="m-0 ps-3">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('tenant.roles.store') }}" method="POST">
            @csrf

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Role Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Sales Cashier, Accountant, Inventory Officer" value="{{ old('name') }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Role Description</label>
                    <input type="text" name="description" class="form-control" placeholder="Brief summary of duties and privileges" value="{{ old('description') }}">
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded mb-4 border">
                <div>
                    <h5 class="fw-bold text-primary m-0"><i class="fa-solid fa-shield-halved me-2"></i>Configure Module Privileges</h5>
                    <span class="text-muted small">Select granular rights organized in structured feature boxes</span>
                </div>
                <button type="button" class="btn btn-sm btn-outline-primary fw-bold" id="toggleAllGlobalBtn">
                    <i class="fa-solid fa-square-check me-1"></i> Check / Uncheck All System Privileges
                </button>
            </div>

            <!-- Permission Modules Sections -->
            @foreach($permissionsByModule as $moduleName => $features)
                <div class="card mb-4 border shadow-none module-card">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                        <h5 class="fw-bold m-0 text-dark">
                            <i class="fa-solid fa-folder-tree text-primary me-2"></i>{{ $moduleName }}
                        </h5>
                        <button type="button" class="btn btn-xs btn-outline-secondary select-module-btn px-2 py-1" style="font-size:0.78rem;">
                            Toggle Section All
                        </button>
                    </div>
                    <div class="card-body p-3 bg-light bg-opacity-10">
                        <div class="row g-3">
                            @foreach($features as $featureName => $perms)
                                <div class="col-md-6">
                                    <div class="card h-100 border shadow-none feature-box">
                                        <div class="card-header bg-light py-2 px-3 d-flex justify-content-between align-items-center border-bottom">
                                            <strong class="text-dark fs-6 font-weight-bold">
                                                <i class="fa-solid fa-box-archive text-secondary me-2"></i>{{ $featureName }}
                                            </strong>
                                            <button type="button" class="btn btn-link btn-sm text-decoration-none p-0 select-feature-btn" style="font-size: 0.75rem; color: #495057;">
                                                Select All
                                            </button>
                                        </div>
                                        <div class="card-body p-3 bg-white">
                                            <div class="d-flex flex-wrap gap-2 align-items-center">
                                                @foreach($perms as $p)
                                                    <div class="form-check form-switch me-3 mb-1">
                                                        <input class="form-check-input perm-checkbox" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="perm_{{ $p->id }}" {{ (is_array(old('permissions')) && in_array($p->id, old('permissions'))) ? 'checked' : '' }}>
                                                        <label class="form-check-label font-weight-bold text-secondary" for="perm_{{ $p->id }}" style="font-size: 0.88rem;">
                                                            {{ $p->action_label }}
                                                        </label>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('tenant.roles.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 fw-bold">
                    <i class="fa-solid fa-check-circle me-1"></i> Save Custom Role
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        let globalChecked = false;
        $('#toggleAllGlobalBtn').click(function() {
            globalChecked = !globalChecked;
            $('.perm-checkbox').prop('checked', globalChecked);
        });

        $('.select-module-btn').click(function() {
            let card = $(this).closest('.module-card');
            let checkboxes = card.find('.perm-checkbox');
            let allChecked = checkboxes.length === checkboxes.filter(':checked').length;
            checkboxes.prop('checked', !allChecked);
        });

        $('.select-feature-btn').click(function() {
            let box = $(this).closest('.feature-box');
            let checkboxes = box.find('.perm-checkbox');
            let allChecked = checkboxes.length === checkboxes.filter(':checked').length;
            checkboxes.prop('checked', !allChecked);
        });
    });
</script>
@endsection
