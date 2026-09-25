@extends('layouts.app')

@section('title', 'Sales Invoices — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Sales Invoices</h3>
        <p class="text-muted m-0">View, audit, and print customer sales transactions</p>
    </div>
    <a href="{{ route('tenant.sales.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> New Sales Invoice / POS
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Sale Date</th>
                        <th>Net Amount</th>
                        <th>Paid Amount</th>
                        <th>Due Amount</th>
                        <th>Payment Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($sales as $s)
                        <tr>
                            <td><code>{{ $s->invoice_no }}</code></td>
                            <td>
                                <strong>{{ $s->customer_name }}</strong>
                                <div class="small text-muted">{{ $s->customer_code }}</div>
                            </td>
                            <td>{{ $s->sale_date }}</td>
                            <td class="fw-bold text-dark">PKR {{ number_format($s->net_amount, 2) }}</td>
                            <td class="text-success font-weight-bold">PKR {{ number_format($s->paid_amount, 2) }}</td>
                            <td class="text-danger font-weight-bold">PKR {{ number_format($s->due_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $s->payment_status == 'paid' ? 'success' : ($s->payment_status == 'partial' ? 'warning text-dark' : 'danger') }}">
                                    {{ strtoupper($s->payment_status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.sales.show', $s->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-print me-1"></i> View / Print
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
