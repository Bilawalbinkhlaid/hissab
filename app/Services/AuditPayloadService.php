<?php

namespace App\Services;

class AuditPayloadService
{
    /**
     * Map raw database column names to human-readable labels.
     */
    public static function formatKey(string $key): string
    {
        $map = [
            'voucher_no' => 'Voucher #',
            'invoice_no' => 'Invoice #',
            'purchase_no' => 'Purchase #',
            'return_no' => 'Return #',
            'transfer_number' => 'Transfer #',
            'total_amount' => 'Total Amount',
            'net_amount' => 'Net Amount',
            'paid_amount' => 'Paid Amount',
            'refunded_amount' => 'Refunded Amount',
            'opening_balance' => 'Opening Balance',
            'current_balance' => 'Current Balance',
            'item_count' => 'Line Items',
            'account_name' => 'Account Name',
            'account_type' => 'Account Type',
            'bank_name' => 'Bank Name',
            'account_number' => 'A/C Number',
            'sku' => 'SKU / Barcode',
            'code' => 'Code #',
            'name' => 'Name',
            'role_name' => 'Role Name',
            'permissions_count' => 'Permissions Granted',
            'status' => 'Status',
            'category_name' => 'Category',
            'branch_name' => 'Branch',
            'unit_name' => 'Unit',
            'email' => 'Email Address',
            'phone' => 'Phone',
            'address' => 'Address',
            'settings' => 'Configuration',
        ];

        return $map[$key] ?? ucwords(str_replace('_', ' ', $key));
    }

    /**
     * Format a value according to key context (currency, count, boolean, etc.).
     */
    public static function formatValue(string $key, $val): string
    {
        if (is_null($val)) {
            return '-';
        }
        if (is_bool($val)) {
            return $val ? 'Yes' : 'No';
        }
        if (is_array($val)) {
            return json_encode($val, JSON_UNESCAPED_SLASHES);
        }

        $amountKeys = [
            'total_amount', 'net_amount', 'amount', 'opening_balance',
            'paid_amount', 'refunded_amount', 'gross_total', 'discount_amount',
            'current_balance', 'cost_price', 'sale_price'
        ];

        if (in_array($key, $amountKeys) && is_numeric($val)) {
            return 'PKR ' . number_format((float)$val, 2);
        }

        if ($key === 'item_count' && is_numeric($val)) {
            return $val . ($val == 1 ? ' line item' : ' line items');
        }

        if ($key === 'permissions_count' && is_numeric($val)) {
            return $val . ($val == 1 ? ' permission' : ' permissions');
        }

        return (string)$val;
    }

    /**
     * Build an at-a-glance summary for table display.
     */
    public static function summarizePayload(?string $oldJson, ?string $newJson, string $action): array
    {
        $old = !empty($oldJson) ? json_decode($oldJson, true) : [];
        $new = !empty($newJson) ? json_decode($newJson, true) : [];

        if (!is_array($old)) $old = [];
        if (!is_array($new)) $new = [];

        $source = !empty($new) ? $new : $old;
        $primaryRef = null;
        $primaryTitle = null;
        $chips = [];
        $changes = [];

        // 1. Identify primary reference code
        foreach (['voucher_no', 'invoice_no', 'purchase_no', 'return_no', 'transfer_number', 'code', 'sku'] as $refKey) {
            if (!empty($source[$refKey])) {
                $primaryRef = (string)$source[$refKey];
                break;
            }
        }

        // 2. Identify primary title/name
        foreach (['name', 'account_name', 'role_name'] as $titleKey) {
            if (!empty($source[$titleKey])) {
                $primaryTitle = (string)$source[$titleKey];
                break;
            }
        }

        // 3. For updates: detect field-level changes
        if (strtolower($action) === 'update' && !empty($old) && !empty($new)) {
            $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
            foreach ($allKeys as $k) {
                $oldVal = $old[$k] ?? null;
                $newVal = $new[$k] ?? null;
                if ($oldVal != $newVal) {
                    $changes[] = [
                        'label' => self::formatKey($k),
                        'old' => self::formatValue($k, $oldVal),
                        'new' => self::formatValue($k, $newVal),
                    ];
                }
            }
        }

        // 4. Build key metric chips from available attributes
        foreach ($source as $k => $v) {
            if (in_array($k, ['voucher_no', 'invoice_no', 'purchase_no', 'return_no', 'transfer_number', 'code', 'sku', 'name', 'account_name', 'role_name'])) {
                continue; // Already in primaryRef / primaryTitle
            }

            $label = self::formatKey($k);
            $formatted = self::formatValue($k, $v);

            // Amount chips
            if (in_array($k, ['total_amount', 'net_amount', 'amount', 'paid_amount', 'opening_balance'])) {
                $chips[] = [
                    'icon' => 'fa-solid fa-money-bill-wave',
                    'text' => $formatted,
                    'class' => 'bg-success-subtle text-success border border-success-subtle fw-bold',
                    'title' => $label,
                ];
            } elseif ($k === 'item_count') {
                $chips[] = [
                    'icon' => 'fa-solid fa-list-ol',
                    'text' => $formatted,
                    'class' => 'bg-light text-secondary border',
                    'title' => 'Items',
                ];
            } elseif ($k === 'bank_name') {
                $chips[] = [
                    'icon' => 'fa-solid fa-building-columns',
                    'text' => $formatted,
                    'class' => 'bg-light text-dark border',
                    'title' => 'Bank',
                ];
            } elseif ($k === 'account_number') {
                $chips[] = [
                    'icon' => 'fa-solid fa-credit-card',
                    'text' => 'A/C: ' . $formatted,
                    'class' => 'bg-light text-secondary border font-monospace',
                    'title' => 'Account Number',
                ];
            } elseif ($k === 'status') {
                $st = strtolower((string)$v);
                $bg = in_array($st, ['active', 'paid', 'approved', 'completed']) ? 'bg-success' : 'bg-secondary';
                $chips[] = [
                    'icon' => 'fa-solid fa-circle-check',
                    'text' => ucfirst($st),
                    'class' => $bg . ' text-white',
                    'title' => 'Status',
                ];
            } else {
                $chips[] = [
                    'icon' => 'fa-solid fa-tag',
                    'text' => $label . ': ' . $formatted,
                    'class' => 'bg-light text-dark border',
                    'title' => $label,
                ];
            }
        }

        return [
            'has_payload' => !empty($source),
            'primary_ref' => $primaryRef,
            'primary_title' => $primaryTitle,
            'chips' => $chips,
            'changes' => $changes,
            'total_fields' => count($source),
        ];
    }

    /**
     * Build detailed comparison rows for inspection modal.
     */
    public static function buildComparisonTable(?string $oldJson, ?string $newJson): array
    {
        $old = !empty($oldJson) ? json_decode($oldJson, true) : [];
        $new = !empty($newJson) ? json_decode($newJson, true) : [];

        if (!is_array($old)) $old = [];
        if (!is_array($new)) $new = [];

        $allKeys = array_unique(array_merge(array_keys($old), array_keys($new)));
        $rows = [];

        foreach ($allKeys as $k) {
            $hasOld = array_key_exists($k, $old);
            $hasNew = array_key_exists($k, $new);
            $oldVal = $old[$k] ?? null;
            $newVal = $new[$k] ?? null;

            $status = 'unchanged';
            if (!$hasOld && $hasNew) {
                $status = 'added';
            } elseif ($hasOld && !$hasNew) {
                $status = 'removed';
            } elseif ($oldVal != $newVal) {
                $status = 'modified';
            }

            $rows[] = [
                'key' => $k,
                'label' => self::formatKey($k),
                'old_raw' => $oldVal,
                'new_raw' => $newVal,
                'old_formatted' => $hasOld ? self::formatValue($k, $oldVal) : null,
                'new_formatted' => $hasNew ? self::formatValue($k, $newVal) : null,
                'status' => $status,
            ];
        }

        return $rows;
    }

    /**
     * Bundle all inspection metadata and comparison rows for modal view.
     */
    public static function buildInspectionPayload($log): array
    {
        $actionName = strtolower($log->action ?? '');
        $badgeClasses = [
            'create' => 'bg-success',
            'update' => 'bg-warning text-dark',
            'delete' => 'bg-danger',
            'receive' => 'bg-info text-dark',
        ];
        $badgeClass = $badgeClasses[$actionName] ?? 'bg-secondary';

        $rawModule = $log->module ?? $log->table_name ?? '-';
        $formattedModule = ucwords(str_replace('_', ' ', $rawModule));

        $oldDecoded = !empty($log->old_values) ? json_decode($log->old_values, true) : null;
        $newDecoded = !empty($log->new_values) ? json_decode($log->new_values, true) : null;

        return [
            'id' => $log->id,
            'timestamp' => date('d M Y, h:i:s A', strtotime($log->created_at)),
            'user' => $log->user_name ?: 'System Auto',
            'email' => $log->user_email ?: '',
            'action' => strtoupper($log->action),
            'action_badge_class' => $badgeClass,
            'module' => $formattedModule,
            'raw_module' => $rawModule,
            'record_id' => $log->record_id ? '#' . $log->record_id : '-',
            'ip' => $log->ip_address ?: 'Not logged',
            'agent' => $log->user_agent ?: 'Not logged',
            'comparison_rows' => self::buildComparisonTable($log->old_values, $log->new_values),
            'old_raw' => $oldDecoded,
            'new_raw' => $newDecoded,
        ];
    }
}
