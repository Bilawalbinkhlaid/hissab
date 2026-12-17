<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

if (!function_exists('active_tenant_id')) {
    /**
     * Get active tenant ID for authenticated user.
     */
    function active_tenant_id() {
        if (!Auth::check()) {
            return Session::get('active_tenant_id', 1);
        }

        $user = Auth::user();
        if ($user->is_super_admin) {
            return Session::get('super_admin_impersonate_tenant_id', $user->tenant_id ?: 1);
        }

        return $user->tenant_id ?: 1;
    }
}

if (!function_exists('active_branch_id')) {
    /**
     * Get active branch ID for authenticated user session.
     */
    function active_branch_id() {
        if (!Auth::check()) {
            return null;
        }

        $user = Auth::user();
        if ($user->is_super_admin) {
            return Session::get('super_admin_impersonate_branch_id', null);
        }

        // Check if explicit branch is set in session
        if (Session::has('active_branch_id')) {
            return Session::get('active_branch_id');
        }

        return $user->branch_id;
    }
}

if (!function_exists('tenant_setting')) {
    /**
     * Retrieve tenant-specific configuration value with fallback.
     */
    function tenant_setting($key, $default = null) {
        $tenantId = active_tenant_id();
        if (!$tenantId) {
            return $default;
        }

        $setting = DB::table('tenant_settings')
            ->where('tenant_id', $tenantId)
            ->where('setting_key', $key)
            ->first();

        if (!$setting) {
            return $default;
        }

        switch ($setting->setting_type) {
            case 'boolean':
                return (bool) $setting->setting_value;
            case 'integer':
                return (int) $setting->setting_value;
            case 'decimal':
                return (float) $setting->setting_value;
            case 'json':
                return json_decode($setting->setting_value, true);
            default:
                return $setting->setting_value;
        }
    }
}

if (!function_exists('format_money')) {
    /**
     * Format monetary amounts according to tenant settings.
     */
    function format_money($amount) {
        $currency = tenant_setting('currency', 'PKR');
        return $currency . ' ' . number_format((float) $amount, 2);
    }
}

if (!function_exists('format_date')) {
    /**
     * Format date string according to tenant settings.
     */
    function format_date($date) {
        if (!$date) return '-';
        $format = tenant_setting('date_format', 'Y-m-d');
        return \Carbon\Carbon::parse($date)->format($format);
    }
}
