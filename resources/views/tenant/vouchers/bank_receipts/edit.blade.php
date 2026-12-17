@extends('layouts.app')

@section('title', 'Edit Bank Receipt Voucher — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.bank-receipts.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Bank Receipts
    </a>
    <h3 class="fw-bold m-0">Edit Bank Receipt Voucher (BRV — {{ $receipt->receipt_no }})</h3>
    <p class="text-muted small">Update bank receipt transaction lines and amounts</p>
</div>

<form action="{{ route('tenant.bank-receipts.update', $receipt->id) }}" method="POST" id="voucherForm">
    @csrf

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-light py-3">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-building-columns me-2 text-primary"></i>Voucher Header Info</h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Receiving Bank Account <span class="text-danger">*</span></label>
                    <select name="account_id" id="bankAccountSelect" class="form-select select2" required>
                        <option value="">Select Deposit Bank Account</option>
                        @foreach($bankAccounts as $acc)
                            <option value="{{ $acc->id }}"
                                    data-bank="{{ $acc->bank_name }}"
                                    data-number="{{ $acc->account_number }}"
                                    data-opening="{{ number_format($acc->opening_balance, 2) }}"
                                    data-balance="{{ number_format($acc->current_balance, 2) }}"
                                    {{ $receipt->account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->account_name }} ({{ $acc->bank_name ?: 'Bank' }}) — Available: PKR {{ number_format($acc->current_balance, 2) }} | Opening: PKR {{ number_format($acc->opening_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
                    <div id="bankAccountDetailsCard" class="mt-2 p-2 px-3 rounded bg-light border d-flex flex-wrap align-items-center gap-3 small" style="display: none !important;">
                        <div><span class="text-muted">Bank:</span> <strong id="cardBankName">-</strong></div>
                        <div><span class="text-muted">A/C No:</span> <strong id="cardAccNumber">-</strong></div>
                        <div><span class="text-muted">Opening Balance:</span> <strong class="text-primary" id="cardOpeningBal">PKR 0.00</strong></div>
                        <div><span class="text-muted">Available Balance:</span> <strong class="text-success" id="cardCurrentBal">PKR 0.00</strong></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Receipt Date <span class="text-danger">*</span></label>
                    <input type="date" name="receipt_date" class="form-control" value="{{ $receipt->receipt_date }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label font-weight-bold">Voucher General Remarks / Notes</label>
                    <input type="text" name="notes" class="form-control" value="{{ $receipt->notes }}" placeholder="Overall voucher description (optional)">
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items Section -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-list-check me-2 text-primary"></i>Bank Receipt Line Items</h5>
            <button type="button" class="btn btn-primary btn-sm fw-bold" id="addRowBtn">
                <i class="fa-solid fa-plus-circle me-1"></i> Add New Row
            </button>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle m-0" id="voucherItemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 50px;" class="text-center">#</th>
                            <th style="width: 30%;">Received From (Party) <span class="text-danger">*</span></th>
                            <th style="width: 160px;">Cheque / Ref #</th>
                            <th>Particulars / Notes</th>
                            <th style="width: 180px;" class="text-end">Amount (PKR) <span class="text-danger">*</span></th>
                            <th style="width: 60px;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $idx => $item)
                            @php
                                $selectedSelector = 'other:0';
                                if ($item->party_type === 'customer' && $item->party_id) {
                                    $selectedSelector = 'customer:' . $item->party_id;
                                } elseif ($item->party_type === 'vendor' && $item->party_id) {
                                    $selectedSelector = 'vendor:' . $item->party_id;
                                } elseif ($item->bank_account_id) {
                                    $selectedSelector = 'account:' . $item->bank_account_id;
                                }
                            @endphp
                            <tr class="voucher-row">
                                <td class="text-center row-number">{{ $idx + 1 }}</td>
                                <td>
                                    <select name="items[{{ $idx }}][party_selector]" class="form-select select2 party-select" required>
                                        <option value="other:0" data-type="other" {{ $selectedSelector === 'other:0' ? 'selected' : '' }}>Direct Deposit / Capital / Other Inflow</option>
                                        <optgroup label="Customers (Receivables / Collections)">
                                            @foreach($customers as $c)
                                                <option value="customer:{{ $c->id }}" data-type="customer" {{ $selectedSelector === 'customer:' . $c->id ? 'selected' : '' }}>
                                                    {{ $c->name }} (Code: {{ $c->customer_code }}) — Debt: PKR {{ number_format($c->current_balance, 2) }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Vendors (Payables / Refunds)">
                                            @foreach($vendors as $v)
                                                <option value="vendor:{{ $v->id }}" data-type="vendor" {{ $selectedSelector === 'vendor:' . $v->id ? 'selected' : '' }}>
                                                    {{ $v->name }} (Code: {{ $v->vendor_code }}) — Payable: PKR {{ number_format($v->current_balance, 2) }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Account / Bank Transfer (Contra)">
                                            @foreach($allAccounts as $acc)
                                                <option value="account:{{ $acc->id }}" data-type="account" {{ $selectedSelector === 'account:' . $acc->id ? 'selected' : '' }}>
                                                    Transfer: {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }}) — Available: PKR {{ number_format($acc->current_balance, 2) }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    </select>
                                    <input type="hidden" name="items[{{ $idx }}][party_type]" class="row-party-type" value="{{ $item->party_type ?? 'other' }}">
                                    <input type="hidden" name="items[{{ $idx }}][party_id]" class="row-party-id" value="{{ $item->party_id ?? '' }}">
                                    <input type="hidden" name="items[{{ $idx }}][bank_account_id]" class="row-bank-account-id" value="{{ $item->bank_account_id ?? '' }}">
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][cheque_no]" class="form-control form-control-sm" value="{{ $item->cheque_no }}" placeholder="Cheque / Ref #">
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][notes]" class="form-control form-control-sm" value="{{ $item->notes }}" placeholder="Row particulars / description">
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][amount]" class="form-control form-control-sm text-end fw-bold text-success row-amount" value="{{ $item->amount }}" placeholder="0.00" min="0.01" required>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-row" title="Remove Row">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <td colspan="4" class="text-end fw-bold fs-6">Grand Total Amount:</td>
                            <td class="text-end fw-bold fs-5 text-success" id="grandTotalText">PKR {{ number_format($receipt->amount, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white p-3 d-flex justify-content-end gap-2">
            <a href="{{ route('tenant.bank-receipts.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-primary px-4 fw-bold">
                <i class="fa-solid fa-check-circle me-1"></i> Update Bank Receipt Voucher
            </button>
        </div>
    </div>
</form>
@endsection

@section('scripts')
<script>
    let rowIndex = {{ count($items) }};

    function initRowSelect2($container) {
        $container.find('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%'
        });
    }

    function updateRowNumbers() {
        $('#voucherItemsTable tbody tr.voucher-row').each(function(index) {
            $(this).find('.row-number').text(index + 1);
        });
    }

    function calculateTotal() {
        let grandTotal = 0;
        $('.row-amount').each(function() {
            let val = parseFloat($(this).val()) || 0;
            grandTotal += val;
        });
        $('#grandTotalText').text('PKR ' + grandTotal.toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2}));
    }

    $(document).ready(function() {
        initRowSelect2($(document));
        calculateTotal();

        $('#bankAccountSelect').on('change', function() {
            let opt = $(this).find(':selected');
            if (opt.val()) {
                $('#cardBankName').text(opt.data('bank') || '-');
                $('#cardAccNumber').text(opt.data('number') || '-');
                $('#cardOpeningBal').text('PKR ' + (opt.data('opening') || '0.00'));
                $('#cardCurrentBal').text('PKR ' + (opt.data('balance') || '0.00'));
                $('#bankAccountDetailsCard').attr('style', 'display: flex !important;');
            } else {
                $('#bankAccountDetailsCard').attr('style', 'display: none !important;');
            }
        });
        if ($('#bankAccountSelect').val()) {
            $('#bankAccountSelect').trigger('change');
        }

        $(document).on('change', '.party-select', function() {
            let $row = $(this).closest('tr');
            let val = $(this).val() || 'other:0';
            let parts = val.split(':');
            let pType = parts[0] || 'other';
            let pId = parts[1] || '';

            $row.find('.row-party-type').val(pType);
            if (pType === 'account') {
                $row.find('.row-party-id').val('');
                $row.find('.row-bank-account-id').val(pId);
            } else if (pType === 'vendor' || pType === 'customer') {
                $row.find('.row-party-id').val(pId);
                $row.find('.row-bank-account-id').val('');
            } else {
                $row.find('.row-party-id').val('');
                $row.find('.row-bank-account-id').val('');
            }
        });

        $('#addRowBtn').click(function() {
            let rowHtml = `
            <tr class="voucher-row">
                <td class="text-center row-number"></td>
                <td>
                    <select name="items[${rowIndex}][party_selector]" class="form-select select2 party-select" required>
                        <option value="other:0" data-type="other">Direct Deposit / Capital / Other Inflow</option>
                        <optgroup label="Customers (Receivables / Collections)">
                            @foreach($customers as $c)
                                <option value="customer:{{ $c->id }}" data-type="customer">
                                    {{ $c->name }} (Code: {{ $c->customer_code }}) — Debt: PKR {{ number_format($c->current_balance, 2) }}
                                </option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Vendors (Payables / Refunds)">
                            @foreach($vendors as $v)
                                <option value="vendor:{{ $v->id }}" data-type="vendor">
                                    {{ $v->name }} (Code: {{ $v->vendor_code }}) — Payable: PKR {{ number_format($v->current_balance, 2) }}
                                </option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Account / Bank Transfer (Contra)">
                            @foreach($allAccounts as $acc)
                                <option value="account:{{ $acc->id }}" data-type="account">
                                    Transfer: {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }}) — Available: PKR {{ number_format($acc->current_balance, 2) }}
                                </option>
                            @endforeach
                        </optgroup>
                    </select>
                    <input type="hidden" name="items[${rowIndex}][party_type]" class="row-party-type" value="other">
                    <input type="hidden" name="items[${rowIndex}][party_id]" class="row-party-id" value="">
                    <input type="hidden" name="items[${rowIndex}][bank_account_id]" class="row-bank-account-id" value="">
                </td>
                <td>
                    <input type="text" name="items[${rowIndex}][cheque_no]" class="form-control form-control-sm" placeholder="Cheque / Ref #">
                </td>
                <td>
                    <input type="text" name="items[${rowIndex}][notes]" class="form-control form-control-sm" placeholder="Row particulars / description">
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${rowIndex}][amount]" class="form-control form-control-sm text-end fw-bold text-success row-amount" placeholder="0.00" min="0.01" required>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-row" title="Remove Row">
                        <i class="fa-solid fa-trash"></i>
                    </button>
                </td>
            </tr>
            `;

            let $newRow = $(rowHtml);
            $('#voucherItemsTable tbody').append($newRow);
            initRowSelect2($newRow);
            rowIndex++;
            updateRowNumbers();
            calculateTotal();
        });

        $(document).on('click', '.remove-row', function() {
            if ($('#voucherItemsTable tbody tr.voucher-row').length > 1) {
                $(this).closest('tr.voucher-row').remove();
                updateRowNumbers();
                calculateTotal();
            } else {
                alert('At least one transaction line item is required.');
            }
        });

        $(document).on('input keyup change', '.row-amount', function() {
            calculateTotal();
        });
    });
</script>
@endsection
