<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class VoucherPostingService
{
    /**
     * Post a Cash or Bank Receipt Vouchers.
     */
    public static function postReceipt(string $type, array $data)
    {
        $tenantId = $data['tenant_id'] ?? active_tenant_id();
        $branchId = $data['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $type, $data) {
            $amount = (float)$data['amount'];
            if ($amount <= 0) {
                throw new \Exception("Receipt amount must be greater than zero.");
            }

            $seqType = ($type === 'bank') ? 'bank_receipt' : 'cash_receipt';
            $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, $seqType, $branchId);

            $tableName = ($type === 'bank') ? 'bank_receipts' : 'cash_receipts';
            $partyType = $data['party_type'] ?? 'customer';
            $partyId = !empty($data['party_id']) ? $data['party_id'] : null;

            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'receipt_no' => $voucherNo,
                'account_id' => $data['account_id'],
                'party_type' => $partyType,
                'party_id' => $partyId,
                'receipt_date' => $data['receipt_date'] ?? date('Y-m-d'),
                'amount' => $amount,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($type === 'bank') {
                $insertData['cheque_no'] = $data['cheque_no'] ?? null;
            }

            $receiptId = DB::table($tableName)->insertGetId($insertData);

            // 1. Increment Cash/Bank Account Balance
            DB::table('accounts')
                ->where('id', $data['account_id'])
                ->where('tenant_id', $tenantId)
                ->increment('current_balance', $amount);

            // 2. Post to Party Ledger if Customer or Vendor
            if ($partyType === 'customer' && $partyId) {
                $prevBal = (float) DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $partyId)
                    ->orderBy('id', 'desc')
                    ->value('running_balance') ?: 0.00;

                $newBal = $prevBal - $amount; // Credit reduces receivable balance
                DB::table('customer_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $partyId,
                    'entry_date' => $data['receipt_date'] ?? date('Y-m-d'),
                    'reference_type' => $seqType,
                    'reference_id' => $receiptId,
                    'reference_no' => $voucherNo,
                    'description' => ($type === 'bank' ? "Bank Receipt #{$voucherNo}" : "Cash Receipt #{$voucherNo}") . ($data['notes'] ? " ({$data['notes']})" : ""),
                    'debit' => 0.00,
                    'credit' => $amount,
                    'running_balance' => $newBal,
                    'created_at' => now(),
                ]);
            } elseif ($partyType === 'vendor' && $partyId) {
                $prevBal = (float) DB::table('vendor_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('vendor_id', $partyId)
                    ->orderBy('id', 'desc')
                    ->value('running_balance') ?: 0.00;

                $newBal = $prevBal - $amount;
                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $partyId,
                    'entry_date' => $data['receipt_date'] ?? date('Y-m-d'),
                    'reference_type' => $seqType,
                    'reference_id' => $receiptId,
                    'reference_no' => $voucherNo,
                    'description' => ($type === 'bank' ? "Bank Receipt #{$voucherNo}" : "Cash Receipt #{$voucherNo}"),
                    'debit' => 0.00,
                    'credit' => $amount,
                    'running_balance' => $newBal,
                    'created_at' => now(),
                ]);
            }

            // 3. Financial Transactions (Double Entry)
            // Debit Account (Asset increases)
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                'reference_type' => $seqType,
                'reference_id' => $receiptId,
                'account_id' => $data['account_id'],
                'party_type' => $partyType,
                'party_id' => $partyId,
                'debit' => $amount,
                'credit' => 0.00,
                'description' => "Receipt Received — Voucher #{$voucherNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            // Credit Party / Income
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                'reference_type' => $seqType,
                'reference_id' => $receiptId,
                'account_id' => null,
                'party_type' => $partyType,
                'party_id' => $partyId,
                'debit' => 0.00,
                'credit' => $amount,
                'description' => "Receipt Entry — Voucher #{$voucherNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            AuditService::log('create', $tableName, $receiptId, null, [
                'voucher_no' => $voucherNo,
                'amount' => $amount,
                'party_type' => $partyType
            ]);

            return $receiptId;
        });
    }

    /**
     * Post a Cash or Bank Payment Voucher.
     */
    public static function postPayment(string $type, array $data)
    {
        $tenantId = $data['tenant_id'] ?? active_tenant_id();
        $branchId = $data['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $type, $data) {
            $amount = (float)$data['amount'];
            if ($amount <= 0) {
                throw new \Exception("Payment amount must be greater than zero.");
            }

            $seqType = ($type === 'bank') ? 'bank_payment' : 'cash_payment';
            $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, $seqType, $branchId);

            $tableName = ($type === 'bank') ? 'bank_payments' : 'cash_payments';
            $partyType = $data['party_type'] ?? 'vendor';
            $partyId = !empty($data['party_id']) ? $data['party_id'] : null;

            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_no' => $voucherNo,
                'account_id' => $data['account_id'],
                'party_type' => $partyType,
                'party_id' => $partyId,
                'payment_date' => $data['payment_date'] ?? date('Y-m-d'),
                'amount' => $amount,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($type === 'bank') {
                $insertData['cheque_no'] = $data['cheque_no'] ?? null;
            }

            $paymentId = DB::table($tableName)->insertGetId($insertData);

            // 1. Decrement Cash/Bank Account Balance
            DB::table('accounts')
                ->where('id', $data['account_id'])
                ->where('tenant_id', $tenantId)
                ->decrement('current_balance', $amount);

            // 2. Post to Party Ledger if Vendor or Customer
            if ($partyType === 'vendor' && $partyId) {
                $prevBal = (float) DB::table('vendor_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('vendor_id', $partyId)
                    ->orderBy('id', 'desc')
                    ->value('running_balance') ?: 0.00;

                $newBal = $prevBal - $amount; // Debit reduces vendor payable debt
                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $partyId,
                    'entry_date' => $data['payment_date'] ?? date('Y-m-d'),
                    'reference_type' => $seqType,
                    'reference_id' => $paymentId,
                    'reference_no' => $voucherNo,
                    'description' => ($type === 'bank' ? "Bank Payment #{$voucherNo}" : "Cash Payment #{$voucherNo}") . ($data['notes'] ? " ({$data['notes']})" : ""),
                    'debit' => $amount,
                    'credit' => 0.00,
                    'running_balance' => $newBal,
                    'created_at' => now(),
                ]);
            } elseif ($partyType === 'customer' && $partyId) {
                $prevBal = (float) DB::table('customer_ledger')
                    ->where('tenant_id', $tenantId)
                    ->where('customer_id', $partyId)
                    ->orderBy('id', 'desc')
                    ->value('running_balance') ?: 0.00;

                $newBal = $prevBal + $amount;
                DB::table('customer_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $partyId,
                    'entry_date' => $data['payment_date'] ?? date('Y-m-d'),
                    'reference_type' => $seqType,
                    'reference_id' => $paymentId,
                    'reference_no' => $voucherNo,
                    'description' => ($type === 'bank' ? "Bank Payment #{$voucherNo}" : "Cash Payment #{$voucherNo}"),
                    'debit' => $amount,
                    'credit' => 0.00,
                    'running_balance' => $newBal,
                    'created_at' => now(),
                ]);
            }

            // 3. Financial Transactions (Double Entry)
            // Debit Party / Liability Reduction
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                'reference_type' => $seqType,
                'reference_id' => $paymentId,
                'account_id' => null,
                'party_type' => $partyType,
                'party_id' => $partyId,
                'debit' => $amount,
                'credit' => 0.00,
                'description' => "Payment Disbursed — Voucher #{$voucherNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            // Credit Account (Asset decreases)
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $voucherNo,
                'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                'reference_type' => $seqType,
                'reference_id' => $paymentId,
                'account_id' => $data['account_id'],
                'party_type' => $partyType,
                'party_id' => $partyId,
                'debit' => 0.00,
                'credit' => $amount,
                'description' => "Payment Disbursed from Account — Voucher #{$voucherNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            AuditService::log('create', $tableName, $paymentId, null, [
                'voucher_no' => $voucherNo,
                'amount' => $amount,
                'party_type' => $partyType
            ]);

            return $paymentId;
        });
    }
}
