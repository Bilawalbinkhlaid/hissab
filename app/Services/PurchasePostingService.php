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
    public static function postPurchase(array $purchaseData, array $lineItems)
    {
        $tenantId = $purchaseData['tenant_id'] ?? active_tenant_id();
        $branchId = $purchaseData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $purchaseData, $lineItems) {
            // 1. Generate Purchase Number
            $purchaseNo = DocumentSequenceService::generateNextNumber($tenantId, 'purchase', $branchId);

            $subtotal = 0.00;
            $totalTax = 0.00;
            $totalDiscount = (float)($purchaseData['discount_amount'] ?? 0.00);

            foreach ($lineItems as $item) {
                $lineSubtotal = (float)$item['quantity'] * (float)$item['unit_cost'];
                $lineDiscount = (float)($item['discount'] ?? 0.00);
                $lineTax = (float)($item['tax'] ?? 0.00);
                $subtotal += ($lineSubtotal - $lineDiscount);
                $totalTax += $lineTax;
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

            // 2. Insert Purchase Header
            $purchaseId = DB::table('purchases')->insertGetId([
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
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 3. Insert Purchase Items & Increase Stock
            foreach ($lineItems as $item) {
                $unitCost = (float)$item['unit_cost'];
                $qty = (float)$item['quantity'];
                $itemSubtotal = ($qty * $unitCost) - (float)($item['discount'] ?? 0.00) + (float)($item['tax'] ?? 0.00);

                DB::table('purchase_items')->insert([
                    'purchase_id' => $purchaseId,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'discount_amount' => $item['discount'] ?? 0.00,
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
                    $qty,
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

            AuditService::log('create', 'purchases', $purchaseId, null, ['purchase_no' => $purchaseNo, 'net_amount' => $netAmount]);

            return $purchaseId;
        });
    }

    /**
     * Post a purchase return atomically across inventory, vendor ledger, and financial transactions.
     */
    public static function postPurchaseReturn(array $returnData, array $lineItems)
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

        return DB::transaction(function () use ($tenantId, $branchId, $returnData, $lineItems) {
            $returnNo = DocumentSequenceService::generateNextNumber($tenantId, 'purchase_return', $branchId);

            $netAmount = 0.00;
            foreach ($lineItems as $item) {
                $netAmount += ((float)$item['quantity'] * (float)$item['unit_cost']);
            }

            // 1. Insert Purchase Return Header
            $returnId = DB::table('purchase_returns')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'return_no' => $returnNo,
                'purchase_id' => $returnData['purchase_id'] ?? null,
                'vendor_id' => $returnData['vendor_id'],
                'return_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'net_amount' => $netAmount,
                'status' => 'posted',
                'reason' => $returnData['reason'] ?? 'Vendor Return',
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Insert Items & Deduct Stock
            foreach ($lineItems as $item) {
                $unitCost = (float)$item['unit_cost'];
                $qty = (float)$item['quantity'];
                $itemSubtotal = $qty * $unitCost;

                DB::table('purchase_return_items')->insert([
                    'purchase_return_id' => $returnId,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_cost' => $unitCost,
                    'subtotal' => $itemSubtotal,
                ]);

                // Deduct stock from branch
                StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $item['product_id'],
                    0.000,
                    $qty,
                    $unitCost,
                    'purchase_return',
                    $returnId,
                    "Purchase Return #{$returnNo}"
                );
            }

            // 3. Vendor Ledger Posting (Debit reduces vendor debt)
            $prevBalance = (float) DB::table('vendor_ledger')
                ->where('tenant_id', $tenantId)
                ->where('vendor_id', $returnData['vendor_id'])
                ->orderBy('id', 'desc')
                ->value('running_balance') ?: 0.00;

            $newBalance = $prevBalance - $netAmount;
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
                'running_balance' => $newBalance,
                'created_at' => now(),
            ]);

            // 4. Double-Entry Financial Posting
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

            AuditService::log('create', 'purchase_returns', $returnId, null, ['return_no' => $returnNo, 'net_amount' => $netAmount]);

            return $returnId;
        });
    }
}
