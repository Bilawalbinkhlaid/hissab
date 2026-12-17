@extends('layouts.app')

@section('title', 'Bank Book Statement (Cash At Bank) — Hissab')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .sidebar-backdrop, .btn-print-hide, .card-filter, header, footer, .dataTables_filter, .dataTables_length, .dataTables_info, .dataTables_paginate {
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
        .print-header, .print-footer {
            display: block !important;
        }
        .table {
            border-color: #000 !important;
            width: 100% !important;
        }
        .table th, .table td {
            font-size: 11px !important;
            padding: 5px 8px !important;
            border-color: #ddd !important;
        }
    }
    .print-header, .print-footer {
        display: none;
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<!-- Nav Tabs Switcher -->
<ul class="nav nav-pills mb-4 btn-print-hide">
    <li class="nav-item">
        <a class="nav-link fw-bold text-dark bg-white border shadow-sm" href="{{ route('tenant.reports.cash-book') }}">
            <i class="fa-solid fa-money-bill-wave me-1 text-success"></i> Cash Book (Cash In Hand)
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link active fw-bold ms-2" href="{{ route('tenant.reports.bank-book') }}">
            <i class="fa-solid fa-building-columns me-1"></i> Bank Book (Cash At Bank)
        </a>
    </li>
</ul>

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 btn-print-hide gap-3">
    <div>
        <h3 class="fw-bold m-0"><i class="fa-solid fa-building-columns text-primary me-2"></i>Bank Book Statement (Cash At Bank)</h3>
        <p class="text-muted small m-0">Commercial bank deposits, withdrawals, electronic transfers, cheque clearance, and live account balances</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary fw-bold">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Executive Print Header -->
<div class="print-header mb-4 border-bottom pb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 65px; width: auto; object-fit: contain;">
            <div>
                <h3 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'Hissab Business' }}</h3>
                <div class="text-muted small">{{ $tenant->address ?? 'Main Business Location' }}</div>
                <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-primary m-0">BANK BOOK STATEMENT</h4>
            @if($selectedAccount)
                <div class="fw-bold text-dark fs-6">{{ $selectedAccount->account_name }} ({{ $selectedAccount->bank_name ?: 'Bank' }})</div>
                <div class="small text-muted">A/C: {{ $selectedAccount->account_number ?: 'N/A' }}</div>
            @else
                <div class="fw-bold text-dark fs-6">All Bank Accounts</div>
            @endif
            <div class="small text-muted fw-bold">Period: {{ $fromDate ? date('d M Y', strtotime($fromDate)) : 'Beginning' }} to {{ $toDate ? date('d M Y', strtotime($toDate)) : date('d M Y') }}</div>
        </div>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.bank-book') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold">Select Bank Account</label>
                <select name="account_id" class="form-select form-select-sm select2">
                    <option value="">All Bank Accounts</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $accountId == $acc->id ? 'selected' : '' }}>
                            {{ $acc->account_name }} ({{ $acc->bank_name ?: 'Bank' }}) — A/C: {{ $acc->account_number ?: '-' }} [Balance: PKR {{ number_format($acc->current_balance, 2) }}]
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-12 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                    <i class="fa-solid fa-filter me-1"></i> Filter
                </button>
                <a href="{{ route('tenant.reports.bank-book') }}" class="btn btn-secondary btn-sm">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- 4-Column KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white">
            <span class="text-muted small text-uppercase fw-bold">Opening Bank Balance</span>
            <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Dr' : 'Cr' }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Prior to {{ date('d M Y', strtotime($fromDate)) }}</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Bank Deposits (Dr)</span>
            <h4 class="fw-bold text-success m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format($totalDebit, 2) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Deposits & Receipts in</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger bg-white">
            <span class="text-muted small text-uppercase fw-bold">Total Bank Withdrawals (Cr)</span>
            <h4 class="fw-bold text-danger m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format($totalCredit, 2) }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">Disbursements & Expenses out</span>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white">
            <span class="text-muted small text-uppercase fw-bold">Closing Bank Balance</span>
            <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.1rem;">PKR {{ number_format(abs($closingBalance), 2) }} {{ $closingBalance >= 0 ? 'Dr' : 'Cr' }}</h4>
            <span class="text-muted extra-small" style="font-size:0.7rem;">As of {{ date('d M Y', strtotime($toDate)) }}</span>
        </div>
    </div>
</div>

<!-- Account Detail Banner -->
<div class="card shadow-sm border-0 mb-4 bg-light">
    <div class="card-body p-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="fw-bold m-0 text-dark">
                {{ $selectedAccount ? $selectedAccount->account_name : 'All Bank Accounts' }}
            </h5>
            <div class="small text-muted">
                @if($selectedAccount)
                    Bank: <strong>{{ $selectedAccount->bank_name ?: 'N/A' }}</strong> | A/C No: <code>{{ $selectedAccount->account_number ?: 'N/A' }}</code> | Opening Balance: <strong class="text-primary">PKR {{ number_format($selectedAccount->opening_balance, 2) }}</strong>
                @else
                    Showing all commercial bank accounts and electronic clearance transactions.
                @endif
            </div>
        </div>
        <div class="text-end">
            <div class="small text-muted fw-bold">Statement Date Range:</div>
            <div class="fw-bold text-dark small">{{ date('d M Y', strtotime($fromDate)) }} — {{ date('d M Y', strtotime($toDate)) }}</div>
        </div>
    </div>
</div>

<!-- Bank Book Table -->
<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th style="width: 10%;">Date</th>
                        <th style="width: 12%;">Voucher #</th>
                        <th style="width: 15%;">Bank Account</th>
                        <th style="width: 12%;">Ref Type</th>
                        <th>Particulars / Description</th>
                        <th class="text-end" style="width: 13%;">Deposits (Debit)</th>
                        <th class="text-end" style="width: 13%;">Withdrawals (Credit)</th>
                        <th class="text-end" style="width: 14%;">Running Bank Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="table-secondary fw-bold">
                        <td>{{ date('d M Y', strtotime($fromDate)) }}</td>
                        <td>-</td>
                        <td>{{ $selectedAccount ? $selectedAccount->account_name : 'All Banks' }}</td>
                        <td><span class="badge bg-secondary">OPENING</span></td>
                        <td>Opening Bank Balance prior to {{ date('d M Y', strtotime($fromDate)) }}</td>
                        <td class="text-end">-</td>
                        <td class="text-end">-</td>
                        <td class="text-end text-dark">PKR {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Dr' : 'Cr' }}</td>
                    </tr>
                    @php $running = $openingBalance; @endphp
                    @forelse($transactions as $t)
                        @php $running += ($t->debit - $t->credit); @endphp
                        <tr>
                            <td>{{ date('d M Y', strtotime($t->transaction_date)) }}</td>
                            <td><span class="badge bg-light text-dark border">{{ $t->voucher_no }}</span></td>
                            <td>
                                <span class="badge bg-primary text-white">{{ $t->account_name ?: 'Bank' }}</span>
                                @if(!empty($t->bank_name))
                                    <div class="extra-small text-muted" style="font-size:0.75rem;">{{ $t->bank_name }}</div>
                                @endif
                            </td>
                            <td><span class="badge bg-secondary text-uppercase">{{ str_replace('_', ' ', $t->reference_type) }}</span></td>
                            <td>{{ $t->description ?: 'N/A' }}</td>
                            <td class="text-end text-success font-weight-bold">
                                {{ $t->debit > 0 ? 'PKR ' . number_format($t->debit, 2) : '-' }}
                            </td>
                            <td class="text-end text-danger font-weight-bold">
                                {{ $t->credit > 0 ? 'PKR ' . number_format($t->credit, 2) : '-' }}
                            </td>
                            <td class="text-end fw-bold text-primary">
                                PKR {{ number_format(abs($running), 2) }} {{ $running >= 0 ? 'Dr' : 'Cr' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No bank transactions found for the selected date range.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($transactions) > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="5" class="text-end text-uppercase">Period Total Movement & Closing Balance:</td>
                            <td class="text-end text-success">PKR {{ number_format($totalDebit, 2) }}</td>
                            <td class="text-end text-danger">PKR {{ number_format($totalCredit, 2) }}</td>
                            <td class="text-end fs-6 text-primary">PKR {{ number_format(abs($closingBalance), 2) }} {{ $closingBalance >= 0 ? 'Dr' : 'Cr' }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- Signature Block for Printed Statement -->
        <div class="row pt-5 mt-5 border-top text-center print-footer">
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Prepared By</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Checked / Verified By</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Authorized Signature</div>
            </div>
        </div>
    </div>
</div>
@endsection
