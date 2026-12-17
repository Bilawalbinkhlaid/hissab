@extends('layouts.app')

@section('title', 'Transfer #' . $transfer->transfer_number . ' — Stock Transfer Details')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Stock Transfers
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold m-0">Stock Transfer #{{ $transfer->transfer_number }}</h3>
            <p class="text-muted m-0">Dispatched Date: {{ $transfer->transfer_date }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-{{ $transfer->status == 'received' ? 'success' : ($transfer->status == 'in_transit' ? 'warning text-dark' : 'secondary') }} fs-6">
                {{ strtoupper(str_replace('_', ' ', $transfer->status)) }}
            </span>

            @if($transfer->status == 'in_transit')
                <form action="{{ route('tenant.stock-transfers.receive', $transfer->id) }}" method="POST" class="delete-form" data-confirm="Confirm receipt of transfer items at destination branch? Stock will be added to your active branch.">
                    @csrf
                    <button type="submit" class="btn btn-success font-weight-bold">
                        <i class="fa-solid fa-check-circle me-1"></i> Receive & Accept Stock
                    </button>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger">
            <span class="text-muted small">Dispatching Source Branch</span>
            <h4 class="fw-bold text-dark m-0">{{ $transfer->from_branch_name }}</h4>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success">
            <span class="text-muted small">Receiving Destination Branch</span>
            <h4 class="fw-bold text-dark m-0">{{ $transfer->to_branch_name }}</h4>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3">
        <h5 class="fw-bold m-0 text-primary"><i class="fa-solid fa-boxes-stacked me-2"></i> Transferred Line Items</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th>Product SKU</th>
                        <th>Product Name</th>
                        <th class="text-end">Transferred Quantity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($items as $item)
                        <tr>
                            <td><code>{{ $item->sku }}</code></td>
                            <td><strong>{{ $item->product_name }}</strong></td>
                            <td class="text-end fw-bold fs-6">{{ number_format($item->quantity, 2) }} {{ $item->unit_short_name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
