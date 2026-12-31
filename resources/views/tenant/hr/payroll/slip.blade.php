@extends('layouts.app')

@section('title', 'Salary Slip ' . $item->slip_no . ' — Hissab HR')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .no-print { display: none !important; }
        #wrapper { margin-left: 0 !important; width: 100% !important; padding: 0 !important; }
        body { background: #ffffff !important; }
        .slip-card { box-shadow: none !important; border: 1px solid #94a3b8 !important; }
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <a href="{{ route('tenant.hr.payroll.show', $item->payroll_id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Payroll Sheet
        </a>
    </div>
    <button type="button" onclick="window.print()" class="btn btn-primary fw-semibold">
        <i class="fa-solid fa-print me-1"></i> Print Salary Slip
    </button>
</div>

<div class="card shadow-sm border-0 slip-card mx-auto" style="max-width: 860px;">
    <div class="card-body p-4 p-md-5 bg-white">
        <!-- Branded Header -->
        <div class="d-flex justify-content-between align-items-center border-bottom pb-4 mb-4">
            <div class="d-flex align-items-center gap-3">
                <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="height: 62px; width: auto; object-fit: contain;">
                <div>
                    <h4 class="fw-bold m-0 text-dark">{{ $tenant->name ?? 'Hissab Business' }}</h4>
                    <div class="text-muted small">{{ $tenant->address ?? '' }}</div>
                    <div class="text-muted small">Phone: {{ $tenant->phone ?? '-' }} | Email: {{ $tenant->email ?? '-' }}</div>
                </div>
            </div>
            <div class="text-end">
                <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2 fw-bold mb-1">PAYROLL SALARY SLIP</span>
                <div class="fw-bold text-dark">Slip #: {{ $item->slip_no }}</div>
                <div class="small text-muted">Pay Period: <strong>{{ date('F Y', strtotime($item->payroll_month . '-01')) }}</strong></div>
            </div>
        </div>

        <!-- Employee & Disbursement Details -->
        <div class="row g-3 bg-light rounded p-3 mb-4 small">
            <div class="col-md-6">
                <div><span class="text-muted">Employee Name:</span> <strong class="text-dark">{{ $item->employee_name }}</strong> ({{ $item->employee_code }})</div>
                <div><span class="text-muted">Designation / Dept:</span> <strong>{{ $item->designation ?: '-' }}</strong>{{ $item->department ? ' / ' . $item->department : '' }}</div>
                <div><span class="text-muted">Phone / CNIC:</span> {{ $item->phone }} {{ $item->cnic ? '• ' . $item->cnic : '' }}</div>
                <div><span class="text-muted">Branch:</span> {{ $item->branch_name ?: 'Head Office' }}</div>
            </div>
            <div class="col-md-6 text-md-end">
                <div>
                    <span class="text-muted">Payment Status:</span>
                    <span class="badge bg-{{ $item->payment_status === 'paid' ? 'success' : 'warning text-dark' }}">{{ strtoupper($item->payment_status) }}</span>
                </div>
                <div><span class="text-muted">Transfer Mode:</span> <strong>{{ strtoupper($item->payment_mode) }}</strong></div>
                <div><span class="text-muted">Paid From Account:</span> <strong>{{ $item->account_name ?: '-' }}</strong>{{ $item->paid_bank_name ? ' (' . $item->paid_bank_name . ')' : '' }}</div>
                <div><span class="text-muted">Paid Date / Ref:</span> {{ $item->paid_at ? date('d M Y', strtotime($item->paid_at)) : 'Pending' }} {{ $item->payment_ref ? '• Ref: ' . $item->payment_ref : '' }}</div>
            </div>
        </div>

        <!-- Side by Side Earnings & Deductions -->
        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Earnings Breakdown</th>
                            <th class="text-end" style="width: 140px;">Amount (PKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">Basic Salary</td>
                            <td class="text-end fw-semibold">{{ number_format($item->basic_salary, 2) }}</td>
                        </tr>
                        @foreach($allowances as $al)
                            <tr>
                                <td>{{ $al->component_name }}</td>
                                <td class="text-end text-success">+ {{ number_format($al->amount, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>Total Gross Earnings</td>
                            <td class="text-end">{{ number_format($item->gross_salary, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>

            <div class="col-md-6">
                <table class="table table-bordered align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Deductions Breakdown</th>
                            <th class="text-end" style="width: 140px;">Amount (PKR)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deductions as $ded)
                            <tr>
                                <td>{{ $ded->component_name }}</td>
                                <td class="text-end text-danger">- {{ number_format($ded->amount, 2) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted small py-3">No deductions applied</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="table-light fw-bold">
                        <tr>
                            <td>Total Deductions</td>
                            <td class="text-end text-danger">{{ number_format($item->total_deductions, 2) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <!-- Net Payable Highlight -->
        <div class="border rounded p-4 bg-primary bg-opacity-10 d-flex flex-wrap justify-content-between align-items-center mb-5">
            <div>
                <div class="small text-muted fw-semibold text-uppercase">Net Salary Payable / Transferred</div>
                <div class="small text-muted">
                    @if($item->payment_mode === 'bank' && $item->emp_bank_account)
                        Employee Bank: {{ $item->emp_bank_name }} — {{ $item->emp_bank_account }}
                    @else
                        Payment Mode: {{ ucfirst($item->payment_mode) }}
                    @endif
                </div>
            </div>
            <div class="fs-3 fw-bold text-primary">
                PKR {{ number_format($item->net_salary, 2) }}
            </div>
        </div>

        <!-- Signature Footer -->
        <div class="row pt-4 mt-4 text-center small text-muted">
            <div class="col-4">
                <div class="border-top pt-2">Prepared By (HR / Accounts)</div>
            </div>
            <div class="col-4">
                <div class="border-top pt-2">Authorized Signatory</div>
            </div>
            <div class="col-4">
                <div class="border-top pt-2">Employee Signature</div>
            </div>
        </div>
    </div>
</div>
@endsection
