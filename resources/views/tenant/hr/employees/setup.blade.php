@extends('layouts.app')

@section('title', 'Employee Payroll Setup — Hissab HR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <a href="{{ route('tenant.hr.employees.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Employees
        </a>
        <h3 class="fw-bold m-0">Payroll Setup — {{ $employee->name }} <code class="fs-6">{{ $employee->employee_code }}</code></h3>
        <p class="text-muted small m-0">Configure Basic Salary, Allowances, Deductions, and Salary Transfer Mode (Cash / Bank)</p>
    </div>
    <div style="min-width: 260px;">
        <label class="form-label small fw-semibold mb-1">Switch Employee</label>
        <select class="form-select" onchange="if(this.value) window.location.href=this.value;">
            @foreach($allEmployees as $e)
                <option value="{{ route('tenant.hr.employees.setup', $e->id) }}" {{ $e->id == $employee->id ? 'selected' : '' }}>
                    {{ $e->employee_code }} — {{ $e->name }}
                </option>
            @endforeach
        </select>
    </div>
</div>

<form action="{{ route('tenant.hr.employees.setup.save', $employee->id) }}" method="POST">
    @csrf
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-money-check-dollar text-primary me-2"></i>Base Package &amp; Salary Transfer Mode</h5>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Basic Monthly Salary (PKR) *</label>
                            <input type="number" step="0.01" min="0" id="basicSalaryInput" name="basic_salary" class="form-control fw-bold" value="{{ $employee->basic_salary }}" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Transfer Mode *</label>
                            <select name="payment_mode" id="setupPaymentMode" class="form-select no-select2" required>
                                <option value="cash" {{ $employee->payment_mode === 'cash' ? 'selected' : '' }}>Cash (Cash In Hand)</option>
                                <option value="bank" {{ $employee->payment_mode === 'bank' ? 'selected' : '' }}>Bank Transfer</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Default Cash / Bank Account *</label>
                            <select name="default_account_id" id="setupAccountSelect" class="form-select no-select2">
                                @foreach($cashAccounts as $ca)
                                    <option value="{{ $ca->id }}" data-type="cash" {{ $employee->default_account_id == $ca->id ? 'selected' : '' }}>[Cash] {{ $ca->account_name }}</option>
                                @endforeach
                                @foreach($bankAccounts as $ba)
                                    <option value="{{ $ba->id }}" data-type="bank" {{ $employee->default_account_id == $ba->id ? 'selected' : '' }}>[Bank] {{ $ba->account_name }} ({{ $ba->bank_name }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Employee Bank Name</label>
                            <input type="text" name="bank_name" class="form-control form-control-sm" value="{{ $employee->bank_name }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Account Title</label>
                            <input type="text" name="bank_account_title" class="form-control form-control-sm" value="{{ $employee->bank_account_title }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Account # / IBAN</label>
                            <input type="text" name="bank_account_number" class="form-control form-control-sm" value="{{ $employee->bank_account_number }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-sliders text-success me-2"></i>Allowances &amp; Deductions Setup</h5>
                    <button type="button" id="addRowBtn" class="btn btn-sm btn-primary fw-semibold">
                        <i class="fa-solid fa-plus me-1"></i> Add Allowance / Deduction
                    </button>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle mb-0" id="setupTable">
                            <thead class="table-light">
                                <tr>
                                    <th>Component</th>
                                    <th style="width: 165px;">Basis</th>
                                    <th style="width: 150px;">Rate / Value</th>
                                    <th style="width: 150px;" class="text-end">Computed PKR</th>
                                    <th style="width: 55px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($assigned as $idx => $a)
                                    <tr>
                                        <td>
                                            <select name="items[{{ $idx }}][pay_component_id]" class="form-select form-select-sm comp-select no-select2">
                                                @foreach($components as $comp)
                                                    <option value="{{ $comp->id }}" data-kind="{{ $comp->type }}" {{ $comp->id == $a->pay_component_id ? 'selected' : '' }}>
                                                        [{{ $comp->type === 'allowance' ? '+ Allowance' : '- Deduction' }}] {{ $comp->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </td>
                                        <td>
                                            <select name="items[{{ $idx }}][calculation_type]" class="form-select form-select-sm basis-select no-select2">
                                                <option value="fixed" {{ $a->calculation_type === 'fixed' ? 'selected' : '' }}>Fixed (PKR)</option>
                                                <option value="percentage" {{ $a->calculation_type === 'percentage' ? 'selected' : '' }}>% of Basic</option>
                                            </select>
                                        </td>
                                        <td>
                                            <input type="number" step="0.01" min="0" name="items[{{ $idx }}][amount_or_rate]" class="form-control form-control-sm val-input" value="{{ $a->amount_or_rate }}">
                                        </td>
                                        <td class="text-end fw-bold row-computed">PKR 0.00</td>
                                        <td class="text-center">
                                            <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="fa-solid fa-times"></i></button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm border-0 sticky-top" style="top: 85px;">
                <div class="card-header bg-dark text-white py-3">
                    <h5 class="fw-bold m-0"><i class="fa-solid fa-calculator me-2 text-warning"></i>Live Salary Summary</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-muted">Basic Salary</span>
                        <strong id="sumBasic">PKR 0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-success">+ Total Allowances</span>
                        <strong class="text-success" id="sumAllowances">PKR 0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-dark fw-semibold">Gross Salary</span>
                        <strong id="sumGross">PKR 0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between py-2 border-bottom">
                        <span class="text-danger">- Total Deductions</span>
                        <strong class="text-danger" id="sumDeductions">PKR 0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between py-3 mt-2 bg-light rounded px-3">
                        <span class="fw-bold fs-6">Net Payable / Month</span>
                        <strong class="text-primary fs-5" id="sumNet">PKR 0.00</strong>
                    </div>

                    <div class="d-grid gap-2 mt-4">
                        <button type="submit" class="btn btn-primary fw-bold py-2">
                            <i class="fa-solid fa-save me-1"></i> Save Payroll Setup
                        </button>
                        <a href="{{ route('tenant.hr.payroll.create') }}" class="btn btn-outline-success fw-semibold">
                            <i class="fa-solid fa-play me-1"></i> Go to Generate Payroll
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
    const componentsData = @json($components);
    let rowIdx = {{ count($assigned) }};

    function syncSetupAccountOptions() {
        const mode = $('#setupPaymentMode').val();
        let firstMatch = null;
        $('#setupAccountSelect option').each(function() {
            const match = $(this).data('type') === mode;
            $(this).prop('disabled', !match).toggle(match);
            if (match && !firstMatch) firstMatch = $(this).val();
        });
        const sel = $('#setupAccountSelect option:selected');
        if (!sel.length || sel.data('type') !== mode) {
            if (firstMatch) $('#setupAccountSelect').val(firstMatch);
        }
    }

    function recalcSummary() {
        const basic = parseFloat($('#basicSalaryInput').val()) || 0;
        let allow = 0;
        let ded = 0;

        $('#setupTable tbody tr').each(function() {
            const kind = $(this).find('.comp-select option:selected').data('kind') || 'allowance';
            const basis = $(this).find('.basis-select').val();
            const val = parseFloat($(this).find('.val-input').val()) || 0;
            const computed = basis === 'percentage' ? (basic * val / 100) : val;

            $(this).find('.row-computed')
                .text((kind === 'allowance' ? '+ ' : '- ') + 'PKR ' + computed.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}))
                .toggleClass('text-success', kind === 'allowance')
                .toggleClass('text-danger', kind === 'deduction');

            if (kind === 'allowance') allow += computed;
            else ded += computed;
        });

        const gross = basic + allow;
        const net = Math.max(0, gross - ded);

        const fmt = (n) => 'PKR ' + n.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
        $('#sumBasic').text(fmt(basic));
        $('#sumAllowances').text(fmt(allow));
        $('#sumGross').text(fmt(gross));
        $('#sumDeductions').text(fmt(ded));
        $('#sumNet').text(fmt(net));
    }

    function addSetupRow() {
        const opts = componentsData.map(c => `<option value="${c.id}" data-kind="${c.type}">[${c.type === 'allowance' ? '+ Allowance' : '- Deduction'}] ${c.name}</option>`).join('');
        const html = `
            <tr>
                <td>
                    <select name="items[${rowIdx}][pay_component_id]" class="form-select form-select-sm comp-select no-select2">${opts}</select>
                </td>
                <td>
                    <select name="items[${rowIdx}][calculation_type]" class="form-select form-select-sm basis-select no-select2">
                        <option value="fixed">Fixed (PKR)</option>
                        <option value="percentage">% of Basic</option>
                    </select>
                </td>
                <td>
                    <input type="number" step="0.01" min="0" name="items[${rowIdx}][amount_or_rate]" class="form-control form-control-sm val-input" value="0.00">
                </td>
                <td class="text-end fw-bold row-computed">PKR 0.00</td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-outline-danger remove-row"><i class="fa-solid fa-times"></i></button>
                </td>
            </tr>
        `;
        $('#setupTable tbody').append(html);
        rowIdx++;
        recalcSummary();
    }

    $(document).ready(function() {
        syncSetupAccountOptions();
        recalcSummary();
        $('#setupPaymentMode').on('change', syncSetupAccountOptions);
        $('#addRowBtn').on('click', addSetupRow);
        $(document).on('input change', '#basicSalaryInput, .comp-select, .basis-select, .val-input', recalcSummary);
        $(document).on('click', '.remove-row', function() {
            $(this).closest('tr').remove();
            recalcSummary();
        });
    });
</script>
@endsection
