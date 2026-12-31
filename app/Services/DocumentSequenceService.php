<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class DocumentSequenceService
{
    /**
     * Concurrency-safe document number generator.
     * Generates document numbers like INV-000001, PUR-000001, CR-000001 safely.
     */
    public static function generateNextNumber($tenantId, $documentType, $branchId = null, $customPrefix = null)
    {
        $defaultPrefixes = [
            'sale' => 'INV-',
            'sale_return' => 'SR-',
            'purchase' => 'PUR-',
            'purchase_return' => 'PR-',
            'cash_receipt' => 'CR-',
            'cash_payment' => 'CP-',
            'bank_receipt' => 'BR-',
            'bank_payment' => 'BP-',
            'expense' => 'EXP-',
            'stock_transfer' => 'ST-',
            'payroll' => 'PAY-',
        ];

        $prefix = $customPrefix ?: ($defaultPrefixes[$documentType] ?? strtoupper($documentType) . '-');

        // Row lock for atomic sequence increment
        $sequence = DB::table('document_sequences')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('document_type', $documentType)
            ->lockForUpdate()
            ->first();

        if (!$sequence) {
            $nextNumber = 1;
            $padding = 6;

            DB::table('document_sequences')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'document_type' => $documentType,
                'prefix' => $prefix,
                'next_number' => 2,
                'padding' => $padding,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $nextNumber = $sequence->next_number;
            $padding = $sequence->padding;
            $prefix = $sequence->prefix ?: $prefix;

            DB::table('document_sequences')
                ->where('id', $sequence->id)
                ->increment('next_number');
        }

        return $prefix . str_pad($nextNumber, $padding, '0', STR_PAD_LEFT);
    }
}
