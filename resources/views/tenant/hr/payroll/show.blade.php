@extends('layouts.app')

@section('title', 'Payroll Sheet ' . $payroll->payroll_no . ' — Hissab HR')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .no-print, .btn, .action-dropdown { display: none !important; }
        #wrapper { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
        .card { box-shadow: none !important; border: 1px solid #cbd5e1 !important; }
        body { background: #ffffff !important; }
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
    $unpaidCount = $items->where('payment_status', 'unpaid')->count();
    $pendingAmount = max(0, (float)$payroll->total_net_salary - (float)$payroll->paid_amount);
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3 no-print">
    <div>
        <a href="{{ route('tenant.hr.payroll.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Payroll Directory
        </a>
        <h3 class="fw-bold m-0">Payroll Sheet — {{ $payroll->payroll_no }} ({{ date('F Y', strtotime($payroll->payroll_month . '-01')) }})</h3>
        <p class="text-muted small m-0">{{ $payroll->branch_name ?: 'All Branches' }} • Generated on {{ date('d M Y', strtotime($payroll->created_at)) }}</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button type="button" onclick="window.print()" class="btn btn-outline-dark fw-semibold">
            <i class="fa-solid fa-print me-1"></i> Print Payroll Sheet
        </button>
        @if($unpaidCount > 0)
            <button type="button" class="btn btn-success fw-bold" data-bs-toggle="modal" data-bs-target="#payAllModal">
                <i class="fa-solid fa-money-bill-transfer me-1"></i> Pay All Pending ({{ $unpaidCount }})
            </button>
        @endif
    </div>
</div>

<!-- Print Brand Header -->
<div class="d-none d-print-flex justify-content-between align-items-center border-bottom pb-3 mb-3">
    <div class="d-flex align-items-center gap-3">
        <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="height: 55px;">
        <div>
            <h4 class="fw-bold m-0">{{ $tenant->name ?? 'Hissab Business' }}</h4>
            <div class="small text-muted">{{ $tenant->address ?? '' }} | {{ $tenant->phone ?? '' }}</div>
        </div>
    </div>
    <div class="text-end">
        <h4 class="fw-bold m-0 text-primary">MONTHLY PAYROLL SHEET</h4>
        <div class="small fw-bold">{{ $payroll->payroll_no }} — {{ date('F Y', strtotime($payroll->payroll_month . '-01')) }}</div>
    </div>
</div>

<!-- Summary Strip -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Gross Payroll (Basic + Allow)</div>
                <div class="fs-5 fw-bold text-dark">PKR {{ number_format($payroll->total_basic + $payroll->total_allowances, 2) }}</div>
                <div class="small text-success">+ Allowances: PKR {{ number_format($payroll->total_allowances, 2) }}</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Total Deductions</div>
                <div class="fs-5 fw-bold text-danger">PKR {{ number_format($payroll->total_deductions, 2) }}</div>
                <div class="small text-muted">{{ $payroll->total_employees }} Employees</div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Total Net Payable</div>
                <div class="fs-5 fw-bold text-primary">PKR {{ number_format($payroll->total_net_salary, 2) }}</div>
                <span class="badge bg-{{ $payroll->status === 'paid' ? 'success' : ($payroll->status === 'partial' ? 'warning text-dark' : 'secondary') }}">
                    {{ strtoupper($payroll->status) }}
                </span>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="small text-muted fw-semibold">Disbursed vs Remaining</div>
                <div class="fs-5 fw-bold text-success">Paid: PKR {{ number_format($payroll->paid_amount, 2) }}</div>
                <div class="small text-danger fw-semibold">Due: PKR {{ number_format($pendingAmount, 2) }}</div>
            </div>
        </div>
    </div>
</div>

<!-- Payroll Sheet Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Slip #</th>
                        <th>Employee</th>
                        <th class="text-end">Basic Salary</th>
                        <th class="text-end">+ Allowances</th>
                        <th class="text-end">- Deductions</th>
                        <th class="text-end">Net Salary</th>
                        <th>Transfer Mode / Account</th>
                        <th>Status</th>
                        <th class="text-end no-print">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $idx => $item)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><code>{{ $item->slip_no }}</code></td>
                            <td>
                                <strong>{{ $item->employee_name }}</strong>
                                <div class="small text-muted">{{ $item->employee_code }} • {{ $item->designation ?: 'Staff' }}</div>
                            </td>
                            <td class="text-end">PKR {{ number_format($item->basic_salary, 2) }}</td>
                            <td class="text-end text-success fw-semibold">+{{ number_format($item->total_allowances, 2) }}</td>
                            <td class="text-end text-danger fw-semibold">-{{ number_format($item->total_deductions, 2) }}</td>
                            <td class="text-end fw-bold text-primary">PKR {{ number_format($item->net_salary, 2) }}</td>
                            <td>
                                @if($item->payment_mode === 'bank')
                                    <span class="badge bg-info text-dark"><i class="fa-solid fa-building-columns me-1"></i> Bank</span>
                                @else
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25"><i class="fa-solid fa-money-bill-wave me-1"></i> Cash</span>
                                @endif
                                <div class="small text-muted">
                                    {{ $item->account_name ?: 'Default' }}{{ $item->paid_bank_name ? ' (' . $item->paid_bank_name . ')' : '' }}
                                </div>
                                @if($item->payment_ref)
                                    <div class="small text-muted">Ref: {{ $item->payment_ref }}</div>
                                @endif
                            </td>
                            <td>
                                @if($item->payment_status === 'paid')
                                    <span class="badge bg-success">PAID</span>
                                    <div class="small text-muted">{{ $item->paid_at ? date('d M Y', strtotime($item->paid_at)) : '' }}</div>
                                @else
                                    <span class="badge bg-warning text-dark">UNPAID</span>
                                @endif
                            </td>
                            <td class="text-end no-print">
                                <div class="d-flex justify-content-end gap-1">
                                    <a href="{{ route('tenant.hr.payroll.slip', $item->id) }}" class="btn btn-sm btn-outline-primary" title="View / Print Salary Slip">
                                        <i class="fa-solid fa-receipt"></i> Slip
                                    </a>
                                    @if($item->payment_status === 'unpaid')
                                        <button type="button" class="btn btn-sm btn-success fw-semibold" data-bs-toggle="modal" data-bs-target="#payItemModal{{ $item->id }}">
                                            <i class="fa-solid fa-check me-1"></i> Pay
                                        </button>
                                    @else
                                        <form action="{{ route('tenant.hr.payroll.item.reverse', $item->id) }}" method="POST" class="delete-form d-inline" data-confirm="Reverse salary payment for {{ $item->employee_name }}? Balance will be restored to the Cash/Bank account.">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Reverse Payment">
                                                <i class="fa-solid fa-rotate-left"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="3" class="text-end">Totals:</td>
                        <td class="text-end">PKR {{ number_format($payroll->total_basic, 2) }}</td>
                        <td class="text-end text-success">+{{ number_format($payroll->total_allowances, 2) }}</td>
                        <td class="text-end text-danger">-{{ number_format($payroll->total_deductions, 2) }}</td>
                        <td class="text-end text-primary">PKR {{ number_format($payroll->total_net_salary, 2) }}</td>
                        <td colspan="3">Paid: PKR {{ number_format($payroll->paid_amount, 2) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Pay Individual Item Modals -->
@foreach($items as $item)
@if($item->payment_status === 'unpaid')
<div class="modal fade" id="payItemModal{{ $item->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tenant.hr.payroll.item.pay', $item->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Pay Salary — {{ $item->employee_name }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold">Net Payable Amount:</span>
                    <strong class="fs-5 text-primary">PKR {{ number_format($item->net_salary, 2) }}</strong>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Mode of Salary Transfer *</label>
                    <select name="payment_mode" class="form-select pay-item-mode no-select2" data-target="#payItemAcc{{ $item->id }}" required>
                        <option value="cash" {{ $item->payment_mode === 'cash' ? 'selected' : '' }}>Cash (Deduct from Cash In Hand)</option>
                        <option value="bank" {{ $item->payment_mode === 'bank' ? 'selected' : '' }}>Bank Transfer (Deduct from Selected Bank)</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Select Cash / Bank Account *</label>
                    <select name="account_id" id="payItemAcc{{ $item->id }}" class="form-select no-select2" required>
                        @foreach($cashAccounts as $ca)
                            <option value="{{ $ca->id }}" data-type="cash" {{ $item->account_id == $ca->id ? 'selected' : '' }}>
                                [Cash] {{ $ca->account_name }} (Bal: PKR {{ number_format($ca->current_balance, 2) }})
                            </option>
                        @endforeach
                        @foreach($bankAccounts as $ba)
                            <option value="{{ $ba->id }}" data-type="bank" {{ $item->account_id == $ba->id ? 'selected' : '' }}>
                                [Bank] {{ $ba->account_name }} - {{ $ba->bank_name }} (Bal: PKR {{ number_format($ba->current_balance, 2) }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Payment Date *</label>
                        <input type="date" name="paid_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Cheque / Transfer Ref #</label>
                        <input type="text" name="payment_ref" class="form-control" placeholder="Optional IBFT / Cheque #">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold">
                    <i class="fa-solid fa-check-circle me-1"></i> Confirm &amp; Pay Salary
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endforeach

<!-- Pay All Pending Modal -->
@if($unpaidCount > 0)
<div class="modal fade" id="payAllModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('tenant.hr.payroll.pay-all', $payroll->id) }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header bg-light">
                <h5 class="modal-title fw-bold">Pay All Pending Salaries ({{ $unpaidCount }})</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-light border d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-semibold">Remaining Total Payable:</span>
                    <strong class="fs-5 text-success">PKR {{ number_format($pendingAmount, 2) }}</strong>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Transfer Mode *</label>
                    <select name="batch_mode" id="batchModeSelect" class="form-select no-select2" required>
                        <option value="employee_default">Use Each Employee's Assigned Cash / Bank Account</option>
                        <option value="cash">Pay All via Cash In Hand</option>
                        <option value="bank">Pay All via Selected Bank Account</option>
                    </select>
                </div>
                <div class="mb-3 d-none" id="batchAccountBox">
                    <label class="form-label fw-semibold">Select Account *</label>
                    <select name="account_id" id="batchAccountSelect" class="form-select no-select2">
                        @foreach($cashAccounts as $ca)
                            <option value="{{ $ca->id }}" data-type="cash">[Cash] {{ $ca->account_name }} (Bal: PKR {{ number_format($ca->current_balance, 2) }})</option>
                        @endforeach
                        @foreach($bankAccounts as $ba)
                            <option value="{{ $ba->id }}" data-type="bank">[Bank] {{ $ba->account_name }} - {{ $ba->bank_name }} (Bal: PKR {{ number_format($ba->current_balance, 2) }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Payment Date *</label>
                        <input type="date" name="paid_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Batch Reference #</label>
                        <input type="text" name="payment_ref" class="form-control" placeholder="Optional Ref #">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success fw-bold">
                    <i class="fa-solid fa-money-bill-transfer me-1"></i> Pay All Remaining Salaries
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@section('scripts')
<script>
    function filterModalAcc($modeEl) {
        const mode = $modeEl.val();
        const $acc = $($modeEl.data('target'));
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
        $('.pay-item-mode').each(function() { filterModalAcc($(this)); });
        $('.pay-item-mode').on('change', function() { filterModalAcc($(this)); });

        $('#batchModeSelect').on('change', function() {
            const v = $(this).val();
            if (v === 'employee_default') {
                $('#batchAccountBox').addClass('d-none');
            } else {
                $('#batchAccountBox').removeClass('d-none');
                let first = null;
                $('#batchAccountSelect option').each(function() {
                    const match = $(this).data('type') === v;
                    $(this).prop('disabled', !match).toggle(match);
                    if (match && !first) first = $(this).val();
                });
                if (first) $('#batchAccountSelect').val(first);
            }
        });
    });
</script>
@endsection
