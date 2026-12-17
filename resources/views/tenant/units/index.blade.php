@extends('layouts.app')

@section('title', 'Measurement Units — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Measurement Units</h3>
        <p class="text-muted m-0">Configure product quantities units (Pcs, Kg, Liter, Meter, Box)</p>
    </div>
    <button type="button" class="btn btn-primary font-weight-bold" data-bs-toggle="modal" data-bs-target="#createUnitModal">
        <i class="fa-solid fa-plus me-1"></i> Add Unit
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Unit Name</th>
                        <th>Short Code</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($units as $unit)
                        <tr>
                            <td><strong>{{ $unit->name }}</strong></td>
                            <td><code>{{ $unit->short_name }}</code></td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editUnitModal{{ $unit->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Unit
                                            </button>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>

                        <!-- Edit Modal -->
                        <div class="modal fade" id="editUnitModal{{ $unit->id }}" tabindex="-1">
                            <div class="modal-dialog">
                                <form action="{{ route('tenant.units.update', $unit->id) }}" method="POST">
                                    @csrf
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Unit — {{ $unit->name }}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Unit Name</label>
                                                <input type="text" name="name" class="form-control" value="{{ $unit->name }}" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label font-weight-bold">Short Name</label>
                                                <input type="text" name="short_name" class="form-control" value="{{ $unit->short_name }}" required>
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

<!-- Create Modal -->
<div class="modal fade" id="createUnitModal" tabindex="-1">
    <div class="modal-dialog">
        <form action="{{ route('tenant.units.store') }}" method="POST">
            @csrf
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" placeholder="e.g. Kilogram, Pieces, Meters" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label font-weight-bold">Short Name <span class="text-danger">*</span></label>
                        <input type="text" name="short_name" class="form-control" placeholder="e.g. kg, pcs, m" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="submit" name="action" value="save_and_close" class="btn btn-outline-primary fw-bold">
                        <i class="fa-solid fa-check me-1"></i> Save & Close
                    </button>
                    <button type="submit" name="action" value="save_and_new" class="btn btn-primary fw-bold">
                        <i class="fa-solid fa-plus-circle me-1"></i> Save & New
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
