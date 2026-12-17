@extends('layouts.app')

@section('title', 'Edit Expense Voucher — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.expenses.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Expenses
    </a>
    <h3 class="fw-bold m-0">Edit Expense Voucher ({{ $expense->voucher_no }})</h3>
    <p class="text-muted small">Update expense line items and amounts</p>
</div>

<form action="{{ route('tenant.expenses.update', $expense->id) }}" method="POST" id="voucherForm">
    @csrf

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-light py-3">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-receipt me-2 text-warning"></i>Voucher Header Info</h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Payment Cash / Bank Account <span class="text-danger">*</span></label>
                    <select name="account_id" class="form-select select2" required>
                        <option value="">Select Account</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $expense->account_id == $acc->id ? 'selected' : '' }}>
                                {{ $acc->account_name }} ({{ strtoupper($acc->account_type) }}) — Balance: PKR {{ number_format($acc->current_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Expense Date <span class="text-danger">*</span></label>
                    <input type="date" name="expense_date" class="form-control" value="{{ $expense->expense_date }}" required>
                </div>
                <div class="col-12">
                    <label class="form-label font-weight-bold">Voucher General Description / Notes</label>
                    <input type="text" name="description" class="form-control" value="{{ $expense->description }}" placeholder="Overall expense remarks (optional)">
                </div>
            </div>
        </div>
    </div>

    <!-- Line Items Section -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-light py-3 d-flex justify-content-between align-items-center">
            <h5 class="fw-bold m-0 text-dark"><i class="fa-solid fa-list-check me-2 text-primary"></i>Expense Line Items</h5>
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
                            <th style="width: 40%;">Expense Category / Head <span class="text-danger">*</span></th>
                            <th>Particulars / Line Description</th>
                            <th style="width: 200px;" class="text-end">Amount (PKR) <span class="text-danger">*</span></th>
                            <th style="width: 60px;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($items as $idx => $item)
                            <tr class="voucher-row">
                                <td class="text-center row-number">{{ $idx + 1 }}</td>
                                <td>
                                    <select name="items[{{ $idx }}][expense_head_id]" class="form-select select2" required>
                                        <option value="">Select Expense Head</option>
                                        @foreach($expenseHeads as $eh)
                                            <option value="{{ $eh->id }}" {{ $item->expense_head_id == $eh->id ? 'selected' : '' }}>
                                                {{ $eh->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][description]" class="form-control form-control-sm" value="{{ $item->description }}" placeholder="Line item particulars">
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][amount]" class="form-control form-control-sm text-end fw-bold text-danger row-amount" value="{{ $item->amount }}" placeholder="0.00" min="0.01" required>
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
                            <td class="text-end fw-bold fs-5 text-danger" id="grandTotalText">PKR {{ number_format($expense->amount, 2) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="card-footer bg-white p-3 d-flex justify-content-end gap-2">
            <a href="{{ route('tenant.expenses.index') }}" class="btn btn-secondary">Cancel</a>
            <button type="submit" class="btn btn-warning text-dark px-4 fw-bold">
                <i class="fa-solid fa-check-circle me-1"></i> Update Expense Voucher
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

        $('#addRowBtn').click(function() {
            let rowHtml = `
            <tr class="voucher-row">
                <td class="text-center row-number"></td>
                <td>
                    <select name="items[${rowIndex}][expense_head_id]" class="form-select select2" required>
                        <option value="">Select Expense Head</option>
                        @foreach($expenseHeads as $eh)
                            <option value="{{ $eh->id }}">{{ $eh->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <input type="text" name="items[${rowIndex}][description]" class="form-control form-control-sm" placeholder="Line item particulars">
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${rowIndex}][amount]" class="form-control form-control-sm text-end fw-bold text-danger row-amount" placeholder="0.00" min="0.01" required>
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
                alert('At least one expense line item is required.');
            }
        });

        $(document).on('input keyup change', '.row-amount', function() {
            calculateTotal();
        });
    });
</script>
@endsection
