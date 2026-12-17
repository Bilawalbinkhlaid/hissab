@extends('layouts.app')

@section('title', 'Total Receivables Summary Report — Hissab')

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

<div class="d-flex justify-content-between align-items-center mb-4 btn-print-hide">
    <div>
        <h3 class="fw-bold m-0">Total Receivables Summary Report</h3>
        <p class="text-muted small m-0">Detailed breakdown of all outstanding debts to be collected from customers and vendors</p>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="card px-3 py-2 shadow-sm border-0 bg-primary text-white mb-0">
            <span class="small text-uppercase fw-bold" style="font-size: 0.7rem;">Grand Total Receivables</span>
            <h4 class="fw-bold m-0 text-white" style="font-size: 1.1rem;">PKR {{ number_format($totalReceivable, 2) }}</h4>
        </div>
        <button onclick="window.print()" class="btn btn-primary fw-bold">
            <i class="fa-solid fa-print me-1"></i> Print Report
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
            <h4 class="fw-bold text-primary m-0">TOTAL RECEIVABLES SUMMARY</h4>
            <div class="fw-bold text-dark fs-6 mt-1">Grand Total: PKR {{ number_format($totalReceivable, 2) }}</div>
            <div class="small text-muted fw-bold">Date: {{ date('d M Y') }}</div>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Party Code</th>
                        <th>Party Name</th>
                        <th>Phone</th>
                        <th>Party Type</th>
                        <th class="text-end">Receivable Amount (PKR)</th>
                        <th class="text-end btn-print-hide">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($receivablesList as $idx => $r)
                        <tr>
                            <td>{{ $idx + 1 }}</td>
                            <td><code>{{ $r->code }}</code></td>
                            <td><strong class="text-dark">{{ $r->name }}</strong></td>
                            <td>{{ $r->phone ?: 'N/A' }}</td>
                            <td><span class="badge bg-info text-dark">{{ $r->type }}</span></td>
                            <td class="text-end fw-bold text-success fs-6">PKR {{ number_format($r->amount, 2) }}</td>
                            <td class="text-end btn-print-hide">
                                <a href="{{ $r->ledger_url }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fa-solid fa-book me-1"></i> View Full Ledger
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No outstanding receivables. All party balances are clear!</td>
                        </tr>
                    @endforelse
                </tbody>
                @if(count($receivablesList) > 0)
                    <tfoot class="table-light fw-bold border-top border-2">
                        <tr>
                            <td colspan="5" class="text-end text-uppercase">Grand Total Receivables:</td>
                            <td class="text-end fs-6 text-success">PKR {{ number_format($totalReceivable, 2) }}</td>
                            <td class="btn-print-hide"></td>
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
