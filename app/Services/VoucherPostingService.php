<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;
use App\Http\Controllers\Tenant\SaleController;
use App\Http\Controllers\Tenant\PurchaseController;

class VoucherPostingService
{
    /**
     * Post a Cash or Bank Receipt Voucher (supports single or multi-row items).
     */
    public static function postReceipt(string $type, array $data, ?int $existingId = null, ?string $existingVoucherNo = null)
    {
        $tenantId = $data['tenant_id'] ?? active_tenant_id();
        $branchId = $data['branch_id'] ?? (active_branch_id() ?: DB::table('branches')->where('tenant_id', $tenantId)->value('id'));

        return DB::transaction(function () use ($tenantId, $branchId, $type, $data, $existingId, $existingVoucherNo) {
            $rawItems = [];
            if (!empty($data['items']) && is_array($data['items'])) {
                $rawItems = $data['items'];
            } else {
                $rawItems[] = [
                    'party_selector' => $data['party_selector'] ?? null,
                    'party_type' => $data['party_type'] ?? 'customer',
                    'party_id' => !empty($data['party_id']) ? $data['party_id'] : null,
                    'bank_account_id' => !empty($data['bank_account_id']) ? $data['bank_account_id'] : null,
                    'amount' => (float)($data['amount'] ?? 0),
                    'cheque_no' => $data['cheque_no'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ];
            }

            $items = [];
            $totalAmount = 0;
            foreach ($rawItems as $item) {
                $rawSelector = $item['party_selector'] ?? null;
                if ($rawSelector && str_contains($rawSelector, ':')) {
                    [$pType, $pId] = explode(':', $rawSelector, 2);
                    if ($pType === 'account') {
                        $pType = 'account';
                        $pIdVal = null;
                        $rowBankAccId = (int)$pId ?: null;
                    } elseif ($pType === 'customer' || $pType === 'vendor') {
                        $rowBankAccId = null;
                        $pIdVal = (int)$pId ?: null;
                    } else {
                        $pType = 'other';
                        $pIdVal = null;
                        $rowBankAccId = null;
                    }
                } else {
                    $pType = $item['party_type'] ?? ($type === 'bank' ? 'other' : 'customer');
                    $pIdVal = !empty($item['party_id']) ? (int)$item['party_id'] : null;
                    $rowBankAccId = !empty($item['bank_account_id']) ? (int)$item['bank_account_id'] : null;
                    if ($pType === 'account' && empty($rowBankAccId) && !empty($pIdVal)) {
                        $rowBankAccId = $pIdVal;
                        $pIdVal = null;
                    }
                }

                $amt = (float)($item['amount'] ?? 0);
                $totalAmount += $amt;

                $items[] = [
                    'party_type' => $pType,
                    'party_id' => $pIdVal,
                    'bank_account_id' => $rowBankAccId,
                    'amount' => $amt,
                    'service_charge_month' => $item['service_charge_month'] ?? ($data['service_charge_month'] ?? null),
                    'cheque_no' => $item['cheque_no'] ?? ($data['cheque_no'] ?? null),
                    'notes' => $item['notes'] ?? ($data['notes'] ?? null),
                ];
            }

            if ($totalAmount <= 0) {
                throw new \Exception("Total receipt amount must be greater than zero.");
            }

            $seqType = ($type === 'bank') ? 'bank_receipt' : 'cash_receipt';
            $voucherNo = $existingVoucherNo ?? $data['receipt_no'] ?? $data['voucher_no'] ?? null;
            if (!$voucherNo) {
                $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, $seqType, $branchId);
            }

            $tableName = ($type === 'bank') ? 'bank_receipts' : 'cash_receipts';

            if (count($items) === 1) {
                $firstItem = reset($items);
                $headerPartyType = $firstItem['party_type'];
                $headerPartyId = $firstItem['party_id'];
            } else {
                $headerPartyType = 'multiple';
                $headerPartyId = null;
            }

            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'receipt_no' => $voucherNo,
                'account_id' => $data['account_id'],
                'party_type' => $headerPartyType,
                'party_id' => $headerPartyId,
                'receipt_date' => $data['receipt_date'] ?? date('Y-m-d'),
                'amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($type === 'bank') {
                $insertData['cheque_no'] = $data['cheque_no'] ?? null;
            }

            if ($existingId) {
                $receiptId = $existingId;
                DB::table($tableName)->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $receiptId = DB::table($tableName)->insertGetId($insertData);
            }

            // 1. Increment Main Cash/Bank Account Balance by Total Amount
            DB::table('accounts')
                ->where('id', $data['account_id'])
                ->where('tenant_id', $tenantId)
                ->increment('current_balance', $totalAmount);

            $headerAccount = DB::table('accounts')->where('id', $data['account_id'])->first();
            $affectedCustomers = [];
            $affectedVendors = [];

            // 2. Insert items and post per-item ledgers & financial transactions
            foreach ($items as $item) {
                $itemAmount = (float)($item['amount'] ?? 0);
                if ($itemAmount <= 0) continue;

                $partyType = $item['party_type'] ?? 'other';
                $partyId = !empty($item['party_id']) ? $item['party_id'] : null;
                $rowBankAccountId = !empty($item['bank_account_id']) ? $item['bank_account_id'] : null;
                $itemNotes = $item['notes'] ?? null;
                $chequeNo = $item['cheque_no'] ?? null;

                if ($type === 'bank') {
                    DB::table('bank_receipt_items')->insert([
                        'bank_receipt_id' => $receiptId,
                        'bank_account_id' => $rowBankAccountId,
                        'party_type' => $partyType,
                        'party_id' => $partyId,
                        'amount' => $itemAmount,
                        'cheque_no' => $chequeNo,
                        'notes' => $itemNotes,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('cash_receipt_items')->insert([
                        'cash_receipt_id' => $receiptId,
                        'party_type' => $partyType,
                        'party_id' => $partyId,
                        'amount' => $itemAmount,
                        'service_charge_month' => $item['service_charge_month'] ?? null,
                        'notes' => $itemNotes,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($partyType === 'customer' && $partyId) {
                    $customer = DB::table('customers')->where('id', $partyId)->first();
                    $custName = $customer ? $customer->name : "Customer #{$partyId}";

                    DB::table('customer_ledger')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'customer_id' => $partyId,
                        'entry_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'reference_no' => $voucherNo,
                        'description' => ($type === 'bank' ? "Bank Receipt #{$voucherNo}" : "Cash Receipt #{$voucherNo}") . ($itemNotes ? " ({$itemNotes})" : ""),
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'running_balance' => 0.00,
                        'created_at' => now(),
                    ]);
                    $affectedCustomers[$partyId] = true;

                    // Double Entry: Dr Receiving Account, Cr Accounts Receivable
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'customer',
                        'party_id' => $partyId,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Receipt from Customer [{$custName}] into [{$headerAccount->account_name}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => null,
                        'party_type' => 'customer',
                        'party_id' => $partyId,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Customer Receipt Credit Entry [{$custName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                } elseif ($partyType === 'vendor' && $partyId) {
                    $vendor = DB::table('vendors')->where('id', $partyId)->first();
                    $vendName = $vendor ? $vendor->name : "Vendor #{$partyId}";

                    DB::table('vendor_ledger')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'vendor_id' => $partyId,
                        'entry_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'reference_no' => $voucherNo,
                        'description' => ($type === 'bank' ? "Bank Receipt #{$voucherNo}" : "Cash Receipt #{$voucherNo}") . ($itemNotes ? " ({$itemNotes})" : ""),
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'running_balance' => 0.00,
                        'created_at' => now(),
                    ]);
                    $affectedVendors[$partyId] = true;

                    // Double Entry: Dr Receiving Account, Cr Accounts Payable
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'vendor',
                        'party_id' => $partyId,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Receipt / Refund from Vendor [{$vendName}] into [{$headerAccount->account_name}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => null,
                        'party_type' => 'vendor',
                        'party_id' => $partyId,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Vendor Receipt Credit Entry [{$vendName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                } elseif ($rowBankAccountId) {
                    // Internal Account Transfer (Contra) - Decrement Source Account Balance
                    DB::table('accounts')
                        ->where('id', $rowBankAccountId)
                        ->where('tenant_id', $tenantId)
                        ->decrement('current_balance', $itemAmount);

                    $rowAccount = DB::table('accounts')->where('id', $rowBankAccountId)->first();
                    $rowBankName = $rowAccount ? $rowAccount->account_name : "Account #{$rowBankAccountId}";

                    // Financial Transactions (Dr Receiving Account, Cr Source Account)
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'none',
                        'party_id' => null,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Transfer Receipt into [{$headerAccount->account_name}] from [{$rowBankName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => $rowBankAccountId,
                        'party_type' => 'none',
                        'party_id' => null,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Transfer disbursed to [{$headerAccount->account_name}] from [{$rowBankName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                } else {
                    // Direct / Generic Inflow (Drawings Refund / Capital / Direct Income)
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'other',
                        'party_id' => null,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => ($type === 'bank' ? "Bank Receipt into [{$headerAccount->account_name}]" : "Cash Receipt into [{$headerAccount->account_name}]") . " — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['receipt_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $receiptId,
                        'account_id' => null,
                        'party_type' => 'other',
                        'party_id' => null,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Direct Receipt Credit Entry — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);
                }
            }

            // Recalculate running balances for all touched parties
            foreach (array_keys($affectedCustomers) as $cid) {
                SaleController::recalculateCustomerLedger($tenantId, $cid);
            }
            foreach (array_keys($affectedVendors) as $vid) {
                PurchaseController::recalculateVendorLedger($tenantId, $vid);
            }

            $newAudit = [
                'voucher_no' => $voucherNo,
                'total_amount' => $totalAmount,
                'item_count' => count($items)
            ];

            if ($existingId) {
                AuditService::log('update', $tableName, $receiptId, $data['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', $tableName, $receiptId, null, $newAudit);
            }

            return $receiptId;
        });
    }

    /**
     * Post a Cash or Bank Payment Voucher (supports single or multi-row items).
     */
    public static function postPayment(string $type, array $data, ?int $existingId = null, ?string $existingVoucherNo = null)
    {
        $tenantId = $data['tenant_id'] ?? active_tenant_id();
        $branchId = $data['branch_id'] ?? (active_branch_id() ?: DB::table('branches')->where('tenant_id', $tenantId)->value('id'));

        return DB::transaction(function () use ($tenantId, $branchId, $type, $data, $existingId, $existingVoucherNo) {
            $rawItems = [];
            if (!empty($data['items']) && is_array($data['items'])) {
                $rawItems = $data['items'];
            } else {
                $rawItems[] = [
                    'party_selector' => $data['party_selector'] ?? null,
                    'party_type' => $data['party_type'] ?? 'vendor',
                    'party_id' => !empty($data['party_id']) ? $data['party_id'] : null,
                    'bank_account_id' => !empty($data['bank_account_id']) ? $data['bank_account_id'] : null,
                    'amount' => (float)($data['amount'] ?? 0),
                    'cheque_no' => $data['cheque_no'] ?? null,
                    'notes' => $data['notes'] ?? null,
                ];
            }

            $items = [];
            $totalAmount = 0;
            foreach ($rawItems as $item) {
                $rawSelector = $item['party_selector'] ?? null;
                if ($rawSelector && str_contains($rawSelector, ':')) {
                    [$pType, $pId] = explode(':', $rawSelector, 2);
                    if ($pType === 'account') {
                        $pType = 'account';
                        $pIdVal = null;
                        $rowBankAccId = (int)$pId ?: null;
                    } elseif ($pType === 'vendor' || $pType === 'customer') {
                        $rowBankAccId = null;
                        $pIdVal = (int)$pId ?: null;
                    } else {
                        $pType = 'other';
                        $pIdVal = null;
                        $rowBankAccId = null;
                    }
                } else {
                    $pType = $item['party_type'] ?? ($type === 'bank' ? 'other' : 'vendor');
                    $pIdVal = !empty($item['party_id']) ? (int)$item['party_id'] : null;
                    $rowBankAccId = !empty($item['bank_account_id']) ? (int)$item['bank_account_id'] : null;
                    if ($pType === 'account' && empty($rowBankAccId) && !empty($pIdVal)) {
                        $rowBankAccId = $pIdVal;
                        $pIdVal = null;
                    }
                }

                $amt = (float)($item['amount'] ?? 0);
                $totalAmount += $amt;

                $items[] = [
                    'party_type' => $pType,
                    'party_id' => $pIdVal,
                    'bank_account_id' => $rowBankAccId,
                    'amount' => $amt,
                    'service_charge_month' => $item['service_charge_month'] ?? ($data['service_charge_month'] ?? null),
                    'cheque_no' => $item['cheque_no'] ?? ($data['cheque_no'] ?? null),
                    'notes' => $item['notes'] ?? ($data['notes'] ?? null),
                ];
            }

            if ($totalAmount <= 0) {
                throw new \Exception("Total payment amount must be greater than zero.");
            }

            $seqType = ($type === 'bank') ? 'bank_payment' : 'cash_payment';
            $voucherNo = $existingVoucherNo ?? $data['payment_no'] ?? $data['voucher_no'] ?? null;
            if (!$voucherNo) {
                $voucherNo = DocumentSequenceService::generateNextNumber($tenantId, $seqType, $branchId);
            }

            $tableName = ($type === 'bank') ? 'bank_payments' : 'cash_payments';

            if (count($items) === 1) {
                $firstItem = reset($items);
                $headerPartyType = $firstItem['party_type'];
                $headerPartyId = $firstItem['party_id'];
            } else {
                $headerPartyType = 'multiple';
                $headerPartyId = null;
            }

            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'payment_no' => $voucherNo,
                'account_id' => $data['account_id'],
                'party_type' => $headerPartyType,
                'party_id' => $headerPartyId,
                'payment_date' => $data['payment_date'] ?? date('Y-m-d'),
                'amount' => $totalAmount,
                'notes' => $data['notes'] ?? null,
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($type === 'bank') {
                $insertData['cheque_no'] = $data['cheque_no'] ?? null;
            }

            if ($existingId) {
                $paymentId = $existingId;
                DB::table($tableName)->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $paymentId = DB::table($tableName)->insertGetId($insertData);
            }

            // 1. Decrement Main Cash/Bank Account Balance by Total Amount
            DB::table('accounts')
                ->where('id', $data['account_id'])
                ->where('tenant_id', $tenantId)
                ->decrement('current_balance', $totalAmount);

            $headerAccount = DB::table('accounts')->where('id', $data['account_id'])->first();
            $affectedVendors = [];
            $affectedCustomers = [];

            // 2. Insert items and post per-item ledgers & financial transactions
            foreach ($items as $item) {
                $itemAmount = (float)($item['amount'] ?? 0);
                if ($itemAmount <= 0) continue;

                $partyType = $item['party_type'] ?? 'other';
                $partyId = !empty($item['party_id']) ? $item['party_id'] : null;
                $rowBankAccountId = !empty($item['bank_account_id']) ? $item['bank_account_id'] : null;
                $itemNotes = $item['notes'] ?? null;
                $chequeNo = $item['cheque_no'] ?? null;

                if ($type === 'bank') {
                    DB::table('bank_payment_items')->insert([
                        'bank_payment_id' => $paymentId,
                        'bank_account_id' => $rowBankAccountId,
                        'party_type' => $partyType,
                        'party_id' => $partyId,
                        'amount' => $itemAmount,
                        'cheque_no' => $chequeNo,
                        'notes' => $itemNotes,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                } else {
                    DB::table('cash_payment_items')->insert([
                        'cash_payment_id' => $paymentId,
                        'party_type' => $partyType,
                        'party_id' => $partyId,
                        'amount' => $itemAmount,
                        'notes' => $itemNotes,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }

                if ($partyType === 'vendor' && $partyId) {
                    $vendor = DB::table('vendors')->where('id', $partyId)->first();
                    $vendName = $vendor ? $vendor->name : "Vendor #{$partyId}";

                    DB::table('vendor_ledger')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'vendor_id' => $partyId,
                        'entry_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'reference_no' => $voucherNo,
                        'description' => ($type === 'bank' ? "Bank Payment #{$voucherNo}" : "Cash Payment #{$voucherNo}") . ($itemNotes ? " ({$itemNotes})" : ""),
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'running_balance' => 0.00,
                        'created_at' => now(),
                    ]);
                    $affectedVendors[$partyId] = true;

                    // Double Entry: Dr Accounts Payable, Cr Disbursing Account
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => null,
                        'party_type' => 'vendor',
                        'party_id' => $partyId,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Payment to Vendor [{$vendName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'vendor',
                        'party_id' => $partyId,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Payment disbursed from [{$headerAccount->account_name}] to [{$vendName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                } elseif ($partyType === 'customer' && $partyId) {
                    $customer = DB::table('customers')->where('id', $partyId)->first();
                    $custName = $customer ? $customer->name : "Customer #{$partyId}";

                    DB::table('customer_ledger')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'customer_id' => $partyId,
                        'entry_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'reference_no' => $voucherNo,
                        'description' => ($type === 'bank' ? "Bank Payment / Refund #{$voucherNo}" : "Cash Payment / Refund #{$voucherNo}") . ($itemNotes ? " ({$itemNotes})" : ""),
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'running_balance' => 0.00,
                        'created_at' => now(),
                    ]);
                    $affectedCustomers[$partyId] = true;

                    // Double Entry: Dr Accounts Receivable, Cr Disbursing Account
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => null,
                        'party_type' => 'customer',
                        'party_id' => $partyId,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Payment / Refund to Customer [{$custName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'customer',
                        'party_id' => $partyId,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Payment disbursed from [{$headerAccount->account_name}] to [{$custName}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                } elseif ($rowBankAccountId) {
                    // Internal Account Transfer (Contra) - Increment Target Account Balance
                    DB::table('accounts')
                        ->where('id', $rowBankAccountId)
                        ->where('tenant_id', $tenantId)
                        ->increment('current_balance', $itemAmount);

                    $rowAccount = DB::table('accounts')->where('id', $rowBankAccountId)->first();
                    $rowBankName = $rowAccount ? $rowAccount->account_name : "Account #{$rowBankAccountId}";

                    // Financial Transactions (Dr Target Account, Cr Disbursing Account)
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => $rowBankAccountId,
                        'party_type' => 'none',
                        'party_id' => null,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Transfer deposit into [{$rowBankName}] from [{$headerAccount->account_name}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'none',
                        'party_id' => null,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Transfer disbursed to [{$rowBankName}] from [{$headerAccount->account_name}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                } else {
                    // Direct / Generic Payment / Drawings / Self Use
                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => null,
                        'party_type' => 'other',
                        'party_id' => null,
                        'debit' => $itemAmount,
                        'credit' => 0.00,
                        'description' => "Direct Payment / Self Use — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);

                    DB::table('financial_transactions')->insert([
                        'tenant_id' => $tenantId,
                        'branch_id' => $branchId,
                        'voucher_no' => $voucherNo,
                        'transaction_date' => $data['payment_date'] ?? date('Y-m-d'),
                        'reference_type' => $seqType,
                        'reference_id' => $paymentId,
                        'account_id' => $data['account_id'],
                        'party_type' => 'other',
                        'party_id' => null,
                        'debit' => 0.00,
                        'credit' => $itemAmount,
                        'description' => "Payment disbursed from [{$headerAccount->account_name}] — Voucher #{$voucherNo}" . ($itemNotes ? " ({$itemNotes})" : ""),
                        'created_by' => auth()->id() ?: 1,
                        'created_at' => now(),
                    ]);
                }
            }

            // Recalculate running balances for touched parties
            foreach (array_keys($affectedVendors) as $vid) {
                PurchaseController::recalculateVendorLedger($tenantId, $vid);
            }
            foreach (array_keys($affectedCustomers) as $cid) {
                SaleController::recalculateCustomerLedger($tenantId, $cid);
            }

            $newAudit = [
                'voucher_no' => $voucherNo,
                'total_amount' => $totalAmount,
                'item_count' => count($items)
            ];

            if ($existingId) {
                AuditService::log('update', $tableName, $paymentId, $data['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', $tableName, $paymentId, null, $newAudit);
            }

            return $paymentId;
        });
    }
}
