@extends('layouts.app')

@section('title', 'Purchase Report — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Purchase Report</h3>
        <p class="text-muted small m-0">Summary of inventory purchases, vendor bills, and supplier payables</p>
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
        <form method="GET" action="{{ route('tenant.reports.purchases') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Vendor</label>
                <select name="vendor_id" class="form-select form-select-sm select2">
                    <option value="">All Vendors</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ $vendorId == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">Payment Status</label>
                <select name="payment_status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <option value="paid" {{ $paymentStatus == 'paid' ? 'selected' : '' }}>Paid</option>
                    <option value="partial" {{ $paymentStatus == 'partial' ? 'selected' : '' }}>Partial</option>
                    <option value="unpaid" {{ $paymentStatus == 'unpaid' ? 'selected' : '' }}>Unpaid / Credit</option>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="{{ route('tenant.reports.purchases') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 bg-dark text-white border-0">
            <div class="small text-uppercase">Total Orders</div>
            <h3 class="fw-bold m-0">{{ $summary['total_orders'] }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-primary text-white border-0">
            <div class="small text-uppercase">Net Purchases Value</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['net_purchases'], 2) }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-success text-white border-0">
            <div class="small text-uppercase">Amount Paid</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['total_paid'], 2) }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-warning text-dark border-0">
            <div class="small text-uppercase">Payable Balance Due</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['total_due'], 2) }}</h3>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Order #</th>
                        <th>Vendor Bill #</th>
                        <th>Vendor</th>
                        <th>Branch</th>
                        <th class="text-end">Net Amount</th>
                        <th class="text-end">Paid Amount</th>
                        <th class="text-end">Due Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchases as $p)
                        <tr>
                            <td>{{ date('d M Y', strtotime($p->purchase_date)) }}</td>
                            <td><a href="{{ route('tenant.purchases.show', $p->id) }}" class="fw-bold text-decoration-none">{{ $p->purchase_no }}</a></td>
                            <td><span class="badge bg-light text-dark border">{{ $p->vendor_invoice_no ?: 'N/A' }}</span></td>
                            <td class="fw-semibold">{{ $p->vendor_name }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $p->branch_name }}</span></td>
                            <td class="text-end fw-bold text-primary">PKR {{ number_format($p->net_amount, 2) }}</td>
                            <td class="text-end text-success">PKR {{ number_format($p->paid_amount, 2) }}</td>
                            <td class="text-end text-danger font-weight-bold">PKR {{ number_format($p->due_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $p->payment_status == 'paid' ? 'bg-success' : ($p->payment_status == 'partial' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                    {{ ucfirst($p->payment_status) }}
                                </span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
