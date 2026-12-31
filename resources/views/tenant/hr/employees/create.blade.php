@extends('layouts.app')

@section('title', 'Register New Employee — Hissab HR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <a href="{{ route('tenant.hr.employees.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Employees
        </a>
        <h3 class="fw-bold m-0">Employee Registration</h3>
        <p class="text-muted small m-0">Register employee profile, bank details, base salary, and initial allowances/deductions</p>
    </div>
</div>

<form action="{{ route('tenant.hr.employees.store') }}" method="POST">
    @csrf
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-id-card text-primary me-2"></i>Personal &amp; Employment Information</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Full Name *</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" placeholder="e.g., Muhammad Usman" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Father / Husband Name</label>
                            <input type="text" name="father_name" class="form-control" value="{{ old('father_name') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Phone Number *</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone') }}" placeholder="03001234567" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">CNIC</label>
                            <input type="text" name="cnic" class="form-control" value="{{ old('cnic') }}" placeholder="35201-0000000-1">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Assigned Branch *</label>
                            <select name="branch_id" class="form-select" required>
                                @foreach($branches as $b)
                                    <option value="{{ $b->id }}" {{ old('branch_id', active_branch_id()) == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Department</label>
                            <input type="text" name="department" class="form-control" value="{{ old('department') }}" placeholder="e.g., Sales, Accounts, Warehouse">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Designation</label>
                            <input type="text" name="designation" class="form-control" value="{{ old('designation') }}" placeholder="e.g., Cashier, Manager">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Joining Date</label>
                            <input type="date" name="joining_date" class="form-control" value="{{ old('joining_date', date('Y-m-d')) }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Employment Type</label>
                            <select name="employment_type" class="form-select">
                                <option value="full_time" selected>Full Time</option>
                                <option value="part_time">Part Time</option>
                                <option value="contract">Contract</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Status</label>
                            <select name="status" class="form-select">
                                <option value="active" selected>Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Residential Address</label>
                            <input type="text" name="address" class="form-control" value="{{ old('address') }}" placeholder="Complete street address">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Initial Allowances & Deductions -->
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-sliders text-success me-2"></i>Initial Allowances &amp; Deductions (Optional)</h5>
                    <button type="button" id="addCompRowBtn" class="btn btn-sm btn-outline-primary fw-semibold">
                        <i class="fa-solid fa-plus me-1"></i> Add Row
                    </button>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" id="compTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Allowance / Deduction Head</th>
                                    <th style="width: 170px;">Calculation</th>
                                    <th style="width: 170px;">Amount / %</th>
                                    <th style="width: 60px;"></th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                    <div class="small text-muted mt-2">
                        <i class="fa-solid fa-circle-info me-1"></i> You can also configure or adjust Allowances &amp; Deductions later inside <strong>Employee Payroll Setup</strong>.
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-wallet text-warning me-2"></i>Salary &amp; Transfer Setup</h5>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Basic Monthly Salary (PKR) *</label>
                        <input type="number" step="0.01" min="0" name="basic_salary" class="form-control form-control-lg fw-bold" value="{{ old('basic_salary', 0) }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Default Salary Transfer Mode *</label>
                        <select name="payment_mode" id="regPaymentMode" class="form-select" required>
                            <option value="cash" {{ old('payment_mode') === 'cash' ? 'selected' : '' }}>Cash (Deduct Cash In Hand)</option>
                            <option value="bank" {{ old('payment_mode') === 'bank' ? 'selected' : '' }}>Bank Transfer (Deduct Selected Bank)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Company Account to Deduct From *</label>
                        <select name="default_account_id" id="regAccountSelect" class="form-select no-select2">
                            @foreach($cashAccounts as $ca)
                                <option value="{{ $ca->id }}" data-type="cash">[Cash] {{ $ca->account_name }} (Bal: {{ number_format($ca->current_balance, 0) }})</option>
                            @endforeach
                            @foreach($bankAccounts as $ba)
                                <option value="{{ $ba->id }}" data-type="bank">[Bank] {{ $ba->account_name }} - {{ $ba->bank_name }} (Bal: {{ number_format($ba->current_balance, 0) }})</option>
                            @endforeach
                        </select>
                    </div>

                    <hr>
                    <h6 class="fw-bold small text-uppercase text-muted mb-3">Employee Bank Account Details</h6>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Employee Bank Name</label>
                        <input type="text" name="bank_name" class="form-control form-control-sm" value="{{ old('bank_name') }}" placeholder="e.g., HBL / Meezan / SadaPay">
                    </div>
                    <div class="mb-2">
                        <label class="form-label small fw-semibold">Account Title</label>
                        <input type="text" name="bank_account_title" class="form-control form-control-sm" value="{{ old('bank_account_title') }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">Account Number / IBAN</label>
                        <input type="text" name="bank_account_number" class="form-control form-control-sm" value="{{ old('bank_account_number') }}">
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" name="after_save" value="list" class="btn btn-primary fw-bold py-2">
                            <i class="fa-solid fa-check-circle me-1"></i> Register Employee
                        </button>
                        <button type="submit" name="after_save" value="payroll_setup" class="btn btn-outline-success fw-semibold">
                            <i class="fa-solid fa-sliders me-1"></i> Save &amp; Open Payroll Setup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
    const hrComponents = @json($components);
    let compIdx = 0;

    function syncAccountOptions() {
        const mode = $('#regPaymentMode').val();
        let firstVisible = null;
        $('#regAccountSelect option').each(function() {
            const matches = $(this).data('type') === mode;
            $(this).prop('disabled', !matches).toggle(matches);
            if (matches && !firstVisible) firstVisible = $(this).val();
        });
        const currentSelected = $('#regAccountSelect option:selected');
        if (!currentSelected.length || currentSelected.data('type') !== mode) {
            if (firstVisible) $('#regAccountSelect').val(firstVisible);
        }
    }

    function addCompRow() {
        const options = hrComponents.map(c => `<option value="${c.id}">[${c.type === 'allowance' ? '+' : '-'}] ${c.name}</option>`).join('');
        const row = `
            <tr>
                <td>
                    <select name="components[${compIdx}][pay_component_id]" class="form-select form-select-sm no-select2">${options}</select>
                </td>
                <td>
                    <select name="components[${compIdx}][calculation_type]" class="form-select form-select-sm no-select2">
                        <option value="fixed">Fixed (PKR)</option>
                        <option value="percentage">% of Basic</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" min="0" name="components[${compIdx}][amount_or_rate]" class="form-control form-control-sm" value="0.00">
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="fa-solid fa-times"></i></button>
                </td>
            </tr>
        `;
        $('#compTable tbody').append(row);
        compIdx++;
    }

    $(document).ready(function() {
        syncAccountOptions();
        $('#regPaymentMode').on('change', syncAccountOptions);
        $('#addCompRowBtn').on('click', addCompRow);
        $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
        });
    });
</script>
@endsection
