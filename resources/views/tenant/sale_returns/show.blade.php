@extends('layouts.app')

@section('title', 'Sales Return #' . $return->return_no . ' — Hissab')

@section('styles')
<style>
    @media print {
        #sidebar, #topbar, .sidebar-backdrop, .d-print-none, header, footer {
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
        .table-print {
            border: 1px solid #000 !important;
        }
        .table-print th, .table-print td {
            border: 1px solid #ddd !important;
            font-size: 12px !important;
            padding: 6px 10px !important;
        }
        .print-signature-block {
            display: flex !important;
        }
    }
    .print-signature-block {
        display: none;
    }
</style>
@endsection

@section('content')
@php
    $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', active_tenant_id())->first();
@endphp

<div class="mb-4 d-print-none">
    <a href="{{ route('tenant.sale-returns.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales Returns
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="fw-bold m-0">Sales Return Voucher #{{ $return->return_no }}</h3>
        <div class="d-flex gap-2">
            <button class="btn btn-primary font-weight-bold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print Return Voucher
            </button>
            <a href="{{ route('tenant.receipt.pdf', ['type' => 'sale_return', 'id' => $return->id, 'download' => 1]) }}" class="btn btn-danger font-weight-bold" target="_blank">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </a>
            <button type="button" class="btn btn-success font-weight-bold" onclick="openWhatsAppModal('sale_return', {{ $return->id }})">
                <i class="fa-brands fa-whatsapp fa-lg me-1"></i> Send on WhatsApp
            </button>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 p-4" id="printableInvoice">
    <!-- Return Header -->
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 70px; width: auto; object-fit: contain;">
            <div>
                <h2 class="fw-bold text-dark m-0">{{ $tenant->name ?? 'ABC Traders' }}</h2>
                <div class="text-muted small mt-1"><i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $tenant->address ?? 'Main Business Address' }}</div>
                <div class="text-muted small"><i class="fa-solid fa-phone text-success me-1"></i> Phone: {{ $tenant->phone ?? '-' }} | <i class="fa-solid fa-envelope text-primary me-1"></i> {{ $tenant->email ?? '-' }}</div>
                @if(!empty($tenant->tax_number))
                    <div class="text-muted small"><i class="fa-solid fa-id-card text-info me-1"></i> STRN / NTN Tax Reg #: {{ $tenant->tax_number }}</div>
                @endif
            </div>
        </div>
        <div class="text-end">
            <h3 class="fw-bold text-danger m-0 tracking-tight">SALES RETURN VOUCHER</h3>
            <div class="fs-5 fw-bold text-dark">#{{ $return->return_no }}</div>
            <div class="text-muted small mt-1">Return Date: <strong>{{ date('d M Y', strtotime($return->return_date)) }}</strong></div>
            <div class="text-muted small">Branch: <strong>{{ $return->branch_name }}</strong></div>
        </div>
    </div>

    <!-- Customer Details & Summary -->
    <div class="row mb-4">
        <div class="col-7">
            <div class="p-3 bg-light rounded border">
                <h6 class="fw-bold text-uppercase text-secondary small mb-2"><i class="fa-solid fa-user-tie me-1"></i> Returned By (Customer):</h6>
                <h5 class="fw-bold text-dark m-0">{{ $return->customer_name }}</h5>
                <div class="text-muted small">Phone: <strong>{{ $return->customer_phone ?? 'N/A' }}</strong></div>
                <div class="text-muted small">Reason: <em>{{ $return->reason ?? 'Customer Return' }}</em></div>
            </div>
        </div>
        <div class="col-5 text-end">
            <div class="p-3 bg-light rounded border h-100 d-flex flex-column justify-content-center">
                <h6 class="fw-bold text-uppercase text-secondary small mb-1">Return Net Total:</h6>
                <h3 class="fw-bold text-danger m-0">PKR {{ number_format($return->net_amount, 2) }}</h3>
                <div class="small text-muted mt-1">Refunded Amount: <strong class="text-success">PKR {{ number_format($return->refunded_amount, 2) }}</strong></div>
            </div>
        </div>
    </div>

    <!-- Line Items Table -->
    <h5 class="fw-bold text-primary border-bottom pb-2 mb-3">Returned Line Items</h5>
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-print align-middle">
            <thead class="table-light">
                <tr class="text-nowrap small text-uppercase">
                    <th style="width: 3%;">#</th>
                    <th style="width: 12%;">SKU</th>
                    <th>Product</th>
                    <th class="text-center" style="width: 6%;">Unit</th>
                    <th class="text-end" style="width: 7%;">Unit Qty</th>
                    <th class="text-end" style="width: 7%;">Ret Qty</th>
                    <th class="text-end" style="width: 8%;">Total Qty</th>
                    <th class="text-end" style="width: 9%;">Price</th>
                    <th class="text-end" style="width: 9%;">Total</th>
                    <th class="text-end" style="width: 6%;">Disc %</th>
                    <th class="text-end" style="width: 8%;">Disc Amt</th>
                    <th class="text-end" style="width: 6%;">Extra %</th>
                    <th class="text-end" style="width: 10%;">Net Amount</th>
                </tr>
            </thead>
            <tbody>
                @foreach($items as $index => $item)
                    <tr>
                        <td class="text-center">{{ $index + 1 }}</td>
                        <td><code>{{ $item->sku }}</code></td>
                        <td><strong>{{ $item->product_name }}</strong></td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $item->unit_short_name ?? '-' }}</span></td>
                        <td class="text-end">{{ number_format($item->unit_qty ?? 1, 3) }}</td>
                        <td class="text-end">{{ number_format($item->return_qty ?? $item->quantity, 3) }}</td>
                        <td class="text-end fw-bold">{{ number_format($item->total_qty ?? $item->quantity, 3) }}</td>
                        <td class="text-end">PKR {{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">PKR {{ number_format($item->gross_total ?? ($item->quantity * $item->unit_price), 2) }}</td>
                        <td class="text-end">{{ number_format($item->discount_percent ?? 0, 2) }}%</td>
                        <td class="text-end">PKR {{ number_format($item->discount_amount ?? 0, 2) }}</td>
                        <td class="text-end">{{ number_format($item->extra_discount_percent ?? 0, 2) }}%</td>
                        <td class="text-end fw-bold text-danger">PKR {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Signature Block for Print -->
    <div class="row pt-5 mt-4 print-signature-block text-center">
        <div class="col-4">
            <div class="border-top border-dark pt-1 fw-bold small">Prepared By</div>
        </div>
        <div class="col-4">
            <div class="border-top border-dark pt-1 fw-bold small">Customer Signature</div>
        </div>
        <div class="col-4">
            <div class="border-top border-dark pt-1 fw-bold small">Authorized Manager</div>
        </div>
    </div>
</div>
@endsection
