<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade as PDF;

class PdfService
{
    /**
     * Get Base64 encoded logo for Dompdf rendering
     */
    public static function getBase64Logo(?string $tenantLogo = null): ?string
    {
        $path = null;

        if (!empty($tenantLogo)) {
            $possiblePath = public_path($tenantLogo);
            if (file_exists($possiblePath)) {
                $path = $possiblePath;
            }
        }

        if (!$path) {
            $defaultLogo = public_path('images/hissab-logo-transparent.png');
            if (file_exists($defaultLogo)) {
                $path = $defaultLogo;
            }
        }

        if ($path && file_exists($path)) {
            $type = pathinfo($path, PATHINFO_EXTENSION);
            $data = file_get_contents($path);
            return 'data:image/' . $type . ';base64,' . base64_encode($data);
        }

        return null;
    }

    /**
     * Generate secure HMAC token for public PDF receipt access via WhatsApp
     */
    public static function generatePublicToken(string $type, int $id, int $tenantId): string
    {
        $key = config('app.key') ?: 'hissab_secret_key';
        return substr(hash_hmac('sha256', "{$type}:{$id}:{$tenantId}", $key), 0, 16);
    }

    /**
     * Verify HMAC token for public PDF receipt access
     */
    public static function verifyPublicToken(string $type, int $id, int $tenantId, string $token): bool
    {
        $expected = self::generatePublicToken($type, $id, $tenantId);
        return hash_equals($expected, $token);
    }

    /**
     * Generate Sales Invoice PDF instance
     */
    public static function getSalePdf(int $saleId, int $tenantId)
    {
        $sale = DB::table('sales as s')
            ->join('customers as c', 's.customer_id', '=', 'c.id')
            ->leftJoin('branches as b', 's.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 's.created_by', '=', 'u.id')
            ->where('s.id', $saleId)
            ->where('s.tenant_id', $tenantId)
            ->select('s.*', 'c.name as customer_name', 'c.phone as customer_phone', 'c.address as customer_address', 'c.customer_code', 'b.name as branch_name', 'u.name as cashier_name')
            ->first();

        if (!$sale) {
            return null;
        }

        $items = DB::table('sale_items as si')
            ->join('products as p', 'si.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('si.sale_id', $saleId)
            ->select('si.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $logoBase64 = self::getBase64Logo($tenant->logo ?? null);

        $ledgerBalance = (float)(DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $sale->customer_id)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->value('balance') ?? 0.00);

        return PDF::loadView('pdf.sale_invoice', compact('sale', 'items', 'tenant', 'logoBase64', 'ledgerBalance'))
            ->setPaper('a4', 'portrait');
    }

    /**
     * Generate Cash Receipt Voucher PDF instance
     */
    public static function getCashReceiptPdf(int $receiptId, int $tenantId)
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

        $hasCustomer = false;
        $ledgerBalance = 0.00;
        if ($customerId) {
            $cust = DB::table('customers')->where('id', $customerId)->first();
            if ($cust) {
                $hasCustomer = true;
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
        $logoBase64 = self::getBase64Logo($tenant->logo ?? null);

        return PDF::loadView('pdf.cash_receipt', compact('receipt', 'items', 'tenant', 'logoBase64', 'customerName', 'customerPhone', 'hasCustomer', 'ledgerBalance'))
            ->setPaper('a4', 'portrait');
    }

    /**
     * Generate Bank Receipt Voucher PDF instance
     */
    public static function getBankReceiptPdf(int $receiptId, int $tenantId)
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

        $hasCustomer = false;
        $ledgerBalance = 0.00;
        if ($customerId) {
            $cust = DB::table('customers')->where('id', $customerId)->first();
            if ($cust) {
                $hasCustomer = true;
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
        $logoBase64 = self::getBase64Logo($tenant->logo ?? null);

        return PDF::loadView('pdf.bank_receipt', compact('receipt', 'items', 'tenant', 'logoBase64', 'customerName', 'customerPhone', 'hasCustomer', 'ledgerBalance'))
            ->setPaper('a4', 'portrait');
    }

    /**
     * Generate Sale Return / Credit Note PDF instance
     */
    public static function getSaleReturnPdf(int $returnId, int $tenantId)
    {
        $return = DB::table('sale_returns as sr')
            ->join('customers as c', 'sr.customer_id', '=', 'c.id')
            ->leftJoin('branches as b', 'sr.branch_id', '=', 'b.id')
            ->leftJoin('users as u', 'sr.created_by', '=', 'u.id')
            ->where('sr.id', $returnId)
            ->where('sr.tenant_id', $tenantId)
            ->select('sr.*', 'c.name as customer_name', 'c.phone as customer_phone', 'c.address as customer_address', 'c.customer_code', 'b.name as branch_name', 'u.name as cashier_name')
            ->first();

        if (!$return) {
            return null;
        }

        $items = DB::table('sale_return_items as sri')
            ->join('products as p', 'sri.product_id', '=', 'p.id')
            ->leftJoin('units as u', 'p.unit_id', '=', 'u.id')
            ->where('sri.sale_return_id', $returnId)
            ->select('sri.*', 'p.name as product_name', 'p.sku', 'u.short_name as unit_short_name')
            ->get();

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();
        $logoBase64 = self::getBase64Logo($tenant->logo ?? null);

        $ledgerBalance = (float)(DB::table('customer_ledger')
            ->where('tenant_id', $tenantId)
            ->where('customer_id', $return->customer_id)
            ->selectRaw('COALESCE(SUM(debit) - SUM(credit), 0) as balance')
            ->value('balance') ?? 0.00);

        return PDF::loadView('pdf.sale_return', compact('return', 'items', 'tenant', 'logoBase64', 'ledgerBalance'))
            ->setPaper('a4', 'portrait');
    }
}
