@extends('layouts.app')

@section('title', 'Sales Report — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Sales Report</h3>
        <p class="text-muted small m-0">Detailed analysis of sales invoices, revenue, payments, and receivables</p>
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
        <form method="GET" action="{{ route('tenant.reports.sales') }}" class="row g-2 align-items-end">
            <div class="col-md-2">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Customer</label>
                <select name="customer_id" class="form-select form-select-sm select2">
                    <option value="">All Customers</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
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
                <a href="{{ route('tenant.reports.sales') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- KPI Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card p-3 bg-primary text-white border-0">
            <div class="small text-uppercase">Total Invoices</div>
            <h3 class="fw-bold m-0">{{ $summary['total_invoices'] }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-success text-white border-0">
            <div class="small text-uppercase">Net Sales Revenue</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['net_sales'], 2) }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-info text-white border-0">
            <div class="small text-uppercase">Amount Received</div>
            <h3 class="fw-bold m-0">PKR {{ number_format($summary['total_paid'], 2) }}</h3>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card p-3 bg-danger text-white border-0">
            <div class="small text-uppercase">Balance Due</div>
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
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Branch</th>
                        <th class="text-end">Subtotal</th>
                        <th class="text-end">Discount</th>
                        <th class="text-end">Net Amount</th>
                        <th class="text-end">Paid Amount</th>
                        <th class="text-end">Due Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sales as $s)
                        <tr>
                            <td>{{ date('d M Y', strtotime($s->sale_date)) }}</td>
                            <td><a href="{{ route('tenant.sales.show', $s->id) }}" class="fw-bold text-decoration-none">{{ $s->invoice_no }}</a></td>
                            <td class="fw-semibold">{{ $s->customer_name }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $s->branch_name }}</span></td>
                            <td class="text-end">PKR {{ number_format($s->subtotal, 2) }}</td>
                            <td class="text-end text-danger">PKR {{ number_format($s->discount_amount, 2) }}</td>
                            <td class="text-end fw-bold text-primary">PKR {{ number_format($s->net_amount, 2) }}</td>
                            <td class="text-end text-success">PKR {{ number_format($s->paid_amount, 2) }}</td>
                            <td class="text-end text-danger font-weight-bold">PKR {{ number_format($s->due_amount, 2) }}</td>
                            <td>
                                <span class="badge {{ $s->payment_status == 'paid' ? 'bg-success' : ($s->payment_status == 'partial' ? 'bg-warning text-dark' : 'bg-danger') }}">
                                    {{ ucfirst($s->payment_status) }}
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
