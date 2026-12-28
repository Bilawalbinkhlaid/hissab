@extends('layouts.app')

@section('title', 'Monthly Service Charges Report')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h4 class="fw-bold mb-1"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Monthly Service Charges Report ({{ $year }})</h4>
            <p class="text-muted mb-0">Track monthly service charges received per customer across Jan – Dec.</p>
        </div>
        <a href="{{ route('tenant.reports.index') }}" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-arrow-left me-1"></i> Back to Reports
        </a>
    </div>

    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('tenant.reports.service-charges') }}" class="row g-3 align-items-end">
                <div class="col-md-5">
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
                <div class="col-md-3">
                    <label class="form-label fw-bold">Year</label>
                    <select name="year" class="form-select">
                        @for($y = date('Y') + 1; $y >= date('Y') - 5; $y--)
                            <option value="{{ $y }}" {{ (int)$year === (int)$y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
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

    <div class="card shadow-sm border-0">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered align-middle mb-0 text-center" style="font-size: 0.88rem;">
                    <thead style="background-color: #0f2c59; color: #ffffff;">
                        <tr>
                            <th style="width: 55px;">Sno</th>
                            <th class="text-start" style="min-width: 200px;">Client Name</th>
                            <th style="width: 110px;">Amount</th>
                            <th>Jan</th>
                            <th>Feb</th>
                            <th>Mar</th>
                            <th>Apr</th>
                            <th>May</th>
                            <th>Jun</th>
                            <th>Jul</th>
                            <th>Aug</th>
                            <th>Sep</th>
                            <th>Oct</th>
                            <th>Nov</th>
                            <th>Dec</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>
                                <td class="fw-bold">{{ $row->sno }}</td>
                                <td class="text-start fw-semibold">{{ $row->client_name }}</td>
                                <td class="fw-bold">{{ number_format($row->amount, 0) }}</td>
                                @for($m = 1; $m <= 12; $m++)
                                    @if(!empty($row->months[$m]))
                                        <td style="background-color: #c6efce; color: #006100; font-weight: 700;">Yes</td>
                                    @else
                                        <td style="background-color: #ff0000; color: #ffffff; font-weight: 600;"></td>
                                    @endif
                                @endfor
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
