<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            // 1. Sales Engine
            ['name' => 'View Sales Invoices', 'slug' => 'sales.view', 'module' => 'Sales Engine'],
            ['name' => 'POS / Create New Sale', 'slug' => 'sales.create', 'module' => 'Sales Engine'],
            ['name' => 'Edit Sales Invoices', 'slug' => 'sales.edit', 'module' => 'Sales Engine'],
            ['name' => 'Delete Sales Invoices', 'slug' => 'sales.delete', 'module' => 'Sales Engine'],
            ['name' => 'View / Process Sales Returns', 'slug' => 'sales.return', 'module' => 'Sales Engine'],
            ['name' => 'Edit Sales Returns', 'slug' => 'sale_returns.edit', 'module' => 'Sales Engine'],
            ['name' => 'Delete Sales Returns', 'slug' => 'sale_returns.delete', 'module' => 'Sales Engine'],

            // 2. Purchase Engine
            ['name' => 'View Purchase Orders', 'slug' => 'purchases.view', 'module' => 'Purchase Engine'],
            ['name' => 'Create New Purchase Order', 'slug' => 'purchases.create', 'module' => 'Purchase Engine'],
            ['name' => 'Edit Purchase Orders', 'slug' => 'purchases.edit', 'module' => 'Purchase Engine'],
            ['name' => 'Delete Purchase Orders', 'slug' => 'purchases.delete', 'module' => 'Purchase Engine'],
            ['name' => 'View / Process Purchase Returns', 'slug' => 'purchases.return', 'module' => 'Purchase Engine'],
            ['name' => 'Edit Purchase Returns', 'slug' => 'purchase_returns.edit', 'module' => 'Purchase Engine'],
            ['name' => 'Delete Purchase Returns', 'slug' => 'purchase_returns.delete', 'module' => 'Purchase Engine'],

            // 3. Inventory Engine
            ['name' => 'View Stock Transfers', 'slug' => 'inventory.transfer', 'module' => 'Inventory Engine'],
            ['name' => 'Create Stock Transfers', 'slug' => 'inventory.transfer_create', 'module' => 'Inventory Engine'],
            ['name' => 'Delete Stock Transfers', 'slug' => 'inventory.transfer_delete', 'module' => 'Inventory Engine'],
            ['name' => 'View Stock Adjustments', 'slug' => 'inventory.manage', 'module' => 'Inventory Engine'],
            ['name' => 'Create Stock Adjustments', 'slug' => 'inventory.adjustment_create', 'module' => 'Inventory Engine'],
            ['name' => 'Delete Stock Adjustments', 'slug' => 'inventory.adjustment_delete', 'module' => 'Inventory Engine'],
            ['name' => 'View Stock Valuation & Ledger', 'slug' => 'inventory.ledger_view', 'module' => 'Inventory Engine'],

            // 4. Setup Menu - Master Data
            ['name' => 'View Customers / Parties', 'slug' => 'customers.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Customers', 'slug' => 'customers.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Customers', 'slug' => 'customers.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Customers', 'slug' => 'customers.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Vendors', 'slug' => 'vendors.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Vendors', 'slug' => 'vendors.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Vendors', 'slug' => 'vendors.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Vendors', 'slug' => 'vendors.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Categories', 'slug' => 'categories.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Categories', 'slug' => 'categories.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Categories', 'slug' => 'categories.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Categories', 'slug' => 'categories.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Products Catalog', 'slug' => 'products.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Products', 'slug' => 'products.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Products', 'slug' => 'products.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Products', 'slug' => 'products.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Brands', 'slug' => 'brands.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Brands', 'slug' => 'brands.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Brands', 'slug' => 'brands.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Brands', 'slug' => 'brands.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Measurement Units', 'slug' => 'units.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Measurement Units', 'slug' => 'units.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Measurement Units', 'slug' => 'units.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Measurement Units', 'slug' => 'units.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Cash Accounts', 'slug' => 'cash_accounts.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Cash Accounts', 'slug' => 'cash_accounts.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Cash Accounts', 'slug' => 'cash_accounts.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Cash Accounts', 'slug' => 'cash_accounts.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Bank Accounts', 'slug' => 'bank_accounts.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Bank Accounts', 'slug' => 'bank_accounts.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Bank Accounts', 'slug' => 'bank_accounts.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Bank Accounts', 'slug' => 'bank_accounts.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Expense Heads', 'slug' => 'expense_heads.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Expense Heads', 'slug' => 'expense_heads.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Expense Heads', 'slug' => 'expense_heads.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Expense Heads', 'slug' => 'expense_heads.delete', 'module' => 'Setup Menu'],

            ['name' => 'View Income Heads', 'slug' => 'income_heads.view', 'module' => 'Setup Menu'],
            ['name' => 'Create Income Heads', 'slug' => 'income_heads.create', 'module' => 'Setup Menu'],
            ['name' => 'Edit Income Heads', 'slug' => 'income_heads.edit', 'module' => 'Setup Menu'],
            ['name' => 'Delete Income Heads', 'slug' => 'income_heads.delete', 'module' => 'Setup Menu'],

            // 5. Vouchers Menu
            ['name' => 'View Cash Receipts (CRV)', 'slug' => 'vouchers.crv_view', 'module' => 'Vouchers Menu'],
            ['name' => 'Create Cash Receipts (CRV)', 'slug' => 'vouchers.crv_create', 'module' => 'Vouchers Menu'],
            ['name' => 'Edit Cash Receipts (CRV)', 'slug' => 'vouchers.crv_edit', 'module' => 'Vouchers Menu'],
            ['name' => 'Delete Cash Receipts (CRV)', 'slug' => 'vouchers.crv_delete', 'module' => 'Vouchers Menu'],

            ['name' => 'View Cash Payments (CPV)', 'slug' => 'vouchers.cpv_view', 'module' => 'Vouchers Menu'],
            ['name' => 'Create Cash Payments (CPV)', 'slug' => 'vouchers.cpv_create', 'module' => 'Vouchers Menu'],
            ['name' => 'Edit Cash Payments (CPV)', 'slug' => 'vouchers.cpv_edit', 'module' => 'Vouchers Menu'],
            ['name' => 'Delete Cash Payments (CPV)', 'slug' => 'vouchers.cpv_delete', 'module' => 'Vouchers Menu'],

            ['name' => 'View Bank Receipts (BRV)', 'slug' => 'vouchers.brv_view', 'module' => 'Vouchers Menu'],
            ['name' => 'Create Bank Receipts (BRV)', 'slug' => 'vouchers.brv_create', 'module' => 'Vouchers Menu'],
            ['name' => 'Edit Bank Receipts (BRV)', 'slug' => 'vouchers.brv_edit', 'module' => 'Vouchers Menu'],
            ['name' => 'Delete Bank Receipts (BRV)', 'slug' => 'vouchers.brv_delete', 'module' => 'Vouchers Menu'],

            ['name' => 'View Bank Payments (BPV)', 'slug' => 'vouchers.bpv_view', 'module' => 'Vouchers Menu'],
            ['name' => 'Create Bank Payments (BPV)', 'slug' => 'vouchers.bpv_create', 'module' => 'Vouchers Menu'],
            ['name' => 'Edit Bank Payments (BPV)', 'slug' => 'vouchers.bpv_edit', 'module' => 'Vouchers Menu'],
            ['name' => 'Delete Bank Payments (BPV)', 'slug' => 'vouchers.bpv_delete', 'module' => 'Vouchers Menu'],

            ['name' => 'View Operating Expenses', 'slug' => 'expenses.view', 'module' => 'Vouchers Menu'],
            ['name' => 'Record Operating Expenses', 'slug' => 'expenses.create', 'module' => 'Vouchers Menu'],
            ['name' => 'Edit Operating Expenses', 'slug' => 'expenses.edit', 'module' => 'Vouchers Menu'],
            ['name' => 'Delete Operating Expenses', 'slug' => 'expenses.delete', 'module' => 'Vouchers Menu'],

            ['name' => 'View Direct Income', 'slug' => 'income.view', 'module' => 'Vouchers Menu'],
            ['name' => 'Record Direct Income', 'slug' => 'income.create', 'module' => 'Vouchers Menu'],
            ['name' => 'Edit Direct Income', 'slug' => 'income.edit', 'module' => 'Vouchers Menu'],
            ['name' => 'Delete Direct Income', 'slug' => 'income.delete', 'module' => 'Vouchers Menu'],

            // 6. Reports & Analytics
            ['name' => 'View Sales Report', 'slug' => 'reports.sales', 'module' => 'Reports & Analytics'],
            ['name' => 'View Purchase Report', 'slug' => 'reports.purchases', 'module' => 'Reports & Analytics'],
            ['name' => 'View Stock Valuation Report', 'slug' => 'reports.stock', 'module' => 'Reports & Analytics'],
            ['name' => 'View Customer Ledger', 'slug' => 'reports.customer_ledger', 'module' => 'Reports & Analytics'],
            ['name' => 'View Vendor Ledger', 'slug' => 'reports.vendor_ledger', 'module' => 'Reports & Analytics'],
            ['name' => 'View Receivables Summary', 'slug' => 'reports.receivables', 'module' => 'Reports & Analytics'],
            ['name' => 'View Payables Summary', 'slug' => 'reports.payables', 'module' => 'Reports & Analytics'],
            ['name' => 'View Cash & Day Book', 'slug' => 'reports.cash_book', 'module' => 'Reports & Analytics'],
            ['name' => 'View Profit & Loss (P&L)', 'slug' => 'reports.profit_loss', 'module' => 'Reports & Analytics'],

            // 7. Administration
            ['name' => 'View Branches', 'slug' => 'branches.view', 'module' => 'Administration'],
            ['name' => 'Create Branches', 'slug' => 'branches.create', 'module' => 'Administration'],
            ['name' => 'Edit Branches', 'slug' => 'branches.edit', 'module' => 'Administration'],
            ['name' => 'Delete Branches', 'slug' => 'branches.delete', 'module' => 'Administration'],

            ['name' => 'View User Accounts', 'slug' => 'users.view', 'module' => 'Administration'],
            ['name' => 'Create User Accounts', 'slug' => 'users.create', 'module' => 'Administration'],
            ['name' => 'Edit User Accounts', 'slug' => 'users.edit', 'module' => 'Administration'],
            ['name' => 'Delete User Accounts', 'slug' => 'users.delete', 'module' => 'Administration'],

            ['name' => 'View Custom Roles & Permissions', 'slug' => 'roles.view', 'module' => 'Administration'],
            ['name' => 'Create Custom Roles & Permissions', 'slug' => 'roles.create', 'module' => 'Administration'],
            ['name' => 'Edit Custom Roles & Permissions', 'slug' => 'roles.edit', 'module' => 'Administration'],
            ['name' => 'Delete Custom Roles & Permissions', 'slug' => 'roles.delete', 'module' => 'Administration'],

            ['name' => 'View System Audit Trail', 'slug' => 'audit_logs.view', 'module' => 'Administration'],
            ['name' => 'Manage Settings', 'slug' => 'settings.manage', 'module' => 'Administration'],

            // 8. HR & Payroll
            ['name' => 'View Employees Directory', 'slug' => 'hr.employees_view', 'module' => 'HR & Payroll'],
            ['name' => 'Register & Manage Employees', 'slug' => 'hr.employees_manage', 'module' => 'HR & Payroll'],
            ['name' => 'Manage Allowances & Deductions', 'slug' => 'hr.components_manage', 'module' => 'HR & Payroll'],
            ['name' => 'View Payroll Sheets & Slips', 'slug' => 'hr.payroll_view', 'module' => 'HR & Payroll'],
            ['name' => 'Generate Monthly Payroll', 'slug' => 'hr.payroll_generate', 'module' => 'HR & Payroll'],
            ['name' => 'Disburse / Pay Salaries (Cash/Bank)', 'slug' => 'hr.payroll_pay', 'module' => 'HR & Payroll'],
            ['name' => 'Delete / Reverse Payroll Runs', 'slug' => 'hr.payroll_delete', 'module' => 'HR & Payroll'],
        ];

        foreach ($permissions as $p) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $p['slug']],
                [
                    'name' => $p['name'],
                    'module' => $p['module'],
                ]
            );
        }

        // Attach all permissions to all Tenant Owner roles
        $ownerRoles = DB::table('roles')->where('slug', 'tenant-owner')->orWhere('name', 'Tenant Owner')->pluck('id');
        $allPerms = DB::table('permissions')->pluck('id');

        foreach ($ownerRoles as $rId) {
            foreach ($allPerms as $pId) {
                DB::table('role_permissions')->updateOrInsert([
                    'role_id' => $rId,
                    'permission_id' => $pId,
                ]);
            }
        }
    }
}
