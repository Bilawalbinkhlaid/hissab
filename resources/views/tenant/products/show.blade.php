@extends('layouts.app')

@section('title', $product->name . ' — Product Profile')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.products.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Catalog
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold m-0">{{ $product->name }}</h3>
            <p class="text-muted m-0">SKU: <code>{{ $product->sku }}</code> | Barcode: {{ $product->barcode ?? 'N/A' }}</p>
        </div>
        <div>
            <span class="badge bg-{{ $product->status == 'active' ? 'success' : 'secondary' }} fs-6">
                {{ ucfirst($product->status) }}
            </span>
        </div>
    </div>
</div>

<div class="row g-3 g-md-4 mb-4">
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Purchase Price</span>
            <h4 class="fw-bold m-0">PKR {{ number_format($product->purchase_price, 2) }}</h4>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Retail Sale Price</span>
            <h4 class="fw-bold text-success m-0">PKR {{ number_format($product->sale_price, 2) }}</h4>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Category / Brand</span>
            <h5 class="fw-bold text-dark m-0">{{ $product->category_name ?? 'Uncategorized' }} / {{ $product->brand_name ?? 'Generic' }}</h5>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <div class="card p-3 shadow-sm border-0">
            <span class="text-muted small">Reorder Threshold</span>
            <h4 class="fw-bold text-danger m-0">{{ number_format($product->reorder_level, 2) }} {{ $product->unit_short_name }}</h4>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Branch Stock Allocation -->
    <div class="col-md-5">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-store me-2 text-primary"></i> Multi-Branch Stock Distribution</h5>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    @foreach($branchStocks as $bs)
                        <li class="list-group-item d-flex justify-content-between align-items-center">
                            <div>
                                <strong>{{ $bs->branch_name }}</strong> ({{ $bs->branch_code }})
                                @if($bs->rack_location)
                                    <div class="small text-muted">Rack: {{ $bs->rack_location }}</div>
                                @endif
                            </div>
                            <span class="badge bg-{{ $bs->current_stock <= $product->reorder_level ? 'danger' : 'success' }} fs-6">
                                {{ number_format($bs->current_stock, 2) }} {{ $product->unit_short_name }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>

    <!-- Inventory Movement History -->
    <div class="col-md-7">
        <div class="card shadow-sm border-0">
            <div class="card-header bg-white py-3">
                <h5 class="fw-bold m-0"><i class="fa-solid fa-list-check me-2 text-info"></i> Stock Movement History</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle m-0" style="min-width: 550px;">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Branch</th>
                                <th>Type</th>
                                <th>In</th>
                                <th>Out</th>
                                <th>Balance</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($stockHistory as $h)
                                <tr>
                                    <td>{{ $h->transaction_date }}</td>
                                    <td>{{ $h->branch_name }}</td>
                                    <td><span class="badge bg-secondary">{{ strtoupper($h->reference_type) }}</span></td>
                                    <td class="text-success fw-bold">+{{ number_format($h->quantity_in, 2) }}</td>
                                    <td class="text-danger fw-bold">-{{ number_format($h->quantity_out, 2) }}</td>
                                    <td class="fw-bold">{{ number_format($h->balance_after, 2) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-muted py-4">No inventory movement recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
