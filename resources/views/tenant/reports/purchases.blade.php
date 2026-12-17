@extends('layouts.app')

@section('title', 'Purchase Report — Hissab')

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
    $selectedVendor = $vendorId ? DB::table('vendors')->where('id', $vendorId)->first() : null;
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 btn-print-hide gap-3">
    <div>
        <h3 class="fw-bold m-0">Purchase Report Summary</h3>
        <p class="text-muted small m-0">Summary of inventory purchases, vendor bills, payments made, and supplier payables</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary fw-bold">
            <i class="fa-solid fa-print me-1"></i> Print Report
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
            <h4 class="fw-bold text-primary m-0">PURCHASE REPORT SUMMARY</h4>
            @if($selectedVendor)
                <div class="fw-bold text-dark fs-6">Vendor: {{ $selectedVendor->name }}</div>
            @endif
            <div class="small text-muted fw-bold">Period: {{ $fromDate ? date('d M Y', strtotime($fromDate)) : 'Beginning' }} to {{ $toDate ? date('d M Y', strtotime($toDate)) : date('d M Y') }}</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.purchases') }}" class="row g-2 align-items-end">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold">Select Vendor</label>
                <select name="vendor_id" class="form-select form-select-sm select2">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ $vendorId == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold">Payment Status</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="paid" {{ $paymentStatus == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ $paymentStatus == 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ $paymentStatus == 'unpaid' ? 'selected' : '' }}>Unpaid / Credit</option>
                </select>
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="{{ route('tenant.reports.purchases') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- 4-Column KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Orders</span>
            <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.1rem;">{{ $summary['total_orders'] }} Orders</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Purchases during period</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger bg-white">
            <span class="text-muted small text-uppercase fw-bold">Net Purchases Value</span>
            <h4 class="fw-bold text-danger m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format($summary['net_purchases'], 2) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Total vendor bill amount</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white">
            <span class="text-muted small text-uppercase fw-bold">Amount Paid</span>
            <h4 class="fw-bold text-success m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format($summary['total_paid'], 2) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Disbursed cash/bank</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white">
            <span class="text-muted small text-uppercase fw-bold">Payable Balance Due</span>
            <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format($summary['total_due'], 2) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Outstanding vendor payables</span>
        </div>
    </div>
</div>

<!-- Report Detail Information Box -->
<div class="card shadow-sm border-0 mb-4 bg-light">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold m-0 text-dark">
                {{ $selectedVendor ? $selectedVendor->name : 'All Vendors Purchase Report' }}
            </h5>
            <div class="small text-muted">
                Filter Status: <strong>{{ $paymentStatus ? ucfirst($paymentStatus) : 'All Statuses' }}</strong>
                @if($selectedVendor) | Phone: <strong>{{ $selectedVendor->phone }}</strong> @endif
            </div>
        </div>
        <div class="text-end">
            <div class="small text-muted fw-bold">Report Date Range:</div>
            <div class="fw-bold text-dark small">{{ $fromDate ? date('d M Y', strtotime($fromDate)) : 'Beginning' }} — {{ $toDate ? date('d M Y', strtotime($toDate)) : date('d M Y') }}</div>
        </div>
    </div>
</div>

<!-- Purchase Data Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">Date</th>
                        <th style="width: 12%;">Order #</th>
                        <th style="width: 14%;">Vendor Bill #</th>
                        <th>Vendor</th>
                        <th style="width: 12%;">Branch</th>
                        <th class="text-end" style="width: 13%;">Net Amount</th>
                        <th class="text-end" style="width: 12%;">Paid Amount</th>
                        <th class="text-end" style="width: 12%;">Due Amount</th>
                        <th style="width: 9%;" class="text-center">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $p)
                        <tr>
                            <td>{{ date('d M Y', strtotime($p->purchase_date)) }}</td>
                            <td><a href="{{ route('tenant.purchases.show', $p->id) }}" class="fw-bold text-primary text-decoration-none">{{ $p->purchase_no }}</a></td>
                            <td><span class="badge bg-light text-dark border">{{ $p->vendor_invoice_no ?: 'N/A' }}</span></td>
                            <td class="fw-bold text-dark">{{ $p->vendor_name }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $p->branch_name }}</span></td>
                            <td class="text-end fw-bold text-danger">PKR {{ number_format($p->net_amount, 2) }}</td>
                            <td class="text-end text-success font-weight-bold">PKR {{ number_format($p->paid_amount, 2) }}</td>
                            <td class="text-end text-danger font-weight-bold">PKR {{ number_format($p->due_amount, 2) }}</td>
                            <td class="text-center">
                                <span class="badge {{ $p->payment_status == 'paid' ? 'bg-success' : ($p->payment_status == 'partial' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                    {{ ucfirst($p->payment_status) }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-4">No purchase records found for the selected filter criteria.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($purchases) > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="5" class="text-end text-uppercase">Summary Totals:</td>
                            <td class="text-end text-danger">PKR {{ number_format($summary['net_purchases'], 2) }}</td>
                            <td class="text-end text-success">PKR {{ number_format($summary['total_paid'], 2) }}</td>
                            <td class="text-end text-danger">PKR {{ number_format($summary['total_due'], 2) }}</td>
                            <td></td>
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
