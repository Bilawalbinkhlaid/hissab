@extends('layouts.app')

@section('title', 'Sales Return #' . $return->return_no . ' — Hissab')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.sale-returns.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales Returns
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold m-0">Sales Return Voucher #{{ $return->return_no }}</h3>
            <p class="text-muted m-0">Customer: {{ $return->customer_name }} | Return Date: {{ $return->return_date }}</p>
        </div>
        <div>
            <button class="btn btn-outline-secondary" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print Voucher
            </button>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 p-4">
    <div class="row mb-4">
        <div class="col-md-6">
            <h6 class="fw-bold text-muted small">Customer Name:</h6>
            <h4 class="fw-bold text-dark m-0">{{ $return->customer_name }}</h4>
            <div class="text-muted small">Phone: {{ $return->customer_phone }}</div>
        </div>
        <div class="col-md-6 text-md-end">
            <h6 class="fw-bold text-muted small">Return Net Amount:</h6>
            <h3 class="fw-bold text-danger m-0">PKR {{ number_format($return->net_amount, 2) }}</h3>
            <div class="small text-muted">Refunded Amount: PKR {{ number_format($return->refunded_amount, 2) }}</div>
        </div>
    </div>

    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">Returned Line Items</h5>
    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light">
                <tr>
                    <th>Product SKU</th>
                    <th>Product Name</th>
                    <th class="text-center">Returned Qty</th>
                    <th class="text-end">Rate</th>
                    <th class="text-end">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $item)
                    <tr>
                        <td><code>{{ $item->sku }}</code></td>
                        <td><strong>{{ $item->product_name }}</strong></td>
                        <td class="text-center">{{ number_format($item->quantity, 2) }} {{ $item->unit_short_name }}</td>
                        <td class="text-end">PKR {{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end fw-bold">PKR {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
