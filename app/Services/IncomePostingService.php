<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class IncomePostingService
{
    /**
     * Post an income voucher atomically across incomes, cash/bank accounts, and financial transactions.
     */
    public static function postIncome(array $incomeData)
    {
        $tenantId = $incomeData['tenant_id'] ?? active_tenant_id();
        $branchId = $incomeData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $incomeData) {
            $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, 'income', $branchId);
            $amount = (float)$incomeData['amount'];

            if ($amount <= 0) {
                throw new \Exception("Income amount must be greater than zero.");
            }

            // 1. Insert Income Record
            $incomeId = DB::table('incomes')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'income_head_id' => $incomeData['income_head_id'],
                'account_id' => $incomeData['account_id'],
                'income_date' => $incomeData['income_date'] ?? date('Y-m-d'),
                'amount' => $amount,
                'description' => $incomeData['description'] ?? null,
                'status' => 'posted',
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Increment Receiving Account Balance
            DB::table('accounts')
                ->where('id', $incomeData['account_id'])
                ->where('tenant_id', $tenantId)
                ->increment('current_balance', $amount);

            $incomeHead = DB::table('income_heads')->where('id', $incomeData['income_head_id'])->first();
            $account = DB::table('accounts')->where('id', $incomeData['account_id'])->first();

            // 3. Double-Entry Financial Accounting Postings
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
                'debit' => $amount,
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
                'credit' => $amount,
                'description' => "Income Credit [{$incomeHead->name}] — Voucher #{$voucherNo}" . ($incomeData['description'] ? ": {$incomeData['description']}" : ""),
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            AuditService::log('create', 'incomes', $incomeId, null, [
                'voucher_no' => $voucherNo,
                'amount' => $amount,
                'income_head' => $incomeHead->name
            ]);

            return $incomeId;
        });
    }
}
