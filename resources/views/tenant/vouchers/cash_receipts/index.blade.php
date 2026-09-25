@extends('layouts.app')

@section('title', 'Cash Receipts — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Cash Receipts (CRV)</h3>
        <p class="text-muted small m-0">Record cash received from customers or other sources</p>
    </div>
    <a href="{{ route('tenant.cash-receipts.create') }}" class="btn btn-success">
        <i class="fa-solid fa-plus-circle me-1"></i> New Cash Receipt
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Receipt #</th>
                        <th>Cash Account</th>
                        <th>Received From (Party)</th>
                        <th>Notes</th>
                        <th class="text-end">Amount (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($receipts as $r)
                        <tr>
                            <td>{{ date('d M Y', strtotime($r->receipt_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $r->receipt_no }}</span></td>
                            <td><span class="badge bg-success">{{ $r->account_name }}</span></td>
                            <td class="fw-bold text-dark">
                                <span class="badge bg-light text-secondary border text-uppercase me-1">{{ $r->party_type }}</span>
                                {{ $r->party_name }}
                            </td>
                            <td>{{ $r->notes ?: 'N/A' }}</td>
                            <td class="text-end fw-bold text-success">PKR {{ number_format($r->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
