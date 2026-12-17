@extends('layouts.app')

@section('title', 'Expense Head-wise Detailed Report — Hissab')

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
@endphp

<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 btn-print-hide gap-3">
    <div>
        <h3 class="fw-bold m-0 d-flex align-items-center">
            <i class="fa-solid fa-list-check text-primary me-2"></i> Expense Head-wise Detailed Report
        </h3>
        <p class="text-muted small m-0">Detailed voucher log, payment accounts, and narrations under individual expense heads</p>
    </div>
    <div class="d-flex align-items-center gap-2">
        <a href="{{ route('tenant.reports.expense-summary', ['from_date' => $fromDate, 'to_date' => $toDate, 'account_id' => $accountId, 'branch_id' => $branchId]) }}" class="btn btn-outline-danger btn-sm fw-bold">
            <i class="fa-solid fa-chart-pie me-1"></i> View All Heads Summary
        </a>
        <a href="{{ request()->fullUrlWithQuery(['export' => 'csv']) }}" class="btn btn-outline-success btn-sm fw-bold">
            <i class="fa-solid fa-file-csv me-1"></i> Export CSV
        </a>
        <button onclick="window.print()" class="btn btn-primary btn-sm fw-bold px-3">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    </div>
</div>

<!-- Filters Card -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.expense-head') }}" class="row g-2 align-items-end">
            <div class="col-md-3 col-sm-6">
                <label class="form-label small fw-bold">Expense Head</label>
                <select name="expense_head_id" class="form-select form-select-sm select2">
                    <option value="">All Expense Heads</option>
                    @foreach($expenseHeads as $eh)
                        <option value="{{ $eh->id }}" {{ $expenseHeadId == $eh->id ? 'selected' : '' }}>
                            {{ $eh->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2 col-sm-6">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}" required>
            </div>
            <div class="col-md-2 col-sm-6">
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
                <div class="d-flex gap-1">
                    <select name="branch_id" class="form-select form-select-sm select2">
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary btn-sm fw-bold px-3" title="Filter">
                        <i class="fa-solid fa-search"></i>
                    </button>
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
            <h4 class="fw-bold text-primary m-0">EXPENSE HEAD-WISE DETAILED STATEMENT</h4>
            <div class="fw-bold text-dark">{{ $selectedHead ? strtoupper($selectedHead->name) : 'ALL EXPENSE HEADS' }}</div>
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
                PKR {{ number_format($summary['total_amount'], 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">{{ $selectedHead ? $selectedHead->name : 'All selected heads' }}</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Total Vouchers</span>
            <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.25rem;">
                {{ $summary['voucher_count'] }} Transactions
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Between selected dates</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Disbursed via Cash</span>
            <h4 class="fw-bold text-success m-0 mt-1" style="font-size: 1.25rem;">
                PKR {{ number_format($summary['cash_amount'], 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Cash in hand accounts</span>
        </div>
    </div>
    <div class="col-md-3 col-6">
        <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white h-100">
            <span class="text-muted small text-uppercase fw-bold">Paid via Bank</span>
            <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.25rem;">
                PKR {{ number_format($summary['bank_amount'], 2) }}
            </h4>
            <span class="text-muted extra-small" style="font-size:0.75rem;">Bank transfers & cheques</span>
        </div>
    </div>
</div>

@if($selectedHead)
    <!-- Selected Head Info Box -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold m-0 text-dark">Expense Head: {{ $selectedHead->name }}</h5>
                <div class="small text-muted">{{ $selectedHead->description ?: 'Operational expenditure account' }}</div>
            </div>
            <div class="text-end">
                <span class="badge bg-primary px-3 py-2 fw-bold">Filtered Statement</span>
            </div>
        </div>
    </div>
@endif

<!-- Main Transactions Table -->
<div class="card shadow-sm border-0">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="fw-bold m-0 text-dark">
            <i class="fa-solid fa-receipt text-danger me-2"></i> Detailed Expense Voucher Register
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
                        <th style="width: 10%;">Date</th>
                        <th style="width: 13%;">Voucher #</th>
                        <th style="width: 17%;">Expense Head</th>
                        <th style="width: 18%;">Paid Through Account</th>
                        <th style="width: 12%;">Branch</th>
                        <th>Description / Narration</th>
                        <th style="width: 10%;">Recorded By</th>
                        <th style="width: 14%;" class="text-end">Amount (PKR)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($expenses as $e)
                        <tr>
                            <td class="text-nowrap">{{ date('d M Y', strtotime($e->expense_date)) }}</td>
                            <td>
                                <span class="badge bg-light text-dark border fw-semibold">
                                    {{ $e->voucher_no }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-danger-subtle text-danger fw-semibold">
                                    {{ $e->expense_head_name ?: 'General' }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-bold text-dark small">{{ $e->account_name ?: 'Unknown' }}</div>
                                @if($e->account_type === 'bank')
                                    <span class="badge bg-primary-subtle text-primary extra-small" style="font-size: 0.7rem;">
                                        <i class="fa-solid fa-building-columns me-1"></i> Bank{{ $e->bank_name ? ' (' . $e->bank_name . ')' : '' }}
                                    </span>
                                @else
                                    <span class="badge bg-success-subtle text-success extra-small" style="font-size: 0.7rem;">
                                        <i class="fa-solid fa-wallet me-1"></i> Cash Account
                                    </span>
                                @endif
                            </td>
                            <td class="small text-muted">{{ $e->branch_name ?: 'Main' }}</td>
                            <td class="small">{{ $e->item_description ?: '-' }}</td>
                            <td class="small text-muted">{{ $e->creator_name ?: '-' }}</td>
                            <td class="text-end fw-bold text-danger" style="font-size: 0.95rem;">
                                PKR {{ number_format($e->item_amount, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="fa-solid fa-folder-open fs-3 mb-2 d-block"></i>
                                No expense vouchers found matching the selected criteria.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($expenses->count() > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="7" class="text-end text-uppercase">Total Period Expense:</td>
                            <td class="text-end text-danger fs-6">PKR {{ number_format($summary['total_amount'], 2) }}</td>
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
