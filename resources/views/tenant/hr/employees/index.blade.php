@extends('layouts.app')

@section('title', 'Employees Directory — Hissab HR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold m-0">Employees Directory</h3>
        <p class="text-muted small m-0">Manage staff registration, salary packages, transfer modes, and payroll setups</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ route('tenant.hr.components.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-sliders me-1"></i> Allowances &amp; Deductions
        </a>
        <a href="{{ route('tenant.hr.payroll.create') }}" class="btn btn-success fw-semibold">
            <i class="fa-solid fa-calculator me-1"></i> Generate Payroll
        </a>
        <a href="{{ route('tenant.hr.employees.create') }}" class="btn btn-primary fw-semibold">
            <i class="fa-solid fa-user-plus me-1"></i> Register Employee
        </a>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary bg-opacity-10 text-primary p-3"><i class="fa-solid fa-users fs-4"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Registered Employees</div>
                    <div class="fs-4 fw-bold text-dark">{{ $stats['total_employees'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-success bg-opacity-10 text-success p-3"><i class="fa-solid fa-user-check fs-4"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Active Staff</div>
                    <div class="fs-4 fw-bold text-success">{{ $stats['active_employees'] }}</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="rounded-3 bg-warning bg-opacity-10 text-warning p-3"><i class="fa-solid fa-sack-dollar fs-4"></i></div>
                <div>
                    <div class="text-muted small fw-semibold">Est. Monthly Net Payroll</div>
                    <div class="fs-4 fw-bold text-primary">PKR {{ number_format($stats['monthly_payroll_est'], 2) }}</div>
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
                        <th>Code</th>
                        <th>Employee &amp; Designation</th>
                        <th>Contact / CNIC</th>
                        <th>Branch</th>
                        <th class="text-end">Basic Salary</th>
                        <th class="text-end">Allow / Ded</th>
                        <th class="text-end">Net Salary</th>
                        <th>Salary Mode</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($employees as $emp)
                        <tr>
                            <td><code>{{ $emp->employee_code }}</code></td>
                            <td>
                                <strong class="text-dark">{{ $emp->name }}</strong>
                                <div class="small text-muted">
                                    {{ $emp->designation ?: 'Staff' }}{{ $emp->department ? ' • ' . $emp->department : '' }}
                                </div>
                            </td>
                            <td>
                                <div>{{ $emp->phone }}</div>
                                @if($emp->cnic)
                                    <div class="small text-muted">CNIC: {{ $emp->cnic }}</div>
                                @endif
                            </td>
                            <td>{{ $emp->branch_name ?: 'All Branches' }}</td>
                            <td class="text-end fw-semibold">PKR {{ number_format($emp->basic_salary, 2) }}</td>
                            <td class="text-end small">
                                <span class="text-success d-block">+{{ number_format($emp->total_allowances, 2) }}</span>
                                <span class="text-danger d-block">-{{ number_format($emp->total_deductions, 2) }}</span>
                            </td>
                            <td class="text-end fw-bold text-primary">PKR {{ number_format($emp->net_salary, 2) }}</td>
                            <td>
                                @if($emp->payment_mode === 'bank')
                                    <span class="badge bg-info text-dark">
                                        <i class="fa-solid fa-building-columns me-1"></i> Bank
                                    </span>
                                    @if($emp->default_account_name)
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $emp->default_account_name }}</div>
                                    @endif
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">
                                        <i class="fa-solid fa-money-bill-wave me-1"></i> Cash
                                    </span>
                                    @if($emp->default_account_name)
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ $emp->default_account_name }}</div>
                                    @endif
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $emp->status === 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($emp->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="dropdown d-inline-block action-dropdown">
                                    <button class="btn btn-light btn-sm rounded-circle p-0 btn-action-trigger" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                        <i class="fa-solid fa-ellipsis-vertical"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                        <li>
                                            <a class="dropdown-item py-2 fw-semibold text-primary" href="{{ route('tenant.hr.employees.setup', $emp->id) }}">
                                                <i class="fa-solid fa-sliders me-2"></i> Payroll Setup &amp; Allowances
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item py-2" data-bs-toggle="modal" data-bs-target="#editEmpModal{{ $emp->id }}">
                                                <i class="fa-solid fa-pen-to-square me-2 text-secondary"></i> Edit Profile
                                            </button>
                                        </li>
                                        <li><hr class="dropdown-divider my-1"></li>
                                        <li>
                                            <form action="{{ route('tenant.hr.employees.destroy', $emp->id) }}" method="POST" class="delete-form d-inline" data-confirm="Remove employee {{ $emp->name }}?">
                                                @csrf
                                                <button type="submit" class="dropdown-item py-2 text-danger">
                                                    <i class="fa-solid fa-trash me-2"></i> Delete
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Employee Modals -->
@foreach($employees as $emp)
<div class="modal fade" id="editEmpModal{{ $emp->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form action="{{ route('tenant.hr.employees.update', $emp->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Edit Employee — {{ $emp->employee_code }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Full Name *</label>
                        <input type="text" name="name" class="form-control" value="{{ $emp->name }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Father / Husband Name</label>
                        <input type="text" name="father_name" class="form-control" value="{{ $emp->father_name }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Phone *</label>
                        <input type="text" name="phone" class="form-control" value="{{ $emp->phone }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">CNIC</label>
                        <input type="text" name="cnic" class="form-control" value="{{ $emp->cnic }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Email</label>
                        <input type="email" name="email" class="form-control" value="{{ $emp->email }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Branch</label>
                        <select name="branch_id" class="form-select">
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}" {{ $emp->branch_id == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Department</label>
                        <input type="text" name="department" class="form-control" value="{{ $emp->department }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Designation</label>
                        <input type="text" name="designation" class="form-control" value="{{ $emp->designation }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Basic Salary (PKR) *</label>
                        <input type="number" step="0.01" min="0" name="basic_salary" class="form-control" value="{{ $emp->basic_salary }}" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Salary Transfer Mode *</label>
                        <select name="payment_mode" class="form-select modal-pay-mode no-select2" data-emp="{{ $emp->id }}" required>
                            <option value="cash" {{ $emp->payment_mode === 'cash' ? 'selected' : '' }}>Cash (Cash In Hand)</option>
                            <option value="bank" {{ $emp->payment_mode === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Pay From Account</label>
                        <select name="default_account_id" class="form-select modal-account-select no-select2" data-emp="{{ $emp->id }}">
                            @foreach($cashAccounts as $ca)
                                <option value="{{ $ca->id }}" data-type="cash" {{ $emp->default_account_id == $ca->id ? 'selected' : '' }}>[Cash] {{ $ca->account_name }}</option>
                            @endforeach
                            @foreach($bankAccounts as $ba)
                                <option value="{{ $ba->id }}" data-type="bank" {{ $emp->default_account_id == $ba->id ? 'selected' : '' }}>[Bank] {{ $ba->account_name }} ({{ $ba->bank_name }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Employee Bank Name</label>
                        <input type="text" name="bank_name" class="form-control" value="{{ $emp->bank_name }}" placeholder="e.g., Meezan Bank">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Employee Account Title</label>
                        <input type="text" name="bank_account_title" class="form-control" value="{{ $emp->bank_account_title }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Employee Account / IBAN #</label>
                        <input type="text" name="bank_account_number" class="form-control" value="{{ $emp->bank_account_number }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Joining Date</label>
                        <input type="date" name="joining_date" class="form-control" value="{{ $emp->joining_date }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" {{ $emp->status === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="inactive" {{ $emp->status === 'inactive' ? 'selected' : '' }}>Inactive</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label fw-semibold">Address</label>
                        <input type="text" name="address" class="form-control" value="{{ $emp->address }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <a href="{{ route('tenant.hr.employees.setup', $emp->id) }}" class="btn btn-outline-primary me-auto">
                    <i class="fa-solid fa-sliders me-1"></i> Configure Allowances &amp; Deductions
                </a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary fw-semibold">Save Changes</button>
            </div>
        </form>
    </div>
</div>
@endforeach
@endsection

@section('scripts')
<script>
    function syncEditModalAcc($modeEl) {
        const mode = $modeEl.val();
        const empId = $modeEl.data('emp');
        const $acc = $(`.modal-account-select[data-emp="${empId}"]`);
        let first = null;
        $acc.find('option').each(function() {
            const match = $(this).data('type') === mode;
            $(this).prop('disabled', !match).toggle(match);
            if (match && !first) first = $(this).val();
        });
        const sel = $acc.find('option:selected');
        if (!sel.length || sel.data('type') !== mode) {
            if (first) $acc.val(first);
        }
    }
    $(document).ready(function() {
        $('.modal-pay-mode').each(function() { syncEditModalAcc($(this)); });
        $(document).on('change', '.modal-pay-mode', function() { syncEditModalAcc($(this)); });
    });
</script>
@endsection
