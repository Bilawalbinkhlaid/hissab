@extends('layouts.app')

@section('title', 'All Head-wise Expense Summary — Hissab')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .sidebar-backdrop, .btn-print-hide, .card-filter, header, footer {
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
    $topHead = $summaryList->first();
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 btn-print-hide gap-3">
    <div>
        <h3 class="fw-bold m-0 d-flex align-items-center">
            <i class="fa-solid fa-chart-pie text-danger me-2"></i> All Head-wise Expense Summary
        </h3>
        <p class="text-muted small m-0">Consolidated business expenses grouped by expense heads between selected dates</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('tenant.reports.expense-head', ['from_date' => $fromDate, 'to_date' => $toDate, 'account_id' => $accountId, 'branch_id' => $branchId]) }}" class="btn btn-outline-primary btn-sm fw-bold">
            <i class="fa-solid fa-list-check me-1"></i> Head-wise Detail Ledger
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success btn-sm fw-bold">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold px-3">
            <i class="fa-solid fa-print me-1"></i> Print Summary
        </button>
    </div>
</div>

<!-- Filters Card -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.expense-summary') }}" class="row g-2 align-items-end">
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}" required>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}" required>
            </div>
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold">Payment Account / Mode</label>
                <select name="account_id" class="form-select form-select-sm select2">
                    <option value="">All Accounts (Cash & Bank)</option>
                    @foreach($accounts as $acc)
                        <option value="{{ $acc->id }}" {{ $accountId == $acc->id ? 'selected' : '' }}>
                            {{ $acc->account_name }} ({{ strtoupper($acc->account_type) }}{{ $acc->bank_name ? ' - ' . $acc->bank_name : '' }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">Branch</label>
                <select name="branch_id" class="form-select form-select-sm select2">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>
                            {{ $b->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold" title="Filter Expenses">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
            <div class="col-12 mt-2">
                <div class="form-check form-check-inline">
                    <input class="form-check-input" type="checkbox" name="include_zero" id="includeZeroCheck" value="1" {{ $includeZero ? 'checked' : '' }} onchange="this.form.submit()">
                    <label class="form-check-label small text-muted" for="includeZeroCheck">
                        Show expense heads with zero spending in this period
                    </label>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Print Corporate Header -->
<div class="print-header mb-4 border-bottom pb-3">
    <div class="d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 60px; width: auto; object-fit: contain;">
            <div>
                <h3 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'Hissab Enterprise' }}</h3>
                <div class="text-muted small">{{ $tenant->address ?? 'Main Branch Address' }}</div>
                <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
            </div>
        </div>
        <div class="text-end">
            <h4 class="fw-bold text-danger m-0">HEAD-WISE EXPENSE SUMMARY</h4>
            <div class="small text-muted fw-bold">Period: {{ date('d M Y', strtotime($fromDate)) }} to {{ date('d M Y', strtotime($toDate)) }}</div>
            <div class="extra-small text-muted" style="font-size: 0.72rem;">Generated: {{ date('d M Y, h:i A') }}</div>
        </div>
    </div>
</div>

<!-- 4-Column KPI Summary Cards -->
<div class="row g-3 mb-4">
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Total Expenses</span>
            <h4 class="fw-bold text-danger m-0 mt-1" style="font-size: 1.25rem;">
                PKR {{ number_format($totalExpenses, 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">From {{ date('d M', strtotime($fromDate)) }} to {{ date('d M Y', strtotime($toDate)) }}</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Active Heads Utilized</span>
            <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.25rem;">
                {{ $summaryList->where('amount', '>', 0)->count() }} Categories
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Total recorded heads</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Total Vouchers</span>
            <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.25rem;">
                {{ $totalVouchers }} Transactions
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Expense payments posted</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-warning bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Top Spending Head</span>
            <h4 class="fw-bold text-dark m-0 mt-1 text-truncate" style="font-size: 1.1rem;" title="{{ $topHead ? $topHead->name : 'None' }}">
                {{ $topHead && $topHead->amount > 0 ? $topHead->name : 'None' }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">
                {{ $topHead && $topHead->amount > 0 ? 'PKR ' . number_format($topHead->amount, 2) . ' (' . $topHead->percentage . '%)' : 'No expenses in period' }}
            </span>
        </div>
    </div>
</div>

<!-- Main Table Card -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0 text-dark">
            <i class="fa-solid fa-table-list text-primary me-2"></i> Expense Heads Breakdown
        </h6>
        <span class="badge bg-light text-secondary border px-3 py-1">
            Period: {{ date('d M Y', strtotime($fromDate)) }} &mdash; {{ date('d M Y', strtotime($toDate)) }}
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 5%;" class="text-center">#</th>
                        <th style="width: 32%;">Expense Head</th>
                        <th style="width: 15%;" class="text-center">Vouchers Count</th>
                        <th style="width: 20%;" class="text-end">Total Amount (PKR)</th>
                        <th style="width: 18%;">% Share of Total</th>
                        <th style="width: 10%;" class="text-center btn-print-hide">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($summaryList as $index => $row)
                        <tr>
                            <td class="text-center fw-bold text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="fw-bold text-dark">{{ $row->name }}</div>
                                @if($row->description)
                                    <div class="text-muted small" style="font-size: 0.78rem;">{{ $row->description }}</div>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge {{ $row->voucher_count > 0 ? 'bg-info-subtle text-info' : 'bg-light text-muted' }} px-2 py-1">
                                    {{ $row->voucher_count }} {{ $row->voucher_count === 1 ? 'Voucher' : 'Vouchers' }}
                                </span>
                            </td>
                            <td class="text-end fw-bold {{ $row->amount > 0 ? 'text-danger' : 'text-muted' }}" style="font-size: 0.95rem;">
                                PKR {{ number_format($row->amount, 2) }}
                            </td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="progress flex-grow-1" style="height: 7px;">
                                        <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $row->percentage }}%;" aria-valuenow="{{ $row->percentage }}" aria-valuemin="0" aria-valuemax="100"></div>
                                    </div>
                                    <span class="small fw-bold text-muted" style="min-width: 42px;">{{ $row->percentage }}%</span>
                                </div>
                            </td>
                            <td class="text-center btn-print-hide">
                                <a href="{{ route('tenant.reports.expense-head', ['expense_head_id' => $row->id, 'from_date' => $fromDate, 'to_date' => $toDate, 'account_id' => $accountId, 'branch_id' => $branchId]) }}" class="btn btn-outline-primary btn-sm py-1 px-2" title="View Detailed Vouchers">
                                    <i class="fa-solid fa-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-receipt fs-3 mb-2 d-block"></i>
                                No expenses recorded for the selected date range and filters.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($summaryList->count() > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="2" class="text-end text-uppercase">Grand Total Expenses:</td>
                            <td class="text-center text-info fs-6">{{ $totalVouchers }} Vouchers</td>
                            <td class="text-end text-danger fs-6">PKR {{ number_format($totalExpenses, 2) }}</td>
                            <td>
                                <span class="badge bg-success-subtle text-success fw-bold">100.0% Complete</span>
                            </td>
                            <td class="btn-print-hide"></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        <!-- Signature Block for Printed Statement -->
        <div class="row pt-5 mt-5 border-top text-center print-header">
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Prepared By</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Verified By (Accounts)</div>
            </div>
            <div class="col-4">
                <div class="border-top border-dark pt-1 small fw-bold">Authorized Signatory</div>
            </div>
        </div>
    </div>
</div>
@endsection
