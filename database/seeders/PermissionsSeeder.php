<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PermissionsSeeder extends Seeder
{
    public function run()
    {
        $permissions = [
            // Sales Module
            ['module' => 'Sales', 'name' => 'View Sales', 'slug' => 'sales.view'],
            ['module' => 'Sales', 'name' => 'Create Sales', 'slug' => 'sales.create'],
            ['module' => 'Sales', 'name' => 'Edit Sales', 'slug' => 'sales.edit'],
            ['module' => 'Sales', 'name' => 'Delete Sales', 'slug' => 'sales.delete'],
            ['module' => 'Sales', 'name' => 'Return Sales', 'slug' => 'sales.return'],

            // Purchase Module
            ['module' => 'Purchases', 'name' => 'View Purchases', 'slug' => 'purchases.view'],
            ['module' => 'Purchases', 'name' => 'Create Purchases', 'slug' => 'purchases.create'],
            ['module' => 'Purchases', 'name' => 'Edit Purchases', 'slug' => 'purchases.edit'],
            ['module' => 'Purchases', 'name' => 'Delete Purchases', 'slug' => 'purchases.delete'],
            ['module' => 'Purchases', 'name' => 'Return Purchases', 'slug' => 'purchases.return'],

            // Customers
            ['module' => 'Customers', 'name' => 'View Customers', 'slug' => 'customers.view'],
            ['module' => 'Customers', 'name' => 'Create Customers', 'slug' => 'customers.create'],
            ['module' => 'Customers', 'name' => 'Edit Customers', 'slug' => 'customers.edit'],
            ['module' => 'Customers', 'name' => 'Delete Customers', 'slug' => 'customers.delete'],

            // Vendors
            ['module' => 'Vendors', 'name' => 'View Vendors', 'slug' => 'vendors.view'],
            ['module' => 'Vendors', 'name' => 'Create Vendors', 'slug' => 'vendors.create'],
            ['module' => 'Vendors', 'name' => 'Edit Vendors', 'slug' => 'vendors.edit'],
            ['module' => 'Vendors', 'name' => 'Delete Vendors', 'slug' => 'vendors.delete'],

            // Products & Inventory
            ['module' => 'Products', 'name' => 'View Products', 'slug' => 'products.view'],
            ['module' => 'Products', 'name' => 'Create Products', 'slug' => 'products.create'],
            ['module' => 'Products', 'name' => 'Edit Products', 'slug' => 'products.edit'],
            ['module' => 'Products', 'name' => 'Delete Products', 'slug' => 'products.delete'],
            ['module' => 'Inventory', 'name' => 'Manage Inventory', 'slug' => 'inventory.manage'],
            ['module' => 'Inventory', 'name' => 'Transfer Stock', 'slug' => 'inventory.transfer'],

            // Accounts & Ledgers
            ['module' => 'Accounts', 'name' => 'View Accounts', 'slug' => 'accounts.view'],
            ['module' => 'Accounts', 'name' => 'Manage Accounts', 'slug' => 'accounts.manage'],
            ['module' => 'Financials', 'name' => 'Manage Receipts & Payments', 'slug' => 'financials.transact'],
            ['module' => 'Financials', 'name' => 'View Party Ledgers', 'slug' => 'ledger.view'],

            // Expenses
            ['module' => 'Expenses', 'name' => 'View Expenses', 'slug' => 'expenses.view'],
            ['module' => 'Expenses', 'name' => 'Create Expenses', 'slug' => 'expenses.create'],
            ['module' => 'Expenses', 'name' => 'Manage Heads', 'slug' => 'expenses.heads'],

            // Reports & Settings
            ['module' => 'Reports', 'name' => 'View Reports', 'slug' => 'reports.view'],
            ['module' => 'Settings', 'name' => 'Manage Tenant Settings', 'slug' => 'settings.manage'],
            ['module' => 'Users', 'name' => 'Manage Users & Roles', 'slug' => 'users.manage'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                ['module' => $perm['module'], 'name' => $perm['name']]
            );
        }
    }
}
