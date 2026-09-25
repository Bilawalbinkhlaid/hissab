@extends('layouts.app')

@section('title', 'Customers Directory — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Customers Directory</h3>
        <p class="text-muted m-0">Manage retail, wholesale, and corporate client profiles and balances</p>
    </div>
    <a href="{{ route('tenant.customers.create') }}" class="btn btn-primary font-weight-bold">
        <i class="fa-solid fa-user-plus me-1"></i> Register Customer
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-striped align-middle datatable w-100">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Customer Name</th>
                        <th>Phone</th>
                        <th>Type</th>
                        <th>City</th>
                        <th>Opening Balance</th>
                        <th>Credit Limit</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($customers as $c)
                        <tr>
                            <td><code>{{ $c->customer_code }}</code></td>
                            <td>
                                <strong>{{ $c->name }}</strong>
                                @if($c->contact_person)
                                    <div class="small text-muted">Attn: {{ $c->contact_person }}</div>
                                @endif
                            </td>
                            <td>{{ $c->phone }}</td>
                            <td><span class="badge bg-info text-dark">{{ strtoupper($c->customer_type) }}</span></td>
                            <td>{{ $c->city ?? '-' }}</td>
                            <td>PKR {{ number_format($c->opening_balance, 2) }} ({{ strtoupper($c->opening_balance_type) }})</td>
                            <td>PKR {{ number_format($c->credit_limit, 2) }}</td>
                            <td>
                                <span class="badge bg-{{ $c->status == 'active' ? 'success' : 'secondary' }}">
                                    {{ ucfirst($c->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.customers.show', $c->id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-book me-1"></i> Ledger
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
