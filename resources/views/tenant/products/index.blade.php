@extends('layouts.app')

@section('title', 'Product Catalog — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Product Catalog</h3>
        <p class="text-muted m-0">Manage inventory items, SKUs, pricing, categories and stock levels</p>
    </div>
    <a href="{{ route('tenant.products.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> Register New Product
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>SKU / Barcode</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th>Purchase Price</th>
                        <th>Sale Price</th>
                        <th>Current Stock</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $p)
                        <tr>
                            <td>
                                <code>{{ $p->sku }}</code>
                                @if($p->barcode)
                                    <div class="small text-muted"><i class="fa-solid fa-barcode"></i> {{ $p->barcode }}</div>
                                @endif
                            </td>
                            <td><strong>{{ $p->name }}</strong></td>
                            <td>{{ $p->category_name ?? '-' }}</td>
                            <td>{{ $p->brand_name ?? '-' }}</td>
                            <td>PKR {{ number_format($p->purchase_price, 2) }}</td>
                            <td class="fw-bold text-success">PKR {{ number_format($p->sale_price, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $p->current_stock <= $p->reorder_level ? 'danger' : 'success' }} fs-6">
                                    {{ number_format($p->current_stock, 2) }} {{ $p->unit_short_name }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-{{ $p->status == 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($p->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.products.show', $p->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-eye"></i> Details
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
