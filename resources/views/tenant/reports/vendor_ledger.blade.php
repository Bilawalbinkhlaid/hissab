@extends('layouts.app')

@section('title', 'Vendor Ledger Statement — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Vendor Ledger Statement</h3>
        <p class="text-muted small m-0">Detailed transaction statement and outstanding payable balance for vendors</p>
    </div>
    @if($selectedVendor)
        <button onclick="window.print()" class="btn btn-outline-primary">
            <i class="fa-solid fa-print me-1"></i> Print Statement
        </button>
    @endif
</div>

<!-- Vendor & Date Filter -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.vendor-ledger') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-bold">Select Vendor <span class="text-danger">*</span></label>
                <select name="vendor_id" class="form-select form-select-sm select2" required>
                    <option value="">Select Vendor</option>
                    @foreach($vendors as $v)
                        <option value="{{ $v->id }}" {{ $vendorId == $v->id ? 'selected' : '' }}>
                            {{ $v->name }} (Code: {{ $v->vendor_code }} | Phone: {{ $v->phone }})
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-search"></i>
                </button>
            </div>
        </form>
    </div>
</div>

@if($selectedVendor)
    <div class="card shadow-sm border-0 mb-4 bg-light">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold m-0 text-primary">{{ $selectedVendor->name }}</h5>
                <div class="small text-muted">Vendor Code: {{ $selectedVendor->vendor_code }} | Phone: {{ $selectedVendor->phone }}</div>
            </div>
            <div class="text-end">
                <div class="small text-muted">Starting Opening Balance:</div>
                <strong class="fs-6 {{ $openingBalance >= 0 ? 'text-danger' : 'text-success' }}">
                    PKR {{ number_format(abs($openingBalance), 2) }} {{ $openingBalance >= 0 ? 'Cr (Payable Debt)' : 'Dr (Advance Paid)' }}
                </strong>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>Date</th>
                            <th>Reference #</th>
                            <th>Type</th>
                            <th>Description</th>
                            <th class="text-end">Credit (Purchase)</th>
                            <th class="text-end">Debit (Paid)</th>
                            <th class="text-end">Running Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr class="table-secondary fw-bold">
                            <td colspan="4">Opening Balance prior to {{ date('d M Y', strtotime($fromDate)) }}</td>
                            <td class="text-end">-</td>
                            <td class="text-end">-</td>
                            <td class="text-end text-danger">PKR {{ number_format($openingBalance, 2) }}</td>
                        </tr>
                        @php $runningBal = $openingBalance; @endphp
                        @foreach($ledgerEntries as $entry)
                            @php $runningBal += ($entry->credit - $entry->debit); @endphp
                            <tr>
                                <td>{{ date('d M Y', strtotime($entry->entry_date)) }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $entry->reference_no }}</span></td>
                                <td><span class="badge bg-secondary text-uppercase">{{ str_replace('_', ' ', $entry->reference_type) }}</span></td>
                                <td>{{ $entry->description ?: 'N/A' }}</td>
                                <td class="text-end text-danger font-weight-bold">
                                    {{ $entry->credit > 0 ? 'PKR ' . number_format($entry->credit, 2) : '-' }}
                                </td>
                                <td class="text-end text-success font-weight-bold">
                                    {{ $entry->debit > 0 ? 'PKR ' . number_format($entry->debit, 2) : '-' }}
                                </td>
                                <td class="text-end fw-bold {{ $runningBal >= 0 ? 'text-danger' : 'text-success' }}">
                                    PKR {{ number_format(abs($runningBal), 2) }} {{ $runningBal >= 0 ? 'Cr' : 'Dr' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@else
    <div class="alert alert-info text-center p-4">
        <i class="fa-solid fa-circle-info fs-3 mb-2 d-block"></i>
        Please select a vendor from the dropdown above to view their statement and ledger history.
    </div>
@endif
@endsection
