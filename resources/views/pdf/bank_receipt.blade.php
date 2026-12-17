<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Bank Receipt #{{ $receipt->receipt_no }}</title>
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
        .receipt-title {
            text-align: right;
        }
        .receipt-badge {
            font-size: 18px;
            font-weight: bold;
            color: #2b6cb0;
            margin: 0;
            letter-spacing: 1px;
        }
        .receipt-no {
            font-size: 13px;
            font-weight: bold;
            color: #2c5282;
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
            padding: 10px 14px;
            margin-bottom: 15px;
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
            padding: 7px 8px;
            border: 1px solid #e2e8f0;
            font-size: 10px;
        }
        .items-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .text-success { color: #276749; }
        .text-danger { color: #c53030; }
        .amount-highlight {
            font-size: 14px;
            font-weight: bold;
            color: #2b6cb0;
        }
        .balance-box {
            background-color: #ebf8ff;
            border: 1px solid #bee3f8;
            padding: 8px 12px;
            border-radius: 4px;
            margin-top: 10px;
        }
        .signatures-table {
            margin-top: 45px;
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
                </div>
            </td>
            <td style="width: 40%;" class="receipt-title">
                <div class="receipt-badge">BANK RECEIPT VOUCHER</div>
                <div class="receipt-no">#{{ $receipt->receipt_no }}</div>
                <div class="company-meta" style="margin-top: 6px;">
                    <strong>Date:</strong> {{ date('d M Y', strtotime($receipt->receipt_date)) }}<br>
                    <strong>Bank Account:</strong> {{ $receipt->account_name }}<br>
                    @if(!empty($receipt->bank_name))
                        <strong>Bank:</strong> {{ $receipt->bank_name }}
                        @if(!empty($receipt->account_number)) ({{ $receipt->account_number }}) @endif
                        <br>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    <div class="divider"></div>

    <!-- Receipt Details Box -->
    <div class="info-box">
        <table style="width: 100%;">
            <tr>
                <td style="width: 60%;">
                    <div style="font-size: 10px; color: #718096; text-transform: uppercase; font-weight: bold;">Received From (Party / Customer):</div>
                    <div style="font-size: 13px; font-weight: bold; color: #1a202c; margin-top: 2px;">{{ $customerName }}</div>
                    @if(!empty($customerPhone))
                        <div style="font-size: 10px; color: #4a5568; margin-top: 2px;">Phone: <strong>{{ $customerPhone }}</strong></div>
                    @endif
                </td>
                <td style="width: 40%; text-align: right;">
                    <div style="font-size: 10px; color: #718096; text-transform: uppercase; font-weight: bold;">Total Amount Received:</div>
                    <div class="amount-highlight">PKR {{ number_format((float)$receipt->amount, 2) }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Particulars / Line Items Table -->
    <table class="items-table">
        <thead>
            <tr>
                <th style="width: 8%;" class="text-center">#</th>
                <th style="width: 42%;">Received From Party</th>
                <th style="width: 30%;">Particulars / Description</th>
                <th style="width: 20%;" class="text-right">Amount (PKR)</th>
            </tr>
        </thead>
        <tbody>
            @if(count($items) > 0)
                @foreach($items as $idx => $item)
                    <tr>
                        <td class="text-center">{{ $idx + 1 }}</td>
                        <td>
                            <strong>{{ $item->party_name ?? $customerName }}</strong>
                            <span style="font-size: 9px; color: #718096;">({{ strtoupper($item->party_type ?? 'customer') }})</span>
                        </td>
                        <td>{{ $item->notes ?: ($receipt->notes ?: 'Bank payment received') }}</td>
                        <td class="text-right fw-bold text-success">PKR {{ number_format((float)$item->amount, 2) }}</td>
                    </tr>
                @endforeach
            @else
                <tr>
                    <td class="text-center">1</td>
                    <td><strong>{{ $customerName }}</strong></td>
                    <td>{{ $receipt->notes ?: 'Bank payment received' }}</td>
                    <td class="text-right fw-bold text-success">PKR {{ number_format((float)$receipt->amount, 2) }}</td>
                </tr>
            @endif
        </tbody>
        <tfoot>
            <tr style="background-color: #f7fafc; font-weight: bold;">
                <td colspan="3" class="text-right" style="font-size: 11px; padding: 6px 8px;">Total Bank Amount:</td>
                <td class="text-right text-success" style="font-size: 12px; padding: 6px 8px;">PKR {{ number_format((float)$receipt->amount, 2) }}</td>
            </tr>
        </tfoot>
    </table>

    @if(!empty($receipt->notes))
        <div style="font-size: 10px; color: #4a5568; margin-bottom: 10px;">
            <strong>Voucher Remarks:</strong> {{ $receipt->notes }}
        </div>
    @endif

    <!-- Customer Ledger Balance Status -->
    @if($hasCustomer)
        <div class="balance-box">
            <table style="width: 100%;">
                <tr>
                    <td style="font-size: 11px;">
                        <strong>Updated Ledger Balance:</strong>
                        @if($ledgerBalance > 0)
                            Remaining Balance Due: <strong class="text-danger">PKR {{ number_format($ledgerBalance, 2) }} (Receivable)</strong>
                        @elseif($ledgerBalance < 0)
                            Advance Balance Available: <strong class="text-success">PKR {{ number_format(abs($ledgerBalance), 2) }} (Credit)</strong>
                        @else
                            Account Status: <strong class="text-success">PKR 0.00 (Fully Settled)</strong>
                        @endif
                    </td>
                </tr>
            </table>
        </div>
    @endif

    <!-- Signatures -->
    <table class="signatures-table">
        <tr>
            <td style="width: 33%;">
                <div class="sign-line">Prepared By</div>
            </td>
            <td style="width: 34%;">
                <div class="sign-line">Verified By</div>
            </td>
            <td style="width: 33%;">
                <div class="sign-line">Authorized Signature</div>
            </td>
        </tr>
    </table>

    <div class="footer-note">
        Thank you for your payment! This is an official computer-generated receipt issued by Hissab Business Management & Accounting System.
    </div>

</body>
</html>
