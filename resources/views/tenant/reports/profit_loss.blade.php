@extends('layouts.app')

@section('title', 'Profit & Loss Statement — Hissab')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="fw-bold m-0">Profit & Loss / Income & Expense Statement</h3>
        <p class="text-muted small m-0">Financial summary of gross revenue, COGS, operating expenses, and net profit</p>
    </div>
    <button onclick="window.print()" class="btn btn-outline-primary">
        <i class="fa-solid fa-print me-1"></i> Print Financial Statement
    </button>
</div>

<!-- Date & Branch Filter -->
<div class="card shadow-sm border-0 mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('tenant.reports.profit-loss') }}" class="row g-2 align-items-end">
            <div class="col-md-4">
                <label class="form-label small fw-bold">From Date</label>
                <input type="date" name="from_date" class="form-control form-control-sm" value="{{ $fromDate }}">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-bold">To Date</label>
                <input type="date" name="to_date" class="form-control form-control-sm" value="{{ $toDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-bold">Branch</label>
                <select name="branch_id" class="form-select form-select-sm">
                    <option value="">All Branches</option>
                    @foreach($branches as $b)
                        <option value="{{ $b->id }}" {{ $branchId == $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-1">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                    <i class="fa-solid fa-filter me-1"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm border-0 col-12 col-lg-10 mx-auto">
    <div class="card-body p-3 p-md-4">
        <div class="text-center mb-4 border-bottom pb-3">
            <h4 class="fw-bold text-uppercase text-primary m-0">Income Statement</h4>
            <div class="text-muted">For the period {{ date('d M Y', strtotime($fromDate)) }} to {{ date('d M Y', strtotime($toDate)) }}</div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle fs-6">
            <tbody>
                <!-- 1. Revenue -->
                <tr class="table-light">
                    <td colspan="2" class="fw-bold text-uppercase text-dark">1. Operating Sales Revenue</td>
                </tr>
                <tr>
                    <td class="ps-4">Gross Sales Revenue</td>
                    <td class="text-end fw-semibold">PKR {{ number_format($grossSales, 2) }}</td>
                </tr>
                <tr>
                    <td class="ps-4 text-muted">Less: Sales Returns</td>
                    <td class="text-end text-danger">(PKR {{ number_format($salesReturns, 2) }})</td>
                </tr>
                <tr class="fw-bold border-top border-bottom">
                    <td class="ps-4 text-primary">Net Sales Revenue</td>
                    <td class="text-end text-primary">PKR {{ number_format($netSalesRevenue, 2) }}</td>
                </tr>

                <!-- 2. Cost of Goods Sold -->
                <tr class="table-light">
                    <td colspan="2" class="fw-bold text-uppercase text-dark">2. Cost of Goods Sold (COGS)</td>
                </tr>
                <tr>
                    <td class="ps-4 text-muted">Direct Inventory Cost of Sold Items</td>
                    <td class="text-end text-danger">(PKR {{ number_format($cogs, 2) }})</td>
                </tr>
                <tr class="fw-bold fs-5 border-top border-bottom bg-light">
                    <td class="text-success">GROSS PROFIT</td>
                    <td class="text-end {{ $grossProfit >= 0 ? 'text-success' : 'text-danger' }}">
                        PKR {{ number_format($grossProfit, 2) }}
                    </td>
                </tr>

                <!-- 3. Operating Expenses -->
                <tr class="table-light">
                    <td colspan="2" class="fw-bold text-uppercase text-dark">3. Operating Expenses</td>
                </tr>
                @forelse($expenseBreakdown as $exp)
                    <tr>
                        <td class="ps-4">{{ $exp->head_name }}</td>
                        <td class="text-end text-danger">PKR {{ number_format($exp->total_amount, 2) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td class="ps-4 text-muted" colspan="2">No operating expenses logged in this period.</td>
                    </tr>
                @endforelse
                <tr class="fw-bold border-top border-bottom">
                    <td class="ps-4 text-danger">Total Operating Expenses</td>
                    <td class="text-end text-danger">(PKR {{ number_format($totalOperatingExpenses, 2) }})</td>
                </tr>

                <!-- Net Profit / Loss -->
                <tr class="fw-bold fs-4 border-top border-bottom border-3 {{ $netProfit >= 0 ? 'table-success text-success' : 'table-danger text-danger' }}">
                    <td>NET PROFIT / (LOSS)</td>
                    <td class="text-end">
                        PKR {{ number_format($netProfit, 2) }}
                    </td>
                </tr>
            </tbody>
        </table>
        </div>
    </div>
</div>
@endsection
