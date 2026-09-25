@extends('layouts.app')

@section('title', 'Sales Returns — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Sales Returns</h3>
        <p class="text-muted m-0">Process customer product returns, restock inventory, and adjust party ledgers</p>
    </div>
    <a href="{{ route('tenant.sale-returns.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-plus me-1"></i> New Sales Return
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Return #</th>
                        <th>Customer</th>
                        <th>Return Date</th>
                        <th>Net Return Amount</th>
                        <th>Refunded Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($returns as $r)
                        <tr>
                            <td><code>{{ $r->return_no }}</code></td>
                            <td><strong>{{ $r->customer_name }}</strong></td>
                            <td>{{ $r->return_date }}</td>
                            <td class="fw-bold text-danger">PKR {{ number_format($r->net_amount, 2) }}</td>
                            <td class="fw-bold text-success">PKR {{ number_format($r->refunded_amount, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $r->status == 'posted' ? 'success' : 'secondary' }}">
                                    {{ strtoupper($r->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.sale-returns.show', $r->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-eye me-1"></i> Details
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
