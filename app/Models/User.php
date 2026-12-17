<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'email', 'password',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = [
        'password', 'remember_token',
    ];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    /**
     * Check if user has a specific permission slug (with alias mappings).
     */
    public function hasPermission($permissionSlug)
    {
        if ($this->is_super_admin) {
            return true;
        }

        $isOwner = DB::table('user_roles')
            ->join('roles', 'user_roles.role_id', '=', 'roles.id')
            ->where('user_roles.user_id', $this->id)
            ->where(function ($q) {
                $q->where('roles.slug', 'tenant-owner')
                  ->orWhere('roles.name', 'Tenant Owner');
            })
            ->exists();

        if ($isOwner) {
            return true;
        }

        // Expand permission slug aliases if any
        $targetSlugs = [$permissionSlug];
        if ($permissionSlug === 'vouchers.view') {
            $targetSlugs = array_merge($targetSlugs, ['vouchers.crv_view', 'vouchers.cpv_view', 'vouchers.brv_view', 'vouchers.bpv_view']);
        } elseif ($permissionSlug === 'vouchers.create') {
            $targetSlugs = array_merge($targetSlugs, ['vouchers.crv_create', 'vouchers.cpv_create', 'vouchers.brv_create', 'vouchers.bpv_create']);
        } elseif ($permissionSlug === 'vouchers.edit') {
            $targetSlugs = array_merge($targetSlugs, ['vouchers.crv_edit', 'vouchers.cpv_edit', 'vouchers.brv_edit', 'vouchers.bpv_edit']);
        } elseif ($permissionSlug === 'vouchers.delete') {
            $targetSlugs = array_merge($targetSlugs, ['vouchers.crv_delete', 'vouchers.cpv_delete', 'vouchers.brv_delete', 'vouchers.bpv_delete']);
        } elseif ($permissionSlug === 'reports.view') {
            $targetSlugs = array_merge($targetSlugs, ['reports.sales', 'reports.purchases', 'reports.stock', 'reports.customer_ledger', 'reports.vendor_ledger', 'reports.receivables', 'reports.payables', 'reports.cash_book', 'reports.profit_loss']);
        } elseif ($permissionSlug === 'users.manage') {
            $targetSlugs = array_merge($targetSlugs, ['users.view', 'users.create', 'users.edit', 'users.delete']);
        } elseif ($permissionSlug === 'roles.manage') {
            $targetSlugs = array_merge($targetSlugs, ['roles.view', 'roles.create', 'roles.edit', 'roles.delete']);
        } elseif ($permissionSlug === 'settings.manage') {
            $targetSlugs = array_merge($targetSlugs, ['settings.view', 'settings.edit', 'branches.view']);
        } elseif ($permissionSlug === 'products.view') {
            $targetSlugs = array_merge($targetSlugs, ['categories.view', 'brands.view', 'units.view']);
        }

        return DB::table('user_roles')
            ->join('role_permissions', 'user_roles.role_id', '=', 'role_permissions.role_id')
            ->join('permissions', 'role_permissions.permission_id', '=', 'permissions.id')
            ->where('user_roles.user_id', $this->id)
            ->whereIn('permissions.slug', $targetSlugs)
            ->exists();
    }

    /**
     * Check if user has ANY of the given permission slugs.
     */
    public function hasAnyPermission(array $permissionSlugs)
    {
        foreach ($permissionSlugs as $slug) {
            if ($this->hasPermission($slug)) {
                return true;
            }
        }
        return false;
    }
}
