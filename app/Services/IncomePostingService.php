<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class IncomePostingService
{
    /**
     * Post an income voucher atomically across incomes, income_items, cash/bank accounts, and financial transactions.
     */
    public static function postIncome(array $incomeData, ?int $existingId = null, ?string $existingVoucherNo = null)
    {
        $tenantId = $incomeData['tenant_id'] ?? active_tenant_id();
        $branchId = $incomeData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $incomeData, $existingId, $existingVoucherNo) {
            $items = [];
            if (!empty($incomeData['items']) && is_array($incomeData['items'])) {
                $items = $incomeData['items'];
            } else {
                $items[] = [
                    'income_head_id' => $incomeData['income_head_id'] ?? null,
                    'amount' => (float)($incomeData['amount'] ?? 0),
                    'description' => $incomeData['description'] ?? null,
                ];
            }

            $totalAmount = 0;
            foreach ($items as $item) {
                $totalAmount += (float)($item['amount'] ?? 0);
            }

            if ($totalAmount <= 0) {
                throw new \Exception("Total income amount must be greater than zero.");
            }

            $voucherNo = $existingVoucherNo ?? $incomeData['voucher_no'] ?? null;
            if (!$voucherNo) {
                $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, 'income', $branchId);
            }
            $firstItem = reset($items);

            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'income_head_id' => (count($items) === 1) ? ($firstItem['income_head_id'] ?? null) : null,
                'account_id' => $incomeData['account_id'],
                'income_date' => $incomeData['income_date'] ?? date('Y-m-d'),
                'amount' => $totalAmount,
                'description' => $incomeData['description'] ?? null,
                'status' => 'posted',
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($existingId) {
                $incomeId = $existingId;
                DB::table('incomes')->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $incomeId = DB::table('incomes')->insertGetId($insertData);
            }

            // 2. Increment Receiving Account Balance by Total Amount
            DB::table('accounts')
                ->where('id', $incomeData['account_id'])
                ->where('tenant_id', $tenantId)
                ->increment('current_balance', $totalAmount);

            $account = DB::table('accounts')->where('id', $incomeData['account_id'])->first();

            // 3. Insert Income Items & Double-Entry Financial Accounting Postings
            foreach ($items as $item) {
                $itemAmount = (float)($item['amount'] ?? 0);
                if ($itemAmount <= 0) continue;

                $incomeHeadId = $item['income_head_id'];
                $itemDesc = $item['description'] ?? $incomeData['description'] ?? null;
                $incomeHead = DB::table('income_heads')->where('id', $incomeHeadId)->first();
                $headName = $incomeHead ? $incomeHead->name : 'Income';

                DB::table('income_items')->insert([
                    'income_id' => $incomeId,
                    'income_head_id' => $incomeHeadId,
                    'amount' => $itemAmount,
                    'description' => $itemDesc,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Debit Cash/Bank Account (Asset increases)
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $voucherNo,
                    'transaction_date' => $incomeData['income_date'] ?? date('Y-m-d'),
                    'reference_type' => 'income',
                    'reference_id' => $incomeId,
                    'account_id' => $incomeData['account_id'],
                    'party_type' => 'none',
                    'party_id' => null,
                    'debit' => $itemAmount,
                    'credit' => 0.00,
                    'description' => "Income Deposit into [{$account->account_name}] — Voucher #{$voucherNo}",
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);

                // Credit Income Head (Revenue increases)
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $voucherNo,
                    'transaction_date' => $incomeData['income_date'] ?? date('Y-m-d'),
                    'reference_type' => 'income',
                    'reference_id' => $incomeId,
                    'account_id' => null,
                    'party_type' => 'none',
                    'party_id' => null,
                    'debit' => 0.00,
                    'credit' => $itemAmount,
                    'description' => "Income Credit [{$headName}] — Voucher #{$voucherNo}" . ($itemDesc ? ": {$itemDesc}" : ""),
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            $newAudit = [
                'voucher_no' => $voucherNo,
                'total_amount' => $totalAmount,
                'item_count' => count($items)
            ];

            if ($existingId) {
                AuditService::log('update', 'incomes', $incomeId, $incomeData['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', 'incomes', $incomeId, null, $newAudit);
            }

            return $incomeId;
        });
    }
}
