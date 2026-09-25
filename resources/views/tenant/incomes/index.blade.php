@extends('layouts.app')

@section('title', 'Direct Incomes — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Direct Income Vouchers</h3>
        <p class="text-muted small m-0">Record non-inventory revenue, service fees, commissions, and other receipts</p>
    </div>
    <a href="{{ route('tenant.incomes.create') }}" class="btn btn-success">
        <i class="fa-solid fa-plus-circle me-1"></i> Record Direct Income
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
                        <th>Income Category / Head</th>
                        <th>Deposited To Account</th>
                        <th>Description</th>
                        <th class="text-end">Amount (PKR)</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($incomes as $i)
                        <tr>
                            <td>{{ date('d M Y', strtotime($i->income_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $i->voucher_no }}</span></td>
                            <td class="fw-bold text-dark">{{ $i->income_head_name }}</td>
                            <td><span class="badge bg-success">{{ $i->account_name }}</span></td>
                            <td>{{ $i->description ?: 'N/A' }}</td>
                            <td class="text-end fw-bold text-success">PKR {{ number_format($i->amount, 2) }}</td>
                            <td>
                                <span class="badge bg-success">{{ ucfirst($i->status) }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
