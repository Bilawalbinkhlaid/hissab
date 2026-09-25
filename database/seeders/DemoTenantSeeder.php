<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DemoTenantSeeder extends Seeder
{
    public function run()
    {
        // 1. Create Demo Tenant
        $tenantId = DB::table('tenants')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'name' => 'ABC Traders',
            'legal_name' => 'ABC Traders Pvt Ltd',
            'email' => 'info@abctraders.com',
            'phone' => '+92 300 1234567',
            'address' => 'Main Commercial Market, Saddar, Karachi',
            'website' => 'https://abctraders.example.com',
            'tax_number' => 'NTN-1234567-8',
            'registration_no' => 'REG-987654',
            'currency' => 'PKR',
            'date_format' => 'Y-m-d',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 2. Default Tenant Settings
        $defaultSettings = [
            ['setting_key' => 'allow_zero_stock_sale', 'setting_value' => '0', 'setting_type' => 'boolean'],
            ['setting_key' => 'allow_negative_stock', 'setting_value' => '0', 'setting_type' => 'boolean'],
            ['setting_key' => 'allow_selling_inactive_products', 'setting_value' => '0', 'setting_type' => 'boolean'],
            ['setting_key' => 'sale_prefix', 'setting_value' => 'INV-', 'setting_type' => 'string'],
            ['setting_key' => 'purchase_prefix', 'setting_value' => 'PUR-', 'setting_type' => 'string'],
            ['setting_key' => 'sale_return_prefix', 'setting_value' => 'SR-', 'setting_type' => 'string'],
            ['setting_key' => 'purchase_return_prefix', 'setting_value' => 'PR-', 'setting_type' => 'string'],
            ['setting_key' => 'cash_receipt_prefix', 'setting_value' => 'CR-', 'setting_type' => 'string'],
            ['setting_key' => 'cash_payment_prefix', 'setting_value' => 'CP-', 'setting_type' => 'string'],
            ['setting_key' => 'bank_receipt_prefix', 'setting_value' => 'BR-', 'setting_type' => 'string'],
            ['setting_key' => 'bank_payment_prefix', 'setting_value' => 'BP-', 'setting_type' => 'string'],
            ['setting_key' => 'expense_prefix', 'setting_value' => 'EXP-', 'setting_type' => 'string'],
            ['setting_key' => 'tax_enabled', 'setting_value' => '1', 'setting_type' => 'boolean'],
            ['setting_key' => 'tax_percentage', 'setting_value' => '17.00', 'setting_type' => 'decimal'],
            ['setting_key' => 'price_editing_allowed', 'setting_value' => '1', 'setting_type' => 'boolean'],
            ['setting_key' => 'company_address', 'setting_value' => 'Main Commercial Market, Saddar, Karachi', 'setting_type' => 'string'],
        ];

        foreach ($defaultSettings as $setting) {
            DB::table('tenant_settings')->insert([
                'tenant_id' => $tenantId,
                'setting_key' => $setting['setting_key'],
                'setting_value' => $setting['setting_value'],
                'setting_type' => $setting['setting_type'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 3. Create Branches
        $mainBranchId = DB::table('branches')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_code' => 'BR-001',
            'name' => 'Main Branch',
            'phone' => '+92 300 1234567',
            'email' => 'main@abctraders.com',
            'address' => 'Saddar Market, Karachi',
            'city' => 'Karachi',
            'manager_name' => 'Ali Khan',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $secondBranchId = DB::table('branches')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_code' => 'BR-002',
            'name' => 'University Road Branch',
            'phone' => '+92 300 7654321',
            'email' => 'uni@abctraders.com',
            'address' => 'University Road, Karachi',
            'city' => 'Karachi',
            'manager_name' => 'Usman Tariq',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 4. Tenant Owner Role
        $roleId = DB::table('roles')->insertGetId([
            'tenant_id' => $tenantId,
            'name' => 'Tenant Owner',
            'slug' => 'tenant-owner',
            'description' => 'Full administrative access to tenant organization',
            'is_system' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Assign all permissions to Tenant Owner role
        $allPermissions = DB::table('permissions')->get();
        foreach ($allPermissions as $perm) {
            DB::table('role_permissions')->insert([
                'role_id' => $roleId,
                'permission_id' => $perm->id,
            ]);
        }

        // 5. Tenant Owner User
        $userId = DB::table('users')->insertGetId([
            'tenant_id' => $tenantId,
            'branch_id' => $mainBranchId,
            'name' => 'ABC Owner',
            'email' => 'owner@abctraders.com',
            'phone' => '+92 300 9999999',
            'password' => Hash::make('password'),
            'is_super_admin' => false,
            'all_branches_access' => true,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
        ]);

        // 6. Default Cash and Bank Accounts
        DB::table('accounts')->insert([
            [
                'tenant_id' => $tenantId,
                'branch_id' => $mainBranchId,
                'account_name' => 'Main Cash',
                'account_number' => null,
                'account_type' => 'cash',
                'bank_name' => null,
                'opening_balance' => 50000.00,
                'current_balance' => 50000.00,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tenant_id' => $tenantId,
                'branch_id' => $mainBranchId,
                'account_name' => 'HBL Bank Account',
                'account_number' => 'PK12HABB000123456789',
                'account_type' => 'bank',
                'bank_name' => 'Habib Bank Limited',
                'opening_balance' => 250000.00,
                'current_balance' => 250000.00,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ]);

        // 7. Default Expense Heads
        $expenseHeads = ['Rent', 'Electricity', 'Internet', 'Salaries', 'Office Supplies', 'Transportation', 'Maintenance'];
        foreach ($expenseHeads as $head) {
            DB::table('expense_heads')->insert([
                'tenant_id' => $tenantId,
                'name' => $head,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
