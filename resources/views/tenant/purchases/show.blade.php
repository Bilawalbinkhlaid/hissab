@extends('layouts.app')

@section('title', 'Purchase #' . $purchase->purchase_no . ' — Hissab')

@section('content')
<div class="mb-4 d-print-none">
    <a href="{{ route('tenant.purchases.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Purchase Orders
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="fw-bold m-0">Purchase Order #{{ $purchase->purchase_no }}</h3>
        <div>
            <button class="btn btn-primary" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print Order Voucher
            </button>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 p-4">
    <div class="d-flex justify-content-between align-items-start border-bottom pb-3 mb-4">
        <div>
            <h2 class="fw-bold text-primary m-0">{{ $tenant->name }}</h2>
            <div class="text-muted small">{{ $tenant->address }}</div>
            <div class="text-muted small">Branch: {{ $purchase->branch_name }}</div>
        </div>
        <div class="text-end">
            <h3 class="fw-bold text-dark m-0">PURCHASE ORDER</h3>
            <div class="fs-5 fw-bold text-danger">#{{ $purchase->purchase_no }}</div>
            @if($purchase->vendor_invoice_no)
                <div class="text-muted small">Supplier Bill #: {{ $purchase->vendor_invoice_no }}</div>
            @endif
            <div class="text-muted small">Date: {{ $purchase->purchase_date }}</div>
        </div>
    </div>

    <div class="row mb-4">
        <div class="col-6">
            <h6 class="fw-bold text-uppercase text-secondary small">Supplier / Vendor:</h6>
            <h5 class="fw-bold m-0">{{ $purchase->vendor_name }}</h5>
            <div class="text-muted small">Vendor Code: {{ $purchase->vendor_code }}</div>
            <div class="text-muted small">Phone: {{ $purchase->vendor_phone }}</div>
            <div class="text-muted small">Address: {{ $purchase->vendor_address ?? 'N/A' }}</div>
        </div>
        <div class="col-6 text-end">
            <h6 class="fw-bold text-uppercase text-secondary small">Payment Status:</h6>
            <div>
                <span class="badge bg-{{ $purchase->payment_status == 'paid' ? 'success' : 'warning text-dark' }} fs-6">
                    {{ strtoupper($purchase->payment_status) }}
                </span>
            </div>
            <div class="text-muted small">Buyer: {{ $purchase->buyer_name ?? 'System' }}</div>
        </div>
    </div>

    <div class="table-responsive mb-4">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>#</th>
                    <th>Product SKU</th>
                    <th>Product Description</th>
                    <th class="text-center">Purchased Qty</th>
                    <th class="text-end">Unit Cost</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $idx => $item)
                    <tr>
                        <td>{{ $idx + 1 }}</td>
                        <td><code>{{ $item->sku }}</code></td>
                        <td class="fw-bold">{{ $item->product_name }}</td>
                        <td class="text-center">{{ number_format($item->quantity, 2) }} {{ $item->unit_short_name }}</td>
                        <td class="text-end">PKR {{ number_format($item->unit_cost, 2) }}</td>
                        <td class="text-end fw-bold">PKR {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="row">
        <div class="col-6">
            @if($purchase->notes)
                <h6 class="fw-bold small">Notes:</h6>
                <p class="small text-muted">{{ $purchase->notes }}</p>
            @endif
        </div>
        <div class="col-6">
            <div class="table-responsive">
                <table class="table table-sm table-borderless">
                    <tr>
                        <td class="text-end font-weight-bold">Subtotal:</td>
                        <td class="text-end fw-bold">PKR {{ number_format($purchase->subtotal, 2) }}</td>
                    </tr>
                    @if($purchase->discount_amount > 0)
                        <tr>
                            <td class="text-end text-danger font-weight-bold">Discount:</td>
                            <td class="text-end text-danger fw-bold">- PKR {{ number_format($purchase->discount_amount, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="border-top border-2">
                        <td class="text-end fs-5 fw-bold">Net Total:</td>
                        <td class="text-end fs-5 fw-bold text-primary">PKR {{ number_format($purchase->net_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-end font-weight-bold text-success">Paid Amount:</td>
                        <td class="text-end fw-bold text-success">PKR {{ number_format($purchase->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-end font-weight-bold text-danger">Payable Due:</td>
                        <td class="text-end fw-bold text-danger">PKR {{ number_format($purchase->due_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
