@extends('layouts.app')

@section('title', 'Edit Cash Receipt Voucher — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.cash-receipts.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Cash Receipts
    </a>
    <h3 class="fw-bold m-0">Edit Cash Receipt Voucher (CRV — {{ $receipt->receipt_no }})</h3>
    <p class="text-muted small">Update cash receipt transaction lines and party ledger entries</p>
</div>

<form action="{{ route('tenant.cash-receipts.update', $receipt->id) }}" method="POST" id="voucherForm">
    @csrf

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-light py-3">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-file-invoice-dollar me-2 text-success"></i>Voucher Header Info</h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Deposit to Cash Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select select2" required>
                        <option value="">Select Cash Account</option>
                        @foreach($cashAccounts as $acc)
                            <option value="{{ $acc->id }}" {{ $receipt->account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->account_name }} — Current Balance: PKR {{ number_format($acc->current_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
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
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-list-check me-2 text-primary"></i>Voucher Line Items</h5>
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
                            <th style="width: 35%;">Received From (Party) <span class="text-danger">*</span></th>
                            <th>Particulars / Notes</th>
                            <th style="width: 200px;" class="text-end">Amount (PKR) <span class="text-danger">*</span></th>
                            <th style="width: 60px;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $idx => $item)
                            <tr class="voucher-row">
                                <td class="text-center row-number">{{ $idx + 1 }}</td>
                                <td>
                                    <select name="items[{{ $idx }}][party_id]" class="form-select select2 party-select" required>
                                        <option value="" data-type="other">Select Customer / Vendor / Direct</option>
                                        <optgroup label="Direct / Self Inflow (No Party Ledger)">
                                            <option value="0" data-type="other" {{ ($item->party_type === 'other' || empty($item->party_type)) ? 'selected' : '' }}>Direct Deposit / Capital / General Inflow</option>
                                        </optgroup>
                                        <optgroup label="Customers (Receivables)">
                                            @foreach($customers as $c)
                                                <option value="{{ $c->id }}" data-type="customer" {{ ($item->party_type === 'customer' && $item->party_id == $c->id) ? 'selected' : '' }}>
                                                    {{ $c->name }} (Code: {{ $c->customer_code }}) — Debt: PKR {{ number_format($c->current_balance, 2) }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                        <optgroup label="Vendors (Payables)">
                                            @foreach($vendors as $v)
                                                <option value="{{ $v->id }}" data-type="vendor" {{ ($item->party_type === 'vendor' && $item->party_id == $v->id) ? 'selected' : '' }}>
                                                    {{ $v->name }} (Code: {{ $v->vendor_code }}) — Payable: PKR {{ number_format($v->current_balance, 2) }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    </select>
                                    <input type="hidden" name="items[{{ $idx }}][party_type]" class="row-party-type" value="{{ $item->party_type ?: 'other' }}">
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
                            <td colspan="3" class="text-end fw-bold fs-6">Grand Total Amount:</td>
                            <td class="text-end fw-bold fs-5 text-success" id="grandTotalText">PKR {{ number_format($receipt->amount, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white p-3 d-flex justify-content-end gap-2">
            <a href="{{ route('tenant.cash-receipts.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-success px-4 fw-bold">
                <i class="fa-solid fa-check-circle me-1"></i> Update Cash Receipt Voucher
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

        $(document).on('change', '.party-select', function() {
            let $selected = $(this).find(':selected');
            let partyType = $selected.data('type') || 'other';
            $(this).closest('td').find('.row-party-type').val(partyType);
        });

        $('#addRowBtn').click(function() {
            let rowHtml = `
            <tr class="voucher-row">
                <td class="text-center row-number"></td>
                <td>
                    <select name="items[${rowIndex}][party_id]" class="form-select select2 party-select" required>
                        <option value="" data-type="other">Select Customer / Vendor / Direct</option>
                        <optgroup label="Direct / Self Inflow (No Party Ledger)">
                            <option value="0" data-type="other">Direct Deposit / Capital / General Inflow</option>
                        </optgroup>
                        <optgroup label="Customers (Receivables)">
                            @foreach($customers as $c)
                                <option value="{{ $c->id }}" data-type="customer">
                                    {{ $c->name }} (Code: {{ $c->customer_code }}) — Debt: PKR {{ number_format($c->current_balance, 2) }}
                                </option>
                            @endforeach
                        </optgroup>
                        <optgroup label="Vendors (Payables)">
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}" data-type="vendor">
                                    {{ $v->name }} (Code: {{ $v->vendor_code }}) — Payable: PKR {{ number_format($v->current_balance, 2) }}
                                </option>
                            @endforeach
                        </optgroup>
                    </select>
                    <input type="hidden" name="items[${rowIndex}][party_type]" class="row-party-type" value="other">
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
