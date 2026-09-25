<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use App\Services\SalePostingService;

class MasterDataSeeder extends Seeder
{
    public function run()
    {
        $tenant = DB::table('tenants')->first();
        if (!$tenant) return;

        $tenantId = $tenant->id;
        $branch = DB::table('branches')->where('tenant_id', $tenantId)->first();
        $branchId = $branch ? $branch->id : null;
        $user = DB::table('users')->where('tenant_id', $tenantId)->first();
        $userId = $user ? $user->id : 1;

        // Clean out existing data to prevent duplicate keys on re-seeding
        DB::table('sale_return_items')->delete();
        DB::table('sale_returns')->delete();
        DB::table('sale_items')->delete();
        DB::table('sales')->delete();
        DB::table('customer_ledger')->delete();
        DB::table('vendor_ledger')->delete();
        DB::table('financial_transactions')->delete();
        DB::table('stock_transactions')->delete();
        DB::table('product_branch')->delete();
        DB::table('products')->delete();
        DB::table('customers')->delete();
        DB::table('vendors')->delete();
        DB::table('units')->delete();
        DB::table('brands')->delete();
        DB::table('categories')->delete();

        // 1. Categories
        $catElectronics = DB::table('categories')->insertGetId([
            'tenant_id' => $tenantId, 'name' => 'Electronics', 'slug' => 'electronics', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()
        ]);
        $catLaptops = DB::table('categories')->insertGetId([
            'tenant_id' => $tenantId, 'name' => 'Laptops & Computers', 'slug' => 'laptops-computers', 'parent_id' => $catElectronics, 'status' => 'active', 'created_at' => now(), 'updated_at' => now()
        ]);

        // 2. Brands
        $brandDell = DB::table('brands')->insertGetId([
            'tenant_id' => $tenantId, 'name' => 'Dell', 'slug' => 'dell', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()
        ]);
        $brandHP = DB::table('brands')->insertGetId([
            'tenant_id' => $tenantId, 'name' => 'HP', 'slug' => 'hp', 'status' => 'active', 'created_at' => now(), 'updated_at' => now()
        ]);

        // 3. Units
        $unitPcs = DB::table('units')->insertGetId([
            'tenant_id' => $tenantId, 'name' => 'Pieces', 'short_name' => 'pcs', 'allow_decimal' => false, 'created_at' => now(), 'updated_at' => now()
        ]);

        // 4. Products
        $p1 = DB::table('products')->insertGetId([
            'tenant_id' => $tenantId,
            'category_id' => $catLaptops,
            'brand_id' => $brandDell,
            'unit_id' => $unitPcs,
            'sku' => 'DELL-INS-15',
            'barcode' => '8901234567890',
            'name' => 'Dell Inspiron 15 Core i5 11th Gen',
            'purchase_price' => 145000.00,
            'sale_price' => 165000.00,
            'reorder_level' => 5.000,
            'status' => 'active',
            'created_at' => now(), 'updated_at' => now()
        ]);

        $p2 = DB::table('products')->insertGetId([
            'tenant_id' => $tenantId,
            'category_id' => $catLaptops,
            'brand_id' => $brandHP,
            'unit_id' => $unitPcs,
            'sku' => 'HP-PAV-14',
            'barcode' => '8901234567891',
            'name' => 'HP Pavilion 14 Core i7 12th Gen',
            'purchase_price' => 180000.00,
            'sale_price' => 205000.00,
            'reorder_level' => 3.000,
            'status' => 'active',
            'created_at' => now(), 'updated_at' => now()
        ]);

        if ($branchId) {
            DB::table('product_branch')->insert([
                ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'product_id' => $p1, 'current_stock' => 15.000, 'created_at' => now(), 'updated_at' => now()],
                ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'product_id' => $p2, 'current_stock' => 8.000, 'created_at' => now(), 'updated_at' => now()],
            ]);

            DB::table('stock_transactions')->insert([
                ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'product_id' => $p1, 'transaction_date' => date('Y-m-d'), 'reference_type' => 'opening_stock', 'reference_id' => $p1, 'quantity_in' => 15.000, 'unit_cost' => 145000.00, 'balance_after' => 15.000, 'notes' => 'Opening Stock', 'created_by' => $userId, 'created_at' => now()],
                ['tenant_id' => $tenantId, 'branch_id' => $branchId, 'product_id' => $p2, 'transaction_date' => date('Y-m-d'), 'reference_type' => 'opening_stock', 'reference_id' => $p2, 'quantity_in' => 8.000, 'unit_cost' => 180000.00, 'balance_after' => 8.000, 'notes' => 'Opening Stock', 'created_by' => $userId, 'created_at' => now()],
            ]);
        }

        // 5. Customers
        $c1 = DB::table('customers')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'customer_code' => 'CUST-00001',
            'name' => 'Tariq Computer Services',
            'contact_person' => 'Tariq Mehmood',
            'phone' => '+92 300 9876543',
            'email' => 'tariq@tcs.example.com',
            'city' => 'Karachi',
            'customer_type' => 'wholesale',
            'opening_balance' => 25000.00,
            'opening_balance_type' => 'debit',
            'credit_limit' => 100000.00,
            'status' => 'active',
            'created_at' => now(), 'updated_at' => now()
        ]);

        if ($branchId) {
            DB::table('customer_ledger')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $c1,
                'entry_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $c1,
                'reference_no' => 'CUST-00001',
                'description' => 'Opening Balance',
                'debit' => 25000.00,
                'credit' => 0.00,
                'running_balance' => 25000.00,
                'created_at' => now()
            ]);
        }

        // 6. Vendors
        $v1 = DB::table('vendors')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'vendor_code' => 'VEND-00001',
            'name' => 'Apex IT Distributors',
            'contact_person' => 'Shahid Khan',
            'phone' => '+92 321 1122334',
            'email' => 'sales@apexit.example.com',
            'city' => 'Lahore',
            'opening_balance' => 50000.00,
            'opening_balance_type' => 'credit',
            'credit_limit' => 500000.00,
            'status' => 'active',
            'created_at' => now(), 'updated_at' => now()
        ]);

        if ($branchId) {
            DB::table('vendor_ledger')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_id' => $v1,
                'entry_date' => date('Y-m-d'),
                'reference_type' => 'opening_balance',
                'reference_id' => $v1,
                'reference_no' => 'VEND-00001',
                'description' => 'Opening Balance',
                'debit' => 0.00,
                'credit' => 50000.00,
                'running_balance' => 50000.00,
                'created_at' => now()
            ]);
        }

        // 7. Post Sample Sale Invoice using SalePostingService
        if ($branchId) {
            $cashAccount = DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->first();

            SalePostingService::postSale([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $c1,
                'sale_date' => date('Y-m-d'),
                'discount_amount' => 5000.00,
                'paid_amount' => 100000.00,
                'account_id' => $cashAccount ? $cashAccount->id : null,
                'notes' => 'Sample initial sale invoice',
            ], [
                [
                    'product_id' => $p1,
                    'quantity' => 1.000,
                    'unit_price' => 165000.00,
                    'discount' => 0.00,
                    'tax' => 0.00,
                ]
            ]);

            // 8. Post Sample Purchase Order using PurchasePostingService
            \App\Services\PurchasePostingService::postPurchase([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_id' => $v1,
                'vendor_invoice_no' => 'BILL-8899',
                'purchase_date' => date('Y-m-d'),
                'discount_amount' => 10000.00,
                'paid_amount' => 300000.00,
                'account_id' => $cashAccount ? $cashAccount->id : null,
                'notes' => 'Initial stock purchase order from Apex IT',
            ], [
                [
                    'product_id' => $p1,
                    'quantity' => 3.000,
                    'unit_cost' => 145000.00,
                    'discount' => 0.00,
                    'tax' => 0.00,
                ]
            ]);
        }
    }
}
