@extends('layouts.app')

@section('title', 'Stock Valuation & Movement Ledger — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Stock Valuation & Movement Ledger</h3>
        <p class="text-muted m-0">Audit complete inventory transaction history and total stock valuation</p>
    </div>
</div>

<!-- Stock Valuation Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary">
            <span class="text-muted small">Total Inventory Quantity In Stock</span>
            <h3 class="fw-bold text-dark m-0">{{ number_format($stockValuation->total_qty ?? 0, 2) }} Units</h3>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success">
            <span class="text-muted small">Gross Stock Asset Valuation (At Purchase Cost)</span>
            <h3 class="fw-bold text-success m-0">PKR {{ number_format($stockValuation->total_valuation ?? 0, 2) }}</h3>
        </div>
    </div>
</div>

<!-- Ledger Filter -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body">
        <form action="{{ route('tenant.stock-ledger.index') }}" method="GET" class="row g-3">
            <div class="col-md-4">
                <label class="form-label font-weight-bold">Filter By Product</label>
                <select name="product_id" class="form-select select2">
                    <option value="">All Products</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ request('product_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} (SKU: {{ $p->sku }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label font-weight-bold">Movement Type</label>
                <select name="reference_type" class="form-select">
                    <option value="">All Movement Types</option>
                    <option value="opening_stock" {{ request('reference_type') == 'opening_stock' ? 'selected' : '' }}>Opening Stock</option>
                    <option value="purchase" {{ request('reference_type') == 'purchase' ? 'selected' : '' }}>Purchase</option>
                    <option value="sale" {{ request('reference_type') == 'sale' ? 'selected' : '' }}>Sale</option>
                    <option value="stock_transfer_in" {{ request('reference_type') == 'stock_transfer_in' ? 'selected' : '' }}>Stock Transfer IN</option>
                    <option value="stock_transfer_out" {{ request('reference_type') == 'stock_transfer_out' ? 'selected' : '' }}>Stock Transfer OUT</option>
                    <option value="adjustment_in" {{ request('reference_type') == 'adjustment_in' ? 'selected' : '' }}>Adjustment IN</option>
                    <option value="damage" {{ request('reference_type') == 'damage' ? 'selected' : '' }}>Damage / Loss</option>
                </select>
            </div>
            <div class="col-md-4 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary font-weight-bold"><i class="fa-solid fa-filter me-1"></i> Apply Filter</button>
                <a href="{{ route('tenant.stock-ledger.index') }}" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Branch</th>
                        <th>Product</th>
                        <th>Reference Type</th>
                        <th>Unit Cost</th>
                        <th>Qty In</th>
                        <th>Qty Out</th>
                        <th>Stock Balance After</th>
                        <th>Notes</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stockLogs as $log)
                        <tr>
                            <td>{{ $log->transaction_date }}</td>
                            <td>{{ $log->branch_name }}</td>
                            <td><strong>{{ $log->product_name }}</strong> (<code>{{ $log->sku }}</code>)</td>
                            <td><span class="badge bg-secondary">{{ strtoupper(str_replace('_', ' ', $log->reference_type)) }}</span></td>
                            <td>PKR {{ number_format($log->unit_cost, 2) }}</td>
                            <td class="text-success fw-bold">{{ $log->quantity_in > 0 ? '+' . number_format($log->quantity_in, 2) : '-' }}</td>
                            <td class="text-danger fw-bold">{{ $log->quantity_out > 0 ? '-' . number_format($log->quantity_out, 2) : '-' }}</td>
                            <td class="fw-bold fs-6">{{ number_format($log->balance_after, 2) }} {{ $log->unit_short_name }}</td>
                            <td class="small text-muted">{{ $log->notes ?? '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
