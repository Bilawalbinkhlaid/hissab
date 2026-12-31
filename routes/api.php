<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\BrandController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\VendorController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\CashAccountController;
use App\Http\Controllers\Api\V1\BankAccountController;
use App\Http\Controllers\Api\V1\ExpenseHeadController;
use App\Http\Controllers\Api\V1\IncomeHeadController;
use App\Http\Controllers\Api\V1\CashPaymentController;
use App\Http\Controllers\Api\V1\CashReceiptController;
use App\Http\Controllers\Api\V1\BankPaymentController;
use App\Http\Controllers\Api\V1\BankReceiptController;
use App\Http\Controllers\Api\V1\ExpenseController;
use App\Http\Controllers\Api\V1\IncomeController;
use App\Http\Controllers\Api\V1\SaleController;
use App\Http\Controllers\Api\V1\SaleReturnController;
use App\Http\Controllers\Api\V1\PurchaseController;
use App\Http\Controllers\Api\V1\PurchaseReturnController;
use App\Http\Controllers\Api\V1\BranchController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\StockTransferController;
use App\Http\Controllers\Api\V1\StockAdjustmentController;
use App\Http\Controllers\Api\V1\StockLedgerController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\AppVersionController;
use App\Http\Controllers\Api\V1\HrEmployeeController;
use App\Http\Controllers\Api\V1\HrComponentController;
use App\Http\Controllers\Api\V1\HrPayrollController;

/*
|--------------------------------------------------------------------------
| Hissab Mobile APIs (V1)
|--------------------------------------------------------------------------
|
| Base URL: /api/v1/...
| All API endpoints return application/json.
|
*/

Route::prefix('v1')->group(function () {

    // Public App Version / Force Update Check
    Route::match(['get', 'post'], '/app-version', [AppVersionController::class, 'check'])->name('api.v1.app-version');

    // Public Authentication Endpoints
    Route::prefix('auth')->group(function () {
        Route::post('/login', [AuthController::class, 'login'])->name('api.v1.auth.login');
        Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->name('api.v1.auth.forgot-password');
        Route::post('/reset-password', [AuthController::class, 'resetPassword'])->name('api.v1.auth.reset-password');
    });

    // Protected Endpoints (Requires Bearer Token)
    Route::middleware('auth.api_token')->group(function () {
        // Authenticated Session
        Route::get('/auth/me', [AuthController::class, 'me'])->name('api.v1.auth.me');
        Route::get('/auth/permissions', [AuthController::class, 'permissions'])->name('api.v1.auth.permissions');
        Route::post('/auth/logout', [AuthController::class, 'logout'])->name('api.v1.auth.logout');

        // Dashboard Home Page API
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('api.v1.dashboard');

        // Setups: Measurement Units
        Route::apiResource('units', UnitController::class, ['as' => 'api.v1']);

        // Setups: Brands
        Route::apiResource('brands', BrandController::class, ['as' => 'api.v1']);

        // Setups: Categories
        Route::apiResource('categories', CategoryController::class, ['as' => 'api.v1']);

        // Setups: Customers
        Route::apiResource('customers', CustomerController::class, ['as' => 'api.v1']);

        // Setups: Vendors
        Route::apiResource('vendors', VendorController::class, ['as' => 'api.v1']);

        // Setups: Products Catalog
        Route::apiResource('products', ProductController::class, ['as' => 'api.v1']);

        // Setups: Account Heads - Cash Accounts (One allowed)
        Route::apiResource('cash-accounts', CashAccountController::class, ['as' => 'api.v1']);

        // Setups: Account Heads - Bank Accounts
        Route::apiResource('bank-accounts', BankAccountController::class, ['as' => 'api.v1']);

        // Setups: Account Heads - Expense Heads
        Route::apiResource('expense-heads', ExpenseHeadController::class, ['as' => 'api.v1']);

        // Setups: Account Heads - Income Heads
        Route::apiResource('income-heads', IncomeHeadController::class, ['as' => 'api.v1']);

        // Vouchers: Cash Payments (CPV)
        Route::apiResource('cash-payments', CashPaymentController::class, ['as' => 'api.v1']);

        // Vouchers: Cash Receipts (CRV)
        Route::apiResource('cash-receipts', CashReceiptController::class, ['as' => 'api.v1']);

        // Vouchers: Bank Payments (BPV)
        Route::apiResource('bank-payments', BankPaymentController::class, ['as' => 'api.v1']);

        // Vouchers: Bank Receipts (BRV)
        Route::apiResource('bank-receipts', BankReceiptController::class, ['as' => 'api.v1']);

        // Vouchers: Operating Expenses
        Route::apiResource('expenses', ExpenseController::class, ['as' => 'api.v1']);

        // Vouchers: Direct Incomes
        Route::apiResource('incomes', IncomeController::class, ['as' => 'api.v1']);

        // Sale Engine: Sale Invoices & Sale Returns
        Route::apiResource('sales', SaleController::class, ['as' => 'api.v1']);
        Route::apiResource('sale-returns', SaleReturnController::class, ['as' => 'api.v1']);

        // Purchase Engine: Purchase Invoices & Purchase Returns
        Route::apiResource('purchases', PurchaseController::class, ['as' => 'api.v1']);
        Route::apiResource('purchase-returns', PurchaseReturnController::class, ['as' => 'api.v1']);

        // Administration: Branches, Users, Roles & Permissions, System Audit & Trail
        Route::apiResource('branches', BranchController::class, ['as' => 'api.v1']);
        Route::apiResource('users', UserController::class, ['as' => 'api.v1']);
        Route::get('/roles/permissions', [RoleController::class, 'permissionsList'])->name('api.v1.roles.permissions');
        Route::apiResource('roles', RoleController::class, ['as' => 'api.v1']);
        Route::apiResource('audit-logs', AuditLogController::class, ['as' => 'api.v1'])->only(['index', 'show']);

        // Inventory Engine: Stock Transfers, Adjustments, Valuation & Ledger
        Route::get('/stock-transfers', [StockTransferController::class, 'index'])->name('api.v1.stock-transfers.index');
        Route::post('/stock-transfers', [StockTransferController::class, 'store'])->name('api.v1.stock-transfers.store');
        Route::get('/stock-transfers/{id}', [StockTransferController::class, 'show'])->name('api.v1.stock-transfers.show');
        Route::post('/stock-transfers/{id}/receive', [StockTransferController::class, 'receive'])->name('api.v1.stock-transfers.receive');

        Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->name('api.v1.stock-adjustments.index');
        Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store'])->name('api.v1.stock-adjustments.store');

        Route::get('/stock-ledger', [StockLedgerController::class, 'index'])->name('api.v1.stock-ledger.index');
        Route::get('/stock-ledger/valuation', [StockLedgerController::class, 'valuation'])->name('api.v1.stock-ledger.valuation');

        // Reports Engine (19 Financial, Inventory & Party Reports)
        Route::prefix('reports')->group(function () {
            Route::get('/sales', [ReportController::class, 'sales']);
            Route::get('/purchases', [ReportController::class, 'purchases']);
            Route::get('/stock', [ReportController::class, 'stock']);
            Route::get('/customer-ledger', [ReportController::class, 'customerLedger']);
            Route::get('/vendor-ledger', [ReportController::class, 'vendorLedger']);
            Route::get('/cash-book', [ReportController::class, 'cashBook']);
            Route::get('/bank-book', [ReportController::class, 'bankBook']);
            Route::get('/profit-loss', [ReportController::class, 'profitLoss']);
            Route::get('/receivables', [ReportController::class, 'receivables']);
            Route::get('/payables', [ReportController::class, 'payables']);
            Route::get('/product-ledger', [ReportController::class, 'productLedger']);
            Route::get('/expense-summary', [ReportController::class, 'expenseSummary']);
            Route::get('/expense-head', [ReportController::class, 'expenseHead']);
            Route::get('/expenses', [ReportController::class, 'expenses']);
            Route::get('/incomes', [ReportController::class, 'incomes']);
            Route::get('/cash-receipts', [ReportController::class, 'cashReceipts']);
            Route::get('/cash-payments', [ReportController::class, 'cashPayments']);
            Route::get('/bank-receipts', [ReportController::class, 'bankReceipts']);
            Route::get('/bank-payments', [ReportController::class, 'bankPayments']);
            Route::get('/service-charges', [ReportController::class, 'serviceCharges']);
        });

        // HR & Payroll Module (Employees, Allowances/Deductions, Payroll Setup, Sheet, Disbursement, Slip)
        Route::prefix('hr')->group(function () {
            Route::apiResource('employees', HrEmployeeController::class, ['as' => 'api.v1.hr']);
            Route::match(['get', 'post', 'put'], '/employees/{id}/setup', [HrEmployeeController::class, 'setup'])->name('api.v1.hr.employees.setup');

            Route::apiResource('allowances-deductions', HrComponentController::class, ['as' => 'api.v1.hr']);

            Route::get('/payroll/eligible-employees', [HrPayrollController::class, 'eligibleEmployees'])->name('api.v1.hr.payroll.eligible');
            Route::post('/payroll/{id}/pay-all', [HrPayrollController::class, 'payAll'])->name('api.v1.hr.payroll.pay-all');
            Route::apiResource('payroll', HrPayrollController::class, ['as' => 'api.v1.hr'])->except(['update']);

            Route::post('/payroll-items/{itemId}/pay', [HrPayrollController::class, 'payItem'])->name('api.v1.hr.payroll-items.pay');
            Route::post('/payroll-items/{itemId}/reverse', [HrPayrollController::class, 'reverseItem'])->name('api.v1.hr.payroll-items.reverse');
            Route::get('/payroll-items/{itemId}/slip', [HrPayrollController::class, 'slip'])->name('api.v1.hr.payroll-items.slip');
        });
    });

});
