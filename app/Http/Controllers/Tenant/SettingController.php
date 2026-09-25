<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\AuditService;

class SettingController extends Controller
{
    public function index()
    {
        $tenantId = active_tenant_id();

        $settings = DB::table('tenant_settings')
            ->where('tenant_id', $tenantId)
            ->get()
            ->pluck('setting_value', 'setting_key');

        $tenant = DB::table('tenants')->where('id', $tenantId)->first();

        return view('tenant.settings.index', compact('settings', 'tenant'));
    }

    public function update(Request $request)
    {
        $tenantId = active_tenant_id();

        $allowedSettings = [
            'allow_zero_stock_sale' => 'boolean',
            'allow_negative_stock' => 'boolean',
            'allow_selling_inactive_products' => 'boolean',
            'sale_prefix' => 'string',
            'purchase_prefix' => 'string',
            'sale_return_prefix' => 'string',
            'purchase_return_prefix' => 'string',
            'cash_receipt_prefix' => 'string',
            'cash_payment_prefix' => 'string',
            'expense_prefix' => 'string',
            'tax_enabled' => 'boolean',
            'tax_percentage' => 'decimal',
            'company_address' => 'string',
        ];

        foreach ($allowedSettings as $key => $type) {
            $value = $request->input($key, $type === 'boolean' ? '0' : '');
            
            DB::table('tenant_settings')->updateOrInsert(
                ['tenant_id' => $tenantId, 'setting_key' => $key],
                ['setting_value' => (string)$value, 'setting_type' => $type, 'updated_at' => now()]
            );
        }

        AuditService::log('update', 'tenant_settings', $tenantId, null, ['settings' => 'updated']);

        return back()->with('success', 'Settings updated successfully.');
    }
}
