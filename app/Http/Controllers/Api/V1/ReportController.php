<?php

namespace App\Http\Controllers\Api\V1;

use Illuminate\Http\Request;
use App\Http\Controllers\Tenant\ReportController as TenantReportController;

class ReportController extends BaseApiController
{
    private function runReport(Request $request, string $method, string $permission = 'reports.view')
    {
        $user = $this->getAuthUser($request);
        if (!$this->userHasPermission($user, $permission) && !$this->userHasPermission($user, 'reports.view')) {
            return $this->permissionDeniedResponse("view {$method} report");
        }

        $tenantController = new TenantReportController();
        $view = $tenantController->{$method}($request);
        $data = $view->getData();

        // Remove internal Laravel view keys if any
        unset($data['__env'], $data['app']);

        return $this->successResponse($data);
    }

    public function sales(Request $request)           { return $this->runReport($request, 'sales', 'reports.sales'); }
    public function purchases(Request $request)       { return $this->runReport($request, 'purchases', 'reports.purchases'); }
    public function stock(Request $request)           { return $this->runReport($request, 'stock', 'reports.stock'); }
    public function customerLedger(Request $request)  { return $this->runReport($request, 'customerLedger', 'reports.customer_ledger'); }
    public function vendorLedger(Request $request)    { return $this->runReport($request, 'vendorLedger', 'reports.vendor_ledger'); }
    public function cashBook(Request $request)        { return $this->runReport($request, 'cashBook', 'reports.view'); }
    public function bankBook(Request $request)        { return $this->runReport($request, 'bankBook', 'reports.view'); }
    public function profitLoss(Request $request)      { return $this->runReport($request, 'profitLoss', 'reports.profit_loss'); }
    public function receivables(Request $request)     { return $this->runReport($request, 'receivables', 'reports.customer_ledger'); }
    public function payables(Request $request)        { return $this->runReport($request, 'payables', 'reports.vendor_ledger'); }
    public function productLedger(Request $request)   { return $this->runReport($request, 'productLedger', 'reports.stock'); }
    public function expenseSummary(Request $request)  { return $this->runReport($request, 'expenseSummary', 'reports.view'); }
    public function expenseHead(Request $request)     { return $this->runReport($request, 'expenseHead', 'reports.view'); }
    public function expenses(Request $request)        { return $this->runReport($request, 'expenses', 'reports.view'); }
    public function incomes(Request $request)         { return $this->runReport($request, 'incomes', 'reports.view'); }
    public function cashReceipts(Request $request)    { return $this->runReport($request, 'cashReceipts', 'reports.view'); }
    public function cashPayments(Request $request)    { return $this->runReport($request, 'cashPayments', 'reports.view'); }
    public function bankReceipts(Request $request)    { return $this->runReport($request, 'bankReceipts', 'reports.view'); }
    public function bankPayments(Request $request)    { return $this->runReport($request, 'bankPayments', 'reports.view'); }
    public function serviceCharges(Request $request)  { return $this->runReport($request, 'serviceCharges', 'reports.view'); }
}
