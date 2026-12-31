@extends('layouts.app')

@section('title', 'Generate Payroll — Hissab HR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <a href="{{ route('tenant.hr.payroll.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Payroll Sheets
        </a>
        <h3 class="fw-bold m-0">Generate Monthly Payroll</h3>
        <p class="text-muted small m-0">Review basic salaries, allowances, deductions, and select Cash In Hand or Bank Account transfer mode per employee</p>
    </div>
</div>

<!-- Month & Branch Filter Bar -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.hr.payroll.create') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Payroll Month *</label>
                <input type="month" name="payroll_month" class="form-control" value="{{ $payrollMonth }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Filter by Branch</label>
                <select name="branch_id" class="form-select">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-dark fw-semibold">
                    <i class="fa-solid fa-rotate me-1"></i> Load Eligible Employees
                </button>
            </div>
        </form>
    </div>
</div>

@if($employees->isEmpty())
    <div class="alert alert-info shadow-sm border-0">
        <i class="fa-solid fa-circle-info me-2"></i> No active employees found. Please <a href="{{ route('tenant.hr.employees.create') }}" class="fw-bold">register an employee</a> first.
    </div>
@else
<form action="{{ route('tenant.hr.payroll.store') }}" method="POST" id="generatePayrollForm">
    @csrf
    <input type="hidden" name="payroll_month" value="{{ $payrollMonth }}">
    <input type="hidden" name="branch_id" value="{{ $branchId ?: active_branch_id() }}">

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body p-4">
            <div class="row g-3 align-items-end mb-4">
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Payment / Sheet Date *</label>
                    <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label fw-semibold">Apply Mode to All Selected</label>
                    <select id="globalModeHelper" class="form-select no-select2">
                        <option value="">Keep Each Employee's Default</option>
                        <option value="cash">Set All to Cash (Cash In Hand)</option>
                        <option value="bank">Set All to Bank Transfer</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">General Payroll Remarks</label>
                    <input type="text" name="notes" class="form-control" placeholder="e.g., Monthly Staff Salaries for {{ date('F Y', strtotime($payrollMonth . '-01')) }}">
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0" id="payrollGridTable">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width: 42px;">
                                <input type="checkbox" class="form-check-input" id="selectAllEmps" checked>
                            </th>
                            <th>Employee</th>
                            <th style="width: 130px;">Basic Salary</th>
                            <th style="width: 135px;">Recurring Allow</th>
                            <th style="width: 120px;">+ Bonus / Extra</th>
                            <th style="width: 135px;">Recurring Ded</th>
                            <th style="width: 120px;">- Extra Ded</th>
                            <th style="width: 110px;">Transfer Mode</th>
                            <th style="width: 220px;">Deduct From Account</th>
                            <th class="text-end" style="width: 145px;">Net Salary</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($employees as $emp)
                            @php
                                $disabled = $emp->already_generated;
                                $b = $emp->breakdown;
                            @endphp
                            <tr class="emp-row {{ $disabled ? 'table-secondary opacity-75' : '' }}">
                                <td class="text-center">
                                    @if($disabled)
                                        <span class="badge bg-secondary" title="Already generated for {{ $payrollMonth }}">Done</span>
                                    @else
                                        <input type="checkbox" class="form-check-input emp-check" name="employees[{{ $emp->id }}][selected]" value="1" checked>
                                    @endif
                                </td>
                                <td>
                                    <strong>{{ $emp->name }}</strong>
                                    <div class="small text-muted">{{ $emp->employee_code }} • {{ $emp->designation ?: 'Staff' }}</div>
                                    @if($disabled)
                                        <span class="badge bg-warning text-dark">Already generated for {{ $payrollMonth }}</span>
                                    @endif
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="employees[{{ $emp->id }}][basic_salary]" class="form-control form-control-sm basic-inp" value="{{ $emp->basic_salary }}" {{ $disabled ? 'disabled' : '' }}>
                                </td>
                                <td class="text-success fw-semibold small rec-allow" data-val="{{ $b['total_allowances'] }}">
                                    +{{ number_format($b['total_allowances'], 2) }}
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="employees[{{ $emp->id }}][extra_allowance]" class="form-control form-control-sm extra-allow-inp" value="0.00" {{ $disabled ? 'disabled' : '' }}>
                                </td>
                                <td class="text-danger fw-semibold small rec-ded" data-val="{{ $b['total_deductions'] }}">
                                    -{{ number_format($b['total_deductions'], 2) }}
                                </td>
                                <td>
                                    <input type="number" step="0.01" min="0" name="employees[{{ $emp->id }}][extra_deduction]" class="form-control form-control-sm extra-ded-inp" value="0.00" {{ $disabled ? 'disabled' : '' }}>
                                </td>
                                <td>
                                    <select name="employees[{{ $emp->id }}][payment_mode]" class="form-select form-select-sm row-mode no-select2" {{ $disabled ? 'disabled' : '' }}>
                                        <option value="cash" {{ $emp->payment_mode === 'cash' ? 'selected' : '' }}>Cash</option>
                                        <option value="bank" {{ $emp->payment_mode === 'bank' ? 'selected' : '' }}>Bank</option>
                                    </select>
                                </td>
                                <td>
                                    <select name="employees[{{ $emp->id }}][account_id]" class="form-select form-select-sm row-account no-select2" {{ $disabled ? 'disabled' : '' }}>
                                        @foreach($cashAccounts as $ca)
                                            <option value="{{ $ca->id }}" data-type="cash" {{ $emp->default_account_id == $ca->id ? 'selected' : '' }}>
                                                [Cash] {{ $ca->account_name }} ({{ number_format($ca->current_balance, 0) }})
                                            </option>
                                        @endforeach
                                        @foreach($bankAccounts as $ba)
                                            <option value="{{ $ba->id }}" data-type="bank" {{ $emp->default_account_id == $ba->id ? 'selected' : '' }}>
                                                [Bank] {{ $ba->account_name }} ({{ number_format($ba->current_balance, 0) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-end fw-bold text-primary row-net">PKR 0.00</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="9" class="text-end fs-6">Total Selected Net Payroll ({{ date('F Y', strtotime($payrollMonth . '-01')) }}):</th>
                            <th class="text-end fs-5 text-primary" id="grandTotalNet">PKR 0.00</th>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-3 mt-4">
                <button type="submit" name="action" value="draft" class="btn btn-outline-primary fw-bold px-4 py-2">
                    <i class="fa-solid fa-file-pen me-1"></i> Generate Payroll Sheet (Draft)
                </button>
                <button type="submit" name="action" value="generate_and_pay" class="btn btn-success fw-bold px-4 py-2">
                    <i class="fa-solid fa-money-bill-transfer me-1"></i> Generate &amp; Pay Salaries Now (Deduct Cash/Bank)
                </button>
            </div>
        </div>
    </div>
</form>
@endif
@endsection

@section('scripts')
<script>
    function filterRowAccounts($row) {
        const mode = $row.find('.row-mode').val();
        const $acc = $row.find('.row-account');
        let firstMatch = null;
        $acc.find('option').each(function() {
            const match = $(this).data('type') === mode;
            $(this).prop('disabled', !match).toggle(match);
            if (match && !firstMatch) firstMatch = $(this).val();
        });
        const sel = $acc.find('option:selected');
        if (!sel.length || sel.data('type') !== mode) {
            if (firstMatch) $acc.val(firstMatch);
        }
    }

    function recalcPayrollGrid() {
        let grandTotal = 0;
        $('#payrollGridTable tbody tr.emp-row').each(function() {
            const $row = $(this);
            const basic = parseFloat($row.find('.basic-inp').val()) || 0;
            const recAllow = parseFloat($row.find('.rec-allow').data('val')) || 0;
            const extraAllow = parseFloat($row.find('.extra-allow-inp').val()) || 0;
            const recDed = parseFloat($row.find('.rec-ded').data('val')) || 0;
            const extraDed = parseFloat($row.find('.extra-ded-inp').val()) || 0;

            const net = Math.max(0, basic + recAllow + extraAllow - recDed - extraDed);
            $row.find('.row-net').text('PKR ' + net.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));

            const $chk = $row.find('.emp-check');
            if ($chk.length && $chk.is(':checked')) {
                grandTotal += net;
            }
        });
        $('#grandTotalNet').text('PKR ' + grandTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    }

    $(document).ready(function() {
        $('#payrollGridTable tbody tr.emp-row').each(function() {
            filterRowAccounts($(this));
        });
        recalcPayrollGrid();

        $(document).on('change', '.row-mode', function() {
            filterRowAccounts($(this).closest('tr'));
        });

        $('#globalModeHelper').on('change', function() {
            const mode = $(this).val();
            if (!mode) return;
            $('#payrollGridTable tbody tr.emp-row').each(function() {
                const $m = $(this).find('.row-mode');
                if (!$m.prop('disabled')) {
                    $m.val(mode);
                    filterRowAccounts($(this));
                }
            });
        });

        $('#selectAllEmps').on('change', function() {
            $('.emp-check').prop('checked', $(this).is(':checked'));
            recalcPayrollGrid();
        });

        $(document).on('input change', '.emp-check, .basic-inp, .extra-allow-inp, .extra-ded-inp', recalcPayrollGrid);
    });
</script>
@endsection
