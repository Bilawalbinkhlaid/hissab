<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class ExpensePostingService
{
    /**
     * Post an expense voucher atomically across expenses, cash/bank accounts, and financial transactions.
     */
    public static function postExpense(array $expenseData)
    {
        $tenantId = $expenseData['tenant_id'] ?? active_tenant_id();
        $branchId = $expenseData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $expenseData) {
            $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, 'expense', $branchId);
            $amount = (float)$expenseData['amount'];

            if ($amount <= 0) {
                throw new \Exception("Expense amount must be greater than zero.");
            }

            // 1. Insert Expense Record
            $expenseId = DB::table('expenses')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'expense_head_id' => $expenseData['expense_head_id'],
                'account_id' => $expenseData['account_id'],
                'expense_date' => $expenseData['expense_date'] ?? date('Y-m-d'),
                'amount' => $amount,
                'description' => $expenseData['description'] ?? null,
                'attachment' => $expenseData['attachment'] ?? null,
                'status' => 'posted',
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Decrement Payment Account Balance
            DB::table('accounts')
                ->where('id', $expenseData['account_id'])
                ->where('tenant_id', $tenantId)
                ->decrement('current_balance', $amount);

            $expenseHead = DB::table('expense_heads')->where('id', $expenseData['expense_head_id'])->first();
            $account = DB::table('accounts')->where('id', $expenseData['account_id'])->first();

            // 3. Double-Entry Financial Accounting Postings
            // Debit Expense Account
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'transaction_date' => $expenseData['expense_date'] ?? date('Y-m-d'),
                'reference_type' => 'expense',
                'reference_id' => $expenseId,
                'expense_head_id' => $expenseData['expense_head_id'],
                'account_id' => null,
                'party_type' => 'none',
                'party_id' => null,
                'debit' => $amount,
                'credit' => 0.00,
                'description' => "Expense [{$expenseHead->name}] — Voucher #{$voucherNo}" . ($expenseData['description'] ? ": {$expenseData['description']}" : ""),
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
                'credit' => $amount,
                'description' => "Payment for Expense Voucher #{$voucherNo} via [{$account->account_name}]",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            AuditService::log('create', 'expenses', $expenseId, null, [
                'voucher_no' => $voucherNo,
                'amount' => $amount,
                'expense_head' => $expenseHead->name
            ]);

            return $expenseId;
        });
    }
}
