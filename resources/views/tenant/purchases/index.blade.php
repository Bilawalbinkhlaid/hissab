@extends('layouts.app')

@section('title', 'Purchase Orders — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Purchase Orders</h3>
        <p class="text-muted m-0">Track inventory restocking, vendor invoices, and supplier payments</p>
    </div>
    <a href="{{ route('tenant.purchases.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> New Purchase Order
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Purchase #</th>
                        <th>Vendor Bill Ref</th>
                        <th>Vendor Name</th>
                        <th>Date</th>
                        <th>Net Amount</th>
                        <th>Paid Amount</th>
                        <th>Due Amount</th>
                        <th>Payment Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($purchases as $p)
                        <tr>
                            <td><code>{{ $p->purchase_no }}</code></td>
                            <td>{{ $p->vendor_invoice_no ?? '-' }}</td>
                            <td>
                                <strong>{{ $p->vendor_name }}</strong>
                                <div class="small text-muted">{{ $p->vendor_code }}</div>
                            </td>
                            <td>{{ $p->purchase_date }}</td>
                            <td class="fw-bold text-dark">PKR {{ number_format($p->net_amount, 2) }}</td>
                            <td class="text-success font-weight-bold">PKR {{ number_format($p->paid_amount, 2) }}</td>
                            <td class="text-danger font-weight-bold">PKR {{ number_format($p->due_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $p->payment_status == 'paid' ? 'success' : ($p->payment_status == 'partial' ? 'warning text-dark' : 'danger') }}">
                                    {{ strtoupper($p->payment_status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.purchases.show', $p->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-eye me-1"></i> View Order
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
