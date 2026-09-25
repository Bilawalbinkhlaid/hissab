@extends('layouts.app')

@section('title', 'Account Statement — ' . $account->account_name . ' — Hissab')

@section('content')
<div class="mb-4 d-flex justify-content-between align-items-center">
    <div>
        <a href="{{ route('tenant.accounts.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Accounts List
        </a>
        <h3 class="fw-bold m-0">{{ $account->account_name }} Statement</h3>
        <p class="text-muted small m-0">Type: <span class="badge bg-secondary text-uppercase">{{ $account->account_type }}</span> | Current Balance: <strong class="text-success">PKR {{ number_format($account->current_balance, 2) }}</strong></p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary btn-sm">
        <i class="fa-solid fa-print me-1"></i> Print Statement
    </button>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Voucher #</th>
                        <th>Ref Type</th>
                        <th>Description</th>
                        <th class="text-end">Debit (Received)</th>
                        <th class="text-end">Credit (Paid)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($transactions as $t)
                        <tr>
                            <td>{{ date('d M Y', strtotime($t->transaction_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $t->voucher_no }}</span></td>
                            <td><span class="badge bg-secondary text-uppercase">{{ str_replace('_', ' ', $t->reference_type) }}</span></td>
                            <td>{{ $t->description ?: 'N/A' }}</td>
                            <td class="text-end text-success font-weight-bold">
                                {{ $t->debit > 0 ? 'PKR ' . number_format($t->debit, 2) : '-' }}
                            </td>
                            <td class="text-end text-danger font-weight-bold">
                                {{ $t->credit > 0 ? 'PKR ' . number_format($t->credit, 2) : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
