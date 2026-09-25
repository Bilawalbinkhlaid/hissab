@extends('layouts.app')

@section('title', 'Expenses — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Operating Expenses</h3>
        <p class="text-muted small m-0">Log and manage daily operational expenditures</p>
    </div>
    <a href="{{ route('tenant.expenses.create') }}" class="btn btn-primary">
        <i class="fa-solid fa-plus-circle me-1"></i> Record New Expense
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Voucher #</th>
                        <th>Expense Category / Head</th>
                        <th>Paid From Account</th>
                        <th>Description</th>
                        <th class="text-end">Amount (PKR)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($expenses as $e)
                        <tr>
                            <td>{{ date('d M Y', strtotime($e->expense_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $e->voucher_no }}</span></td>
                            <td class="fw-bold text-dark">{{ $e->expense_head_name }}</td>
                            <td><span class="badge bg-info text-dark">{{ $e->account_name }}</span></td>
                            <td>{{ $e->description ?: 'N/A' }}</td>
                            <td class="text-end fw-bold text-danger">PKR {{ number_format($e->amount, 2) }}</td>
                            <td>
                                <span class="badge bg-success">{{ ucfirst($e->status) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
