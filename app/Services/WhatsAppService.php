<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\PdfService;

class WhatsAppService
{
    /**
     * Normalize a phone number for WhatsApp international URL (e.g. 923001234567)
     */
    public static function formatPhoneNumber(?string $phone): string
    {
        if (empty($phone)) {
            return '';
        }

        // Keep digits only
        $digits = preg_replace('/[^0-9]/', '', $phone);

        // Strip leading double zeroes (e.g. 0092...)
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }

        // Pakistani local standard: 03001234567 (11 digits) -> 923001234567
        if (str_starts_with($digits, '0') && strlen($digits) === 11) {
            $digits = '92' . substr($digits, 1);
        }
        // 10 digits starting with 3 (e.g. 3001234567) -> 923001234567
        elseif (strlen($digits) === 10 && str_starts_with($digits, '3')) {
            $digits = '92' . $digits;
        }

        return $digits;
    }

    /**
     * Generate universal WhatsApp URL
     */
    public static function getWhatsAppUrl(?string $phone, string $message): string
    {
        $cleanPhone = self::formatPhoneNumber($phone);
        if (!empty($cleanPhone)) {
            return 'https://wa.me/' . $cleanPhone . '?text=' . rawurlencode($message);
        }
        return 'https://wa.me/?text=' . rawurlencode($message);
    }

    /**
     * Build receipt message and WhatsApp URL for a Sales Invoice
     */
    public static function getSaleInvoiceReceipt(int $saleId, int $tenantId): ?array
    {
        $sale = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->leftJoin('branches as b', 's.branch_id', '=', 'b.id')
            ->where('s.id', $saleId)
            ->where('s.tenant_id', $tenantId)
            ->select('s.*', 'c.name as customer_name', 'c.phone as customer_phone', 'c.customer_code', 'b.name as branch_name')
            ->first();

        if (!$sale) {
            return null;
        }

        $items = DB::table('sale_items as si')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('si.sale_id', $saleId)
            ->select('si.*', 'p.name as product_name', 'u.short_name as unit_short_name')
            ->get();

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $businessName = $tenant->name ?? 'Hissab Business';
        $businessPhone = $tenant->phone ?? '';
        $businessAddress = $tenant->address ?? '';

        // Current Customer Ledger Balance
        $ledgerBalance = (float)(DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $sale->customer_id)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->value('balance') ?? 0.00);

        $lines = [];
        $lines[] = "🧾 *SALES INVOICE*";
        $lines[] = "*{$businessName}*";
        if (!empty($businessAddress)) {
            $lines[] = "📍 " . $businessAddress;
        }
        $lines[] = "────────────────────────";
        $lines[] = "• *Invoice #:* {$sale->invoice_no}";
        $lines[] = "• *Date:* " . date('d M Y', strtotime($sale->sale_date));
        $lines[] = "• *Customer:* {$sale->customer_name}" . (!empty($sale->customer_code) ? " ({$sale->customer_code})" : "");
        $lines[] = "────────────────────────";
        $lines[] = "*ITEMS:*";

        foreach ($items as $idx => $item) {
            $num = $idx + 1;
            $unit = !empty($item->unit_short_name) ? " " . $item->unit_short_name : "";
            $qty = (float)$item->quantity;
            $rate = number_format((float)$item->unit_price, 2);
            $total = number_format((float)($item->subtotal ?? ($qty * (float)$item->unit_price)), 2);
            $lines[] = "{$num}. *{$item->product_name}*";
            $lines[] = "    Qty: {$qty}{$unit} @ PKR {$rate} = *PKR {$total}*";
        }

        $lines[] = "────────────────────────";
        $lines[] = "• *Subtotal:* PKR " . number_format((float)($sale->subtotal ?? 0.00), 2);
        if ((float)$sale->discount_amount > 0) {
            $lines[] = "• *Discount:* -PKR " . number_format((float)$sale->discount_amount, 2);
        }
        if ((float)$sale->tax_amount > 0) {
            $lines[] = "• *Tax:* +PKR " . number_format((float)$sale->tax_amount, 2);
        }
        $lines[] = "• *Total Payable:* *PKR " . number_format((float)($sale->net_amount ?? 0.00), 2) . "*";
        $lines[] = "• *Paid Amount:* PKR " . number_format((float)$sale->paid_amount, 2);
        $lines[] = "• *Balance Due:* *PKR " . number_format((float)$sale->due_amount, 2) . "*";
        $lines[] = "────────────────────────";

        if ($ledgerBalance > 0) {
            $lines[] = "💼 *Total Account Balance:* PKR " . number_format($ledgerBalance, 2) . " (Receivable)";
        } elseif ($ledgerBalance < 0) {
            $lines[] = "💼 *Total Account Balance:* PKR " . number_format(abs($ledgerBalance), 2) . " (Advance / Credit)";
        } else {
            $lines[] = "💼 *Total Account Balance:* PKR 0.00 (Cleared)";
        }

        $token = PdfService::generatePublicToken('sale', $sale->id, $tenantId);
        $publicPdfUrl = route('public.receipt.pdf', ['type' => 'sale', 'id' => $sale->id, 'token' => $token, 'tenant_id' => $tenantId]);
        $pdfDownloadUrl = route('tenant.receipt.pdf', ['type' => 'sale', 'id' => $sale->id, 'download' => 1]);

        $lines[] = "────────────────────────";
        $lines[] = "📄 *Official PDF Invoice:*";
        $lines[] = $publicPdfUrl;

        $lines[] = "────────────────────────";
        $lines[] = "Thank you for shopping with us! 🙏";
        if (!empty($businessPhone)) {
            $lines[] = "📞 Helpline: " . $businessPhone;
        }

        $message = implode("\n", $lines);
        $formattedPhone = self::formatPhoneNumber($sale->customer_phone);

        return [
            'type' => 'sale',
            'id' => $sale->id,
            'title' => 'Sales Invoice #' . $sale->invoice_no,
            'customer_name' => $sale->customer_name,
            'phone' => $sale->customer_phone ?? '',
            'formatted_phone' => $formattedPhone,
            'pdf_download_url' => $pdfDownloadUrl,
            'public_pdf_url' => $publicPdfUrl,
            'message' => $message,
            'whatsapp_url' => self::getWhatsAppUrl($sale->customer_phone, $message),
        ];
    }

    /**
     * Build receipt message and WhatsApp URL for a Cash Receipt Voucher (CRV)
     */
    public static function getCashReceiptVoucher(int $receiptId, int $tenantId): ?array
    {
        $receipt = DB::table('cash_receipts as cr')
            ->leftJoin('accounts as a', 'cr.account_id', '=', 'a.id')
            ->where('cr.id', $receiptId)
            ->where('cr.tenant_id', $tenantId)
            ->select('cr.*', 'a.account_name')
            ->first();

        if (!$receipt) {
            return null;
        }

        // Determine customer information
        $items = DB::table('cash_receipt_items')->where('cash_receipt_id', $receiptId)->get();
        $customerId = null;
        $customerName = $receipt->party_name ?? 'Customer';
        $customerPhone = '';

        if ($receipt->party_type === 'customer' && !empty($receipt->party_id)) {
            $customerId = $receipt->party_id;
        } else {
            foreach ($items as $it) {
                if ($it->party_type === 'customer' && !empty($it->party_id)) {
                    $customerId = $it->party_id;
                    $customerName = $it->party_name;
                    break;
                }
            }
        }

        $ledgerBalance = 0.00;
        if ($customerId) {
            $cust = DB::table('customers')->where('id', $customerId)->first();
            if ($cust) {
                $customerName = $cust->name;
                $customerPhone = $cust->phone;
                $ledgerBalance = (float)(DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $customerId)
                    ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
                    ->value('balance') ?? 0.00);
            }
        }

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $businessName = $tenant->name ?? 'Hissab Business';
        $businessPhone = $tenant->phone ?? '';

        $lines = [];
        $lines[] = "🧾 *PAYMENT RECEIPT (CASH)*";
        $lines[] = "*{$businessName}*";
        $lines[] = "────────────────────────";
        $lines[] = "• *Receipt #:* {$receipt->receipt_no}";
        $lines[] = "• *Date:* " . date('d M Y', strtotime($receipt->receipt_date));
        $lines[] = "• *Received From:* {$customerName}";
        $lines[] = "────────────────────────";
        $lines[] = "• *Amount Received:* *PKR " . number_format((float)$receipt->amount, 2) . "*";
        $lines[] = "• *Payment Mode:* Cash (" . ($receipt->account_name ?? 'Cash Counter') . ")";
        if (!empty($receipt->notes)) {
            $lines[] = "• *Remarks:* " . $receipt->notes;
        }
        $lines[] = "────────────────────────";

        if ($customerId) {
            if ($ledgerBalance > 0) {
                $lines[] = "💼 *Updated Ledger Balance:* PKR " . number_format($ledgerBalance, 2) . " (Remaining Due)";
            } elseif ($ledgerBalance < 0) {
                $lines[] = "💼 *Updated Ledger Balance:* PKR " . number_format(abs($ledgerBalance), 2) . " (Advance)";
            } else {
                $lines[] = "💼 *Updated Ledger Balance:* PKR 0.00 (Fully Settled)";
            }
            $lines[] = "────────────────────────";
        }

        $token = PdfService::generatePublicToken('cash_receipt', $receipt->id, $tenantId);
        $publicPdfUrl = route('public.receipt.pdf', ['type' => 'cash_receipt', 'id' => $receipt->id, 'token' => $token, 'tenant_id' => $tenantId]);
        $pdfDownloadUrl = route('tenant.receipt.pdf', ['type' => 'cash_receipt', 'id' => $receipt->id, 'download' => 1]);

        $lines[] = "📄 *Official PDF Receipt:*";
        $lines[] = $publicPdfUrl;
        $lines[] = "────────────────────────";

        $lines[] = "Payment received with thanks! 🙏";
        if (!empty($businessPhone)) {
            $lines[] = "📞 " . $businessPhone;
        }

        $message = implode("\n", $lines);
        $formattedPhone = self::formatPhoneNumber($customerPhone);

        return [
            'type' => 'cash_receipt',
            'id' => $receipt->id,
            'title' => 'Cash Receipt #' . $receipt->receipt_no,
            'customer_name' => $customerName,
            'phone' => $customerPhone,
            'formatted_phone' => $formattedPhone,
            'pdf_download_url' => $pdfDownloadUrl,
            'public_pdf_url' => $publicPdfUrl,
            'message' => $message,
            'whatsapp_url' => self::getWhatsAppUrl($customerPhone, $message),
        ];
    }

    /**
     * Build receipt message and WhatsApp URL for a Bank Receipt Voucher (BRV)
     */
    public static function getBankReceiptVoucher(int $receiptId, int $tenantId): ?array
    {
        $receipt = DB::table('bank_receipts as br')
            ->leftJoin('accounts as a', 'br.account_id', '=', 'a.id')
            ->where('br.id', $receiptId)
            ->where('br.tenant_id', $tenantId)
            ->select('br.*', 'a.account_name', 'a.bank_name', 'a.account_number')
            ->first();

        if (!$receipt) {
            return null;
        }

        $items = DB::table('bank_receipt_items')->where('bank_receipt_id', $receiptId)->get();
        $customerId = null;
        $customerName = $receipt->party_name ?? 'Customer';
        $customerPhone = '';

        if ($receipt->party_type === 'customer' && !empty($receipt->party_id)) {
            $customerId = $receipt->party_id;
        } else {
            foreach ($items as $it) {
                if ($it->party_type === 'customer' && !empty($it->party_id)) {
                    $customerId = $it->party_id;
                    $customerName = $it->party_name;
                    break;
                }
            }
        }

        $ledgerBalance = 0.00;
        if ($customerId) {
            $cust = DB::table('customers')->where('id', $customerId)->first();
            if ($cust) {
                $customerName = $cust->name;
                $customerPhone = $cust->phone;
                $ledgerBalance = (float)(DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $customerId)
                    ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
                    ->value('balance') ?? 0.00);
            }
        }

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $businessName = $tenant->name ?? 'Hissab Business';
        $businessPhone = $tenant->phone ?? '';

        $lines = [];
        $lines[] = "🧾 *PAYMENT RECEIPT (BANK)*";
        $lines[] = "*{$businessName}*";
        $lines[] = "────────────────────────";
        $lines[] = "• *Receipt #:* {$receipt->receipt_no}";
        $lines[] = "• *Date:* " . date('d M Y', strtotime($receipt->receipt_date));
        $lines[] = "• *Received From:* {$customerName}";
        $lines[] = "────────────────────────";
        $lines[] = "• *Amount Received:* *PKR " . number_format((float)$receipt->amount, 2) . "*";
        $bankTitle = $receipt->account_name ?? 'Bank Account';
        if (!empty($receipt->bank_name)) {
            $bankTitle .= " ({$receipt->bank_name})";
        }
        $lines[] = "• *Bank Deposit:* " . $bankTitle;
        if (!empty($receipt->notes)) {
            $lines[] = "• *Remarks:* " . $receipt->notes;
        }
        $lines[] = "────────────────────────";

        if ($customerId) {
            if ($ledgerBalance > 0) {
                $lines[] = "💼 *Updated Ledger Balance:* PKR " . number_format($ledgerBalance, 2) . " (Remaining Due)";
            } elseif ($ledgerBalance < 0) {
                $lines[] = "💼 *Updated Ledger Balance:* PKR " . number_format(abs($ledgerBalance), 2) . " (Advance)";
            } else {
                $lines[] = "💼 *Updated Ledger Balance:* PKR 0.00 (Fully Settled)";
            }
            $lines[] = "────────────────────────";
        }

        $token = PdfService::generatePublicToken('bank_receipt', $receipt->id, $tenantId);
        $publicPdfUrl = route('public.receipt.pdf', ['type' => 'bank_receipt', 'id' => $receipt->id, 'token' => $token, 'tenant_id' => $tenantId]);
        $pdfDownloadUrl = route('tenant.receipt.pdf', ['type' => 'bank_receipt', 'id' => $receipt->id, 'download' => 1]);

        $lines[] = "📄 *Official PDF Receipt:*";
        $lines[] = $publicPdfUrl;
        $lines[] = "────────────────────────";

        $lines[] = "Payment received with thanks! 🙏";
        if (!empty($businessPhone)) {
            $lines[] = "📞 " . $businessPhone;
        }

        $message = implode("\n", $lines);
        $formattedPhone = self::formatPhoneNumber($customerPhone);

        return [
            'type' => 'bank_receipt',
            'id' => $receipt->id,
            'title' => 'Bank Receipt #' . $receipt->receipt_no,
            'customer_name' => $customerName,
            'phone' => $customerPhone,
            'formatted_phone' => $formattedPhone,
            'pdf_download_url' => $pdfDownloadUrl,
            'public_pdf_url' => $publicPdfUrl,
            'message' => $message,
            'whatsapp_url' => self::getWhatsAppUrl($customerPhone, $message),
        ];
    }

    /**
     * Build receipt message and WhatsApp URL for a Sale Return
     */
    public static function getSaleReturnReceipt(int $returnId, int $tenantId): ?array
    {
        $return = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->where('sr.id', $returnId)
            ->where('sr.tenant_id', $tenantId)
            ->select('sr.*', 'c.name as customer_name', 'c.phone as customer_phone')
            ->first();

        if (!$return) {
            return null;
        }

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $businessName = $tenant->name ?? 'Hissab Business';
        $businessPhone = $tenant->phone ?? '';

        $ledgerBalance = (float)(DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $return->customer_id)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->value('balance') ?? 0.00);

        $lines = [];
        $lines[] = "🧾 *SALE RETURN / CREDIT NOTE*";
        $lines[] = "*{$businessName}*";
        $lines[] = "────────────────────────";
        $lines[] = "• *Return #:* {$return->return_no}";
        $lines[] = "• *Date:* " . date('d M Y', strtotime($return->return_date));
        $lines[] = "• *Customer:* {$return->customer_name}";
        $lines[] = "────────────────────────";
        $lines[] = "• *Return Total:* *PKR " . number_format((float)($return->net_amount ?? $return->final_amount ?? 0.00), 2) . "*";
        $lines[] = "• *Refunded / Paid:* PKR " . number_format((float)($return->refunded_amount ?? $return->paid_amount ?? 0.00), 2);
        $lines[] = "────────────────────────";

        if ($ledgerBalance > 0) {
            $lines[] = "💼 *Updated Ledger Balance:* PKR " . number_format($ledgerBalance, 2) . " (Receivable)";
        } elseif ($ledgerBalance < 0) {
            $lines[] = "💼 *Updated Ledger Balance:* PKR " . number_format(abs($ledgerBalance), 2) . " (Advance / Credit)";
        } else {
            $lines[] = "💼 *Updated Ledger Balance:* PKR 0.00 (Cleared)";
        }

        $token = PdfService::generatePublicToken('sale_return', $return->id, $tenantId);
        $publicPdfUrl = route('public.receipt.pdf', ['type' => 'sale_return', 'id' => $return->id, 'token' => $token, 'tenant_id' => $tenantId]);
        $pdfDownloadUrl = route('tenant.receipt.pdf', ['type' => 'sale_return', 'id' => $return->id, 'download' => 1]);

        $lines[] = "────────────────────────";
        $lines[] = "📄 *Official Credit Note PDF:*";
        $lines[] = $publicPdfUrl;

        $lines[] = "────────────────────────";
        $lines[] = "Return processed successfully.";
        if (!empty($businessPhone)) {
            $lines[] = "📞 " . $businessPhone;
        }

        $message = implode("\n", $lines);
        $formattedPhone = self::formatPhoneNumber($return->customer_phone);

        return [
            'type' => 'sale_return',
            'id' => $return->id,
            'title' => 'Sale Return #' . $return->return_no,
            'customer_name' => $return->customer_name,
            'phone' => $return->customer_phone,
            'formatted_phone' => $formattedPhone,
            'pdf_download_url' => $pdfDownloadUrl,
            'public_pdf_url' => $publicPdfUrl,
            'message' => $message,
            'whatsapp_url' => self::getWhatsAppUrl($return->customer_phone, $message),
        ];
    }
}
