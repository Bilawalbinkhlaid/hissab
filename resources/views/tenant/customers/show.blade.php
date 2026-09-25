@extends('layouts.app')

@section('title', $customer->name . ' — Customer Ledger')

@section('content')
<div class="mb-4">
    <a href="{{ route('tenant.customers.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Customers Directory
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold m-0">{{ $customer->name }}</h3>
            <p class="text-muted m-0">Code: <code>{{ $customer->customer_code }}</code> | Phone: {{ $customer->phone }} | Type: {{ strtoupper($customer->customer_type) }}</p>
        </div>
        <div>
            <span class="badge bg-{{ $customer->status == 'active' ? 'success' : 'secondary' }} fs-6">
                {{ ucfirst($customer->status) }}
            </span>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary">
            <span class="text-muted small">Opening Balance</span>
            <h4 class="fw-bold m-0">PKR {{ number_format($customer->opening_balance, 2) }} ({{ strtoupper($customer->opening_balance_type) }})</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info">
            <span class="text-muted small">Credit Limit</span>
            <h4 class="fw-bold m-0">PKR {{ number_format($customer->credit_limit, 2) }}</h4>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success">
            <span class="text-muted small">Total Sales Orders</span>
            <h4 class="fw-bold m-0">{{ $salesHistory->count() }} Invoices</h4>
        </div>
    </div>
</div>

<!-- Customer Ledger Statement -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h5 class="fw-bold m-0 text-primary"><i class="fa-solid fa-book-open me-2"></i> Account Ledger Statement</h5>
        <button class="btn btn-sm btn-outline-secondary" onclick="window.print()">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle m-0">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Reference Type</th>
                        <th>Reference #</th>
                        <th>Description</th>
                        <th class="text-end">Debit (DR)</th>
                        <th class="text-end">Credit (CR)</th>
                        <th class="text-end">Balance</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ledgerEntries as $entry)
                        <tr>
                            <td>{{ $entry->entry_date }}</td>
                            <td><span class="badge bg-secondary">{{ strtoupper($entry->reference_type) }}</span></td>
                            <td><code>{{ $entry->reference_no ?? '-' }}</code></td>
                            <td>{{ $entry->description ?? '-' }}</td>
                            <td class="text-end text-danger fw-semibold">{{ $entry->debit > 0 ? 'PKR ' . number_format($entry->debit, 2) : '-' }}</td>
                            <td class="text-end text-success fw-semibold">{{ $entry->credit > 0 ? 'PKR ' . number_format($entry->credit, 2) : '-' }}</td>
                            <td class="text-end fw-bold">PKR {{ number_format($entry->running_balance, 2) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No ledger transactions posted yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
