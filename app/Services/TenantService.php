<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TenantService
{
    /**
     * Create a new tenant with initial setup (Default branch, settings, owner, accounts, expense heads).
     */
    public static function createTenant(array $tenantData, array $ownerData)
    {
        return DB::transaction(function () use ($tenantData, $ownerData) {
            // 1. Create Tenant
            $tenantId = DB::table('tenants')->insertGetId([
                'uuid' => (string) Str::uuid(),
                'name' => $tenantData['name'],
                'legal_name' => $tenantData['legal_name'] ?? $tenantData['name'],
                'email' => $tenantData['email'],
                'phone' => $tenantData['phone'],
                'address' => $tenantData['address'] ?? null,
                'logo' => $tenantData['logo'] ?? 'images/logo.png',
                'tax_number' => $tenantData['tax_number'] ?? null,
                'currency' => $tenantData['currency'] ?? 'PKR',
                'date_format' => $tenantData['date_format'] ?? 'Y-m-d',
                'status' => $tenantData['status'] ?? 'active',
                'subscription_expires_at' => $tenantData['subscription_expires_at'] ?? null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Insert Default Settings
            $defaultSettings = [
                ['setting_key' => 'allow_zero_stock_sale', 'setting_value' => '0', 'setting_type' => 'boolean'],
                ['setting_key' => 'allow_negative_stock', 'setting_value' => '0', 'setting_type' => 'boolean'],
                ['setting_key' => 'sale_prefix', 'setting_value' => 'INV-', 'setting_type' => 'string'],
                ['setting_key' => 'purchase_prefix', 'setting_value' => 'PUR-', 'setting_type' => 'string'],
                ['setting_key' => 'sale_return_prefix', 'setting_value' => 'SR-', 'setting_type' => 'string'],
                ['setting_key' => 'purchase_return_prefix', 'setting_value' => 'PR-', 'setting_type' => 'string'],
                ['setting_key' => 'cash_receipt_prefix', 'setting_value' => 'CR-', 'setting_type' => 'string'],
                ['setting_key' => 'cash_payment_prefix', 'setting_value' => 'CP-', 'setting_type' => 'string'],
                ['setting_key' => 'expense_prefix', 'setting_value' => 'EXP-', 'setting_type' => 'string'],
                ['setting_key' => 'tax_enabled', 'setting_value' => '1', 'setting_type' => 'boolean'],
                ['setting_key' => 'tax_percentage', 'setting_value' => '17.00', 'setting_type' => 'decimal'],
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

            // 3. Create Main Branch
            $branchId = DB::table('branches')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_code' => 'BR-001',
                'name' => 'Main Branch',
                'phone' => $tenantData['phone'],
                'email' => $tenantData['email'],
                'address' => $tenantData['address'] ?? null,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 4. Create Tenant Owner Role
            $roleId = DB::table('roles')->insertGetId([
                'tenant_id' => $tenantId,
                'name' => 'Tenant Owner',
                'slug' => 'tenant-owner',
                'description' => 'Full administrative access to tenant organization',
                'is_system' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $permissions = DB::table('permissions')->get();
            foreach ($permissions as $perm) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $perm->id,
                ]);
            }

            // 5. Create Owner User
            $userId = DB::table('users')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'name' => $ownerData['name'],
                'email' => $ownerData['email'],
                'phone' => $ownerData['phone'] ?? null,
                'password' => Hash::make($ownerData['password']),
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

            // 6. Default Expense Heads
            $expenseHeads = ['Rent', 'Electricity', 'Internet', 'Salaries', 'Office Supplies', 'Transportation'];
            foreach ($expenseHeads as $head) {
                DB::table('expense_heads')->insert([
                    'tenant_id' => $tenantId,
                    'name' => $head,
                    'status' => 'active',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // 7. Default Cash Account
            DB::table('accounts')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'account_name' => 'Cash',
                'account_number' => null,
                'account_type' => 'cash',
                'bank_name' => null,
                'opening_balance' => 0.00,
                'current_balance' => 0.00,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            AuditService::log('create', 'tenants', $tenantId, null, ['tenant' => $tenantData['name']]);

            return $tenantId;
        });
    }
}
