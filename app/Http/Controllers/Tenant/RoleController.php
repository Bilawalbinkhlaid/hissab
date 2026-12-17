<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use App\Services\AuditService;

class RoleController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $roles = DB::table('roles')
            ->where('tenant_id', $tenantId)
            ->orWhereNull('tenant_id')
            ->orderBy('id', 'desc')
            ->get();

        foreach ($roles as $r) {
            $r->users_count = DB::table('user_roles')->where('role_id', $r->id)->count();
            $r->permissions_count = DB::table('role_permissions')->where('role_id', $r->id)->count();
        }

        return view('tenant.roles.index', compact('roles'));
    }

    public function create()
    {
        $rawPermissions = DB::table('permissions')->get();
        $permissionsByModule = $this->groupPermissions($rawPermissions);

        return view('tenant.roles.create', compact('permissionsByModule'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'permissions' => 'required|array|min:1',
        ]);

        $tenantId = active_tenant_id();
        $slug = Str::slug($request->name);

        return DB::transaction(function () use ($tenantId, $request, $slug) {
            $roleId = DB::table('roles')->insertGetId([
                'tenant_id' => $tenantId,
                'name' => $request->name,
                'slug' => $slug,
                'description' => $request->description,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            foreach ($request->permissions as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permId,
                ]);
            }

            AuditService::log('create', 'roles', $roleId, null, ['role_name' => $request->name, 'permissions_count' => count($request->permissions)]);

            return redirect()->route('tenant.roles.index')->with('success', "Role '{$request->name}' created successfully with assigned permissions!");
        });
    }

    public function edit($id)
    {
        $tenantId = active_tenant_id();

        $role = DB::table('roles')
            ->where('id', $id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->first();

        if (!$role) {
            abort(404, 'Role not found.');
        }

        $assignedPermissionIds = DB::table('role_permissions')
            ->where('role_id', $id)
            ->pluck('permission_id')
            ->toArray();

        $rawPermissions = DB::table('permissions')->get();
        $permissionsByModule = $this->groupPermissions($rawPermissions);

        return view('tenant.roles.edit', compact('role', 'assignedPermissionIds', 'permissionsByModule'));
    }

    private function groupPermissions($permissions)
    {
        $grouped = [];

        $actionMap = [
            'sales.view' => 'View / List', 'sales.create' => 'Create', 'sales.edit' => 'Edit', 'sales.delete' => 'Delete', 'sales.return' => 'View / List',
            'sale_returns.edit' => 'Edit', 'sale_returns.delete' => 'Delete',
            'purchases.view' => 'View / List', 'purchases.create' => 'Create', 'purchases.edit' => 'Edit', 'purchases.delete' => 'Delete', 'purchases.return' => 'View / List',
            'purchase_returns.edit' => 'Edit', 'purchase_returns.delete' => 'Delete',
            'inventory.transfer' => 'View / List', 'inventory.transfer_create' => 'Create', 'inventory.transfer_delete' => 'Delete',
            'inventory.manage' => 'View / List', 'inventory.adjustment_create' => 'Create', 'inventory.adjustment_delete' => 'Delete',
            'inventory.ledger_view' => 'View / List',
            'customers.view' => 'View / List', 'customers.create' => 'Create', 'customers.edit' => 'Edit', 'customers.delete' => 'Delete',
            'vendors.view' => 'View / List', 'vendors.create' => 'Create', 'vendors.edit' => 'Edit', 'vendors.delete' => 'Delete',
            'categories.view' => 'View / List', 'categories.create' => 'Create', 'categories.edit' => 'Edit', 'categories.delete' => 'Delete',
            'products.view' => 'View / List', 'products.create' => 'Create', 'products.edit' => 'Edit', 'products.delete' => 'Delete',
            'brands.view' => 'View / List', 'brands.create' => 'Create', 'brands.edit' => 'Edit', 'brands.delete' => 'Delete',
            'units.view' => 'View / List', 'units.create' => 'Create', 'units.edit' => 'Edit', 'units.delete' => 'Delete',
            'cash_accounts.view' => 'View / List', 'cash_accounts.create' => 'Create', 'cash_accounts.edit' => 'Edit', 'cash_accounts.delete' => 'Delete',
            'bank_accounts.view' => 'View / List', 'bank_accounts.create' => 'Create', 'bank_accounts.edit' => 'Edit', 'bank_accounts.delete' => 'Delete',
            'expense_heads.view' => 'View / List', 'expense_heads.create' => 'Create', 'expense_heads.edit' => 'Edit', 'expense_heads.delete' => 'Delete',
            'income_heads.view' => 'View / List', 'income_heads.create' => 'Create', 'income_heads.edit' => 'Edit', 'income_heads.delete' => 'Delete',
            'vouchers.crv_view' => 'View / List', 'vouchers.crv_create' => 'Create', 'vouchers.crv_edit' => 'Edit', 'vouchers.crv_delete' => 'Delete',
            'vouchers.cpv_view' => 'View / List', 'vouchers.cpv_create' => 'Create', 'vouchers.cpv_edit' => 'Edit', 'vouchers.cpv_delete' => 'Delete',
            'vouchers.brv_view' => 'View / List', 'vouchers.brv_create' => 'Create', 'vouchers.brv_edit' => 'Edit', 'vouchers.brv_delete' => 'Delete',
            'vouchers.bpv_view' => 'View / List', 'vouchers.bpv_create' => 'Create', 'vouchers.bpv_edit' => 'Edit', 'vouchers.bpv_delete' => 'Delete',
            'expenses.view' => 'View / List', 'expenses.create' => 'Create', 'expenses.edit' => 'Edit', 'expenses.delete' => 'Delete',
            'income.view' => 'View / List', 'income.create' => 'Create', 'income.edit' => 'Edit', 'income.delete' => 'Delete',
            'branches.view' => 'View / List', 'branches.create' => 'Create', 'branches.edit' => 'Edit', 'branches.delete' => 'Delete',
            'users.view' => 'View / List', 'users.create' => 'Create', 'users.edit' => 'Edit', 'users.delete' => 'Delete',
            'roles.view' => 'View / List', 'roles.create' => 'Create', 'roles.edit' => 'Edit', 'roles.delete' => 'Delete',
            'audit_logs.view' => 'View Audit Logs',
            'settings.manage' => 'Manage Settings',
        ];

        $featureMap = [
            'sales' => 'Sales Invoices', 'sale_returns' => 'Sales Returns',
            'purchases' => 'Purchase Orders', 'purchase_returns' => 'Purchase Returns',
            'customers' => 'Customers / Parties', 'vendors' => 'Vendors / Suppliers',
            'categories' => 'Product Categories', 'products' => 'Products Catalog',
            'brands' => 'Brands', 'units' => 'Measurement Units',
            'cash_accounts' => 'Cash Accounts', 'bank_accounts' => 'Bank Accounts',
            'expense_heads' => 'Expense Heads', 'income_heads' => 'Income Heads',
            'expenses' => 'Operating Expenses', 'income' => 'Direct Income',
            'branches' => 'Branches', 'users' => 'User Accounts',
            'roles' => 'Custom Roles & Privileges',
        ];

        foreach ($permissions as $p) {
            $module = $p->module;
            $slug = $p->slug;
            $name = $p->name;

            $feature = $module;

            if ($slug === 'sales.return' || strpos($slug, 'sale_returns.') === 0) {
                $feature = 'Sales Returns';
            } elseif (strpos($slug, 'sales.') === 0) {
                $feature = 'Sales Invoices';
            } elseif ($slug === 'purchases.return' || strpos($slug, 'purchase_returns.') === 0) {
                $feature = 'Purchase Returns';
            } elseif (strpos($slug, 'purchases.') === 0) {
                $feature = 'Purchase Orders';
            } elseif (strpos($slug, 'inventory.') === 0) {
                if (strpos($slug, 'transfer') !== false) {
                    $feature = 'Stock Transfers';
                } elseif (strpos($slug, 'manage') !== false || strpos($slug, 'adjustment') !== false) {
                    $feature = 'Stock Adjustments';
                } else {
                    $feature = 'Stock Valuation & Ledger';
                }
            } elseif (strpos($slug, 'vouchers.') === 0) {
                if (strpos($slug, 'crv') !== false) {
                    $feature = 'Cash Receipt Voucher (CRV)';
                } elseif (strpos($slug, 'cpv') !== false) {
                    $feature = 'Cash Payment Voucher (CPV)';
                } elseif (strpos($slug, 'brv') !== false) {
                    $feature = 'Bank Receipt Voucher (BRV)';
                } elseif (strpos($slug, 'bpv') !== false) {
                    $feature = 'Bank Payment Voucher (BPV)';
                }
            } elseif (strpos($slug, 'reports.') === 0) {
                $feature = 'Financial & Operational Reports';
            } elseif ($slug === 'audit_logs.view' || $slug === 'settings.manage') {
                $feature = 'System Settings & Audit';
            } else {
                $parts = explode('.', $slug);
                $prefix = $parts[0];
                if (isset($featureMap[$prefix])) {
                    $feature = $featureMap[$prefix];
                }
            }

            if (isset($actionMap[$slug])) {
                $actionLabel = $actionMap[$slug];
            } elseif (strpos($slug, 'reports.') === 0) {
                $actionLabel = str_replace('View ', '', $name);
            } else {
                $actionLabel = $name;
            }

            $p->action_label = $actionLabel;
            $grouped[$module][$feature][] = $p;
        }

        return $grouped;
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:255',
            'permissions' => 'required|array|min:1',
        ]);

        $tenantId = active_tenant_id();

        $role = DB::table('roles')
            ->where('id', $id)
            ->where(function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->first();

        if (!$role) {
            abort(404, 'Role not found.');
        }

        return DB::transaction(function () use ($id, $request) {
            DB::table('roles')->where('id', $id)->update([
                'name' => $request->name,
                'description' => $request->description,
                'updated_at' => now(),
            ]);

            // Sync permissions
            DB::table('role_permissions')->where('role_id', $id)->delete();
            foreach ($request->permissions as $permId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $id,
                    'permission_id' => $permId,
                ]);
            }

            AuditService::log('update', 'roles', $id, null, ['role_name' => $request->name, 'permissions_count' => count($request->permissions)]);

            return redirect()->route('tenant.roles.index')->with('success', "Role '{$request->name}' updated successfully!");
        });
    }

    public function destroy($id)
    {
        $tenantId = active_tenant_id();

        $role = DB::table('roles')->where('id', $id)->where('tenant_id', $tenantId)->first();

        if (!$role) {
            return redirect()->back()->with('error', 'Cannot delete system default role or role not found.');
        }

        DB::transaction(function () use ($id) {
            DB::table('role_permissions')->where('role_id', $id)->delete();
            DB::table('user_roles')->where('role_id', $id)->delete();
            DB::table('roles')->where('id', $id)->delete();
        });

        return redirect()->route('tenant.roles.index')->with('success', 'Custom role deleted successfully.');
    }
}
