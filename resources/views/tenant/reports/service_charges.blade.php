@extends('layouts.app')

@section('title', 'Monthly Service Charges Report')

@section('styles')
<style>
    .sc-table th, .sc-table td {
        vertical-align: middle;
        padding: 7px 6px;
        font-size: 0.84rem;
        border-color: #cbd5e1 !important;
    }
    .sc-paid {
        background-color: #dcfce7 !important;
        color: #166534 !important;
        font-weight: 700;
    }
    .sc-due {
        background-color: #fee2e2 !important;
        color: #991b1b !important;
        font-weight: 600;
    }
    .sc-future {
        background-color: #ffffff !important;
        color: #94a3b8;
    }
    .sc-header-primary {
        background-color: #0f2c59 !important;
        color: #ffffff !important;
    }
    .sc-header-older {
        background-color: #0284c7 !important;
        color: #ffffff !important;
    }
    .sc-subheader-older {
        background-color: #fef08a !important;
        color: #1e293b !important;
        font-weight: 700;
    }
    .print-only-header {
        display: none;
    }
    @media print {
        @page {
            size: landscape;
            margin: 10mm;
        }
        .no-print, .sidebar, nav.navbar, .btn, form {
            display: none !important;
        }
        .main-content, .container-fluid {
            margin: 0 !important;
            padding: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
        }
        .card {
            border: none !important;
            box-shadow: none !important;
        }
        .print-only-header {
            display: block !important;
            margin-bottom: 12px;
            border-bottom: 2px solid #0f2c59;
            padding-bottom: 8px;
        }
        .sc-table th, .sc-table td {
            font-size: 0.72rem !important;
            padding: 4px 3px !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }
    }
</style>
@endsection

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Monthly Service Charges Report</h4>
            <p class="text-muted mb-0">Track monthly service charges received per customer across one or multiple years.</p>
        </div>
        <a href="{{ route('tenant.reports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Reports
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4 no-print">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.reports.service-charges') }}" class="row g-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label fw-bold">Customer</label>
                    <select name="customer_id" class="form-select">
                        <option value="">All Customers</option>
                        @foreach($customersList as $c)
                            <option value="{{ $c->id }}" {{ (string)$customerId === (string)$c->id ? 'selected' : '' }}>
                                {{ $c->name }} (PKR {{ number_format($c->monthly_service_charges, 0) }}/mo)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-bold">Select Year(s)</label>
                    <div class="d-flex flex-wrap gap-2 border rounded p-2 bg-light">
                        @for($y = date('Y') + 1; $y >= date('Y') - 4; $y--)
                            <div class="form-check form-check-inline mb-0">
                                <input class="form-check-input" type="checkbox" name="years[]" value="{{ $y }}" id="yr_{{ $y }}"
                                    {{ in_array($y, $selectedYears) ? 'checked' : '' }}>
                                <label class="form-check-label fw-semibold" for="yr_{{ $y }}">{{ $y }}</label>
                            </div>
                        @endfor
                    </div>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-primary px-4">
                        <i class="fa-solid fa-filter me-1"></i> Submit
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-outline-dark ms-2">
                        <i class="fa-solid fa-print me-1"></i> Print
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="print-only-header text-center">
        <h4 class="fw-bold mb-0">{{ $tenant->name ?? 'Hissab' }}</h4>
        <div class="small text-muted">Monthly Service Charges Report — Years: {{ implode(', ', $selectedYears) }} | Printed: {{ date('d M Y') }}</div>
    </div>

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 text-center sc-table">
                    <thead>
                        <tr>
                            <th colspan="3" class="bg-light text-dark fw-bold">Client Details</th>
                            <th colspan="12" class="sc-header-primary">{{ $primaryYear }}</th>
                            @foreach($olderYearColumns as $oy => $remMonths)
                                <th colspan="{{ count($remMonths) }}" class="sc-header-older">{{ $oy }} Remaining</th>
                            @endforeach
                        </tr>
                        <tr>
                            <th class="sc-header-primary" style="width: 45px;">Sno</th>
                            <th class="sc-header-primary text-start" style="min-width: 180px;">Client Name</th>
                            <th class="sc-header-primary" style="width: 90px;">Amount</th>
                            @for($m = 1; $m <= 12; $m++)
                                <th class="sc-header-primary">{{ $monthNames[$m] }}</th>
                            @endfor
                            @foreach($olderYearColumns as $oy => $remMonths)
                                @foreach($remMonths as $m)
                                    <th class="sc-subheader-older">{{ strtoupper($monthNames[$m]) }}</th>
                                @endforeach
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td class="fw-bold">{{ $row->sno }}</td>
                                <td class="text-start fw-semibold">{{ $row->client_name }}</td>
                                <td class="fw-bold">{{ number_format($row->amount, 0) }}</td>
                                @for($m = 1; $m <= 12; $m++)
                                    @php $st = $row->primary_months[$m] ?? 'future'; @endphp
                                    @if($st === 'paid')
                                        <td class="sc-paid">Yes</td>
                                    @elseif($st === 'due')
                                        <td class="sc-due">Due</td>
                                    @else
                                        <td class="sc-future"></td>
                                    @endif
                                @endfor
                                @foreach($olderYearColumns as $oy => $remMonths)
                                    @foreach($remMonths as $m)
                                        @php $ost = $row->older_months[$oy][$m] ?? 'paid'; @endphp
                                        @if($ost === 'paid')
                                            <td class="sc-paid">Yes</td>
                                        @else
                                            <td class="sc-due">Due</td>
                                        @endif
                                    @endforeach
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="15" class="text-center py-4 text-muted">
                                    No customers found with monthly service charges enabled.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
