@extends('layouts.app')

@section('title', 'New Purchase Order — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.purchases.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Purchase Orders
    </a>
    <h3 class="fw-bold m-0">Create New Purchase Order</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.purchases.store') }}" method="POST" id="purchaseForm">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Vendor & Purchase Info</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Select Vendor / Supplier <span class="text-danger">*</span></label>
                    <select name="vendor_id" class="form-select select2" required>
                        <option value="">Select Vendor</option>
                        @foreach($vendors as $v)
                            <option value="{{ $v->id }}">{{ $v->name }} (Code: {{ $v->vendor_code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Vendor Bill / Ref #</label>
                    <input type="text" name="vendor_invoice_no" class="form-control" placeholder="e.g. BILL-998822">
                </div>
                <div class="col-md-2">
                    <label class="form-label font-weight-bold">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="{{ date('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Payment Source Account</label>
                    <select name="account_id" class="form-select">
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}">{{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Purchase Line Items</h5>
            <div class="table-responsive mb-4">
                <table class="table table-bordered align-middle" id="itemsTable">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 45%;">Product</th>
                            <th style="width: 20%;">Quantity</th>
                            <th style="width: 15%;">Unit Cost (PKR)</th>
                            <th style="width: 15%;">Line Total (PKR)</th>
                            <th style="width: 5%;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        <tr class="item-row">
                            <td>
                                <select name="items[0][product_id]" class="form-select select2-dynamic product-select" required>
                                    <option value="">Select Product to Purchase</option>
                                    @foreach($products as $p)
                                        <option value="{{ $p->id }}" data-cost="{{ $p->purchase_price }}">
                                            {{ $p->name }} (SKU: {{ $p->sku }}) — Default Cost: PKR {{ number_format($p->purchase_price, 2) }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="items[0][quantity]" class="form-control qty-input" value="1.000" min="0.001" required>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[0][unit_cost]" class="form-control cost-input" value="0.00" min="0" required>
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
                    <i class="fa-solid fa-plus me-1"></i> Add Another Product Item
                </button>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">3. Purchase Summary & Payment</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Purchase Notes / Remarks</label>
                    <textarea name="notes" class="form-control" rows="4" placeholder="Supplier terms, shipment tracking, or remarks"></textarea>
                </div>
                <div class="col-md-6">
                    <div class="card p-3 bg-light border-0">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Gross Purchase Subtotal:</span>
                            <strong id="lblSubtotal">PKR 0.00</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Supplier Discount:</span>
                            <div class="input-group input-group-sm" style="width: 150px;">
                                <span class="input-group-text">PKR</span>
                                <input type="number" step="0.01" name="discount_amount" id="discountInput" class="form-control text-end" value="0.00" min="0">
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between mb-3 fs-5">
                            <strong class="text-primary">Net Total Payable:</strong>
                            <strong class="text-primary" id="lblNet">PKR 0.00</strong>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Payment Option</label>
                            <div class="btn-group w-100" role="group" id="paymentModeGroup">
                                <input type="radio" class="btn-check" name="payment_mode_type" id="modeCash" value="cash" checked autocomplete="off">
                                <label class="btn btn-outline-success" for="modeCash"><i class="fa-solid fa-money-bill-wave me-1"></i> Cash (Pay Right Now)</label>

                                <input type="radio" class="btn-check" name="payment_mode_type" id="modeCredit" value="credit" autocomplete="off">
                                <label class="btn btn-outline-danger" for="modeCredit"><i class="fa-solid fa-clock me-1"></i> Credit (Pay Later)</label>

                                <input type="radio" class="btn-check" name="payment_mode_type" id="modePartial" value="partial" autocomplete="off">
                                <label class="btn btn-outline-primary" for="modePartial"><i class="fa-solid fa-calculator me-1"></i> Partial Payment</label>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label font-weight-bold">Amount Paid to Vendor Now</label>
                            <div class="input-group">
                                <span class="input-group-text">PKR</span>
                                <input type="number" step="0.01" name="paid_amount" id="paidInput" class="form-control text-end fs-5 fw-bold text-success" value="0.00" min="0">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mt-1">
                            <span>Payable Balance Due:</span>
                            <strong class="text-danger" id="lblDue">PKR 0.00</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2">
                <a href="{{ route('tenant.purchases.index') }}" class="btn btn-secondary">Cancel</a>
                <button type="submit" class="btn btn-primary px-4 font-weight-bold fs-6">
                    <i class="fa-solid fa-check-circle me-1"></i> Post Purchase Order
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
            let cost = parseFloat($(this).find('.cost-input').val()) || 0;
            let lineTotal = qty * cost;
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
        let cost = option.data('cost') || 0;
        let row = $(this).closest('tr');
        row.find('.cost-input').val(cost);
        calculateTotals();
    });

    $(document).on('input', '.qty-input, .cost-input, #discountInput, #paidInput', function() {
        calculateTotals();
    });

    $('#addRowBtn').click(function() {
        let newRow = `
            <tr class="item-row">
                <td>
                    <select name="items[${itemIndex}][product_id]" class="form-select select2-dynamic product-select" required>
                        <option value="">Select Product to Purchase</option>
                        @foreach($products as $p)
                            <option value="{{ $p->id }}" data-cost="{{ $p->purchase_price }}">
                                {{ $p->name }} (SKU: {{ $p->sku }}) — Default Cost: PKR {{ number_format($p->purchase_price, 2) }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td><input type="number" step="0.001" name="items[${itemIndex}][quantity]" class="form-control qty-input" value="1.000" min="0.001" required></td>
                <td><input type="number" step="0.01" name="items[${itemIndex}][unit_cost]" class="form-control cost-input" value="0.00" min="0" required></td>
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
