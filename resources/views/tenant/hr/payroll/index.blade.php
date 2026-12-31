@extends('layouts.app')

@section('title', 'Payroll Sheets — Hissab HR')

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-3">
    <div>
        <h3 class="fw-bold m-0">Payroll Sheets</h3>
        <p class="text-muted small m-0">View monthly generated payroll sheets, disburse salaries via Cash or Bank, and print salary slips</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('tenant.hr.employees.index') }}" class="btn btn-outline-secondary">
            <i class="fa-solid fa-users me-1"></i> Employees
        </a>
        <a href="{{ route('tenant.hr.payroll.create') }}" class="btn btn-primary fw-semibold">
            <i class="fa-solid fa-calculator me-1"></i> Generate Monthly Payroll
        </a>
    </div>
</div>

<!-- Filters -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.hr.payroll.index') }}" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Payroll Month</label>
                <input type="month" name="month" class="form-control" value="{{ $monthFilter }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold mb-1">Branch</label>
                <select name="branch_id" class="form-select">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchFilter == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-dark fw-semibold"><i class="fa-solid fa-filter me-1"></i> Filter</button>
                <a href="{{ route('tenant.hr.payroll.index') }}" class="btn btn-light border">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0">
    <div class="card-body p-4">
        <div class="table-responsive">
            <table class="table table-hover align-middle datatable w-100">
                <thead class="table-light">
                    <tr>
                        <th>Payroll #</th>
                        <th>Month</th>
                        <th>Branch</th>
                        <th>Payment Date</th>
                        <th class="text-center">Staff</th>
                        <th class="text-end">Basic</th>
                        <th class="text-end">+ Allow</th>
                        <th class="text-end">- Ded</th>
                        <th class="text-end">Net Payable</th>
                        <th class="text-end">Paid</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payrolls as $p)
                        <tr>
                            <td><span class="badge bg-light text-dark border fw-bold">{{ $p->payroll_no }}</span></td>
                            <td class="fw-bold">{{ date('F Y', strtotime($p->payroll_month . '-01')) }}</td>
                            <td>{{ $p->branch_name ?: 'All Branches' }}</td>
                            <td>{{ date('d M Y', strtotime($p->payment_date)) }}</td>
                            <td class="text-center"><span class="badge bg-secondary">{{ $p->total_employees }}</span></td>
                            <td class="text-end">PKR {{ number_format($p->total_basic, 2) }}</td>
                            <td class="text-end text-success">+{{ number_format($p->total_allowances, 2) }}</td>
                            <td class="text-end text-danger">-{{ number_format($p->total_deductions, 2) }}</td>
                            <td class="text-end fw-bold text-primary">PKR {{ number_format($p->total_net_salary, 2) }}</td>
                            <td class="text-end fw-bold text-success">PKR {{ number_format($p->paid_amount, 2) }}</td>
                            <td>
                                @php
                                    $badge = $p->status === 'paid' ? 'success' : ($p->status === 'partial' ? 'warning text-dark' : 'secondary');
                                @endphp
                                <span class="badge bg-{{ $badge }}">{{ strtoupper($p->status) }}</span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('tenant.hr.payroll.show', $p->id) }}" class="btn btn-sm btn-primary fw-semibold me-1">
                                    <i class="fa-solid fa-table-list me-1"></i> Sheet &amp; Pay
                                </a>
                                <form action="{{ route('tenant.hr.payroll.destroy', $p->id) }}" method="POST" class="delete-form d-inline" data-confirm="Delete payroll sheet {{ $p->payroll_no }}? Any Cash/Bank salary deductions will be safely reversed.">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Payroll Sheet">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
