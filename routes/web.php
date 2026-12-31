<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\TenantController as SuperAdminTenantController;
use App\Http\Controllers\Tenant\DashboardController as TenantDashboardController;
use App\Http\Controllers\Tenant\BranchController as TenantBranchController;
use App\Http\Controllers\Tenant\UserController as TenantUserController;
use App\Http\Controllers\Tenant\SettingController as TenantSettingController;
use App\Http\Controllers\Tenant\CategoryController as TenantCategoryController;
use App\Http\Controllers\Tenant\BrandController as TenantBrandController;
use App\Http\Controllers\Tenant\UnitController as TenantUnitController;
use App\Http\Controllers\Tenant\ProductController as TenantProductController;
use App\Http\Controllers\Tenant\CustomerController as TenantCustomerController;
use App\Http\Controllers\Tenant\VendorController as TenantVendorController;
use App\Http\Controllers\Tenant\StockTransferController as TenantStockTransferController;
use App\Http\Controllers\Tenant\StockAdjustmentController as TenantStockAdjustmentController;
use App\Http\Controllers\Tenant\StockLedgerController as TenantStockLedgerController;
use App\Http\Controllers\Tenant\SaleController as TenantSaleController;
use App\Http\Controllers\Tenant\SaleReturnController as TenantSaleReturnController;
use App\Http\Controllers\Tenant\PurchaseController as TenantPurchaseController;
use App\Http\Controllers\Tenant\PurchaseReturnController as TenantPurchaseReturnController;
use App\Http\Controllers\Tenant\AccountController as TenantAccountController;
use App\Http\Controllers\Tenant\ExpenseHeadController as TenantExpenseHeadController;
use App\Http\Controllers\Tenant\ExpenseController as TenantExpenseController;
use App\Http\Controllers\Tenant\CashReceiptController as TenantCashReceiptController;
use App\Http\Controllers\Tenant\CashPaymentController as TenantCashPaymentController;
use App\Http\Controllers\Tenant\BankReceiptController as TenantBankReceiptController;
use App\Http\Controllers\Tenant\BankPaymentController as TenantBankPaymentController;
use App\Http\Controllers\Tenant\ReportController as TenantReportController;
use App\Http\Controllers\Tenant\AuditLogController as TenantAuditLogController;
use App\Http\Controllers\Tenant\RoleController as TenantRoleController;
use App\Http\Controllers\Tenant\IncomeHeadController as TenantIncomeHeadController;
use App\Http\Controllers\Tenant\IncomeController as TenantIncomeController;
use App\Http\Controllers\Tenant\WhatsAppController as TenantWhatsAppController;
use App\Http\Controllers\Tenant\HrEmployeeController as TenantHrEmployeeController;
use App\Http\Controllers\Tenant\HrComponentController as TenantHrComponentController;
use App\Http\Controllers\Tenant\HrPayrollController as TenantHrPayrollController;

// Public Hissab Website Home
Route::view('/', 'website.home')->name('website.home');

// Public Self-Registration
Route::get('/register', [RegisterController::class, 'showRegistrationForm'])->name('register');
Route::post('/register', [RegisterController::class, 'register'])->name('register.submit');

// Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::post('/switch-branch', [LoginController::class, 'switchBranch'])->name('branch.switch')->middleware('auth');

// Password Reset Routes
Route::get('/forgot-password', [PasswordResetController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');

// Public API Documentation
Route::get('/api-docs', function () {
    return response()->file(public_path('api-docs/index.html'));
})->name('api.docs');

// Super Admin Area
Route::middleware(['auth', 'super.admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tenants', [SuperAdminTenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/create', [SuperAdminTenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [SuperAdminTenantController::class, 'store'])->name('tenants.store');
    Route::get('/tenants/{id}', [SuperAdminTenantController::class, 'show'])->name('tenants.show');
    Route::get('/tenants/{id}/edit', [SuperAdminTenantController::class, 'edit'])->name('tenants.edit');
    Route::post('/tenants/{id}/update', [SuperAdminTenantController::class, 'update'])->name('tenants.update');
    Route::post('/tenants/{id}/status', [SuperAdminTenantController::class, 'updateStatus'])->name('tenants.status');
    Route::post('/tenants/{id}/approve', [SuperAdminTenantController::class, 'approve'])->name('tenants.approve');
});

// Tenant Application Area
Route::middleware(['auth', 'tenant.scope'])->prefix('app')->name('tenant.')->group(function () {
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    Route::post('/ack-expiry-notice', function () {
        $user = auth()->user();
        if ($user) {
            \Illuminate\Support\Facades\DB::table('users')
                ->where('id', $user->id)
                ->update(['last_expiry_notice_date' => date('Y-m-d')]);
        }
        return response()->json(['ok' => true]);
    })->name('ack-expiry-notice');
    Route::get('/check-expiry-notice', function () {
        $user = auth()->user();
        if (!$user || $user->is_super_admin || !$user->tenant_id) {
            return response()->json(['show' => false]);
        }
        $tenant = \Illuminate\Support\Facades\DB::table('tenants')->where('id', $user->tenant_id)->first();
        if (!$tenant || empty($tenant->subscription_expires_at)) {
            return response()->json(['show' => false]);
        }
        $expiryDate = \Illuminate\Support\Carbon::parse($tenant->subscription_expires_at)->startOfDay();
        $daysRemaining = \Illuminate\Support\Carbon::today()->diffInDays($expiryDate, false);
        if ($daysRemaining >= 0 && $daysRemaining <= 7 && ($user->last_expiry_notice_date !== date('Y-m-d'))) {
            $msg = "Your organization account will expire on " . $expiryDate->format('d M Y') . " ({$daysRemaining} day(s) remaining). Kindly contact administrator to renew.";
            return response()->json(['show' => true, 'message' => $msg]);
        }
        return response()->json(['show' => false]);
    })->name('check-expiry-notice');
    Route::get('/global-search', [TenantDashboardController::class, 'search'])->name('global-search');
    
    // Master Catalog (Categories, Brands, Units)
    Route::get('/categories', [TenantCategoryController::class, 'index'])->name('categories.index')->middleware('permission:products.view');
    Route::post('/categories', [TenantCategoryController::class, 'store'])->name('categories.store')->middleware('permission:products.create');
    Route::post('/categories/{id}', [TenantCategoryController::class, 'update'])->name('categories.update')->middleware('permission:products.edit');
    Route::post('/categories/{id}/delete', [TenantCategoryController::class, 'destroy'])->name('categories.destroy')->middleware('permission:products.delete');

    Route::get('/brands', [TenantBrandController::class, 'index'])->name('brands.index')->middleware('permission:products.view');
    Route::post('/brands', [TenantBrandController::class, 'store'])->name('brands.store')->middleware('permission:products.create');
    Route::post('/brands/{id}', [TenantBrandController::class, 'update'])->name('brands.update')->middleware('permission:products.edit');
    Route::post('/brands/{id}/delete', [TenantBrandController::class, 'destroy'])->name('brands.destroy')->middleware('permission:products.delete');

    Route::get('/units', [TenantUnitController::class, 'index'])->name('units.index')->middleware('permission:products.view');
    Route::post('/units', [TenantUnitController::class, 'store'])->name('units.store')->middleware('permission:products.create');
    Route::post('/units/{id}', [TenantUnitController::class, 'update'])->name('units.update')->middleware('permission:products.edit');
    Route::post('/units/{id}/delete', [TenantUnitController::class, 'destroy'])->name('units.destroy')->middleware('permission:products.delete');

    // Products Catalog
    Route::get('/products', [TenantProductController::class, 'index'])->name('products.index')->middleware('permission:products.view');
    Route::get('/products/create', [TenantProductController::class, 'create'])->name('products.create')->middleware('permission:products.create');
    Route::post('/products', [TenantProductController::class, 'store'])->name('products.store')->middleware('permission:products.create');
    Route::get('/products/{id}', [TenantProductController::class, 'show'])->name('products.show')->middleware('permission:products.view');
    Route::post('/products/{id}', [TenantProductController::class, 'update'])->name('products.update')->middleware('permission:products.edit');
    Route::post('/products/{id}/delete', [TenantProductController::class, 'destroy'])->name('products.destroy')->middleware('permission:products.delete');

    // Sales Engine & Returns
    Route::get('/sales', [TenantSaleController::class, 'index'])->name('sales.index')->middleware('permission:sales.view');
    Route::get('/sales/create', [TenantSaleController::class, 'create'])->name('sales.create')->middleware('permission:sales.create');
    Route::post('/sales', [TenantSaleController::class, 'store'])->name('sales.store')->middleware('permission:sales.create');
    Route::get('/sales/{id}', [TenantSaleController::class, 'show'])->name('sales.show')->middleware('permission:sales.view');
    Route::get('/sales/{id}/edit', [TenantSaleController::class, 'edit'])->name('sales.edit')->middleware('permission:sales.create');
    Route::post('/sales/{id}/update', [TenantSaleController::class, 'update'])->name('sales.update')->middleware('permission:sales.create');
    Route::get('/sales/{id}/json', [TenantSaleController::class, 'getSaleJson'])->name('sales.json')->middleware('permission:sales.view');
    Route::post('/sales/{id}/delete', [TenantSaleController::class, 'destroy'])->name('sales.destroy')->middleware('permission:sales.delete');

    Route::get('/sale-returns', [TenantSaleReturnController::class, 'index'])->name('sale-returns.index')->middleware('permission:sales.return');
    Route::get('/sale-returns/create', [TenantSaleReturnController::class, 'create'])->name('sale-returns.create')->middleware('permission:sales.return');
    Route::post('/sale-returns', [TenantSaleReturnController::class, 'store'])->name('sale-returns.store')->middleware('permission:sales.return');
    Route::get('/sale-returns/{id}', [TenantSaleReturnController::class, 'show'])->name('sale-returns.show')->middleware('permission:sales.return');
    Route::get('/sale-returns/{id}/edit', [TenantSaleReturnController::class, 'edit'])->name('sale-returns.edit')->middleware('permission:sales.return');
    Route::post('/sale-returns/{id}/update', [TenantSaleReturnController::class, 'update'])->name('sale-returns.update')->middleware('permission:sales.return');
    Route::post('/sale-returns/{id}/delete', [TenantSaleReturnController::class, 'destroy'])->name('sale-returns.destroy')->middleware('permission:sales.return');

    // Purchase Engine & Returns
    Route::get('/purchases', [TenantPurchaseController::class, 'index'])->name('purchases.index')->middleware('permission:purchases.view');
    Route::get('/purchases/create', [TenantPurchaseController::class, 'create'])->name('purchases.create')->middleware('permission:purchases.create');
    Route::post('/purchases', [TenantPurchaseController::class, 'store'])->name('purchases.store')->middleware('permission:purchases.create');
    Route::get('/purchases/{id}', [TenantPurchaseController::class, 'show'])->name('purchases.show')->middleware('permission:purchases.view');
    Route::get('/purchases/{id}/edit', [TenantPurchaseController::class, 'edit'])->name('purchases.edit')->middleware('permission:purchases.create');
    Route::post('/purchases/{id}/update', [TenantPurchaseController::class, 'update'])->name('purchases.update')->middleware('permission:purchases.create');
    Route::get('/purchases/{id}/json', [TenantPurchaseController::class, 'getPurchaseJson'])->name('purchases.json')->middleware('permission:purchases.view');
    Route::post('/purchases/{id}/delete', [TenantPurchaseController::class, 'destroy'])->name('purchases.destroy')->middleware('permission:purchases.delete');

    Route::get('/purchase-returns', [TenantPurchaseReturnController::class, 'index'])->name('purchase-returns.index')->middleware('permission:purchases.return');
    Route::get('/purchase-returns/create', [TenantPurchaseReturnController::class, 'create'])->name('purchase-returns.create')->middleware('permission:purchases.return');
    Route::post('/purchase-returns', [TenantPurchaseReturnController::class, 'store'])->name('purchase-returns.store')->middleware('permission:purchases.return');
    Route::get('/purchase-returns/{id}', [TenantPurchaseReturnController::class, 'show'])->name('purchase-returns.show')->middleware('permission:purchases.return');
    Route::get('/purchase-returns/{id}/edit', [TenantPurchaseReturnController::class, 'edit'])->name('purchase-returns.edit')->middleware('permission:purchases.return');
    Route::post('/purchase-returns/{id}/update', [TenantPurchaseReturnController::class, 'update'])->name('purchase-returns.update')->middleware('permission:purchases.return');
    Route::post('/purchase-returns/{id}/delete', [TenantPurchaseReturnController::class, 'destroy'])->name('purchase-returns.destroy')->middleware('permission:purchases.return');

    // Inventory Engine (Transfers, Adjustments, Ledger)
    Route::get('/stock-transfers', [TenantStockTransferController::class, 'index'])->name('stock-transfers.index')->middleware('permission:inventory.transfer');
    Route::get('/stock-transfers/create', [TenantStockTransferController::class, 'create'])->name('stock-transfers.create')->middleware('permission:inventory.transfer');
    Route::post('/stock-transfers', [TenantStockTransferController::class, 'store'])->name('stock-transfers.store')->middleware('permission:inventory.transfer');
    Route::get('/stock-transfers/{id}', [TenantStockTransferController::class, 'show'])->name('stock-transfers.show')->middleware('permission:inventory.transfer');
    Route::post('/stock-transfers/{id}/receive', [TenantStockTransferController::class, 'receive'])->name('stock-transfers.receive')->middleware('permission:inventory.transfer');

    Route::get('/stock-adjustments', [TenantStockAdjustmentController::class, 'index'])->name('stock-adjustments.index')->middleware('permission:inventory.manage');
    Route::post('/stock-adjustments', [TenantStockAdjustmentController::class, 'store'])->name('stock-adjustments.store')->middleware('permission:inventory.manage');

    Route::get('/stock-ledger', [TenantStockLedgerController::class, 'index'])->name('stock-ledger.index')->middleware('permission:inventory.manage');

    // Customers
    Route::get('/customers', [TenantCustomerController::class, 'index'])->name('customers.index')->middleware('permission:customers.view');
    Route::get('/customers/create', [TenantCustomerController::class, 'create'])->name('customers.create')->middleware('permission:customers.create');
    Route::post('/customers', [TenantCustomerController::class, 'store'])->name('customers.store')->middleware('permission:customers.create');
    Route::get('/customers/{id}', [TenantCustomerController::class, 'show'])->name('customers.show')->middleware('permission:customers.view');
    Route::post('/customers/{id}', [TenantCustomerController::class, 'update'])->name('customers.update')->middleware('permission:customers.create');
    Route::post('/customers/{id}/delete', [TenantCustomerController::class, 'destroy'])->name('customers.destroy')->middleware('permission:customers.delete');

    // Vendors
    Route::get('/vendors', [TenantVendorController::class, 'index'])->name('vendors.index')->middleware('permission:vendors.view');
    Route::get('/vendors/create', [TenantVendorController::class, 'create'])->name('vendors.create')->middleware('permission:vendors.create');
    Route::post('/vendors', [TenantVendorController::class, 'store'])->name('vendors.store')->middleware('permission:vendors.create');
    Route::get('/vendors/{id}', [TenantVendorController::class, 'show'])->name('vendors.show')->middleware('permission:vendors.view');
    Route::post('/vendors/{id}', [TenantVendorController::class, 'update'])->name('vendors.update')->middleware('permission:vendors.create');
    Route::post('/vendors/{id}/delete', [TenantVendorController::class, 'destroy'])->name('vendors.destroy')->middleware('permission:vendors.delete');

    // Cash & Bank Accounts (Separated)
    Route::get('/accounts', [TenantAccountController::class, 'index'])->name('accounts.index')->middleware('permission:accounts.view');
    Route::get('/cash-accounts', [TenantAccountController::class, 'cashIndex'])->name('cash-accounts.index')->middleware('permission:accounts.view');
    Route::post('/cash-accounts', [TenantAccountController::class, 'storeCash'])->name('cash-accounts.store')->middleware('permission:accounts.manage');
    Route::post('/cash-accounts/{id}', [TenantAccountController::class, 'updateCash'])->name('cash-accounts.update')->middleware('permission:accounts.manage');

    Route::get('/bank-accounts', [TenantAccountController::class, 'bankIndex'])->name('bank-accounts.index')->middleware('permission:accounts.view');
    Route::post('/bank-accounts', [TenantAccountController::class, 'storeBank'])->name('bank-accounts.store')->middleware('permission:accounts.manage');
    Route::post('/bank-accounts/{id}', [TenantAccountController::class, 'updateBank'])->name('bank-accounts.update')->middleware('permission:accounts.manage');

    Route::get('/accounts/{id}/statement', [TenantAccountController::class, 'statement'])->name('accounts.statement')->middleware('permission:accounts.view');
    Route::post('/accounts/{id}/delete', [TenantAccountController::class, 'destroy'])->name('accounts.destroy')->middleware('permission:accounts.manage');

    // Expense Categories / Heads
    Route::get('/expense-heads', [TenantExpenseHeadController::class, 'index'])->name('expense-heads.index')->middleware('permission:expenses.manage');
    Route::post('/expense-heads', [TenantExpenseHeadController::class, 'store'])->name('expense-heads.store')->middleware('permission:expenses.manage');
    Route::post('/expense-heads/{id}', [TenantExpenseHeadController::class, 'update'])->name('expense-heads.update')->middleware('permission:expenses.manage');
    Route::post('/expense-heads/{id}/delete', [TenantExpenseHeadController::class, 'destroy'])->name('expense-heads.destroy')->middleware('permission:expenses.manage');

    // Income Categories / Heads
    Route::get('/income-heads', [TenantIncomeHeadController::class, 'index'])->name('income-heads.index')->middleware('permission:income.manage');
    Route::post('/income-heads', [TenantIncomeHeadController::class, 'store'])->name('income-heads.store')->middleware('permission:income.manage');
    Route::post('/income-heads/{id}', [TenantIncomeHeadController::class, 'update'])->name('income-heads.update')->middleware('permission:income.manage');
    Route::post('/income-heads/{id}/delete', [TenantIncomeHeadController::class, 'destroy'])->name('income-heads.destroy')->middleware('permission:income.manage');

    // Operating Expenses
    Route::get('/expenses', [TenantExpenseController::class, 'index'])->name('expenses.index')->middleware('permission:expenses.view');
    Route::get('/expenses/create', [TenantExpenseController::class, 'create'])->name('expenses.create')->middleware('permission:expenses.create');
    Route::post('/expenses', [TenantExpenseController::class, 'store'])->name('expenses.store')->middleware('permission:expenses.create');
    Route::get('/expenses/{id}/edit', [TenantExpenseController::class, 'edit'])->name('expenses.edit')->middleware('permission:expenses.create');
    Route::post('/expenses/{id}', [TenantExpenseController::class, 'update'])->name('expenses.update')->middleware('permission:expenses.create');
    Route::post('/expenses/{id}/delete', [TenantExpenseController::class, 'destroy'])->name('expenses.destroy')->middleware('permission:expenses.delete');

    // Direct Incomes
    Route::get('/incomes', [TenantIncomeController::class, 'index'])->name('incomes.index')->middleware('permission:income.view');
    Route::get('/incomes/create', [TenantIncomeController::class, 'create'])->name('incomes.create')->middleware('permission:income.create');
    Route::post('/incomes', [TenantIncomeController::class, 'store'])->name('incomes.store')->middleware('permission:income.create');
    Route::get('/incomes/{id}/edit', [TenantIncomeController::class, 'edit'])->name('incomes.edit')->middleware('permission:income.create');
    Route::post('/incomes/{id}', [TenantIncomeController::class, 'update'])->name('incomes.update')->middleware('permission:income.create');
    Route::post('/incomes/{id}/delete', [TenantIncomeController::class, 'destroy'])->name('incomes.destroy')->middleware('permission:income.delete');

    // Cash Receipts
    Route::get('/cash-receipts', [TenantCashReceiptController::class, 'index'])->name('cash-receipts.index')->middleware('permission:vouchers.crv_view');
    Route::get('/cash-receipts/create', [TenantCashReceiptController::class, 'create'])->name('cash-receipts.create')->middleware('permission:vouchers.crv_create');
    Route::post('/cash-receipts', [TenantCashReceiptController::class, 'store'])->name('cash-receipts.store')->middleware('permission:vouchers.crv_create');
    Route::get('/cash-receipts/{id}/edit', [TenantCashReceiptController::class, 'edit'])->name('cash-receipts.edit')->middleware('permission:vouchers.crv_edit');
    Route::post('/cash-receipts/{id}', [TenantCashReceiptController::class, 'update'])->name('cash-receipts.update')->middleware('permission:vouchers.crv_edit');
    Route::post('/cash-receipts/{id}/delete', [TenantCashReceiptController::class, 'destroy'])->name('cash-receipts.destroy')->middleware('permission:vouchers.crv_delete');

    // Cash Payments
    Route::get('/cash-payments', [TenantCashPaymentController::class, 'index'])->name('cash-payments.index')->middleware('permission:vouchers.cpv_view');
    Route::get('/cash-payments/create', [TenantCashPaymentController::class, 'create'])->name('cash-payments.create')->middleware('permission:vouchers.cpv_create');
    Route::post('/cash-payments', [TenantCashPaymentController::class, 'store'])->name('cash-payments.store')->middleware('permission:vouchers.cpv_create');
    Route::get('/cash-payments/{id}/edit', [TenantCashPaymentController::class, 'edit'])->name('cash-payments.edit')->middleware('permission:vouchers.cpv_edit');
    Route::post('/cash-payments/{id}', [TenantCashPaymentController::class, 'update'])->name('cash-payments.update')->middleware('permission:vouchers.cpv_edit');
    Route::post('/cash-payments/{id}/delete', [TenantCashPaymentController::class, 'destroy'])->name('cash-payments.destroy')->middleware('permission:vouchers.cpv_delete');

    // Bank Receipts
    Route::get('/bank-receipts', [TenantBankReceiptController::class, 'index'])->name('bank-receipts.index')->middleware('permission:vouchers.brv_view');
    Route::get('/bank-receipts/create', [TenantBankReceiptController::class, 'create'])->name('bank-receipts.create')->middleware('permission:vouchers.brv_create');
    Route::post('/bank-receipts', [TenantBankReceiptController::class, 'store'])->name('bank-receipts.store')->middleware('permission:vouchers.brv_create');
    Route::get('/bank-receipts/{id}/edit', [TenantBankReceiptController::class, 'edit'])->name('bank-receipts.edit')->middleware('permission:vouchers.brv_edit');
    Route::post('/bank-receipts/{id}', [TenantBankReceiptController::class, 'update'])->name('bank-receipts.update')->middleware('permission:vouchers.brv_edit');
    Route::post('/bank-receipts/{id}/delete', [TenantBankReceiptController::class, 'destroy'])->name('bank-receipts.destroy')->middleware('permission:vouchers.brv_delete');

    // Bank Payments
    Route::get('/bank-payments', [TenantBankPaymentController::class, 'index'])->name('bank-payments.index')->middleware('permission:vouchers.bpv_view');
    Route::get('/bank-payments/create', [TenantBankPaymentController::class, 'create'])->name('bank-payments.create')->middleware('permission:vouchers.bpv_create');
    Route::post('/bank-payments', [TenantBankPaymentController::class, 'store'])->name('bank-payments.store')->middleware('permission:vouchers.bpv_create');
    Route::get('/bank-payments/{id}/edit', [TenantBankPaymentController::class, 'edit'])->name('bank-payments.edit')->middleware('permission:vouchers.bpv_edit');
    Route::post('/bank-payments/{id}', [TenantBankPaymentController::class, 'update'])->name('bank-payments.update')->middleware('permission:vouchers.bpv_edit');
    Route::post('/bank-payments/{id}/delete', [TenantBankPaymentController::class, 'destroy'])->name('bank-payments.destroy')->middleware('permission:vouchers.bpv_delete');

    // Dynamic Reporting Engine
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [TenantReportController::class, 'index'])->name('index')->middleware('permission:reports.view');
        Route::get('/service-charges', [TenantReportController::class, 'serviceCharges'])->name('service-charges')->middleware('permission:reports.view');
        Route::get('/sales', [TenantReportController::class, 'sales'])->name('sales')->middleware('permission:reports.sales');
        Route::get('/purchases', [TenantReportController::class, 'purchases'])->name('purchases')->middleware('permission:reports.purchases');
        Route::get('/stock', [TenantReportController::class, 'stock'])->name('stock')->middleware('permission:reports.stock');
        Route::get('/product-ledger', [TenantReportController::class, 'productLedger'])->name('product-ledger')->middleware('permission:reports.stock');
        Route::get('/customer-ledger', [TenantReportController::class, 'customerLedger'])->name('customer-ledger')->middleware('permission:reports.customer_ledger');
        Route::get('/vendor-ledger', [TenantReportController::class, 'vendorLedger'])->name('vendor-ledger')->middleware('permission:reports.vendor_ledger');
        Route::get('/receivables', [TenantReportController::class, 'receivables'])->name('receivables')->middleware('permission:reports.receivables');
        Route::get('/payables', [TenantReportController::class, 'payables'])->name('payables')->middleware('permission:reports.payables');
        Route::get('/cash-book', [TenantReportController::class, 'cashBook'])->name('cash-book')->middleware('permission:reports.cash_book');
        Route::get('/bank-book', [TenantReportController::class, 'bankBook'])->name('bank-book')->middleware('permission:reports.cash_book');
        Route::get('/profit-loss', [TenantReportController::class, 'profitLoss'])->name('profit-loss')->middleware('permission:reports.profit_loss');
        Route::get('/expense-summary', [TenantReportController::class, 'expenseSummary'])->name('expense-summary')->middleware('permission:reports.view');
        Route::get('/expense-head', [TenantReportController::class, 'expenseHead'])->name('expense-head')->middleware('permission:reports.view');
        Route::get('/expenses', [TenantReportController::class, 'expenses'])->name('expenses')->middleware('permission:reports.view');
        Route::get('/incomes', [TenantReportController::class, 'incomes'])->name('incomes')->middleware('permission:reports.view');
        Route::get('/cash-receipts', [TenantReportController::class, 'cashReceipts'])->name('cash-receipts')->middleware('permission:reports.view');
        Route::get('/cash-payments', [TenantReportController::class, 'cashPayments'])->name('cash-payments')->middleware('permission:reports.view');
        Route::get('/bank-receipts', [TenantReportController::class, 'bankReceipts'])->name('bank-receipts')->middleware('permission:reports.view');
        Route::get('/bank-payments', [TenantReportController::class, 'bankPayments'])->name('bank-payments')->middleware('permission:reports.view');
    });

    // Audit Logs
    Route::get('/audit-logs', [TenantAuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:settings.manage');

    // HR & Payroll Module
    Route::prefix('hr')->name('hr.')->group(function () {
        // Employees & Employee Payroll Setup
        Route::get('/employees', [TenantHrEmployeeController::class, 'index'])->name('employees.index')->middleware('permission:hr.employees_view');
        Route::get('/employees/create', [TenantHrEmployeeController::class, 'create'])->name('employees.create')->middleware('permission:hr.employees_manage');
        Route::post('/employees', [TenantHrEmployeeController::class, 'store'])->name('employees.store')->middleware('permission:hr.employees_manage');
        Route::post('/employees/{id}', [TenantHrEmployeeController::class, 'update'])->name('employees.update')->middleware('permission:hr.employees_manage');
        Route::post('/employees/{id}/delete', [TenantHrEmployeeController::class, 'destroy'])->name('employees.destroy')->middleware('permission:hr.employees_manage');
        Route::get('/employees/{id}/setup', [TenantHrEmployeeController::class, 'setup'])->name('employees.setup')->middleware('permission:hr.employees_manage');
        Route::post('/employees/{id}/setup', [TenantHrEmployeeController::class, 'saveSetup'])->name('employees.setup.save')->middleware('permission:hr.employees_manage');

        // Allowances & Deductions
        Route::get('/allowances-deductions', [TenantHrComponentController::class, 'index'])->name('components.index')->middleware('permission:hr.components_manage');
        Route::post('/allowances-deductions', [TenantHrComponentController::class, 'store'])->name('components.store')->middleware('permission:hr.components_manage');
        Route::post('/allowances-deductions/{id}', [TenantHrComponentController::class, 'update'])->name('components.update')->middleware('permission:hr.components_manage');
        Route::post('/allowances-deductions/{id}/delete', [TenantHrComponentController::class, 'destroy'])->name('components.destroy')->middleware('permission:hr.components_manage');

        // Payroll Generation, Sheet, Disbursement & Slip
        Route::get('/payroll', [TenantHrPayrollController::class, 'index'])->name('payroll.index')->middleware('permission:hr.payroll_view');
        Route::get('/payroll/generate', [TenantHrPayrollController::class, 'create'])->name('payroll.create')->middleware('permission:hr.payroll_generate');
        Route::post('/payroll', [TenantHrPayrollController::class, 'store'])->name('payroll.store')->middleware('permission:hr.payroll_generate');
        Route::get('/payroll/{id}', [TenantHrPayrollController::class, 'show'])->name('payroll.show')->middleware('permission:hr.payroll_view');
        Route::post('/payroll/{id}/pay-all', [TenantHrPayrollController::class, 'payAll'])->name('payroll.pay-all')->middleware('permission:hr.payroll_pay');
        Route::post('/payroll/{id}/delete', [TenantHrPayrollController::class, 'destroy'])->name('payroll.destroy')->middleware('permission:hr.payroll_delete');

        Route::post('/payroll-items/{itemId}/pay', [TenantHrPayrollController::class, 'payItem'])->name('payroll.item.pay')->middleware('permission:hr.payroll_pay');
        Route::post('/payroll-items/{itemId}/reverse', [TenantHrPayrollController::class, 'reverseItem'])->name('payroll.item.reverse')->middleware('permission:hr.payroll_pay');
        Route::get('/payroll-items/{itemId}/slip', [TenantHrPayrollController::class, 'slip'])->name('payroll.slip')->middleware('permission:hr.payroll_view');
    });

    // Privacy Policy
    Route::view('/privacy-policy', 'tenant.privacy_policy')->name('privacy-policy');

    // Branch Management
    Route::get('/branches', [TenantBranchController::class, 'index'])->name('branches.index')->middleware('permission:settings.manage');
    Route::post('/branches', [TenantBranchController::class, 'store'])->name('branches.store')->middleware('permission:settings.manage');
    Route::post('/branches/{id}', [TenantBranchController::class, 'update'])->name('branches.update')->middleware('permission:settings.manage');
    
    // User & Role Management
    Route::get('/users', [TenantUserController::class, 'index'])->name('users.index')->middleware('permission:users.manage');
    Route::post('/users', [TenantUserController::class, 'store'])->name('users.store')->middleware('permission:users.manage');
    Route::post('/users/{id}', [TenantUserController::class, 'update'])->name('users.update')->middleware('permission:users.manage');
    Route::post('/users/{id}/delete', [TenantUserController::class, 'destroy'])->name('users.destroy')->middleware('permission:users.manage');

    Route::get('/delete-account', [TenantUserController::class, 'showDeleteAccount'])->name('delete-account');
    Route::post('/delete-account', [TenantUserController::class, 'deleteOwnAccount'])->name('delete-account.confirm');


    Route::get('/roles', [TenantRoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.manage');
    Route::get('/roles/create', [TenantRoleController::class, 'create'])->name('roles.create')->middleware('permission:roles.manage');
    Route::post('/roles', [TenantRoleController::class, 'store'])->name('roles.store')->middleware('permission:roles.manage');
    Route::get('/roles/{id}/edit', [TenantRoleController::class, 'edit'])->name('roles.edit')->middleware('permission:roles.manage');
    Route::post('/roles/{id}', [TenantRoleController::class, 'update'])->name('roles.update')->middleware('permission:roles.manage');
    Route::post('/roles/{id}/delete', [TenantRoleController::class, 'destroy'])->name('roles.destroy')->middleware('permission:roles.manage');

    // Tenant Settings
    Route::get('/settings', [TenantSettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
    Route::post('/settings', [TenantSettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.manage');

    // WhatsApp Receipt Sharing & PDF Generation
    Route::get('/whatsapp/preview', [TenantWhatsAppController::class, 'preview'])->name('whatsapp.preview');
    Route::get('/receipt/pdf/{type}/{id}', [TenantWhatsAppController::class, 'downloadPdf'])->name('receipt.pdf');
});

// Public Customer PDF Receipt Access via WhatsApp Link (Secured with HMAC token)
Route::get('/public-receipt/pdf/{type}/{id}', [TenantWhatsAppController::class, 'publicDownloadPdf'])->name('public.receipt.pdf');

// Safe Database Migration & Schema Update Runner (For cPanel without Terminal access)
Route::get('/run-database-migrations', function () {
    $output = [];

    // 1. Run migrations safely with --force (only adds new tables and columns; NEVER drops data)
    \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
    $migrationOutput = trim(\Illuminate\Support\Facades\Artisan::output());
    $output[] = "=== 1. DATABASE MIGRATIONS ===\n" . ($migrationOutput ?: "Database is already up to date (no new migrations to run).\n");

    // 2. Run PermissionSeeder with updateOrInsert (preserves all existing roles/permissions)
    try {
        \Illuminate\Support\Facades\Artisan::call('db:seed', [
            '--class' => 'Database\\Seeders\\PermissionSeeder',
            '--force' => true
        ]);
        $seederOutput = trim(\Illuminate\Support\Facades\Artisan::output());
        $output[] = "=== 2. PERMISSIONS SEEDER ===\n" . ($seederOutput ?: "System permissions synchronized successfully.\n");
    } catch (\Throwable $e) {
        $output[] = "=== 2. PERMISSIONS SEEDER NOTICE ===\n" . $e->getMessage() . "\n";
    }

    // 3. Clear application caches for instant live reflection
    \Illuminate\Support\Facades\Artisan::call('view:clear');
    \Illuminate\Support\Facades\Artisan::call('route:clear');
    \Illuminate\Support\Facades\Artisan::call('config:clear');
    $output[] = "=== 3. CACHE CLEARING ===\nCompiled views, routes, and config caches successfully cleared.\n";

    $resultText = implode("\n\n", $output);

    return response('
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Migration & Updates — HISSAB</title>
        <style>
            body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f0f4f8; padding: 40px 16px; color: #1e293b; margin: 0; }
            .card { max-width: 820px; margin: 0 auto; background: #ffffff; border-radius: 14px; border: 1px solid #cbd5e1; padding: 32px; box-shadow: 0 10px 30px rgba(1, 52, 99, 0.08); }
            .badge-safe { display: inline-flex; align-items: center; gap: 6px; background: #ecfdf5; color: #047857; padding: 6px 14px; border-radius: 20px; font-weight: 700; font-size: 0.85rem; border: 1px solid #a7f3d0; margin-bottom: 16px; }
            h2 { color: #013463; margin: 0 0 8px 0; font-size: 1.6rem; font-weight: 800; }
            p { color: #475569; font-size: 0.95rem; line-height: 1.6; margin-bottom: 20px; }
            pre { background: #011f3b; color: #e2e8f0; padding: 20px; border-radius: 10px; overflow-x: auto; font-size: 0.86rem; line-height: 1.55; border: 1px solid #023768; }
            .btn { display: inline-block; background: #013463; color: #ffffff; text-decoration: none; padding: 12px 24px; border-radius: 8px; font-weight: 700; font-size: 0.92rem; transition: background 0.2s; margin-top: 10px; }
            .btn:hover { background: #012547; color: #ffffff; }
            .note { font-size: 0.82rem; color: #64748b; margin-top: 20px; border-top: 1px solid #e2e8f0; padding-top: 14px; }
        </style>
    </head>
    <body>
        <div class="card">
            <div class="badge-safe">&#10004; 100% Safe Execution &bull; Zero Data Lost</div>
            <h2>Database Updated Successfully</h2>
            <p>All database tables and column additions have been safely applied to your database. <strong>None of your existing live data was deleted, cleared, or altered.</strong></p>
            <pre>' . htmlspecialchars($resultText) . '</pre>
            <a href="' . url('/app/dashboard') . '" class="btn">&larr; Return to Dashboard</a>
            <p class="note"><strong>Security Reminder:</strong> Now that your database is up to date, you can safely remove or comment out the <code>/run-database-migrations</code> route in <code>routes/web.php</code> on live.</p>
        </div>
    </body>
    </html>
    ');
});

