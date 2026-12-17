<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class ExpensePostingService
{
    /**
     * Post an expense voucher atomically across expenses, expense_items, cash/bank accounts, and financial transactions.
     */
    public static function postExpense(array $expenseData, ?int $existingId = null, ?string $existingVoucherNo = null)
    {
        $tenantId = $expenseData['tenant_id'] ?? active_tenant_id();
        $branchId = $expenseData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $expenseData, $existingId, $existingVoucherNo) {
            $items = [];
            if (!empty($expenseData['items']) && is_array($expenseData['items'])) {
                $items = $expenseData['items'];
            } else {
                $items[] = [
                    'expense_head_id' => $expenseData['expense_head_id'] ?? null,
                    'amount' => (float)($expenseData['amount'] ?? 0),
                    'description' => $expenseData['description'] ?? null,
                ];
            }

            $totalAmount = 0;
            foreach ($items as $item) {
                $totalAmount += (float)($item['amount'] ?? 0);
            }

            if ($totalAmount <= 0) {
                throw new \Exception("Total expense amount must be greater than zero.");
            }

            $voucherNo = $existingVoucherNo ?? $expenseData['voucher_no'] ?? null;
            if (!$voucherNo) {
                $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, 'expense', $branchId);
            }
            $firstItem = reset($items);

            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'expense_head_id' => (count($items) === 1) ? ($firstItem['expense_head_id'] ?? null) : null,
                'account_id' => $expenseData['account_id'],
                'expense_date' => $expenseData['expense_date'] ?? date('Y-m-d'),
                'amount' => $totalAmount,
                'description' => $expenseData['description'] ?? null,
                'attachment' => $expenseData['attachment'] ?? null,
                'status' => 'posted',
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($existingId) {
                $expenseId = $existingId;
                DB::table('expenses')->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $expenseId = DB::table('expenses')->insertGetId($insertData);
            }

            // 2. Decrement Payment Account Balance by Total Amount
            DB::table('accounts')
                ->where('id', $expenseData['account_id'])
                ->where('tenant_id', $tenantId)
                ->decrement('current_balance', $totalAmount);

            $account = DB::table('accounts')->where('id', $expenseData['account_id'])->first();

            // 3. Insert Expense Items & Double-Entry Financial Accounting Postings
            foreach ($items as $item) {
                $itemAmount = (float)($item['amount'] ?? 0);
                if ($itemAmount <= 0) continue;

                $expenseHeadId = $item['expense_head_id'];
                $itemDesc = $item['description'] ?? $expenseData['description'] ?? null;
                $expenseHead = DB::table('expense_heads')->where('id', $expenseHeadId)->first();
                $headName = $expenseHead ? $expenseHead->name : 'Expense';

                DB::table('expense_items')->insert([
                    'expense_id' => $expenseId,
                    'expense_head_id' => $expenseHeadId,
                    'amount' => $itemAmount,
                    'description' => $itemDesc,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Debit Expense Account
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $voucherNo,
                    'transaction_date' => $expenseData['expense_date'] ?? date('Y-m-d'),
                    'reference_type' => 'expense',
                    'reference_id' => $expenseId,
                    'expense_head_id' => $expenseHeadId,
                    'account_id' => null,
                    'party_type' => 'none',
                    'party_id' => null,
                    'debit' => $itemAmount,
                    'credit' => 0.00,
                    'description' => "Expense [{$headName}] — Voucher #{$voucherNo}" . ($itemDesc ? ": {$itemDesc}" : ""),
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);

                // Credit Cash/Bank Account
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $voucherNo,
                    'transaction_date' => $expenseData['expense_date'] ?? date('Y-m-d'),
                    'reference_type' => 'expense',
                    'reference_id' => $expenseId,
                    'expense_head_id' => null,
                    'account_id' => $expenseData['account_id'],
                    'party_type' => 'none',
                    'party_id' => null,
                    'debit' => 0.00,
                    'credit' => $itemAmount,
                    'description' => "Payment for Expense Voucher #{$voucherNo} via [{$account->account_name}]",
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
                AuditService::log('update', 'expenses', $expenseId, $expenseData['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', 'expenses', $expenseId, null, $newAudit);
            }

            return $expenseId;
        });
    }
}
