@extends('layouts.app')

@section('title', 'Edit Purchase Return — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.purchase-returns.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Purchase Returns
    </a>
    <h3 class="fw-bold m-0">Edit Purchase Return #{{ $return->return_no }}</h3>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <form action="{{ route('tenant.purchase-returns.update', $return->id) }}" method="POST" id="purchaseReturnForm">
            @csrf

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">1. Return Info & Purchase Order Selection</h5>
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Select Purchase Order (Optional)</label>
                    <select id="purchaseSelect" class="form-select select2">
                        <option value="">-- Direct Return (No Order Selected) --</option>
                        @foreach($purchases as $p)
                            <option value="{{ $p->id }}" {{ $return->purchase_id == $p->id ? 'selected' : '' }}>#{{ $p->purchase_no }} (PKR {{ number_format($p->net_amount, 2) }} — {{ $p->purchase_date }})</option>
                        @endforeach
                    </select>
                    <input type="hidden" name="purchase_id" id="purchaseIdInput" value="{{ $return->purchase_id }}">
                    <div class="form-text text-primary"><i class="fa-solid fa-info-circle me-1"></i> Selecting a purchase order automatically populates vendor & returned products.</div>
                </div>

                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Select Vendor <span class="text-danger">*</span></label>
                    <div class="input-group">
                        <select name="vendor_id" id="vendorSelect" class="form-select select2" required>
                            <option value="">Select Vendor</option>
                            @foreach($vendors as $v)
                                <option value="{{ $v->id }}" {{ $return->vendor_id == $v->id ? 'selected' : '' }}>{{ $v->name }} (Code: {{ $v->vendor_code }})</option>
                            @endforeach
                        </select>
                        <button type="button" class="btn btn-quick-add" data-bs-toggle="modal" data-bs-target="#quickAddVendorModal" title="Quick Add Vendor">
                            <i class="fa-solid fa-plus"></i>
                        </button>
                    </div>
                </div>

                <div class="col-md-4">
                    <label class="form-label font-weight-bold">Return Date <span class="text-danger">*</span></label>
                    <input type="date" name="return_date" class="form-control" value="{{ $return->return_date }}" required>
                </div>

                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Refund Account (If Receiving Immediate Cash/Bank)</label>
                    <select name="account_id" id="accountSelect" class="form-select select2">
                        <option value="">-- Cash / Default Bank Account --</option>
                        @foreach($accounts as $acc)
                            <option value="{{ $acc->id }}" {{ $return->account_id == $acc->id ? 'selected' : '' }}>{{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Return Reason / Notes</label>
                    <input type="text" name="reason" class="form-control" value="{{ $return->reason }}" placeholder="e.g. Returned damaged goods to supplier">
                </div>
            </div>

            <style>
                .items-table-wrapper {
                    overflow-x: auto;
                    max-width: 100%;
                }
                #returnTable {
                    min-width: 1100px;
                }
                #returnTable th {
                    white-space: nowrap;
                    font-size: 0.8rem;
                    text-transform: uppercase;
                    letter-spacing: 0.5px;
                }
                #returnTable td {
                    padding: 6px;
                    vertical-align: middle;
                }
                #returnTable .form-control, #returnTable .form-select {
                    font-size: 0.85rem;
                    padding: 0.3rem 0.4rem;
                }
            </style>

            <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">2. Returned Products</h5>
            <div class="table-scroll-hint d-lg-none mb-2">
                <i class="fa-solid fa-arrows-left-right me-1 text-primary"></i> Swipe horizontally to see all columns
            </div>
            <div class="table-responsive items-table-wrapper mb-4">
                <table class="table table-bordered align-middle table-dense-items" id="returnTable" style="min-width: 1050px;">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 14%;">Category</th>
                            <th style="width: 20%;">Product <span class="text-danger">*</span></th>
                            <th style="width: 7%;">Unit</th>
                            <th style="width: 7%;">Unit Qty</th>
                            <th style="width: 8%;">Ret Qty <span class="text-danger">*</span></th>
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
                    <tbody id="returnBody">
                        @foreach($returnItems as $idx => $item)
                            <tr class="item-row">
                                <td>
                                    <select class="form-select category-filter">
                                        <option value="">Select Category</option>
                                        @foreach($categories as $cat)
                                            <option value="{{ $cat->id }}" {{ $item->category_id == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td>
                                    <select name="items[{{ $idx }}][product_id]" class="form-select product-select" required>
                                        <option value="">Select Product</option>
                                        @foreach($products as $p)
                                            @if(!$item->category_id || $item->category_id == $p->category_id)
                                                @php
                                                    $unitName = $p->unit_short_name ?? $p->unit_name ?? 'Unit';
                                                    $unitQty = $p->unit_qty ?? 1.000;
                                                @endphp
                                                <option value="{{ $p->id }}" data-cost="{{ $p->purchase_price }}" data-unit="{{ $unitName }}" data-unitqty="{{ $unitQty }}" {{ $item->product_id == $p->id ? 'selected' : '' }}>
                                                    {{ $p->name }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border unit-badge">{{ $item->unit_short_name ?? $item->unit_name ?? '-' }}</span>
                                </td>
                                <td>
                                    <input type="number" step="0.001" name="items[{{ $idx }}][unit_qty]" class="form-control unit-qty-input text-end" value="{{ number_format($item->unit_qty ?? 1.000, 3, '.', '') }}" min="0.001" required>
                                </td>
                                <td>
                                    <input type="number" step="0.001" name="items[{{ $idx }}][return_qty]" class="form-control qty-input text-end" value="{{ number_format($item->return_qty ?? ($item->quantity / ($item->unit_qty ?? 1)), 3, '.', '') }}" min="0.001" required>
                                </td>
                                <td>
                                    <input type="number" step="0.001" name="items[{{ $idx }}][total_qty]" class="form-control total-qty-input bg-light text-end" value="{{ number_format($item->total_qty ?? $item->quantity, 3, '.', '') }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][unit_cost]" class="form-control price-input text-end" value="{{ number_format($item->unit_cost, 2, '.', '') }}" min="0" required>
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][gross_total]" class="form-control gross-total-input bg-light text-end" value="{{ number_format($item->gross_total ?? 0, 2, '.', '') }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][discount_percent]" class="form-control disc-pct-input text-end" value="{{ number_format($item->discount_percent ?? 0, 2, '.', '') }}" min="0" max="100">
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][discount_amount]" class="form-control disc-amt-input bg-light text-end" value="{{ number_format($item->discount_amount ?? 0, 2, '.', '') }}" readonly>
                                </td>
                                <td>
                                    <input type="number" step="0.01" name="items[{{ $idx }}][extra_discount_percent]" class="form-control extra-disc-pct-input text-end" value="{{ number_format($item->extra_discount_percent ?? 0, 2, '.', '') }}" min="0" max="100">
                                </td>
                                <td>
                                    <input type="text" name="items[{{ $idx }}][subtotal]" class="form-control line-total bg-light fw-bold text-end" value="{{ number_format($item->subtotal ?? 0, 2, '.', '') }}" readonly>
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

            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label font-weight-bold">Immediate Cash/Bank Received Refund Amount</label>
                    <div class="input-group">
                        <span class="input-group-text">PKR</span>
                        <input type="number" step="0.01" name="refunded_amount" id="refundedAmountInput" class="form-control" placeholder="0.00" value="{{ number_format($return->refunded_amount ?? 0, 2, '.', '') }}">
                    </div>
                    <div class="form-text text-muted">Leave 0.00 to reduce vendor's account balance instead of cash refund.</div>
                </div>
            </div>

            <div class="d-flex flex-wrap justify-content-end gap-2 form-actions-bar">
                <div class="d-flex flex-wrap gap-2 btn-group-actions">
                    <a href="{{ route('tenant.purchase-returns.index') }}" class="btn btn-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary px-4 font-weight-bold">
                        <i class="fa-solid fa-save me-1"></i> Update Purchase Return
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
        calculateReturnTotal();
    });

    const categoriesData = {!! json_encode($categories) !!};
    const productsData = {!! json_encode($products) !!};
    let itemIndex = {{ count($returnItems) }};
    let currentSelectedOrder = null;

    function renderCategoryOptions(selectedCatId = '') {
        let html = '<option value="">Select Category</option>';
        categoriesData.forEach(c => {
            let sel = (selectedCatId == c.id) ? 'selected' : '';
            html += `<option value="${c.id}" ${sel}>${c.name}</option>`;
        });
        return html;
    }

    function renderProductOptions(catId = '', selectedProdId = '') {
        if (!catId) {
            return '<option value="">-- Select Category --</option>';
        }
        let filtered = productsData.filter(p => p.category_id == catId);
        if (filtered.length === 0) {
            return '<option value="">No products in this category</option>';
        }
        let html = '<option value="">Select Product</option>';
        filtered.forEach(p => {
            let sel = (selectedProdId == p.id) ? 'selected' : '';
            let cost = p.purchase_price || 0;
            let unitName = p.unit_short_name || p.unit_name || 'Unit';
            let unitQty = p.unit_qty || 1.000;
            html += `<option value="${p.id}" data-cost="${cost}" data-unit="${unitName}" data-unitqty="${unitQty}" ${sel}>${p.name}</option>`;
        });
        return html;
    }

    function calculateReturnTotal() {
        let subtotal = 0;
        $('#returnBody tr').each(function() {
            let row = $(this);
            let unitQty = parseFloat(row.find('.unit-qty-input').val()) || 1;
            let retQty = parseFloat(row.find('.qty-input').val()) || 0;
            let totalQty = unitQty * retQty;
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

        if ($('#accountSelect').val()) {
            if (currentSelectedOrder) {
                let paid = parseFloat(currentSelectedOrder.paid_amount) || 0;
                let due = parseFloat(currentSelectedOrder.due_amount) || 0;
                let maxRefund = Math.max(0, Math.min(subtotal - due, paid));
                $('#refundedAmountInput').val(maxRefund.toFixed(2));
            } else {
                let currentRefunded = parseFloat($('#refundedAmountInput').val()) || 0;
                if (currentRefunded === 0 || currentRefunded > subtotal) {
                    $('#refundedAmountInput').val(subtotal.toFixed(2));
                }
            }
        } else {
            $('#refundedAmountInput').val('0.00');
        }
    }

    $(document).on('input change', '.unit-qty-input, .qty-input, .price-input, .disc-pct-input, .extra-disc-pct-input, #accountSelect', function() {
        calculateReturnTotal();
    });

    $(document).on('change', '.category-filter', function() {
        let catId = $(this).val();
        let row = $(this).closest('tr');
        let prodSelect = row.find('.product-select');
        if (!catId) {
            prodSelect.html('<option value="">-- Select Category --</option>').prop('disabled', true).val('');
            row.find('.unit-badge').text('-');
            row.find('.unit-qty-input').val('1.000');
        } else {
            let html = renderProductOptions(catId, '');
            let hasProds = productsData.some(p => p.category_id == catId);
            prodSelect.html(html).prop('disabled', !hasProds).val('');
        }
        row.find('.price-input').val('0.00');
        calculateReturnTotal();
    });

    $(document).on('change', '.product-select', function() {
        let option = $(this).find(':selected');
        let cost = option.data('cost') || 0;
        let unit = option.data('unit') || '-';
        let unitQty = option.data('unitqty') || 1.000;

        let row = $(this).closest('tr');
        row.find('.price-input').val(cost);
        row.find('.unit-badge').text(unit);
        row.find('.unit-qty-input').val(parseFloat(unitQty).toFixed(3));
        calculateReturnTotal();
    });

    $('#addRowBtn').click(function() {
        let rowHtml = `
            <tr class="item-row">
                <td>
                    <select class="form-select category-filter">
                        ${renderCategoryOptions('')}
                    </select>
                </td>
                <td>
                    <select name="items[${itemIndex}][product_id]" class="form-select product-select" disabled required>
                        <option value="">-- Select Category --</option>
                    </select>
                </td>
                <td class="text-center">
                    <span class="badge bg-light text-dark border unit-badge">-</span>
                </td>
                <td>
                    <input type="number" step="0.001" name="items[${itemIndex}][unit_qty]" class="form-control unit-qty-input text-end" value="1.000" min="0.001" required>
                </td>
                <td>
                    <input type="number" step="0.001" name="items[${itemIndex}][return_qty]" class="form-control qty-input text-end" value="1.000" min="0.001" required>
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
        $('#returnBody').append(rowHtml);
        itemIndex++;
        updateRemoveButtons();
        calculateReturnTotal();
    });

    $(document).on('click', '.remove-row', function() {
        $(this).closest('tr').remove();
        updateRemoveButtons();
        calculateReturnTotal();
    });

    function updateRemoveButtons() {
        if ($('#returnBody tr').length > 1) {
            $('.remove-row').prop('disabled', false);
        } else {
            $('.remove-row').prop('disabled', true);
        }
    }

    function loadPurchaseOrder(purchaseId) {
        $('#purchaseIdInput').val(purchaseId);
        if (!purchaseId) {
            currentSelectedOrder = null;
            calculateReturnTotal();
            return;
        }

        $.get('{{ url("/app/purchases") }}/' + purchaseId + '/json', function(data) {
            if (data.purchase) {
                currentSelectedOrder = data.purchase;
                $('#vendorSelect').val(data.purchase.vendor_id).trigger('change');
                let paid = parseFloat(data.purchase.paid_amount) || 0;
                if (paid > 0) {
                    let defaultAcc = $('#accountSelect option[value!=""]:first').val();
                    $('#accountSelect').val(defaultAcc).trigger('change');
                } else {
                    $('#accountSelect').val('').trigger('change');
                    $('#refundedAmountInput').val('0.00');
                }
            }
            if (data.items && data.items.length > 0) {
                $('#returnBody').empty();
                data.items.forEach((item, idx) => {
                    let catHtml = renderCategoryOptions(item.category_id);
                    let prodHtml = renderProductOptions(item.category_id, item.product_id);
                    let unitName = item.unit_short_name || item.unit_name || '-';
                    let unitQty = item.unit_qty || item.default_unit_qty || 1.000;
                    let retQty = item.purchase_qty || item.quantity || 1.000;
                    let discPct = item.discount_percent || 0.00;
                    let extraPct = item.extra_discount_percent || 0.00;

                    let row = `
                        <tr class="item-row">
                            <td>
                                <select class="form-select category-filter">${catHtml}</select>
                            </td>
                            <td>
                                <select name="items[${idx}][product_id]" class="form-select product-select" required>${prodHtml}</select>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-light text-dark border unit-badge">${unitName}</span>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="items[${idx}][unit_qty]" class="form-control unit-qty-input text-end" value="${parseFloat(unitQty).toFixed(3)}" min="0.001" required>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="items[${idx}][return_qty]" class="form-control qty-input text-end" value="${parseFloat(retQty).toFixed(3)}" min="0.001" required>
                            </td>
                            <td>
                                <input type="number" step="0.001" name="items[${idx}][total_qty]" class="form-control total-qty-input bg-light text-end" value="1.000" readonly>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[${idx}][unit_cost]" class="form-control price-input text-end" value="${parseFloat(item.unit_cost).toFixed(2)}" min="0" required>
                            </td>
                            <td>
                                <input type="text" name="items[${idx}][gross_total]" class="form-control gross-total-input bg-light text-end" value="0.00" readonly>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[${idx}][discount_percent]" class="form-control disc-pct-input text-end" value="${parseFloat(discPct).toFixed(2)}" min="0" max="100">
                            </td>
                            <td>
                                <input type="text" name="items[${idx}][discount_amount]" class="form-control disc-amt-input bg-light text-end" value="0.00" readonly>
                            </td>
                            <td>
                                <input type="number" step="0.01" name="items[${idx}][extra_discount_percent]" class="form-control extra-disc-pct-input text-end" value="${parseFloat(extraPct).toFixed(2)}" min="0" max="100">
                            </td>
                            <td>
                                <input type="text" name="items[${idx}][subtotal]" class="form-control line-total bg-light fw-bold text-end" value="0.00" readonly>
                            </td>
                            <td class="text-center">
                                <button type="button" class="btn btn-outline-danger btn-sm remove-row"><i class="fa-solid fa-trash"></i></button>
                            </td>
                        </tr>
                    `;
                    $('#returnBody').append(row);
                });
                itemIndex = data.items.length;
                updateRemoveButtons();
                calculateReturnTotal();
            }
        });
    }

    $(document).on('change select2:select', '#purchaseSelect', function() {
        loadPurchaseOrder($(this).val());
    });
</script>
@endsection
