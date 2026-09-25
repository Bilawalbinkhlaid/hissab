@extends('layouts.app')

@section('title', 'Cash Book & Day Book — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Cash Book & Day Book Report</h3>
        <p class="text-muted small m-0">Daily cash and bank inflows, disbursements, and closing balances</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary">
        <i class="fa-solid fa-print me-1"></i> Print Day Book
    </button>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.cash-book') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold">Select Account</label>
                <select name="account_id" class="form-select form-select-sm select2">
                    <option value="">All Cash & Bank Accounts</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $accountId == $acc->id ? 'selected' : '' }}>
                            {{ $acc->account_name }} ({{ ucfirst($acc->account_type) }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Voucher #</th>
                        <th>Account</th>
                        <th>Ref Type</th>
                        <th>Particulars / Description</th>
                        <th class="text-end">Debit (Receipts In)</th>
                        <th class="text-end">Credit (Payments Out)</th>
                        <th class="text-end">Running Cash Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-secondary fw-bold">
                        <td colspan="5">Opening Cash Balance prior to {{ date('d M Y', strtotime($fromDate)) }}</td>
                        <td class="text-end">-</td>
                        <td class="text-end">-</td>
                        <td class="text-end text-success">PKR {{ number_format($openingBalance, 2) }}</td>
                    </tr>
                    @php $running = $openingBalance; @endphp
                    @foreach($transactions as $t)
                        @php $running += ($t->debit - $t->credit); @endphp
                        <tr>
                            <td>{{ date('d M Y', strtotime($t->transaction_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $t->voucher_no }}</span></td>
                            <td><span class="badge bg-info text-dark">{{ $t->account_name ?: 'General' }}</span></td>
                            <td><span class="badge bg-secondary text-uppercase">{{ str_replace('_', ' ', $t->reference_type) }}</span></td>
                            <td>{{ $t->description ?: 'N/A' }}</td>
                            <td class="text-end text-success font-weight-bold">
                                {{ $t->debit > 0 ? 'PKR ' . number_format($t->debit, 2) : '-' }}
                            </td>
                            <td class="text-end text-danger font-weight-bold">
                                {{ $t->credit > 0 ? 'PKR ' . number_format($t->credit, 2) : '-' }}
                            </td>
                            <td class="text-end fw-bold text-success">
                                PKR {{ number_format($running, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
