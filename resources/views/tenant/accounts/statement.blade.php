@extends('layouts.app')

@section('title', 'Account Statement — ' . $account->account_name . ' — Hissab')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .sidebar-backdrop, .btn-print-hide, .d-print-none, header, footer {
            display: none !important;
        }
        body, #wrapper, .main-content {
            background: #fff !important;
            padding: 0 !important;
            margin: 0 !important;
        }
        .container, .container-fluid, .card {
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .print-header {
            display: block !important;
        }
        .table {
            border-color: #000 !important;
        }
        .table th, .table td {
            font-size: 11px !important;
            padding: 5px 8px !important;
            border-color: #ddd !important;
        }
    }
    .print-header {
        display: none;
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<div class="mb-4 d-flex justify-content-between align-items-center d-print-none">
    <div>
        <a href="{{ route('tenant.accounts.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Accounts List
        </a>
        <h3 class="fw-bold m-0">{{ $account->account_name }} Statement</h3>
        <p class="text-muted small m-0">Type: <span class="badge bg-secondary text-uppercase">{{ $account->account_type }}</span> | Current Balance: <strong class="text-success">PKR {{ number_format($account->current_balance, 2) }}</strong></p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary btn-sm fw-bold">
        <i class="fa-solid fa-print me-1"></i> Print Statement
    </button>
</div>

<!-- Executive Print Header -->
<div class="print-header mb-4 border-bottom pb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 65px; width: auto; object-fit: contain;">
            <div>
                <h3 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'ABC Traders' }}</h3>
                <div class="text-muted small">{{ $tenant->address ?? 'Main Branch Address' }}</div>
                <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-primary m-0">ACCOUNT STATEMENT</h4>
            <div class="fs-5 fw-bold text-dark">{{ $account->account_name }}</div>
            <div class="small text-muted fw-bold">Type: {{ strtoupper($account->account_type) }}</div>
        </div>
    </div>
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
