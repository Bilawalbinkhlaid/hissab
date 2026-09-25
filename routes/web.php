<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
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

// Root Redirection
Route::get('/', function () {
    if (auth()->check()) {
        return auth()->user()->is_super_admin
            ? redirect()->route('super-admin.dashboard')
            : redirect()->route('tenant.dashboard');
    }
    return redirect()->route('login');
});

// Authentication Routes
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login']);
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::post('/switch-branch', [LoginController::class, 'switchBranch'])->name('branch.switch')->middleware('auth');

// Super Admin Area
Route::middleware(['auth', 'super.admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/', [SuperAdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/tenants', [SuperAdminTenantController::class, 'index'])->name('tenants.index');
    Route::get('/tenants/create', [SuperAdminTenantController::class, 'create'])->name('tenants.create');
    Route::post('/tenants', [SuperAdminTenantController::class, 'store'])->name('tenants.store');
    Route::get('/tenants/{id}', [SuperAdminTenantController::class, 'show'])->name('tenants.show');
    Route::post('/tenants/{id}/status', [SuperAdminTenantController::class, 'updateStatus'])->name('tenants.status');
});

// Tenant Application Area
Route::middleware(['auth', 'tenant.scope'])->prefix('app')->name('tenant.')->group(function () {
    Route::get('/dashboard', [TenantDashboardController::class, 'index'])->name('dashboard');
    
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

    // Products Catalog
    Route::get('/products', [TenantProductController::class, 'index'])->name('products.index')->middleware('permission:products.view');
    Route::get('/products/create', [TenantProductController::class, 'create'])->name('products.create')->middleware('permission:products.create');
    Route::post('/products', [TenantProductController::class, 'store'])->name('products.store')->middleware('permission:products.create');
    Route::get('/products/{id}', [TenantProductController::class, 'show'])->name('products.show')->middleware('permission:products.view');

    // Sales Engine & Returns
    Route::get('/sales', [TenantSaleController::class, 'index'])->name('sales.index')->middleware('permission:sales.view');
    Route::get('/sales/create', [TenantSaleController::class, 'create'])->name('sales.create')->middleware('permission:sales.create');
    Route::post('/sales', [TenantSaleController::class, 'store'])->name('sales.store')->middleware('permission:sales.create');
    Route::get('/sales/{id}', [TenantSaleController::class, 'show'])->name('sales.show')->middleware('permission:sales.view');

    Route::get('/sale-returns', [TenantSaleReturnController::class, 'index'])->name('sale-returns.index')->middleware('permission:sales.return');
    Route::get('/sale-returns/create', [TenantSaleReturnController::class, 'create'])->name('sale-returns.create')->middleware('permission:sales.return');
    Route::post('/sale-returns', [TenantSaleReturnController::class, 'store'])->name('sale-returns.store')->middleware('permission:sales.return');
    Route::get('/sale-returns/{id}', [TenantSaleReturnController::class, 'show'])->name('sale-returns.show')->middleware('permission:sales.return');

    // Purchase Engine & Returns
    Route::get('/purchases', [TenantPurchaseController::class, 'index'])->name('purchases.index')->middleware('permission:purchases.view');
    Route::get('/purchases/create', [TenantPurchaseController::class, 'create'])->name('purchases.create')->middleware('permission:purchases.create');
    Route::post('/purchases', [TenantPurchaseController::class, 'store'])->name('purchases.store')->middleware('permission:purchases.create');
    Route::get('/purchases/{id}', [TenantPurchaseController::class, 'show'])->name('purchases.show')->middleware('permission:purchases.view');

    Route::get('/purchase-returns', [TenantPurchaseReturnController::class, 'index'])->name('purchase-returns.index')->middleware('permission:purchases.return');
    Route::get('/purchase-returns/create', [TenantPurchaseReturnController::class, 'create'])->name('purchase-returns.create')->middleware('permission:purchases.return');
    Route::post('/purchase-returns', [TenantPurchaseReturnController::class, 'store'])->name('purchase-returns.store')->middleware('permission:purchases.return');
    Route::get('/purchase-returns/{id}', [TenantPurchaseReturnController::class, 'show'])->name('purchase-returns.show')->middleware('permission:purchases.return');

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

    // Vendors
    Route::get('/vendors', [TenantVendorController::class, 'index'])->name('vendors.index')->middleware('permission:vendors.view');
    Route::get('/vendors/create', [TenantVendorController::class, 'create'])->name('vendors.create')->middleware('permission:vendors.create');
    Route::post('/vendors', [TenantVendorController::class, 'store'])->name('vendors.store')->middleware('permission:vendors.create');
    Route::get('/vendors/{id}', [TenantVendorController::class, 'show'])->name('vendors.show')->middleware('permission:vendors.view');

    // Cash & Bank Accounts (Separated)
    Route::get('/accounts', [TenantAccountController::class, 'index'])->name('accounts.index')->middleware('permission:accounts.view');
    Route::get('/cash-accounts', [TenantAccountController::class, 'cashIndex'])->name('cash-accounts.index')->middleware('permission:accounts.view');
    Route::post('/cash-accounts', [TenantAccountController::class, 'storeCash'])->name('cash-accounts.store')->middleware('permission:accounts.manage');

    Route::get('/bank-accounts', [TenantAccountController::class, 'bankIndex'])->name('bank-accounts.index')->middleware('permission:accounts.view');
    Route::post('/bank-accounts', [TenantAccountController::class, 'storeBank'])->name('bank-accounts.store')->middleware('permission:accounts.manage');

    Route::get('/accounts/{id}/statement', [TenantAccountController::class, 'statement'])->name('accounts.statement')->middleware('permission:accounts.view');

    // Expense Categories / Heads
    Route::get('/expense-heads', [TenantExpenseHeadController::class, 'index'])->name('expense-heads.index')->middleware('permission:expenses.manage');
    Route::post('/expense-heads', [TenantExpenseHeadController::class, 'store'])->name('expense-heads.store')->middleware('permission:expenses.manage');
    Route::post('/expense-heads/{id}', [TenantExpenseHeadController::class, 'update'])->name('expense-heads.update')->middleware('permission:expenses.manage');

    // Income Categories / Heads
    Route::get('/income-heads', [TenantIncomeHeadController::class, 'index'])->name('income-heads.index')->middleware('permission:expenses.manage');
    Route::post('/income-heads', [TenantIncomeHeadController::class, 'store'])->name('income-heads.store')->middleware('permission:expenses.manage');
    Route::post('/income-heads/{id}', [TenantIncomeHeadController::class, 'update'])->name('income-heads.update')->middleware('permission:expenses.manage');

    // Operating Expenses
    Route::get('/expenses', [TenantExpenseController::class, 'index'])->name('expenses.index')->middleware('permission:expenses.view');
    Route::get('/expenses/create', [TenantExpenseController::class, 'create'])->name('expenses.create')->middleware('permission:expenses.create');
    Route::post('/expenses', [TenantExpenseController::class, 'store'])->name('expenses.store')->middleware('permission:expenses.create');

    // Direct Incomes
    Route::get('/incomes', [TenantIncomeController::class, 'index'])->name('incomes.index')->middleware('permission:vouchers.view');
    Route::get('/incomes/create', [TenantIncomeController::class, 'create'])->name('incomes.create')->middleware('permission:vouchers.create');
    Route::post('/incomes', [TenantIncomeController::class, 'store'])->name('incomes.store')->middleware('permission:vouchers.create');

    // Cash Receipts
    Route::get('/cash-receipts', [TenantCashReceiptController::class, 'index'])->name('cash-receipts.index')->middleware('permission:vouchers.view');
    Route::get('/cash-receipts/create', [TenantCashReceiptController::class, 'create'])->name('cash-receipts.create')->middleware('permission:vouchers.create');
    Route::post('/cash-receipts', [TenantCashReceiptController::class, 'store'])->name('cash-receipts.store')->middleware('permission:vouchers.create');

    // Cash Payments
    Route::get('/cash-payments', [TenantCashPaymentController::class, 'index'])->name('cash-payments.index')->middleware('permission:vouchers.view');
    Route::get('/cash-payments/create', [TenantCashPaymentController::class, 'create'])->name('cash-payments.create')->middleware('permission:vouchers.create');
    Route::post('/cash-payments', [TenantCashPaymentController::class, 'store'])->name('cash-payments.store')->middleware('permission:vouchers.create');

    // Bank Receipts
    Route::get('/bank-receipts', [TenantBankReceiptController::class, 'index'])->name('bank-receipts.index')->middleware('permission:vouchers.view');
    Route::get('/bank-receipts/create', [TenantBankReceiptController::class, 'create'])->name('bank-receipts.create')->middleware('permission:vouchers.create');
    Route::post('/bank-receipts', [TenantBankReceiptController::class, 'store'])->name('bank-receipts.store')->middleware('permission:vouchers.create');

    // Bank Payments
    Route::get('/bank-payments', [TenantBankPaymentController::class, 'index'])->name('bank-payments.index')->middleware('permission:vouchers.view');
    Route::get('/bank-payments/create', [TenantBankPaymentController::class, 'create'])->name('bank-payments.create')->middleware('permission:vouchers.create');
    Route::post('/bank-payments', [TenantBankPaymentController::class, 'store'])->name('bank-payments.store')->middleware('permission:vouchers.create');

    // Dynamic Reporting Engine
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/sales', [TenantReportController::class, 'sales'])->name('sales')->middleware('permission:reports.view');
        Route::get('/purchases', [TenantReportController::class, 'purchases'])->name('purchases')->middleware('permission:reports.view');
        Route::get('/stock', [TenantReportController::class, 'stock'])->name('stock')->middleware('permission:reports.view');
        Route::get('/customer-ledger', [TenantReportController::class, 'customerLedger'])->name('customer-ledger')->middleware('permission:reports.view');
        Route::get('/vendor-ledger', [TenantReportController::class, 'vendorLedger'])->name('vendor-ledger')->middleware('permission:reports.view');
        Route::get('/cash-book', [TenantReportController::class, 'cashBook'])->name('cash-book')->middleware('permission:reports.view');
        Route::get('/profit-loss', [TenantReportController::class, 'profitLoss'])->name('profit-loss')->middleware('permission:reports.view');
    });

    // Audit Logs
    Route::get('/audit-logs', [TenantAuditLogController::class, 'index'])->name('audit-logs.index')->middleware('permission:settings.manage');

    // Branch Management
    Route::get('/branches', [TenantBranchController::class, 'index'])->name('branches.index')->middleware('permission:settings.manage');
    Route::post('/branches', [TenantBranchController::class, 'store'])->name('branches.store')->middleware('permission:settings.manage');
    Route::post('/branches/{id}', [TenantBranchController::class, 'update'])->name('branches.update')->middleware('permission:settings.manage');
    
    // User & Role Management
    Route::get('/users', [TenantUserController::class, 'index'])->name('users.index')->middleware('permission:users.manage');
    Route::post('/users', [TenantUserController::class, 'store'])->name('users.store')->middleware('permission:users.manage');

    Route::get('/roles', [TenantRoleController::class, 'index'])->name('roles.index')->middleware('permission:roles.manage');
    Route::get('/roles/create', [TenantRoleController::class, 'create'])->name('roles.create')->middleware('permission:roles.manage');
    Route::post('/roles', [TenantRoleController::class, 'store'])->name('roles.store')->middleware('permission:roles.manage');
    Route::get('/roles/{id}/edit', [TenantRoleController::class, 'edit'])->name('roles.edit')->middleware('permission:roles.manage');
    Route::post('/roles/{id}', [TenantRoleController::class, 'update'])->name('roles.update')->middleware('permission:roles.manage');
    Route::post('/roles/{id}/delete', [TenantRoleController::class, 'destroy'])->name('roles.destroy')->middleware('permission:roles.manage');

    // Tenant Settings
    Route::get('/settings', [TenantSettingController::class, 'index'])->name('settings.index')->middleware('permission:settings.manage');
    Route::post('/settings', [TenantSettingController::class, 'update'])->name('settings.update')->middleware('permission:settings.manage');
});
