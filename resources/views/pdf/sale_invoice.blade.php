<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice #{{ $sale->invoice_no }}</title>
    <style>
        @page {
            margin: 25px 30px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #333;
            line-height: 1.4;
            margin: 0;
            padding: 0;
        }
        .header-table, .meta-table, .items-table, .totals-table, .signatures-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table td {
            vertical-align: top;
        }
        .company-logo {
            max-height: 55px;
            width: auto;
        }
        .company-name {
            font-size: 18px;
            font-weight: bold;
            color: #1a365d;
            margin: 0;
            text-transform: uppercase;
        }
        .company-meta {
            font-size: 10px;
            color: #555;
            margin-top: 3px;
        }
        .invoice-title {
            text-align: right;
        }
        .invoice-badge {
            font-size: 20px;
            font-weight: bold;
            color: #2b6cb0;
            margin: 0;
            letter-spacing: 1px;
        }
        .invoice-no {
            font-size: 13px;
            font-weight: bold;
            color: #c53030;
            margin-top: 2px;
        }
        .divider {
            border-bottom: 2px solid #2b6cb0;
            margin: 10px 0 15px 0;
        }
        .info-box {
            background-color: #f7fafc;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            padding: 8px 12px;
            margin-bottom: 15px;
        }
        .info-box td {
            vertical-align: top;
        }
        .info-title {
            font-weight: bold;
            color: #4a5568;
            font-size: 10px;
            text-transform: uppercase;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 4px;
            margin-bottom: 4px;
        }
        .items-table {
            margin-bottom: 15px;
        }
        .items-table th {
            background-color: #2b6cb0;
            color: #fff;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #2b6cb0;
        }
        .items-table td {
            padding: 6px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10px;
        }
        .items-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .text-danger { color: #c53030; }
        .text-success { color: #276749; }
        .totals-table td {
            padding: 4px 8px;
        }
        .totals-label {
            text-align: right;
            font-weight: bold;
            color: #4a5568;
            width: 75%;
        }
        .totals-value {
            text-align: right;
            font-weight: bold;
            width: 25%;
        }
        .balance-box {
            background-color: #ebf8ff;
            border: 1px solid #bee3f8;
            padding: 8px 12px;
            border-radius: 4px;
            margin-top: 10px;
        }
        .signatures-table {
            margin-top: 40px;
        }
        .signatures-table td {
            text-align: center;
            vertical-align: bottom;
            padding: 0 15px;
        }
        .sign-line {
            border-top: 1px solid #718096;
            padding-top: 5px;
            font-size: 9px;
            font-weight: bold;
            color: #4a5568;
            text-transform: uppercase;
        }
        .footer-note {
            margin-top: 30px;
            text-align: center;
            font-size: 9px;
            color: #718096;
            border-top: 1px dashed #cbd5e0;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td style="width: 60%;">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" class="company-logo" alt="Logo"><br>
                @endif
                <div class="company-name">{{ $tenant->name ?? 'Hissab Business' }}</div>
                <div class="company-meta">
                    @if(!empty($tenant->address)) {{ $tenant->address }}<br> @endif
                    @if(!empty($tenant->phone)) Phone: {{ $tenant->phone }} @endif
                    @if(!empty($tenant->email)) | Email: {{ $tenant->email }} @endif
                    @if(!empty($tenant->tax_number)) <br>Tax / NTN / STRN: {{ $tenant->tax_number }} @endif
                </div>
            </td>
            <td style="width: 40%;" class="invoice-title">
                <div class="invoice-badge">SALES INVOICE</div>
                <div class="invoice-no">#{{ $sale->invoice_no }}</div>
                <div class="company-meta" style="margin-top: 6px;">
                    <strong>Date:</strong> {{ date('d M Y', strtotime($sale->sale_date)) }}<br>
                    <strong>Branch:</strong> {{ $sale->branch_name ?? 'Main Branch' }}<br>
                    @if(!empty($sale->cashier_name))
                        <strong>Cashier:</strong> {{ $sale->cashier_name }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Customer Details -->
    <div class="info-box">
        <table style="width: 100%;">
            <tr>
                <td style="width: 60%;">
                    <div class="info-title">Billed To (Customer):</div>
                    <div style="font-size: 12px; font-weight: bold; color: #1a202c;">{{ $sale->customer_name }}</div>
                    @if(!empty($sale->customer_code))
                        <div style="color: #718096;">Code: {{ $sale->customer_code }}</div>
                    @endif
                    @if(!empty($sale->customer_phone))
                        <div>Phone: <strong>{{ $sale->customer_phone }}</strong></div>
                    @endif
                    @if(!empty($sale->customer_address))
                        <div>Address: {{ $sale->customer_address }}</div>
                    @endif
                </td>
                <td style="width: 40%;">
                    <div class="info-title">Invoice Summary:</div>
                    <div>Payment Status: 
                        <strong class="{{ $sale->payment_status === 'paid' ? 'text-success' : 'text-danger' }}">
                            {{ strtoupper($sale->payment_status ?? 'UNPAID') }}
                        </strong>
                    </div>
                    @if(!empty($sale->notes))
                        <div style="margin-top: 3px;">Notes: <em>{{ $sale->notes }}</em></div>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Line Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 45%;">Item Description</th>
                <th style="width: 15%;" class="text-center">Qty / Unit</th>
                <th style="width: 15%;" class="text-right">Unit Price (PKR)</th>
                <th style="width: 20%;" class="text-right">Subtotal (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @foreach($items as $idx => $item)
                @php
                    $qty = (float)$item->quantity;
                    $rate = (float)$item->unit_price;
                    $sub = (float)($item->subtotal ?? ($qty * $rate));
                @endphp
                <tr>
                    <td class="text-center">{{ $idx + 1 }}</td>
                    <td>
                        <strong>{{ $item->product_name }}</strong>
                        @if(!empty($item->sku))
                            <span style="color: #718096; font-size: 9px;">(SKU: {{ $item->sku }})</span>
                        @endif
                    </td>
                    <td class="text-center">{{ $qty }} {{ $item->unit_short_name ?? '' }}</td>
                    <td class="text-right">{{ number_format($rate, 2) }}</td>
                    <td class="text-right fw-bold">{{ number_format($sub, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals Table -->
    <table class="totals-table">
        <tr>
            <td class="totals-label">Subtotal:</td>
            <td class="totals-value">PKR {{ number_format((float)($sale->subtotal ?? 0.00), 2) }}</td>
        </tr>
        @if((float)$sale->discount_amount > 0)
            <tr>
                <td class="totals-label text-success">Discount:</td>
                <td class="totals-value text-success">- PKR {{ number_format((float)$sale->discount_amount, 2) }}</td>
            </tr>
        @endif
        @if((float)$sale->tax_amount > 0)
            <tr>
                <td class="totals-label">Tax:</td>
                <td class="totals-value">+ PKR {{ number_format((float)$sale->tax_amount, 2) }}</td>
            </tr>
        @endif
        <tr style="border-top: 1px solid #cbd5e0; border-bottom: 2px solid #2b6cb0;">
            <td class="totals-label" style="font-size: 13px; color: #1a365d;">Total Payable:</td>
            <td class="totals-value" style="font-size: 13px; color: #1a365d;">PKR {{ number_format((float)($sale->net_amount ?? 0.00), 2) }}</td>
        </tr>
        <tr>
            <td class="totals-label" style="color: #276749;">Amount Paid:</td>
            <td class="totals-value text-success">PKR {{ number_format((float)$sale->paid_amount, 2) }}</td>
        </tr>
        <tr>
            <td class="totals-label" style="color: #c53030;">Balance Due on Invoice:</td>
            <td class="totals-value text-danger">PKR {{ number_format((float)$sale->due_amount, 2) }}</td>
        </tr>
    </table>

    <!-- Customer Account Balance -->
    <div class="balance-box">
        <table style="width: 100%;">
            <tr>
                <td style="font-size: 11px;">
                    <strong>Customer Account Status:</strong>
                    @if($ledgerBalance > 0)
                        Net Outstanding Balance: <strong class="text-danger">PKR {{ number_format($ledgerBalance, 2) }} (Receivable)</strong>
                    @elseif($ledgerBalance < 0)
                        Advance / Credit Balance: <strong class="text-success">PKR {{ number_format(abs($ledgerBalance), 2) }} (Credit)</strong>
                    @else
                        Current Balance: <strong class="text-success">PKR 0.00 (All Cleared)</strong>
                    @endif
                </td>
            </tr>
        </table>
    </div>

    <!-- Signatures -->
    <table class="signatures-table">
        <tr>
            <td style="width: 33%;">
                <div class="sign-line">Prepared By</div>
            </td>
            <td style="width: 34%;">
                <div class="sign-line">Customer Signature</div>
            </td>
            <td style="width: 33%;">
                <div class="sign-line">Authorized Stamp / Sign</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Thank you for your business! This is a computer-generated invoice issued by Hissab Business Management & Accounting System.
    </div>

</body>
</html>
