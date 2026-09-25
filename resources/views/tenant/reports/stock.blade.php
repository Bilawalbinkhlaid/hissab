@extends('layouts.app')

@section('title', 'Stock Valuation & Inventory Report — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Stock Valuation & Inventory Report</h3>
        <p class="text-muted small m-0">Real-time valuation of branch stock at purchase cost and retail value</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-outline-primary">
            <i class="fa-solid fa-print me-1"></i> Print
        </button>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.stock') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-bold">Branch</label>
                <select name="branch_id" class="form-select form-select-sm">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Category</label>
                <select name="category_id" class="form-select form-select-sm select2">
                    <option value="">All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>{{ $cat->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Brand</label>
                <select name="brand_id" class="form-select form-select-sm select2">
                    <option value="">All Brands</option>
                    @foreach($brands as $br)
                        <option value="{{ $br->id }}" {{ $brandId == $br->id ? 'selected' : '' }}>{{ $br->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> Apply Filter
                </button>
                <a href="{{ route('tenant.reports.stock') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 bg-secondary text-white border-0">
            <div class="small text-uppercase">Total Catalog Items</div>
            <h3 class="fw-bold m-0">{{ $summary['total_items'] }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-info text-dark border-0">
            <div class="small text-uppercase">Total Stock Quantity</div>
            <h3 class="fw-bold m-0">{{ number_format($summary['total_quantity'], 2) }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-primary text-white border-0">
            <div class="small text-uppercase">Total Cost Valuation</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['total_cost_valuation'], 2) }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-success text-white border-0">
            <div class="small text-uppercase">Potential Retail Value</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['total_retail_valuation'], 2) }}</h3>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>SKU</th>
                        <th>Product Name</th>
                        <th>Category</th>
                        <th>Brand</th>
                        <th class="text-end">Current Stock</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Cost Valuation</th>
                        <th class="text-end">Unit Sale Price</th>
                        <th class="text-end">Retail Value</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($products as $p)
                        @php
                            $costVal = $p->current_stock * $p->purchase_price;
                            $retailVal = $p->current_stock * $p->sale_price;
                        @endphp
                        <tr>
                            <td><span class="badge bg-light text-dark border">{{ $p->sku }}</span></td>
                            <td class="fw-bold text-dark">{{ $p->name }}</td>
                            <td>{{ $p->category_name ?: 'N/A' }}</td>
                            <td>{{ $p->brand_name ?: 'N/A' }}</td>
                            <td class="text-end">
                                <span class="badge {{ $p->current_stock <= $p->reorder_level ? 'bg-danger' : 'bg-success' }} fs-6">
                                    {{ number_format($p->current_stock, 2) }} {{ $p->unit_short_name }}
                                </span>
                            </td>
                            <td class="text-end">PKR {{ number_format($p->purchase_price, 2) }}</td>
                            <td class="text-end fw-bold text-primary">PKR {{ number_format($costVal, 2) }}</td>
                            <td class="text-end">PKR {{ number_format($p->sale_price, 2) }}</td>
                            <td class="text-end fw-bold text-success">PKR {{ number_format($retailVal, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
