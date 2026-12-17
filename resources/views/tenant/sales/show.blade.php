@extends('layouts.app')

@section('title', 'Invoice #' . $sale->invoice_no . ' — Hissab')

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
<div class="mb-4 d-print-none">
    <a href="{{ route('tenant.sales.index') }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="fa-solid fa-arrow-left me-1"></i> Back to Sales Invoices
    </a>
    <div class="d-flex justify-content-between align-items-center">
        <h3 class="fw-bold m-0">Sales Invoice #{{ $sale->invoice_no }}</h3>
        <div class="d-flex gap-2">
            <button class="btn btn-primary font-weight-bold" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print Invoice
            </button>
            <a href="{{ route('tenant.receipt.pdf', ['type' => 'sale', 'id' => $sale->id, 'download' => 1]) }}" class="btn btn-danger font-weight-bold" target="_blank">
                <i class="fa-solid fa-file-pdf me-1"></i> Download PDF
            </a>
            <button type="button" class="btn btn-success font-weight-bold" onclick="openWhatsAppModal('sale', {{ $sale->id }})">
                <i class="fa-brands fa-whatsapp fa-lg me-1"></i> Send on WhatsApp
            </button>
        </div>
    </div>
</div>

<div class="card shadow-sm border-0 p-4" id="printableInvoice">
    <!-- Invoice Header -->
    <div class="d-flex justify-content-between align-items-start border-bottom pb-4 mb-4">
        <div class="d-flex align-items-center gap-3">
            <img src="{{ asset(!empty($tenant->logo) ? $tenant->logo : 'images/logo.png') }}" alt="Logo" style="max-height: 70px; width: auto; object-fit: contain;">
            <div>
                <h2 class="fw-bold text-dark m-0">{{ $tenant->name }}</h2>
                <div class="text-muted small mt-1"><i class="fa-solid fa-location-dot text-danger me-1"></i> {{ $tenant->address ?? 'Main Business Address' }}</div>
                <div class="text-muted small"><i class="fa-solid fa-phone text-success me-1"></i> Phone: {{ $tenant->phone }} | <i class="fa-solid fa-envelope text-primary me-1"></i> {{ $tenant->email }}</div>
                @if(!empty($tenant->tax_number))
                    <div class="text-muted small"><i class="fa-solid fa-id-card text-info me-1"></i> STRN / NTN Tax Reg #: {{ $tenant->tax_number }}</div>
                @endif
            </div>
        </div>
        <div class="text-end">
            <h3 class="fw-bold text-primary m-0 tracking-tight">SALES INVOICE</h3>
            <div class="fs-5 fw-bold text-danger">#{{ $sale->invoice_no }}</div>
            <div class="text-muted small mt-1">Date: <strong>{{ date('d M Y', strtotime($sale->sale_date)) }}</strong></div>
            <div class="text-muted small">Branch: <strong>{{ $sale->branch_name }}</strong></div>
        </div>
    </div>

    <!-- Customer Details & Payment Status -->
    <div class="row mb-4">
        <div class="col-7">
            <div class="p-3 bg-light rounded border">
                <h6 class="fw-bold text-uppercase text-secondary small mb-2"><i class="fa-solid fa-user-tie me-1"></i> Billed To (Customer):</h6>
                <h5 class="fw-bold text-dark m-0">{{ $sale->customer_name }}</h5>
                <div class="text-muted small">Customer Code: <strong>{{ $sale->customer_code }}</strong></div>
                <div class="text-muted small">Phone: <strong>{{ $sale->customer_phone }}</strong></div>
                <div class="text-muted small">Address: {{ $sale->customer_address ?? 'N/A' }}</div>
            </div>
        </div>
        <div class="col-5 text-end">
            <div class="p-3 bg-light rounded border h-100 d-flex flex-column justify-content-center">
                <h6 class="fw-bold text-uppercase text-secondary small mb-2"><i class="fa-solid fa-receipt me-1"></i> Invoice Status:</h6>
                <div>
                    <span class="badge bg-{{ $sale->payment_status == 'paid' ? 'success' : ($sale->payment_status == 'partial' ? 'info' : 'warning text-dark') }} fs-6 px-3 py-2">
                        {{ strtoupper($sale->payment_status) }}
                    </span>
                </div>
                <div class="text-muted small mt-2">Cashier / Agent: <strong>{{ $sale->cashier_name ?? 'System Admin' }}</strong></div>
            </div>
        </div>
    </div>

    <!-- Items Table -->
    <div class="table-responsive mb-4">
        <table class="table table-bordered table-print align-middle">
            <thead class="table-light">
                <tr class="text-nowrap small text-uppercase">
                    <th style="width: 3%;">#</th>
                    <th style="width: 12%;">SKU</th>
                    <th>Product</th>
                    <th class="text-center" style="width: 6%;">Unit</th>
                    <th class="text-end" style="width: 7%;">Unit Qty</th>
                    <th class="text-end" style="width: 7%;">Sale Qty</th>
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
                @foreach($items as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td><code>{{ $item->sku }}</code></td>
                        <td class="fw-bold text-dark">{{ $item->product_name }}</td>
                        <td class="text-center"><span class="badge bg-light text-dark border">{{ $item->unit_short_name ?? '-' }}</span></td>
                        <td class="text-end">{{ number_format($item->unit_qty ?? 1, 3) }}</td>
                        <td class="text-end">{{ number_format($item->sale_qty ?? $item->quantity, 3) }}</td>
                        <td class="text-end fw-bold">{{ number_format($item->total_qty ?? $item->quantity, 3) }}</td>
                        <td class="text-end">PKR {{ number_format($item->unit_price, 2) }}</td>
                        <td class="text-end">PKR {{ number_format($item->gross_total ?? ($item->quantity * $item->unit_price), 2) }}</td>
                        <td class="text-end">{{ number_format($item->discount_percent ?? 0, 2) }}%</td>
                        <td class="text-end">PKR {{ number_format($item->discount_amount ?? 0, 2) }}</td>
                        <td class="text-end">{{ number_format($item->extra_discount_percent ?? 0, 2) }}%</td>
                        <td class="text-end fw-bold text-success">PKR {{ number_format($item->subtotal, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <!-- Totals Summary & Terms -->
    <div class="row pt-2">
        <div class="col-6">
            @if($sale->notes)
                <div class="p-3 bg-light rounded border mb-3">
                    <h6 class="fw-bold small mb-1"><i class="fa-solid fa-note-sticky text-warning me-1"></i> Invoice Notes & Remarks:</h6>
                    <p class="small text-muted m-0">{{ $sale->notes }}</p>
                </div>
            @endif
            <div class="small text-muted italic">
                <i class="fa-solid fa-circle-info me-1"></i> Thank you for your business! Please keep this invoice for your warranty and accounting records.
            </div>
        </div>
        <div class="col-6">
            <div class="card bg-light border p-3">
                <table class="table table-sm table-borderless m-0">
                    <tr>
                        <td class="text-end font-weight-bold">Gross Subtotal:</td>
                        <td class="text-end fw-bold">PKR {{ number_format($sale->subtotal, 2) }}</td>
                    </tr>
                    @if($sale->discount_amount > 0)
                        <tr>
                            <td class="text-end text-danger font-weight-bold">Discount Allowed:</td>
                            <td class="text-end text-danger fw-bold">- PKR {{ number_format($sale->discount_amount, 2) }}</td>
                        </tr>
                    @endif
                    <tr class="border-top border-2">
                        <td class="text-end fs-5 fw-bold text-dark">Net Payable Amount:</td>
                        <td class="text-end fs-5 fw-bold text-primary">PKR {{ number_format($sale->net_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-end font-weight-bold text-success">Amount Received (Paid):</td>
                        <td class="text-end fw-bold text-success">PKR {{ number_format($sale->paid_amount, 2) }}</td>
                    </tr>
                    <tr>
                        <td class="text-end font-weight-bold text-danger">Balance Receivable (Due):</td>
                        <td class="text-end fw-bold text-danger">PKR {{ number_format($sale->due_amount, 2) }}</td>
                    </tr>
                </table>
            </div>
        </div>
    </div>

    <!-- Official Signature Block for Print -->
    <div class="row pt-5 mt-5 border-top text-center print-signature-block">
        <div class="col-4">
            <div class="border-top border-dark pt-1 small fw-bold">Prepared By / Cashier</div>
        </div>
        <div class="col-4">
            <div class="border-top border-dark pt-1 small fw-bold">Customer Signature</div>
        </div>
        <div class="col-4">
            <div class="border-top border-dark pt-1 small fw-bold">Authorized Signatory & Stamp</div>
        </div>
    </div>
</div>
@endsection
