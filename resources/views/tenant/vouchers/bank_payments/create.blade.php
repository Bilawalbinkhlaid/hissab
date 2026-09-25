@extends('layouts.app')

@section('title', 'New Bank Payment Voucher — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.bank-payments.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Bank Payments
    </a>
    <h3 class="fw-bold m-0">Create Bank Payment Voucher (BPV)</h3>
</div>

<div class="card shadow-sm border-0 col-md-8 mx-auto">
    <div class="card-body p-4">
        <form action="{{ route('tenant.bank-payments.store') }}" method="POST">
            @csrf

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Pay From Bank Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select select2" required>
                        <option value="">Select Bank Account</option>
                        @foreach($bankAccounts as $acc)
                            <option value="{{ $acc->id }}">
                                {{ $acc->account_name }} ({{ $acc->bank_name }}) — Balance: PKR {{ number_format($acc->current_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Payment Date <span class="text-danger">*</span></label>
                    <input type="date" name="payment_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Paid To (Party Type) <span class="text-danger">*</span></label>
                    <select name="party_type" id="partyTypeSelect" class="form-select" required>
                        <option value="vendor" selected>Vendor (Reduces Payable Debt)</option>
                        <option value="customer">Customer</option>
                        <option value="other">Other / Direct Disbursement</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Cheque / Ref / Online Txn #</label>
                    <input type="text" name="cheque_no" class="form-control" placeholder="e.g. CHQ-88221, IBFT-99182">
                </div>
            </div>

            <div class="mb-3" id="vendorContainer">
                <label class="form-label font-weight-bold">Select Vendor</label>
                <select name="party_id" id="vendorSelect" class="form-select select2 party-picker">
                    <option value="" data-balance="0">Select Vendor</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" data-balance="{{ $v->current_balance }}">
                            {{ $v->name }} (Code: {{ $v->vendor_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3" id="customerContainer" style="display: none;">
                <label class="form-label font-weight-bold">Select Customer</label>
                <select name="party_id_customer" id="customerSelect" class="form-select select2 party-picker">
                    <option value="" data-balance="0">Select Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" data-balance="{{ $c->current_balance }}">
                            {{ $c->name }} (Code: {{ $c->customer_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Dynamic Party Balance Preview Box -->
            <div id="partyBalanceBox" class="mb-3 d-none">
                <div class="alert alert-light border shadow-sm py-2 px-3 d-flex justify-content-between align-items-center m-0" id="partyBalanceAlert">
                    <span class="fw-bold small text-muted"><i class="fa-solid fa-scale-balanced me-1 text-primary"></i> Selected Party Current Ledger Balance:</span>
                    <strong id="partyBalanceText" class="fs-6">PKR 0.00</strong>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label font-weight-bold">Payment Amount (PKR) <span class="text-danger">*</span></label>
                <div class="input-group">
                    <span class="input-group-text">PKR</span>
                    <input type="number" step="0.01" name="amount" class="form-control fs-5 fw-bold text-danger" placeholder="0.00" min="0.01" required>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label font-weight-bold">Remarks / Notes</label>
                <textarea name="notes" class="form-control" rows="3" placeholder="Particulars or payment instructions"></textarea>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.bank-payments.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-warning px-4 fw-bold text-dark">
                    <i class="fa-solid fa-check-circle me-1"></i> Post Bank Payment
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    function updatePartyBalance() {
        let type = $('#partyTypeSelect').val();
        let targetSelect = (type === 'vendor') ? $('#vendorSelect') : ((type === 'customer') ? $('#customerSelect') : null);
        
        if (targetSelect && targetSelect.val()) {
            let option = targetSelect.find(':selected');
            let balance = parseFloat(option.data('balance') || 0);
            let formatted = 'PKR ' + Math.abs(balance).toLocaleString('en-US', {minimumFractionDigits: 2, maximumFractionDigits: 2});
            
            $('#partyBalanceBox').removeClass('d-none');
            if (type === 'vendor') {
                if (balance > 0) {
                    $('#partyBalanceText').html(formatted + ' <span class="badge bg-danger ms-1">Vendor Payable Dues</span>');
                    $('#partyBalanceAlert').removeClass('alert-success alert-secondary').addClass('alert-warning');
                } else if (balance < 0) {
                    $('#partyBalanceText').html(formatted + ' <span class="badge bg-success ms-1">Advance Debit</span>');
                    $('#partyBalanceAlert').removeClass('alert-warning alert-secondary').addClass('alert-success');
                } else {
                    $('#partyBalanceText').html('PKR 0.00 <span class="badge bg-secondary ms-1">Nil Balance</span>');
                    $('#partyBalanceAlert').removeClass('alert-warning alert-success').addClass('alert-secondary');
                }
            } else if (type === 'customer') {
                if (balance > 0) {
                    $('#partyBalanceText').html(formatted + ' <span class="badge bg-danger ms-1">Receivable Debt</span>');
                    $('#partyBalanceAlert').removeClass('alert-success alert-secondary').addClass('alert-warning');
                } else if (balance < 0) {
                    $('#partyBalanceText').html(formatted + ' <span class="badge bg-success ms-1">Advance Credit</span>');
                    $('#partyBalanceAlert').removeClass('alert-warning alert-secondary').addClass('alert-success');
                } else {
                    $('#partyBalanceText').html('PKR 0.00 <span class="badge bg-secondary ms-1">Nil Balance</span>');
                    $('#partyBalanceAlert').removeClass('alert-warning alert-success').addClass('alert-secondary');
                }
            }
        } else {
            $('#partyBalanceBox').addClass('d-none');
        }
    }

    $('#partyTypeSelect').change(function() {
        let val = $(this).val();
        if (val === 'vendor') {
            $('#vendorContainer').show().find('select').attr('name', 'party_id');
            $('#customerContainer').hide().find('select').attr('name', 'party_id_customer');
        } else if (val === 'customer') {
            $('#customerContainer').show().find('select').attr('name', 'party_id');
            $('#vendorContainer').hide().find('select').attr('name', 'party_id_vendor');
        } else {
            $('#vendorContainer').hide().find('select').attr('name', 'party_id_vendor');
            $('#customerContainer').hide().find('select').attr('name', 'party_id_customer');
        }
        updatePartyBalance();
    });

    $(document).on('change', '.party-picker', function() {
        updatePartyBalance();
    });
</script>
@endsection
