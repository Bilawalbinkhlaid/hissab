@extends('layouts.app')

@section('title', 'Single Product Stock Ledger Report — Hissab')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .sidebar-backdrop, .btn-print-hide, .card-filter, header, footer, .dataTables_filter, .dataTables_length, .dataTables_info, .dataTables_paginate {
            display: none !important;
        }
        body, #wrapper, .main-content {
            background: #fff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .container, .container-fluid, .card {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .print-header, .print-footer {
            display: block !important;
        }
        .table {
            border-color: #000 !important;
            width: 100% !important;
        }
        .table th, .table td {
            font-size: 11px !important;
            padding: 5px 8px !important;
            border-color: #ddd !important;
        }
    }
    .print-header, .print-footer {
        display: none;
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<div class="d-flex justify-content-between align-items-center mb-4 btn-print-hide">
    <div>
        <h3 class="fw-bold m-0">Single Product Stock Ledger Report</h3>
        <p class="text-muted small m-0">Detailed stock ledger statement, item movement history, and quantity balance tracking</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary fw-bold">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Executive Print Header -->
<div class="print-header mb-4 border-bottom pb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 65px; width: auto; object-fit: contain;">
            <div>
                <h3 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'Hissab Business' }}</h3>
                <div class="text-muted small">{{ $tenant->address ?? 'Main Business Location' }}</div>
                <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-primary m-0">SINGLE PRODUCT STOCK LEDGER</h4>
            @if($selectedProduct)
                <div class="fw-bold text-dark fs-6">{{ $selectedProduct->name }} (SKU: {{ $selectedProduct->sku }})</div>
            @endif
            <div class="small text-muted fw-bold">Period: {{ $fromDate ? date('d M Y', strtotime($fromDate)) : 'Beginning' }} to {{ $toDate ? date('d M Y', strtotime($toDate)) : date('d M Y') }}</div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.product-ledger') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Select Product <span class="text-danger">*</span></label>
                <select name="product_id" class="form-select form-select-sm select2">
                    <option value="">-- Select Product --</option>
                    @foreach($products as $p)
                        <option value="{{ $p->id }}" {{ $productId == $p->id ? 'selected' : '' }}>
                            {{ $p->name }} (SKU: {{ $p->sku }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Branch</label>
                <select name="branch_id" class="form-select form-select-sm">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="{{ route('tenant.reports.product-ledger') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- 4-Column KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white">
            <span class="text-muted small text-uppercase fw-bold">Opening Stock Balance</span>
            <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.1rem;">{{ number_format($summary['opening_stock'], 3) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Prior to {{ $fromDate ?: 'Beginning' }}</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Stock In (+)</span>
            <h4 class="fw-bold text-success m-0 mt-1" style="font-size: 1.1rem;">+{{ number_format($summary['total_in'], 3) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Purchases & additions</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Stock Out (-)</span>
            <h4 class="fw-bold text-danger m-0 mt-1" style="font-size: 1.1rem;">-{{ number_format($summary['total_out'], 3) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Sales & deductions</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white">
            <span class="text-muted small text-uppercase fw-bold">Closing Stock Balance</span>
            <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.1rem;">{{ number_format($summary['closing_stock'], 3) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Current stock in base units</span>
        </div>
    </div>
</div>

@if($selectedProduct)
    <!-- Product Detail Information Box -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold m-0 text-dark">{{ $selectedProduct->name }}</h5>
                <div class="small text-muted">
                    SKU: <strong>{{ $selectedProduct->sku }}</strong>
                    @if($selectedProduct->barcode) | Barcode: <strong>{{ $selectedProduct->barcode }}</strong> @endif
                    | Measurement Unit: <strong>{{ $selectedProduct->unit_short_name ?? $selectedProduct->unit_name ?? 'Unit' }}</strong> ({{ number_format($selectedProduct->unit_qty ?? 1, 3) }} pcs/pack)
                </div>
            </div>
            <div class="text-end d-flex gap-2">
                <span class="badge bg-primary fs-6 px-3 py-2">Unit Cost: PKR {{ number_format($selectedProduct->purchase_price, 2) }}</span>
                <span class="badge bg-success fs-6 px-3 py-2">Sale Price: PKR {{ number_format($selectedProduct->sale_price, 2) }}</span>
            </div>
        </div>
    </div>
@endif

<!-- Stock Ledger Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">Date</th>
                        <th style="width: 12%;">Branch</th>
                        <th style="width: 20%;">Product</th>
                        <th style="width: 13%;">Transaction Type</th>
                        <th>Description / Reference</th>
                        <th style="width: 10%;" class="text-end text-success">Qty In (+)</th>
                        <th style="width: 10%;" class="text-end text-danger">Qty Out (-)</th>
                        <th style="width: 12%;" class="text-end fw-bold">Stock Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $runningBalance = (float)$summary['opening_stock'];
                    @endphp
                    @if($selectedProduct && $fromDate)
                        <tr class="table-secondary fw-bold">
                            <td>{{ date('d M Y', strtotime($fromDate)) }}</td>
                            <td>ALL</td>
                            <td>{{ $selectedProduct->name }}</td>
                            <td><span class="badge bg-secondary">OPENING</span></td>
                            <td>Opening Stock Balance prior to {{ date('d M Y', strtotime($fromDate)) }}</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end text-dark fw-bold">{{ number_format($runningBalance, 3) }}</td>
                        </tr>
                    @endif
                    @forelse($stockLogs as $log)
                        @php
                            $runningBalance += ((float)$log->quantity_in - (float)$log->quantity_out);
                            $typeClasses = [
                                'sale' => 'bg-primary',
                                'purchase' => 'bg-info text-dark',
                                'sale_return' => 'bg-warning text-dark',
                                'purchase_return' => 'bg-danger',
                                'opening_stock' => 'bg-secondary',
                                'transfer' => 'bg-dark',
                            ];
                            $refClass = $typeClasses[$log->reference_type] ?? 'bg-secondary';
                        @endphp
                        <tr>
                            <td>{{ date('d M Y', strtotime($log->transaction_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $log->branch_name }}</span></td>
                            <td>
                                <strong class="text-dark">{{ $log->product_name }}</strong>
                                <div class="small text-muted"><code>{{ $log->sku }}</code></div>
                            </td>
                            <td>
                                <span class="badge {{ $refClass }}">{{ strtoupper(str_replace('_', ' ', $log->reference_type)) }}</span>
                            </td>
                            <td>{{ $log->notes ?: 'Stock Log Transaction' }}</td>
                            <td class="text-end text-success font-weight-bold">
                                {{ $log->quantity_in > 0 ? '+' . number_format($log->quantity_in, 3) : '-' }}
                            </td>
                            <td class="text-end text-danger font-weight-bold">
                                {{ $log->quantity_out > 0 ? '-' . number_format($log->quantity_out, 3) : '-' }}
                            </td>
                            <td class="text-end fw-bold text-primary fs-6">
                                {{ number_format($runningBalance, 3) }} {{ $log->unit_short_name }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No stock transaction logs found for the selected criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($stockLogs) > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="5" class="text-end text-uppercase">Period Movement & Closing Stock:</td>
                            <td class="text-end text-success">+{{ number_format($summary['total_in'], 3) }}</td>
                            <td class="text-end text-danger">-{{ number_format($summary['total_out'], 3) }}</td>
                            <td class="text-end text-primary fs-6">{{ number_format($summary['closing_stock'], 3) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- Signature Block for Printed Statement -->
        <div class="row pt-5 mt-5 border-top text-center print-footer">
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Prepared By</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Checked / Verified By</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Authorized Signature</div>
            </div>
        </div>
    </div>
</div>
@endsection
