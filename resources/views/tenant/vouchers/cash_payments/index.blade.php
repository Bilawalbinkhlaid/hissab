@extends('layouts.app')

@section('title', 'Cash Payments — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Cash Payments (CPV)</h3>
        <p class="text-muted small m-0">Record cash paid to vendors or parties</p>
    </div>
    <a href="{{ route('tenant.cash-payments.create') }}" class="btn btn-danger">
        <i class="fa-solid fa-plus-circle me-1"></i> New Cash Payment
    </a>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>Date</th>
                        <th>Payment #</th>
                        <th>Cash Account</th>
                        <th>Paid To (Party)</th>
                        <th>Notes</th>
                        <th class="text-end">Amount (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payments as $p)
                        <tr>
                            <td>{{ date('d M Y', strtotime($p->payment_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $p->payment_no }}</span></td>
                            <td><span class="badge bg-danger">{{ $p->account_name }}</span></td>
                            <td class="fw-bold text-dark">
                                <span class="badge bg-light text-secondary border text-uppercase me-1">{{ $p->party_type }}</span>
                                {{ $p->party_name }}
                            </td>
                            <td>{{ $p->notes ?: 'N/A' }}</td>
                            <td class="text-end fw-bold text-danger">PKR {{ number_format($p->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
