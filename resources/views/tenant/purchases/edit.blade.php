@extends('layouts.app')

@section('title', 'Edit Purchase Order — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.purchases.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Purchases List
    </a>
    <h3 class="fw-bold m-0">Edit Purchase Order #{{ $purchase->purchase_no }}</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.purchases.update', $purchase->id) }}" method="POST" id="purchaseForm">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Vendor & Invoice Info</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Select Vendor <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                            <option value="">Select Vendor</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}" {{ $purchase->vendor_id == $v->id ? 'selected' : '' }}>
                                    {{ $v->name }} (Code: {{ $v->vendor_code }})
                                </option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddVendorModal" title="Quick Add Vendor">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Vendor Bill / Invoice No</label>
                    <input type="text" name="vendor_invoice_no" class="form-control" value="{{ $purchase->vendor_invoice_no }}" placeholder="e.g. INV-990812">
                </div>

                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Purchase Date <span class="text-danger">*</span></label>
                    <input type="date" name="purchase_date" class="form-control" value="{{ $purchase->purchase_date }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label font-weight-bold">Payment Account (If Paid Now)</label>
                    <select name="account_id" id="accountSelect" class="form-select select2">
                        <option value="">-- Cash / Default Bank Account --</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ ($purchase->account_id ?? null) == $acc->id ? 'selected' : '' }}>
                                {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <style>
                .items-table-wrapper {
                    overflow-x: auto;
                    max-width: 100%;
                }
                #itemsTable {
                    min-width: 1100px;
                }
                #itemsTable th {
                    white-space: nowrap;
                    font-size: 0.8rem;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                #itemsTable td {
                    padding: 6px;
                    vertical-align: middle;
                }
                #itemsTable .form-control, #itemsTable .form-select {
                    font-size: 0.85rem;
                    padding: 0.3rem 0.4rem;
                }
            </style>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Purchase Order Line Items</h5>
            <div class="table-scroll-hint d-lg-none mb-2">
                <i class="fa-solid fa-arrows-left-right me-1 text-primary"></i> Swipe horizontally to see all columns
            </div>
            <div class="table-responsive items-table-wrapper mb-4">
                <table class="table table-bordered align-middle table-dense-items" id="itemsTable" style="min-width: 1050px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 14%;">Category</th>
                            <th style="width: 20%;">Product <span class="text-danger">*</span></th>
                            <th style="width: 7%;">Unit</th>
                            <th style="width: 7%;">Unit Qty</th>
                            <th style="width: 8%;">Pur Qty <span class="text-danger">*</span></th>
                            <th style="width: 8%;">Total Qty</th>
                            <th style="width: 9%;">Cost (PKR) <span class="text-danger">*</span></th>
                            <th style="width: 9%;">Total</th>
                            <th style="width: 6%;">Disc %</th>
                            <th style="width: 8%;">Disc Amt</th>
                            <th style="width: 6%;">Extra %</th>
                            <th style="width: 9%;">Net Amount</th>
                            <th style="width: 4%;" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody id="itemsBody">
                        @foreach($purchaseItems as $idx => $item)
                            @php
                                $uQty = $item->unit_qty ?? 1.000;
                                $pQty = $item->purchase_qty ?? ($item->quantity ?? 1.000);
                                $tQty = $item->total_qty ?? ($uQty * $pQty);
                                $gTotal = $item->gross_total ?? ($tQty * $item->unit_cost);
                                $dPct = $item->discount_percent ?? 0.00;
                                $dAmt = $item->discount_amount ?? ($gTotal * ($dPct / 100));
                                $exPct = $item->extra_discount_percent ?? 0.00;
                                $subNet = $item->subtotal ?? max(0, ($gTotal - $dAmt) * (1 - ($exPct / 100)));
                            @endphp
                            <tr class="item-row">
                                <td>
                                    <select class="form-select category-filter">
                                        <option value="">Category First</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" {{ ($item->category_id ?? null) == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="items[{{ $idx }}][product_id]" class="form-select product-select" required>
                                        <option value="">Select Product</option>
                                        @foreach($products as $p)
                                            <option value="{{ $p->id }}" data-cost="{{ $p->purchase_price }}" data-stock="{{ $p->current_stock }}" data-unit="{{ $p->unit_short_name }}" data-unitqty="{{ $p->unit_qty }}" {{ $item->product_id == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                                        @endforeach
                                    </select>
                                    <div class="small text-muted mt-1 stock-info" style="font-size: 0.75rem;">
                                        <i class="fa-solid fa-boxes-stacked me-1"></i>Stock: <strong class="stock-badge text-success">0.00</strong>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border unit-badge">{{ $item->unit_short_name ?? '-' }}</span>
                                </td>
                                <td>
                                    <input type="number" step="0.001" name="items[{{ $idx }}][unit_qty]" class="form-control unit-qty-input text-end" value="{{ number_format($uQty, 3, '.', '') }}" min="0.001" required>
                                </td>
                                <td>
                                    <input type="number" step="0.001" name="items[{{ $idx }}][purchase_qty]" class="form-control qty-input text-end" value="{{ number_format($pQty, 3, '.', '') }}" min="0.001" required>
                                </td>
                                <td>
                                    <input type="number" step="0.001" name="items[{{ $idx }}][total_qty]" class="form-control total-qty-input bg-light text-end" value="{{ number_format($tQty, 3, '.', '') }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][unit_cost]" class="form-control price-input text-end" value="{{ number_format($item->unit_cost, 2, '.', '') }}" min="0" required>
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][gross_total]" class="form-control gross-total-input bg-light text-end" value="{{ number_format($gTotal, 2, '.', '') }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][discount_percent]" class="form-control disc-pct-input text-end" value="{{ number_format($dPct, 2, '.', '') }}" min="0" max="100">
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][discount_amount]" class="form-control disc-amt-input bg-light text-end" value="{{ number_format($dAmt, 2, '.', '') }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][extra_discount_percent]" class="form-control extra-disc-pct-input text-end" value="{{ number_format($exPct, 2, '.', '') }}" min="0" max="100">
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][subtotal]" class="form-control line-total bg-light fw-bold text-end" value="{{ number_format($subNet, 2, '.', '') }}" readonly>
                                </td>
                                <td class="text-center">
                                    <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="fa-solid fa-trash"></i></button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addRowBtn">
                    <i class="fa-solid fa-plus me-1"></i> Add Another Product Line
                </button>
            </div>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">3. Order Summary & Payment</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label">Purchase Remarks / Notes</label>
                    <textarea name="notes" class="form-control" rows="4" placeholder="Supplier terms, shipment tracking, or internal notes">{{ $purchase->notes }}</textarea>
                </div>
                <div class="col-md-6">
                    <div class="card p-3 bg-light border-0">
                        <div class="d-flex justify-content-between mb-2">
                            <span>Subtotal:</span>
                            <strong id="lblSubtotal">PKR {{ number_format($purchase->subtotal, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span>Overall Purchase Discount:</span>
                            <div class="input-group input-group-sm" style="width: 150px;">
                                <span class="input-group-text">PKR</span>
                                <input type="number" step="0.01" name="discount_amount" id="discountInput" class="form-control text-end" value="{{ number_format($purchase->discount_amount, 2, '.', '') }}" min="0">
                            </div>
                        </div>
                        <hr class="my-2">
                        <div class="d-flex justify-content-between mb-3 fs-5">
                            <strong class="text-primary">Net Amount Payable:</strong>
                            <strong class="text-primary" id="lblNet">PKR {{ number_format($purchase->net_amount, 2) }}</strong>
                        </div>

                        <div class="mb-3">
                            <label class="form-label font-weight-bold">Payment Type / Mode <span class="text-danger">*</span></label>
                            <div class="btn-group w-100" role="group" id="paymentModeGroup">
                                <input type="radio" class="btn-check" name="payment_mode_type" id="modeCash" value="cash" {{ ($purchase->due_amount <= 0 && $purchase->paid_amount >= $purchase->net_amount) ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-success" for="modeCash"><i class="fa-solid fa-money-bill-wave me-1"></i> Cash (Full Payment)</label>

                                <input type="radio" class="btn-check" name="payment_mode_type" id="modeCredit" value="credit" {{ ($purchase->due_amount > 0 || $purchase->paid_amount < $purchase->net_amount) ? 'checked' : '' }} autocomplete="off">
                                <label class="btn btn-outline-danger" for="modeCredit"><i class="fa-solid fa-handshake me-1"></i> Credit / Debt</label>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label font-weight-bold">Amount Paid Now (Cash/Bank)</label>
                            <div class="input-group">
                                <span class="input-group-text">PKR</span>
                                <input type="number" step="0.01" name="paid_amount" id="paidInput" class="form-control text-end fs-5 fw-bold text-success" value="{{ number_format($purchase->paid_amount, 2, '.', '') }}" min="0">
                            </div>
                        </div>
                        <div class="d-flex justify-content-between small text-muted mt-1">
                            <span>Balance Payable (Credit / Debt):</span>
                            <strong class="text-danger" id="lblDue">PKR {{ number_format($purchase->due_amount, 2) }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 form-actions-bar">
                <div class="d-flex flex-wrap gap-2 btn-group-actions">
                    <a href="{{ route('tenant.purchases.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold fs-6">
                        <i class="fa-solid fa-save me-1"></i> Update Purchase Order
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        if ($(window).width() >= 992) {
            $('body').addClass('sidebar-toggled');
        }

        // Initialize stock badges for existing rows
        $('#itemsBody tr').each(function() {
            let row = $(this);
            let option = row.find('.product-select option:selected');
            if (option.val()) {
                let stock = option.data('stock') || 0;
                let unitQty = option.data('unitqty') || 1.000;
                let unit = option.data('unit') || '-';
                let stockInPacks = (parseFloat(unitQty) > 0) ? (parseFloat(stock) / parseFloat(unitQty)) : parseFloat(stock);
                row.find('.stock-badge').text(stockInPacks.toFixed(2) + ' ' + unit);
            }
        });
    });

    const allProducts = {!! json_encode($products) !!};
    let itemIndex = {{ count($purchaseItems) }};
    let currentPaymentMode = $('input[name="payment_mode_type"]:checked').val() || 'cash';

    function filterProductsByCategory(row) {
        let catId = row.find('.category-filter').val();
        let prodSelect = row.find('.product-select');

        if (prodSelect.hasClass('select2-hidden-accessible')) {
            prodSelect.select2('destroy');
        }

        if (!catId) {
            prodSelect.html('<option value="">-- Select Category --</option>').prop('disabled', true).val('');
            if (typeof initGlobalSelect2 === 'function') {
                initGlobalSelect2(row);
            }
            row.find('.price-input').val('0.00');
            row.find('.stock-badge').text('0.00');
            row.find('.unit-badge').text('-');
            row.find('.unit-qty-input').val('1.000');
            calculateTotals();
            return;
        }

        let filtered = allProducts.filter(p => p.category_id == catId);
        if (filtered.length === 0) {
            prodSelect.html('<option value="">No products in this category</option>').prop('disabled', true).val('');
        } else {
            let html = '<option value="">Select Product</option>';
            filtered.forEach(p => {
                let cost = parseFloat(p.purchase_price || 0).toFixed(2);
                let stock = parseFloat(p.current_stock || 0).toFixed(2);
                let unitName = p.unit_short_name || p.unit_name || 'Unit';
                let unitQty = p.unit_qty || 1.000;
                html += `<option value="${p.id}" data-cost="${cost}" data-stock="${stock}" data-unit="${unitName}" data-unitqty="${unitQty}">${p.name}</option>`;
            });
            prodSelect.html(html).prop('disabled', false).val('');
        }

        if (typeof initGlobalSelect2 === 'function') {
            initGlobalSelect2(row);
        }

        row.find('.price-input').val('0.00');
        row.find('.stock-badge').text('0.00');
        row.find('.unit-badge').text('-');
        row.find('.unit-qty-input').val('1.000');
        calculateTotals();
    }

    $(document).on('change', '.category-filter', function() {
        filterProductsByCategory($(this).closest('tr'));
    });

    function calculateTotals() {
        let subtotal = 0;
        $('#itemsBody tr').each(function() {
            let row = $(this);
            let unitQty = parseFloat(row.find('.unit-qty-input').val()) || 1;
            let purQty = parseFloat(row.find('.qty-input').val()) || 0;
            let totalQty = unitQty * purQty;
            row.find('.total-qty-input').val(totalQty.toFixed(3));

            let cost = parseFloat(row.find('.price-input').val()) || 0;
            let grossTotal = totalQty * cost;
            row.find('.gross-total-input').val(grossTotal.toFixed(2));

            let discPct = parseFloat(row.find('.disc-pct-input').val()) || 0;
            let discAmt = grossTotal * (discPct / 100);
            row.find('.disc-amt-input').val(discAmt.toFixed(2));

            let subAfterDisc = grossTotal - discAmt;

            let extraPct = parseFloat(row.find('.extra-disc-pct-input').val()) || 0;
            let extraAmt = subAfterDisc * (extraPct / 100);

            let lineNet = Math.max(0, subAfterDisc - extraAmt);
            row.find('.line-total').val(lineNet.toFixed(2));

            subtotal += lineNet;
        });

        let discount = parseFloat($('#discountInput').val()) || 0;
        let net = Math.max(0, subtotal - discount);

        let selectedMode = $('input[name="payment_mode_type"]:checked').val();
        if (selectedMode === 'cash') {
            $('#paidInput').val(net.toFixed(2)).prop('readonly', true);
        } else {
            $('#paidInput').prop('readonly', false);
        }

        let paid = parseFloat($('#paidInput').val()) || 0;
        if (selectedMode === 'credit' && paid > net) {
            paid = net;
            $('#paidInput').val(net.toFixed(2));
        }

        let due = Math.max(0, net - paid);

        $('#lblSubtotal').text('PKR ' + subtotal.toFixed(2));
        $('#lblNet').text('PKR ' + net.toFixed(2));
        $('#lblDue').text('PKR ' + due.toFixed(2));
    }

    $(document).on('change', 'input[name="payment_mode_type"]', function() {
        let newMode = $(this).val();
        if (newMode === 'credit' && currentPaymentMode === 'cash') {
            $('#paidInput').val('0.00');
        }
        currentPaymentMode = newMode;
        calculateTotals();
    });

    $(document).on('change', '.product-select', function() {
        let option = $(this).find(':selected');
        let cost = option.data('cost') || 0;
        let stock = option.data('stock') || 0;
        let unit = option.data('unit') || '-';
        let unitQty = option.data('unitqty') || 1.000;

        let row = $(this).closest('tr');
        row.find('.price-input').val(cost);

        let stockInPacks = (parseFloat(unitQty) > 0) ? (parseFloat(stock) / parseFloat(unitQty)) : parseFloat(stock);
        row.find('.stock-badge').text(stockInPacks.toFixed(2) + ' ' + unit);
        row.find('.unit-badge').text(unit);
        row.find('.unit-qty-input').val(parseFloat(unitQty).toFixed(3));
        calculateTotals();
    });

    $(document).on('input change', '.unit-qty-input, .qty-input, .price-input, .disc-pct-input, .extra-disc-pct-input, #discountInput, #paidInput', function() {
        calculateTotals();
    });

    $('#addRowBtn').click(function() {
        let newRow = `
            <tr class="item-row">
                <td>
                    <select class="form-select category-filter">
                        <option value="">Category First</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </td>
                <td>
                    <select name="items[${itemIndex}][product_id]" class="form-select product-select" disabled required>
                        <option value="">-- Select Category --</option>
                    </select>
                    <div class="small text-muted mt-1 stock-info" style="font-size: 0.75rem;"><i class="fa-solid fa-boxes-stacked me-1"></i>Stock: <strong class="stock-badge text-success">0.00</strong></div>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border unit-badge">-</span>
                </td>
                <td>
                    <input type="number" step="0.001" name="items[${itemIndex}][unit_qty]" class="form-control unit-qty-input text-end" value="1.000" min="0.001" required>
                </td>
                <td>
                    <input type="number" step="0.001" name="items[${itemIndex}][purchase_qty]" class="form-control qty-input text-end" value="1.000" min="0.001" required>
                </td>
                <td>
                    <input type="number" step="0.001" name="items[${itemIndex}][total_qty]" class="form-control total-qty-input bg-light text-end" value="1.000" readonly>
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${itemIndex}][unit_cost]" class="form-control price-input text-end" value="0.00" min="0" required>
                </td>
                <td>
                    <input type="text" name="items[${itemIndex}][gross_total]" class="form-control gross-total-input bg-light text-end" value="0.00" readonly>
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${itemIndex}][discount_percent]" class="form-control disc-pct-input text-end" value="0.00" min="0" max="100">
                </td>
                <td>
                    <input type="text" name="items[${itemIndex}][discount_amount]" class="form-control disc-amt-input bg-light text-end" value="0.00" readonly>
                </td>
                <td>
                    <input type="number" step="0.01" name="items[${itemIndex}][extra_discount_percent]" class="form-control extra-disc-pct-input text-end" value="0.00" min="0" max="100">
                </td>
                <td>
                    <input type="text" name="items[${itemIndex}][subtotal]" class="form-control line-total bg-light fw-bold text-end" value="0.00" readonly>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="fa-solid fa-trash"></i></button>
                </td>
            </tr>
        `;
        $('#itemsBody').append(newRow);
        itemIndex++;
        updateRemoveButtons();
        calculateTotals();
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        updateRemoveButtons();
        calculateTotals();
    });

    function updateRemoveButtons() {
        if ($('#itemsBody tr').length > 1) {
            $('.remove-row').prop('disabled', false);
        } else {
            $('.remove-row').prop('disabled', true);
        }
    }

    calculateTotals();
</script>
@endsection
