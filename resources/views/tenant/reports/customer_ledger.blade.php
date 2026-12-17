@extends('layouts.app')

@section('title', 'Customer Ledger Statement — Hissab')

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
        <h3 class="fw-bold m-0">Customer Ledger Statement</h3>
        <p class="text-muted small m-0">Detailed transaction statement and outstanding receivable balance for customers</p>
    </div>
    @if($selectedCustomer)
        <button onclick="window.print()" class="btn btn-primary fw-bold">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    @endif
</div>

<!-- Customer & Date Filter -->
<div class="card shadow-sm border-0 mb-4 card-filter btn-print-hide">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.customer-ledger') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-bold">Select Customer <span class="text-danger">*</span></label>
                <select name="customer_id" class="form-select form-select-sm select2" required>
                    <option value="">Select Customer</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}" {{ $customerId == $c->id ? 'selected' : '' }}>
                            {{ $c->name }} (Code: {{ $c->customer_code }} | Phone: {{ $c->phone }})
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
            <div class="col-12 col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

@if($selectedCustomer)
    <!-- Executive Print Header -->
    <div class="print-header mb-4 border-bottom pb-3">
        <div class="d-flex justify-content-between align-items-center">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 65px; width: auto; object-fit: contain;">
                <div>
                    <h3 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'ABC Traders' }}</h3>
                    <div class="text-muted small">{{ $tenant->address ?? 'Main Business Address' }}</div>
                    <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
                </div>
            </div>
            <div class="text-end">
                <h4 class="fw-bold text-primary m-0">CUSTOMER LEDGER STATEMENT</h4>
                <div class="small text-muted fw-bold">Period: {{ date('d M Y', strtotime($fromDate)) }} to {{ date('d M Y', strtotime($toDate)) }}</div>
            </div>
        </div>
    </div>

    <!-- 4-Column KPI Summary Cards (Opening & Closing Balances) -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card p-3 shadow-sm border-0 border-start border-4 border-info bg-white">
                <span class="text-muted small text-uppercase fw-bold">Opening Balance</span>
                <h4 class="fw-bold text-info m-0 mt-1" style="font-size: 1.1rem;">
                    PKR {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Dr' : 'Cr' }}
                </h4>
                <span class="text-muted extra-small" style="font-size:0.7rem;">Prior to {{ date('d M Y', strtotime($fromDate)) }}</span>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card p-3 shadow-sm border-0 border-start border-4 border-danger bg-white">
                <span class="text-muted small text-uppercase fw-bold">Total Invoices (Debit)</span>
                <h4 class="fw-bold text-danger m-0 mt-1" style="font-size: 1.1rem;">
                    PKR {{ number_format($totalDebit, 2) }}
                </h4>
                <span class="text-muted extra-small" style="font-size:0.7rem;">Sales during period</span>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card p-3 shadow-sm border-0 border-start border-4 border-success bg-white">
                <span class="text-muted small text-uppercase fw-bold">Total Received (Credit)</span>
                <h4 class="fw-bold text-success m-0 mt-1" style="font-size: 1.1rem;">
                    PKR {{ number_format($totalCredit, 2) }}
                </h4>
                <span class="text-muted extra-small" style="font-size:0.7rem;">Payments during period</span>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card p-3 shadow-sm border-0 border-start border-4 border-primary bg-white">
                <span class="text-muted small text-uppercase fw-bold">Closing Balance</span>
                <h4 class="fw-bold text-primary m-0 mt-1" style="font-size: 1.1rem;">
                    PKR {{ number_format(abs($closingBalance), 2) }} {{ $closingBalance >= 0 ? 'Dr (Receivable)' : 'Cr (Advance)' }}
                </h4>
                <span class="text-muted extra-small" style="font-size:0.7rem;">As of {{ date('d M Y', strtotime($toDate)) }}</span>
            </div>
        </div>
    </div>

    <!-- Customer Information Box -->
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold m-0 text-dark">{{ $selectedCustomer->name }}</h5>
                <div class="small text-muted">Customer Code: <strong>{{ $selectedCustomer->customer_code }}</strong> | Phone: <strong>{{ $selectedCustomer->phone }}</strong> | Address: {{ $selectedCustomer->address ?: 'N/A' }}</div>
            </div>
            <div class="text-end">
                <div class="small text-muted fw-bold">Statement Date Range:</div>
                <div class="fw-bold text-dark small">{{ date('d M Y', strtotime($fromDate)) }} — {{ date('d M Y', strtotime($toDate)) }}</div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 12%;">Date</th>
                            <th style="width: 15%;">Reference #</th>
                            <th style="width: 15%;">Type</th>
                            <th>Description / Narration</th>
                            <th class="text-end" style="width: 15%;">Debit (Invoice)</th>
                            <th class="text-end" style="width: 15%;">Credit (Paid)</th>
                            <th class="text-end" style="width: 16%;">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-secondary fw-bold">
                            <td>{{ date('d M Y', strtotime($fromDate)) }}</td>
                            <td>-</td>
                            <td><span class="badge bg-secondary">OPENING</span></td>
                            <td>Opening Balance prior to {{ date('d M Y', strtotime($fromDate)) }}</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end text-dark">PKR {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Dr' : 'Cr' }}</td>
                        </tr>
                        @php $runningBal = $openingBalance; @endphp
                        @foreach($ledgerEntries as $entry)
                            @php $runningBal += ($entry->debit - $entry->credit); @endphp
                            <tr>
                                <td>{{ date('d M Y', strtotime($entry->entry_date)) }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $entry->reference_no }}</span></td>
                                <td><span class="badge bg-secondary text-uppercase">{{ str_replace('_', ' ', $entry->reference_type) }}</span></td>
                                <td>{{ $entry->description ?: 'N/A' }}</td>
                                <td class="text-end text-danger font-weight-bold">
                                    {{ $entry->debit > 0 ? 'PKR ' . number_format($entry->debit, 2) : '-' }}
                                </td>
                                <td class="text-end text-success font-weight-bold">
                                    {{ $entry->credit > 0 ? 'PKR ' . number_format($entry->credit, 2) : '-' }}
                                </td>
                                <td class="text-end fw-bold {{ $runningBal >= 0 ? 'text-danger' : 'text-success' }}">
                                    PKR {{ number_format(abs($runningBal), 2) }} {{ $runningBal >= 0 ? 'Dr' : 'Cr' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="4" class="text-end text-uppercase">Total Period Movement & Closing Balance:</td>
                            <td class="text-end text-danger">PKR {{ number_format($totalDebit, 2) }}</td>
                            <td class="text-end text-success">PKR {{ number_format($totalCredit, 2) }}</td>
                            <td class="text-end fs-6 text-primary">PKR {{ number_format(abs($closingBalance), 2) }} {{ $closingBalance >= 0 ? 'Dr' : 'Cr' }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Signature Block for Printed Statement -->
            <div class="row pt-5 mt-5 border-top text-center print-header">
                <div class="col-4">
                    <div class="border-top border-dark pt-1 small fw-bold">Prepared By</div>
                </div>
                <div class="col-4">
                    <div class="border-top border-dark pt-1 small fw-bold">Checked / Verified By</div>
                </div>
                <div class="col-4">
                    <div class="border-top border-dark pt-1 small fw-bold">Customer Signature</div>
                </div>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-info text-center p-4">
        <i class="fa-solid fa-circle-info fs-3 mb-2 d-block"></i>
        Please select a customer from the dropdown above to view their statement and ledger history.
    </div>
@endif
@endsection
