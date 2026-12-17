<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\StockService;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class PurchasePostingService
{
    /**
     * Post a complete purchase atomically across inventory, vendor ledger, accounts, and double-entry accounting.
     */
    public static function postPurchase(array $purchaseData, array $lineItems, ?int $existingId = null, ?string $existingPurchaseNo = null)
    {
        $tenantId = $purchaseData['tenant_id'] ?? active_tenant_id();
        $branchId = $purchaseData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $purchaseData, $lineItems, $existingId, $existingPurchaseNo) {
            // 1. Generate Purchase Number
            $purchaseNo = $existingPurchaseNo ?? $purchaseData['purchase_no'] ?? null;
            if (!$purchaseNo) {
                $purchaseNo = DocumentSequenceService::generateNextNumber($tenantId, 'purchase', $branchId);
            }

            $subtotal = 0.00;
            $totalTax = 0.00;
            $totalDiscount = (float)($purchaseData['discount_amount'] ?? 0.00);

            foreach ($lineItems as $item) {
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $purchaseQty = (float)($item['purchase_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($purchaseQty * $unitQty));
                $unitCost = (float)($item['unit_cost'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitCost));

                $discPct = (float)($item['discount_percent'] ?? 0.00);
                $discAmt = (float)($item['discount_amount'] ?? ($grossTotal * ($discPct / 100)));
                $subAfterDisc = $grossTotal - $discAmt;

                $extraPct = (float)($item['extra_discount_percent'] ?? 0.00);
                $extraAmt = (float)($item['extra_discount_amount'] ?? ($subAfterDisc * ($extraPct / 100)));

                $lineNet = max(0, $subAfterDisc - $extraAmt);
                $subtotal += $lineNet;
                $totalTax += (float)($item['tax'] ?? 0.00);
            }

            $netAmount = max(0, $subtotal - $totalDiscount + $totalTax);
            $paidAmount = (float)($purchaseData['paid_amount'] ?? 0.00);
            $dueAmount = max(0, $netAmount - $paidAmount);

            $paymentStatus = 'unpaid';
            if ($paidAmount >= $netAmount) {
                $paymentStatus = 'paid';
                $dueAmount = 0.00;
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            // 2. Insert or Update Purchase Header
            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'purchase_no' => $purchaseNo,
                'vendor_invoice_no' => $purchaseData['vendor_invoice_no'] ?? null,
                'vendor_id' => $purchaseData['vendor_id'],
                'purchase_date' => $purchaseData['purchase_date'] ?? date('Y-m-d'),
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $totalTax,
                'net_amount' => $netAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'status' => 'posted',
                'notes' => $purchaseData['notes'] ?? null,
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($existingId) {
                $purchaseId = $existingId;
                DB::table('purchases')->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $purchaseId = DB::table('purchases')->insertGetId($insertData);
            }

            // 3. Insert Purchase Items & Increase Stock
            foreach ($lineItems as $item) {
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $purchaseQty = (float)($item['purchase_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($purchaseQty * $unitQty));
                $unitCost = (float)($item['unit_cost'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitCost));

                $discPct = (float)($item['discount_percent'] ?? 0.00);
                $discAmt = (float)($item['discount_amount'] ?? ($grossTotal * ($discPct / 100)));
                $subAfterDisc = $grossTotal - $discAmt;

                $extraPct = (float)($item['extra_discount_percent'] ?? 0.00);
                $extraAmt = (float)($item['extra_discount_amount'] ?? ($subAfterDisc * ($extraPct / 100)));

                $itemSubtotal = max(0, $subAfterDisc - $extraAmt);

                DB::table('purchase_items')->insert([
                    'purchase_id' => $purchaseId,
                    'product_id' => $item['product_id'],
                    'unit_qty' => $unitQty,
                    'purchase_qty' => $purchaseQty,
                    'total_qty' => $totalQty,
                    'quantity' => $totalQty,
                    'unit_cost' => $unitCost,
                    'gross_total' => $grossTotal,
                    'discount_percent' => $discPct,
                    'discount_amount' => $discAmt,
                    'extra_discount_percent' => $extraPct,
                    'extra_discount_amount' => $extraAmt,
                    'tax_amount' => $item['tax'] ?? 0.00,
                    'subtotal' => $itemSubtotal,
                ]);

                // Update product default purchase price to latest unit cost
                DB::table('products')
                    ->where('id', $item['product_id'])
                    ->where('tenant_id', $tenantId)
                    ->update(['purchase_price' => $unitCost, 'updated_at' => now()]);

                // Add stock to branch
                StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $item['product_id'],
                    $totalQty,
                    0.000,
                    $unitCost,
                    'purchase',
                    $purchaseId,
                    "Purchase Order #{$purchaseNo}"
                );
            }

            // 4. Post Vendor Ledger Entry
            $prevBalance = (float) DB::table('vendor_ledger')
                ->where('tenant_id', $tenantId)
                ->where('vendor_id', $purchaseData['vendor_id'])
                ->orderBy('id', 'desc')
                ->value('running_balance') ?: 0.00;

            // Purchase Credit (Increases Vendor Payable)
            $newBalance = $prevBalance + $netAmount;
            DB::table('vendor_ledger')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_id' => $purchaseData['vendor_id'],
                'entry_date' => $purchaseData['purchase_date'] ?? date('Y-m-d'),
                'reference_type' => 'purchase',
                'reference_id' => $purchaseId,
                'reference_no' => $purchaseNo,
                'description' => "Purchase Invoice #{$purchaseNo}",
                'debit' => 0.00,
                'credit' => $netAmount,
                'running_balance' => $newBalance,
                'created_at' => now(),
            ]);

            // Payment Debit if paid on spot
            if ($paidAmount > 0) {
                $newBalance -= $paidAmount;
                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $purchaseData['vendor_id'],
                    'entry_date' => $purchaseData['purchase_date'] ?? date('Y-m-d'),
                    'reference_type' => 'cash_payment',
                    'reference_id' => $purchaseId,
                    'reference_no' => $purchaseNo,
                    'description' => "Payment for Purchase #{$purchaseNo}",
                    'debit' => $paidAmount,
                    'credit' => 0.00,
                    'running_balance' => $newBalance,
                    'created_at' => now(),
                ]);

                // Deduct from Payment Account balance
                $accountId = $purchaseData['account_id'] ?? DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');
                if ($accountId) {
                    DB::table('accounts')->where('id', $accountId)->decrement('current_balance', $paidAmount);
                }
            }

            // 5. Double-Entry Financial Accounting Entries
            // Debit Inventory / Purchase Expense
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $purchaseNo,
                'transaction_date' => $purchaseData['purchase_date'] ?? date('Y-m-d'),
                'reference_type' => 'purchase',
                'reference_id' => $purchaseId,
                'party_type' => 'vendor',
                'party_id' => $purchaseData['vendor_id'],
                'debit' => $netAmount,
                'credit' => 0.00,
                'description' => "Inventory Purchase — Order #{$purchaseNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            // Credit Cash/Bank for Paid Amount
            if ($paidAmount > 0) {
                $accountId = $purchaseData['account_id'] ?? DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $purchaseNo,
                    'transaction_date' => $purchaseData['purchase_date'] ?? date('Y-m-d'),
                    'reference_type' => 'purchase',
                    'reference_id' => $purchaseId,
                    'account_id' => $accountId,
                    'party_type' => 'vendor',
                    'party_id' => $purchaseData['vendor_id'],
                    'debit' => 0.00,
                    'credit' => $paidAmount,
                    'description' => "Payment Disbursed for Purchase #{$purchaseNo}",
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            // Credit Vendor Payable for Due Amount
            if ($dueAmount > 0) {
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $purchaseNo,
                    'transaction_date' => $purchaseData['purchase_date'] ?? date('Y-m-d'),
                    'reference_type' => 'purchase',
                    'reference_id' => $purchaseId,
                    'party_type' => 'vendor',
                    'party_id' => $purchaseData['vendor_id'],
                    'debit' => 0.00,
                    'credit' => $dueAmount,
                    'description' => "Vendor Payable — Purchase #{$purchaseNo}",
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            $newAudit = [
                'purchase_no' => $purchaseNo,
                'net_amount' => $netAmount,
                'item_count' => count($lineItems)
            ];

            if ($existingId) {
                AuditService::log('update', 'purchases', $purchaseId, $purchaseData['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', 'purchases', $purchaseId, null, $newAudit);
            }

            return $purchaseId;
        });
    }

    /**
     * Post a purchase return atomically across inventory, vendor ledger, and financial transactions.
     */
    public static function postPurchaseReturn(array $returnData, array $lineItems, ?int $existingId = null, ?string $existingReturnNo = null)
    {
        $tenantId = $returnData['tenant_id'] ?? active_tenant_id();
        $branchId = $returnData['branch_id'] ?? active_branch_id();

        // Validate stock availability in branch
        foreach ($lineItems as $item) {
            $available = StockService::checkStockAvailability($tenantId, $branchId, $item['product_id'], $item['quantity']);
            if (!$available) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                throw new \Exception("Cannot process return: Insufficient stock for product {$product->name} in active branch.");
            }
        }

        return DB::transaction(function () use ($tenantId, $branchId, $returnData, $lineItems, $existingId, $existingReturnNo) {
            $returnNo = $existingReturnNo ?? $returnData['return_no'] ?? null;
            if (!$returnNo) {
                $returnNo = DocumentSequenceService::generateNextNumber($tenantId, 'purchase_return', $branchId);
            }

            $netAmount = 0.00;
            foreach ($lineItems as $item) {
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $returnQty = (float)($item['return_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($returnQty * $unitQty));
                $unitCost = (float)($item['unit_cost'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitCost));

                $discPct = (float)($item['discount_percent'] ?? 0.00);
                $discAmt = (float)($item['discount_amount'] ?? ($grossTotal * ($discPct / 100)));
                $subAfterDisc = $grossTotal - $discAmt;

                $extraPct = (float)($item['extra_discount_percent'] ?? 0.00);
                $extraAmt = (float)($item['extra_discount_amount'] ?? ($subAfterDisc * ($extraPct / 100)));

                $itemSubtotal = isset($item['subtotal']) && (float)$item['subtotal'] > 0 
                    ? (float)$item['subtotal'] 
                    : max(0, $subAfterDisc - $extraAmt);

                $netAmount += $itemSubtotal;
            }

            // Determine account and refund amount
            $accountId = !empty($returnData['account_id']) ? $returnData['account_id'] : null;
            $refundedAmount = ($accountId && isset($returnData['refunded_amount']) && $returnData['refunded_amount'] !== '' && (float)$returnData['refunded_amount'] > 0) 
                ? (float)$returnData['refunded_amount'] 
                : 0.00;

            if (!empty($returnData['purchase_id'])) {
                $purchase = DB::table('purchases')->where('id', $returnData['purchase_id'])->first();
                if ($purchase) {
                    $prevCashRefunds = (float) DB::table('purchase_returns')
                        ->where('purchase_id', $purchase->id)
                        ->sum('refunded_amount');

                    $remainingPaid = max(0, (float)$purchase->paid_amount - $prevCashRefunds);
                    $remainingDue = max(0, (float)$purchase->due_amount);

                    $maxRefundable = max(0, min($netAmount - $remainingDue, $remainingPaid));
                    $refundedAmount = min($refundedAmount, $maxRefundable);
                }
            }

            // 1. Insert or Update Purchase Return Header
            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'return_no' => $returnNo,
                'purchase_id' => $returnData['purchase_id'] ?? null,
                'vendor_id' => $returnData['vendor_id'],
                'account_id' => $accountId,
                'return_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'net_amount' => $netAmount,
                'refunded_amount' => $refundedAmount,
                'status' => 'posted',
                'reason' => $returnData['reason'] ?? 'Vendor Return',
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($existingId) {
                $returnId = $existingId;
                DB::table('purchase_returns')->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $returnId = DB::table('purchase_returns')->insertGetId($insertData);
            }

            // 2. Insert Items & Deduct Stock
            foreach ($lineItems as $item) {
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $returnQty = (float)($item['return_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($returnQty * $unitQty));
                $unitCost = (float)($item['unit_cost'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitCost));

                $discPct = (float)($item['discount_percent'] ?? 0.00);
                $discAmt = (float)($item['discount_amount'] ?? ($grossTotal * ($discPct / 100)));
                $subAfterDisc = $grossTotal - $discAmt;

                $extraPct = (float)($item['extra_discount_percent'] ?? 0.00);
                $extraAmt = (float)($item['extra_discount_amount'] ?? ($subAfterDisc * ($extraPct / 100)));

                $itemSubtotal = max(0, $subAfterDisc - $extraAmt);

                DB::table('purchase_return_items')->insert([
                    'purchase_return_id' => $returnId,
                    'product_id' => $item['product_id'],
                    'unit_qty' => $unitQty,
                    'return_qty' => $returnQty,
                    'total_qty' => $totalQty,
                    'quantity' => $totalQty,
                    'unit_cost' => $unitCost,
                    'gross_total' => $grossTotal,
                    'discount_percent' => $discPct,
                    'discount_amount' => $discAmt,
                    'extra_discount_percent' => $extraPct,
                    'extra_discount_amount' => $extraAmt,
                    'subtotal' => $itemSubtotal,
                ]);

                // Deduct stock from branch
                StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $item['product_id'],
                    0.000,
                    $totalQty,
                    $unitCost,
                    'purchase_return',
                    $returnId,
                    "Purchase Return #{$returnNo}"
                );
            }

            // 3. Vendor Ledger Posting
            $prevBalance = (float) DB::table('vendor_ledger')
                ->where('tenant_id', $tenantId)
                ->where('vendor_id', $returnData['vendor_id'])
                ->orderBy('id', 'desc')
                ->value('running_balance') ?: 0.00;

            // Return Debit (reduces vendor payable)
            $balanceAfterReturn = $prevBalance - $netAmount;
            DB::table('vendor_ledger')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'vendor_id' => $returnData['vendor_id'],
                'entry_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'reference_type' => 'purchase_return',
                'reference_id' => $returnId,
                'reference_no' => $returnNo,
                'description' => "Purchase Return #{$returnNo}",
                'debit' => $netAmount,
                'credit' => 0.00,
                'running_balance' => $balanceAfterReturn,
                'created_at' => now(),
            ]);

            // If cash received from supplier, post cash receipt credit to vendor ledger & increment cash account balance
            if ($refundedAmount > 0) {
                $finalBalance = $balanceAfterReturn + $refundedAmount;
                DB::table('vendor_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'vendor_id' => $returnData['vendor_id'],
                    'entry_date' => $returnData['return_date'] ?? date('Y-m-d'),
                    'reference_type' => 'cash_receipt',
                    'reference_id' => $returnId,
                    'reference_no' => $returnNo,
                    'description' => "Cash Received for Return #{$returnNo}",
                    'debit' => 0.00,
                    'credit' => $refundedAmount,
                    'running_balance' => $finalBalance,
                    'created_at' => now(),
                ]);

                if ($accountId) {
                    DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->increment('current_balance', $refundedAmount);
                }
            }

            // 4. Double-Entry Financial Posting
            // Credit Inventory / Purchase Return
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $returnNo,
                'transaction_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'reference_type' => 'purchase_return',
                'reference_id' => $returnId,
                'party_type' => 'vendor',
                'party_id' => $returnData['vendor_id'],
                'debit' => 0.00,
                'credit' => $netAmount,
                'description' => "Purchase Return Adjustment — #{$returnNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            // Debit Cash/Bank for Cash Received
            if ($refundedAmount > 0 && $accountId) {
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $returnNo,
                    'transaction_date' => $returnData['return_date'] ?? date('Y-m-d'),
                    'reference_type' => 'purchase_return',
                    'reference_id' => $returnId,
                    'account_id' => $accountId,
                    'party_type' => 'vendor',
                    'party_id' => $returnData['vendor_id'],
                    'debit' => $refundedAmount,
                    'credit' => 0.00,
                    'description' => "Cash Received for Purchase Return #{$returnNo}",
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            $newAudit = [
                'return_no' => $returnNo,
                'net_amount' => $netAmount,
                'item_count' => count($lineItems)
            ];

            if ($existingId) {
                AuditService::log('update', 'purchase_returns', $returnId, $returnData['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', 'purchase_returns', $returnId, null, $newAudit);
            }

            return $returnId;
        });
    }
}
