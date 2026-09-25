@extends('layouts.app')

@section('title', 'POS / New Sale — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.sales.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales List
    </a>
    <h3 class="fw-bold m-0">Point of Sale / New Sales Invoice</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.sales.store') }}" method="POST" id="saleForm">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Customer & Date Selection</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Select Customer <span class="text-danger">*</span></label>
                    <select name="customer_id" class="form-select select2" required>
                        <option value="">Select Customer</option>
                        @foreach($customers as $c)
                            <option value="{{ $c->id }}">{{ $c->name }} (Code: {{ $c->customer_code }} | Phone: {{ $c->phone }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Invoice Date <span class="text-danger">*</span></label>
                    <input type="date" name="sale_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Payment Receiving Account</label>
                    <select name="account_id" class="form-select">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Invoice Line Items</h5>
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle" id="itemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 40%;">Product</th>
                            <th style="width: 15%;">Available Stock</th>
                            <th style="width: 15%;">Quantity</th>
                            <th style="width: 15%;">Unit Rate (PKR)</th>
                            <th style="width: 15%;">Line Total (PKR)</th>
                            <th style="width: 5%;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <tr class="item-row">
                            <td>
                                <select name="items[0][product_id]" class="form-select select2-dynamic product-select" required>
                                    <option value="">Select Product</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}" data-price="{{ $p->sale_price }}" data-stock="{{ $p->current_stock }}">
                                            {{ $p->name }} (SKU: {{ $p->sku }}) — PKR {{ number_format($p->sale_price, 2) }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <span class="badge bg-secondary stock-badge">0.00</span>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="items[0][quantity]" class="form-control qty-input" value="1.000" min="0.001" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[0][unit_price]" class="form-control price-input" value="0.00" min="0" required>
                            </td>
                            <td>
                                <input type="text" class="form-control line-total bg-light" value="0.00" readonly>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm remove-row" disabled><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRowBtn">
                    <i class="fa-solid fa-plus me-1"></i> Add Another Product Line
                </button>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">3. Invoice Summary & Payment</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Invoice Remarks / Notes</label>
                    <textarea name="notes" class="form-control" rows="4" placeholder="Special delivery instructions or terms"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="card p-3 bg-light border-0">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <strong id="lblSubtotal">PKR 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Overall Invoice Discount:</span>
                            <div class="input-group input-group-sm" style="width: 150px;">
                                <span class="input-group-text">PKR</span>
                                <input type="number" step="0.01" name="discount_amount" id="discountInput" class="form-control text-end" value="0.00" min="0">
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between mb-3 fs-5">
                            <strong class="text-primary">Net Amount Payable:</strong>
                            <strong class="text-primary" id="lblNet">PKR 0.00</strong>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Payment Type / Mode</label>
                            <div class="btn-group w-100" role="group" id="paymentModeGroup">
                                <input type="radio" class="btn-check" name="payment_mode_type" id="modeCash" value="cash" checked autocomplete="off">
                                <label class="btn btn-outline-success" for="modeCash"><i class="fa-solid fa-money-bill-wave me-1"></i> Cash (Full)</label>

                                <input type="radio" class="btn-check" name="payment_mode_type" id="modeCredit" value="credit" autocomplete="off">
                                <label class="btn btn-outline-danger" for="modeCredit"><i class="fa-solid fa-handshake me-1"></i> Credit / Loan</label>

                                <input type="radio" class="btn-check" name="payment_mode_type" id="modePartial" value="partial" autocomplete="off">
                                <label class="btn btn-outline-primary" for="modePartial"><i class="fa-solid fa-calculator me-1"></i> Partial</label>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label font-weight-bold">Amount Paid Now (Cash/Bank)</label>
                            <div class="input-group">
                                <span class="input-group-text">PKR</span>
                                <input type="number" step="0.01" name="paid_amount" id="paidInput" class="form-control text-end fs-5 fw-bold text-success" value="0.00" min="0">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mt-1">
                            <span>Balance Due (Credit / Loan):</span>
                            <strong class="text-danger" id="lblDue">PKR 0.00</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.sales.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-success px-4 font-weight-bold fs-6">
                    <i class="fa-solid fa-check-circle me-1"></i> Post Sales Invoice
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    let itemIndex = 1;

    function calculateTotals() {
        let subtotal = 0;
        $('#itemsBody tr').each(function() {
            let qty = parseFloat($(this).find('.qty-input').val()) || 0;
            let price = parseFloat($(this).find('.price-input').val()) || 0;
            let lineTotal = qty * price;
            $(this).find('.line-total').val(lineTotal.toFixed(2));
            subtotal += lineTotal;
        });

        let discount = parseFloat($('#discountInput').val()) || 0;
        let net = Math.max(0, subtotal - discount);

        let selectedMode = $('input[name="payment_mode_type"]:checked').val();
        if (selectedMode === 'cash') {
            $('#paidInput').val(net.toFixed(2)).prop('readonly', true);
        } else if (selectedMode === 'credit') {
            $('#paidInput').val('0.00').prop('readonly', true);
        } else {
            $('#paidInput').prop('readonly', false);
        }

        let paid = parseFloat($('#paidInput').val()) || 0;
        let due = Math.max(0, net - paid);

        $('#lblSubtotal').text('PKR ' + subtotal.toFixed(2));
        $('#lblNet').text('PKR ' + net.toFixed(2));
        $('#lblDue').text('PKR ' + due.toFixed(2));
    }

    $(document).on('change', 'input[name="payment_mode_type"]', function() {
        calculateTotals();
    });

    $(document).on('change', '.product-select', function() {
        let option = $(this).find(':selected');
        let price = option.data('price') || 0;
        let stock = option.data('stock') || 0;
        let row = $(this).closest('tr');
        row.find('.price-input').val(price);
        row.find('.stock-badge').text(parseFloat(stock).toFixed(2));
        calculateTotals();
    });

    $(document).on('input', '.qty-input, .price-input, #discountInput, #paidInput', function() {
        calculateTotals();
    });

    $('#addRowBtn').click(function() {
        let newRow = `
            <tr class="item-row">
                <td>
                    <select name="items[${itemIndex}][product_id]" class="form-select select2-dynamic product-select" required>
                        <option value="">Select Product</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" data-price="{{ $p->sale_price }}" data-stock="{{ $p->current_stock }}">
                                {{ $p->name }} (SKU: {{ $p->sku }}) — PKR {{ number_format($p->sale_price, 2) }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td><span class="badge bg-secondary stock-badge">0.00</span></td>
                <td><input type="number" step="0.001" name="items[${itemIndex}][quantity]" class="form-control qty-input" value="1.000" min="0.001" required></td>
                <td><input type="number" step="0.01" name="items[${itemIndex}][unit_price]" class="form-control price-input" value="0.00" min="0" required></td>
                <td><input type="text" class="form-control line-total bg-light" value="0.00" readonly></td>
                <td class="text-center"><button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="fa-solid fa-trash"></i></button></td>
            </tr>
        `;
        $('#itemsBody').append(newRow);
        $('.select2-dynamic').select2({ theme: 'bootstrap-5' });
        itemIndex++;
        updateRemoveButtons();
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        calculateTotals();
        updateRemoveButtons();
    });

    function updateRemoveButtons() {
        if ($('#itemsBody tr').length > 1) {
            $('.remove-row').prop('disabled', false);
        } else {
            $('.remove-row').prop('disabled', true);
        }
    }
</script>
@endsection
