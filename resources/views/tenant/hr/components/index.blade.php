@extends('layouts.app')

@section('title', 'Allowances & Deductions — Hissab HR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold m-0">Allowances &amp; Deductions</h3>
        <p class="text-muted small m-0">Define recurring or percentage-based payroll heads used across employee salary setups</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('tenant.hr.employees.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-users me-1"></i> Employees Directory
        </a>
        <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#addComponentModal">
            <i class="fa-solid fa-plus-circle me-1"></i> Add Allowance / Deduction
        </button>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3"><i class="fa-solid fa-circle-plus fs-4"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Allowance Heads</div>
                    <div class="fs-4 fw-bold text-success">{{ $allowancesCount }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-danger bg-opacity-10 text-danger p-3"><i class="fa-solid fa-circle-minus fs-4"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Deduction Heads</div>
                    <div class="fs-4 fw-bold text-danger">{{ $deductionsCount }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3"><i class="fa-solid fa-calculator fs-4"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Total Active Rules</div>
                    <div class="fs-4 fw-bold text-primary">{{ $components->where('status', 'active')->count() }}</div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>Component Name</th>
                        <th>Category</th>
                        <th>Calculation Type</th>
                        <th class="text-end">Default Amount / %</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($components as $comp)
                        <tr>
                            <td class="fw-bold text-dark">{{ $comp->name }}</td>
                            <td>
                                @if($comp->type === 'allowance')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-1">
                                        <i class="fa-solid fa-arrow-up me-1"></i> Allowance (+)
                                    </span>
                                @else
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-3 py-1">
                                        <i class="fa-solid fa-arrow-down me-1"></i> Deduction (-)
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $comp->calculation_type === 'percentage' ? '% of Basic Salary' : 'Fixed Amount (PKR)' }}
                                </span>
                            </td>
                            <td class="text-end fw-semibold">
                                @if($comp->calculation_type === 'percentage')
                                    {{ number_format($comp->default_value, 2) }}%
                                @else
                                    PKR {{ number_format($comp->default_value, 2) }}
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $comp->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($comp->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <button type="button" class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#editCompModal{{ $comp->id }}">
                                    <i class="fa-solid fa-pen-to-square"></i> Edit
                                </button>
                                <form action="{{ route('tenant.hr.components.destroy', $comp->id) }}" method="POST" class="delete-form d-inline" data-confirm="Delete {{ $comp->name }} from Allowance/Deduction heads?">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Modal -->
<div class="modal fade" id="addComponentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tenant.hr.components.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-plus-circle text-primary me-2"></i>Add Allowance / Deduction</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Title / Name *</label>
                    <input type="text" name="name" class="form-control" placeholder="e.g., Conveyance Allowance, Tax Deduction" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="allowance">Allowance (+ Addition)</option>
                            <option value="deduction">Deduction (- Subtract)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Calculation Basis *</label>
                        <select name="calculation_type" class="form-select" required>
                            <option value="fixed">Fixed PKR Amount</option>
                            <option value="percentage">% of Basic Salary</option>
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Default Value</label>
                        <input type="number" step="0.01" min="0" name="default_value" class="form-control" value="0.00">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-semibold">Save Component</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Modals -->
@foreach($components as $comp)
<div class="modal fade" id="editCompModal{{ $comp->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tenant.hr.components.update', $comp->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Edit {{ $comp->name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Title / Name *</label>
                    <input type="text" name="name" class="form-control" value="{{ $comp->name }}" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Type *</label>
                        <select name="type" class="form-select" required>
                            <option value="allowance" {{ $comp->type === 'allowance' ? 'selected' : '' }}>Allowance (+)</option>
                            <option value="deduction" {{ $comp->type === 'deduction' ? 'selected' : '' }}>Deduction (-)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Calculation Basis *</label>
                        <select name="calculation_type" class="form-select" required>
                            <option value="fixed" {{ $comp->calculation_type === 'fixed' ? 'selected' : '' }}>Fixed PKR Amount</option>
                            <option value="percentage" {{ $comp->calculation_type === 'percentage' ? 'selected' : '' }}>% of Basic Salary</option>
                        </select>
                    </div>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Default Value</label>
                        <input type="number" step="0.01" min="0" name="default_value" class="form-control" value="{{ $comp->default_value }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ $comp->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $comp->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-semibold">Update Component</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection
