<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Credit Note / Sale Return #{{ $return->return_no }}</title>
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
        .return-title {
            text-align: right;
        }
        .return-badge {
            font-size: 18px;
            font-weight: bold;
            color: #c53030;
            margin: 0;
            letter-spacing: 1px;
        }
        .return-no {
            font-size: 13px;
            font-weight: bold;
            color: #2c5282;
            margin-top: 2px;
        }
        .divider {
            border-bottom: 2px solid #c53030;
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
            background-color: #742a2a;
            color: #fff;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 6px 8px;
            text-align: left;
            border: 1px solid #742a2a;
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
        
        .totals-table {
            width: 50%;
            margin-left: auto;
            margin-bottom: 20px;
        }
        .totals-table td {
            padding: 4px 8px;
            border-bottom: 1px solid #edf2f7;
            font-size: 10px;
        }
        .totals-table tr.grand-total td {
            background-color: #fff5f5;
            font-weight: bold;
            font-size: 12px;
            color: #9b2c2c;
            border-top: 2px solid #e53e3e;
            border-bottom: 2px solid #e53e3e;
        }
        .ledger-box {
            background-color: #ebf8ff;
            border-left: 3px solid #3182ce;
            padding: 8px 12px;
            margin-bottom: 20px;
            font-size: 10px;
        }
        .signatures-table {
            margin-top: 30px;
        }
        .signatures-table td {
            text-align: center;
            font-size: 10px;
            color: #718096;
            padding: 0 20px;
        }
        .signature-line {
            border-top: 1px dashed #a0aec0;
            margin-top: 40px;
            padding-top: 5px;
        }
        .footer-note {
            text-align: center;
            margin-top: 25px;
            font-size: 9px;
            color: #a0aec0;
            border-top: 1px solid #edf2f7;
            padding-top: 8px;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td style="width: 55%;">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" class="company-logo" alt="Logo">
                @else
                    <h1 class="company-name">{{ $tenant->name ?? 'Hissab Business' }}</h1>
                @endif
                <div class="company-meta">
                    @if(!empty($tenant->address))
                        <div>{{ $tenant->address }}</div>
                    @endif
                    @if(!empty($tenant->phone))
                        <div>Phone: {{ $tenant->phone }} | Email: {{ $tenant->email ?? 'info@hissab.pk' }}</div>
                    @endif
                    @if(!empty($tenant->ntn))
                        <div>NTN/STRN: {{ $tenant->ntn }}</div>
                    @endif
                </div>
            </td>
            <td style="width: 45%;" class="return-title">
                <div class="return-badge">SALE RETURN / CREDIT NOTE</div>
                <div class="return-no">Return # {{ $return->return_no }}</div>
                <div style="font-size: 10px; color: #4a5568; margin-top: 4px;">
                    <strong>Date:</strong> {{ date('d M, Y', strtotime($return->return_date)) }}<br>
                    @if(!empty($return->branch_name))
                        <strong>Branch:</strong> {{ $return->branch_name }}<br>
                    @endif
                    @if(!empty($return->cashier_name))
                        <strong>Processed By:</strong> {{ $return->cashier_name }}
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Customer Information -->
    <table class="meta-table info-box">
        <tr>
            <td style="width: 100%;">
                <div class="info-title">Customer Details (Credit To)</div>
                <div style="font-size: 11px; font-weight: bold; color: #1a202c;">{{ $return->customer_name }}</div>
                @if(!empty($return->customer_code))
                    <div style="font-size: 9px; color: #718096;">Code: {{ $return->customer_code }}</div>
                @endif
                @if(!empty($return->customer_phone))
                    <div>Phone: {{ $return->customer_phone }}</div>
                @endif
                @if(!empty($return->customer_address))
                    <div>Address: {{ $return->customer_address }}</div>
                @endif
            </td>
        </tr>
    </table>

    <!-- Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 5%;" class="text-center">#</th>
                <th style="width: 45%;">Returned Item Description</th>
                <th style="width: 15%;" class="text-center">Quantity</th>
                <th style="width: 15%;" class="text-right">Unit Rate</th>
                <th style="width: 20%;" class="text-right">Total (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @forelse($items as $index => $item)
                @php
                    $qty = (float)($item->quantity ?? $item->return_qty ?? 0);
                    $rate = (float)($item->unit_price ?? 0);
                    $total = (float)($item->subtotal ?? ($qty * $rate));
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>
                        <strong style="color: #2d3748;">{{ $item->product_name }}</strong>
                        @if(!empty($item->sku))
                            <span style="color: #718096; font-size: 9px;">(SKU: {{ $item->sku }})</span>
                        @endif
                    </td>
                    <td class="text-center">
                        {{ number_format($qty, 2) }} {{ $item->unit_short_name ?? '' }}
                    </td>
                    <td class="text-right">{{ number_format($rate, 2) }}</td>
                    <td class="text-right fw-bold">{{ number_format($total, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="5" class="text-center" style="padding: 15px; color: #a0aec0;">No returned items recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Totals Table -->
    <table class="totals-table">
        <tr class="grand-total">
            <td>CREDIT NOTE TOTAL:</td>
            <td class="text-right">PKR {{ number_format((float)($return->net_amount ?? 0.00), 2) }}</td>
        </tr>
        <tr>
            <td>Amount Refunded / Paid:</td>
            <td class="text-right">PKR {{ number_format((float)($return->refunded_amount ?? 0.00), 2) }}</td>
        </tr>
        @if(!empty($return->reason))
            <tr>
                <td colspan="2" style="font-size: 9px; color: #4a5568; background-color: #fffaf0;">
                    <strong>Reason for Return:</strong> {{ $return->reason }}
                </td>
            </tr>
        @endif
    </table>

    <!-- Updated Ledger Status -->
    <div class="ledger-box">
        <strong>Customer Current Ledger Balance:</strong>
        @if($ledgerBalance > 0)
            <span style="color: #c53030; font-weight: bold;">PKR {{ number_format($ledgerBalance, 2) }} (Receivable)</span>
        @elseif($ledgerBalance < 0)
            <span style="color: #276749; font-weight: bold;">PKR {{ number_format(abs($ledgerBalance), 2) }} (Advance / Credit)</span>
        @else
            <span style="color: #4a5568; font-weight: bold;">PKR 0.00 (Fully Settled)</span>
        @endif
        <div style="font-size: 9px; color: #718096; margin-top: 2px;">
            This credit note has been adjusted in the customer ledger.
        </div>
    </div>

    <!-- Signatures -->
    <table class="signatures-table">
        <tr>
            <td style="width: 50%;">
                <div class="signature-line">Customer Signature / Received By</div>
            </td>
            <td style="width: 50%;">
                <div class="signature-line">Authorized Signatory / Store Stamp</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        This is a system generated credit note voucher powered by <strong>Hissab Business Management & Accounting</strong>.
    </div>

</body>
</html>
