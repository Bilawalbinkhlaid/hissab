<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\WhatsAppService;
use App\Services\PdfService;

class WhatsAppController extends Controller
{
    /**
     * Get pre-formatted WhatsApp receipt preview JSON
     */
    public function preview(Request $request)
    {
        $request->validate([
            'type' => 'required|in:sale,cash_receipt,bank_receipt,sale_return',
            'id' => 'required|integer',
        ]);

        $tenantId = active_tenant_id();
        $type = $request->query('type');
        $id = (int)$request->query('id');

        $data = null;
        switch ($type) {
            case 'sale':
                $data = WhatsAppService::getSaleInvoiceReceipt($id, $tenantId);
                break;
            case 'cash_receipt':
                $data = WhatsAppService::getCashReceiptVoucher($id, $tenantId);
                break;
            case 'bank_receipt':
                $data = WhatsAppService::getBankReceiptVoucher($id, $tenantId);
                break;
            case 'sale_return':
                $data = WhatsAppService::getSaleReturnReceipt($id, $tenantId);
                break;
        }

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Receipt details not found or party does not exist.'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'receipt' => $data
        ]);
    }

    /**
     * Download or view PDF for authenticated tenant users
     */
    public function downloadPdf(Request $request, string $type, int $id)
    {
        $tenantId = active_tenant_id();
        return $this->renderPdf($type, $id, $tenantId, $request->boolean('download', false));
    }

    /**
     * Public PDF view for customers via WhatsApp link (secured with HMAC token)
     */
    public function publicDownloadPdf(Request $request, string $type, int $id)
    {
        $token = $request->query('token', '');
        $tenantId = (int)$request->query('tenant_id');

        if (!$tenantId) {
            $table = ($type === 'sale') ? 'sales' : (($type === 'cash_receipt') ? 'cash_receipts' : (($type === 'bank_receipt') ? 'bank_receipts' : 'sale_returns'));
            $record = DB::table($table)->where('id', $id)->first();
            if ($record) {
                $tenantId = (int)$record->tenant_id;
            }
        }

        if (!$tenantId || !PdfService::verifyPublicToken($type, $id, $tenantId, $token)) {
            abort(403, 'Invalid or expired receipt access token.');
        }

        return $this->renderPdf($type, $id, $tenantId, $request->boolean('download', false));
    }

    /**
     * Internal renderer for Dompdf document
     */
    protected function renderPdf(string $type, int $id, int $tenantId, bool $forceDownload = false)
    {
        $pdf = null;
        $filename = "Receipt_{$id}.pdf";

        switch ($type) {
            case 'sale':
                $pdf = PdfService::getSalePdf($id, $tenantId);
                $sale = DB::table('sales')->where('id', $id)->where('tenant_id', $tenantId)->first();
                $filename = "Sales_Invoice_" . ($sale->invoice_no ?? $id) . ".pdf";
                break;
            case 'cash_receipt':
                $pdf = PdfService::getCashReceiptPdf($id, $tenantId);
                $receipt = DB::table('cash_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                $filename = "Cash_Receipt_" . ($receipt->receipt_no ?? $id) . ".pdf";
                break;
            case 'bank_receipt':
                $pdf = PdfService::getBankReceiptPdf($id, $tenantId);
                $receipt = DB::table('bank_receipts')->where('id', $id)->where('tenant_id', $tenantId)->first();
                $filename = "Bank_Receipt_" . ($receipt->receipt_no ?? $id) . ".pdf";
                break;
            case 'sale_return':
                $pdf = PdfService::getSaleReturnPdf($id, $tenantId);
                $return = DB::table('sale_returns')->where('id', $id)->where('tenant_id', $tenantId)->first();
                $filename = "Sale_Return_" . ($return->return_no ?? $id) . ".pdf";
                break;
        }

        if (!$pdf) {
            abort(404, 'Receipt not found.');
        }

        if ($forceDownload) {
            return $pdf->download($filename);
        }

        return $pdf->stream($filename);
    }
}
