@extends('layouts.app')

@section('title', 'Cash Receipts Report (CRV) — Hissab')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .sidebar-backdrop, .btn-print-hide, .card-filter, header, footer {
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
        .print-header {
            display: block !important;
        }
        .table {
            border-color: #000 !important;
        }
        .table th, .table td {
            font-size: 11px !important;
            padding: 5px 8px !important;
            border-color: #ddd !important;
        }
    }
    .print-header {
        display: none;
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 btn-print-hide gap-3">
    <div>
        <h3 class="fw-bold m-0 d-flex align-items-center">
            <i class="fa-solid fa-circle-arrow-down text-success me-2"></i> Cash Receipts Report (CRV)
        </h3>
        <p class="text-muted small m-0">Official journal of physical cash receipts, customer dues collections, and counter inflows</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('tenant.reports.cash-book', ['from_date' => $fromDate, 'to_date' => $toDate]) }}" class="btn btn-outline-primary btn-sm fw-bold">
            <i class="fa-solid fa-book-open me-1"></i> Cash Book Statement
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success btn-sm fw-bold">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold px-3">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Filters Card -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.cash-receipts') }}" class="row g-3 align-items-end">
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold text-muted">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}" required>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold text-muted">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}" required>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold text-muted">Cash Account / Till</label>
                <select name="account_id" class="form-select form-select-sm select2">
                    <option value="">All Cash Tills & Safes</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $accountId == $acc->id ? 'selected' : '' }}>
                            {{ $acc->account_name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold text-muted">Party Classification</label>
                <select name="party_type" class="form-select form-select-sm select2">
                    <option value="">All Party Types</option>
                    <option value="customer" {{ $partyType === 'customer' ? 'selected' : '' }}>Customer Collections</option>
                    <option value="vendor" {{ $partyType === 'vendor' ? 'selected' : '' }}>Vendor Refunds</option>
                    <option value="other" {{ $partyType === 'other' ? 'selected' : '' }}>Other Receipts</option>
                </select>
            </div>

            <div class="col-md-4 col-sm-6">
                <label class="form-label small fw-bold text-primary">
                    <i class="fa-solid fa-user me-1"></i> Filter by Customer
                </label>
                <select name="customer_id" class="form-select form-select-sm select2">
                    <option value="">All Customers</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ ($customerId ?? '') == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} {{ $c->phone ? '('.$c->phone.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-sm-6">
                <label class="form-label small fw-bold text-warning">
                    <i class="fa-solid fa-truck me-1"></i> Filter by Vendor
                </label>
                <select name="vendor_id" class="form-select form-select-sm select2">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ ($vendorId ?? '') == $v->id ? 'selected' : '' }}>
                            {{ $v->name }} {{ $v->phone ? '('.$v->phone.')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 col-sm-12">
                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary btn-sm flex-grow-1 fw-bold" title="Filter Receipts">
                        <i class="fa-solid fa-filter me-1"></i> Apply Filters
                    </button>
                    <a href="{{ route('tenant.reports.cash-receipts') }}" class="btn btn-outline-secondary btn-sm fw-bold px-3" title="Clear Filters">
                        <i class="fa-solid fa-rotate-left me-1"></i> Reset
                    </a>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Print Corporate Header -->
<div class="print-header mb-4 border-bottom pb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 60px; width: auto; object-fit: contain;">
            <div>
                <h3 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'Hissab Enterprise' }}</h3>
                <div class="text-muted small">{{ $tenant->address ?? 'Main Branch Address' }}</div>
                <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-success m-0">CASH RECEIPTS REPORT (CRV)</h4>
            <div class="small text-muted fw-bold">Period: {{ date('d M Y', strtotime($fromDate)) }} to {{ date('d M Y', strtotime($toDate)) }}</div>
            <div class="extra-small text-muted" style="font-size: 0.72rem;">Generated: {{ date('d M Y, h:i A') }}</div>
        </div>
    </div>
</div>

<!-- 4-Column KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Total Cash Received</span>
            <h4 class="fw-bold text-success m-0 mt-1" style="font-size: 1.25rem;">
                PKR {{ number_format($summary['total_amount'], 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Total physical inflows</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Customer Collections</span>
            <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.25rem;">
                PKR {{ number_format($summary['customer_amount'], 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Client dues settlements</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Total Receipts (CRV)</span>
            <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.25rem;">
                {{ $summary['voucher_count'] }} Vouchers
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Between selected dates</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-secondary bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Other Cash Inflows</span>
            <h4 class="fw-bold text-secondary m-0 mt-1" style="font-size: 1.25rem;">
                PKR {{ number_format($summary['other_amount'], 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Non-customer receipts</span>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0 text-dark">
            <i class="fa-solid fa-list text-success me-2"></i> Cash Receipts Register
        </h6>
        <span class="badge bg-light text-secondary border px-3 py-1">
            Period: {{ date('d M Y', strtotime($fromDate)) }} &mdash; {{ date('d M Y', strtotime($toDate)) }}
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">Date</th>
                        <th style="width: 13%;">CRV Receipt #</th>
                        <th style="width: 18%;">Cash Account / Till</th>
                        <th style="width: 22%;">Received From (Party)</th>
                        <th style="width: 10%;">Party Type</th>
                        <th>Narration / Notes</th>
                        <th style="width: 14%;" class="text-end">Amount (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receipts as $r)
                        <tr>
                            <td class="text-nowrap">{{ date('d M Y', strtotime($r->receipt_date)) }}</td>
                            <td>
                                <span class="badge bg-success-subtle text-success fw-bold">
                                    {{ $r->receipt_no }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark small"><i class="fa-solid fa-wallet text-muted me-1"></i> {{ $r->account_name }}</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark">{{ $r->party_name }}</div>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border text-uppercase" style="font-size: 0.72rem;">
                                    {{ $r->resolved_party_type ?: 'customer' }}
                                </span>
                            </td>
                            <td class="small text-muted">{{ $r->notes ?: '-' }}</td>
                            <td class="text-end fw-bold text-success" style="font-size: 0.95rem;">
                                PKR {{ number_format($r->amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-3 mb-2 d-block"></i>
                                No cash receipt vouchers found matching the selected criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($receipts->count() > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="6" class="text-end text-uppercase">Total Period Cash Received:</td>
                            <td class="text-end text-success fs-6">PKR {{ number_format($summary['total_amount'], 2) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- Signature Block for Printed Statement -->
        <div class="row pt-5 mt-5 border-top text-center print-header">
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Prepared By</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Verified By (Cashier)</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Authorized Signatory</div>
            </div>
        </div>
    </div>
</div>
@endsection
