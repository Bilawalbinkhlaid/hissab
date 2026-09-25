<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use App\Services\StockService;
use App\Services\DocumentSequenceService;
use App\Services\AuditService;

class SalePostingService
{
    /**
     * Post a complete sale atomically across inventory, customer ledger, accounts, and double-entry accounting.
     */
    public static function postSale(array $saleData, array $lineItems, array $payments = [])
    {
        $tenantId = $saleData['tenant_id'] ?? active_tenant_id();
        $branchId = $saleData['branch_id'] ?? active_branch_id();

        // 1. Validate Stock for all items
        foreach ($lineItems as $item) {
            $available = StockService::checkStockAvailability($tenantId, $branchId, $item['product_id'], $item['quantity']);
            if (!$available) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                throw new \Exception("Insufficient stock for product {$product->name} in active branch.");
            }
        }

        return DB::transaction(function () use ($tenantId, $branchId, $saleData, $lineItems, $payments) {
            // 2. Generate Invoice Number
            $invoiceNo = DocumentSequenceService::generateNextNumber($tenantId, 'sale', $branchId);

            $subtotal = 0.00;
            $totalTax = 0.00;
            $totalDiscount = (float)($saleData['discount_amount'] ?? 0.00);

            // Calculate totals
            foreach ($lineItems as $item) {
                $lineSubtotal = (float)$item['quantity'] * (float)$item['unit_price'];
                $lineDiscount = (float)($item['discount'] ?? 0.00);
                $lineTax = (float)($item['tax'] ?? 0.00);
                $subtotal += ($lineSubtotal - $lineDiscount);
                $totalTax += $lineTax;
            }

            $netAmount = max(0, $subtotal - $totalDiscount + $totalTax);
            $paidAmount = (float)($saleData['paid_amount'] ?? 0.00);
            $dueAmount = max(0, $netAmount - $paidAmount);

            $paymentStatus = 'unpaid';
            if ($paidAmount >= $netAmount) {
                $paymentStatus = 'paid';
                $dueAmount = 0.00;
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            // 3. Insert Sale Header
            $saleId = DB::table('sales')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'invoice_no' => $invoiceNo,
                'customer_id' => $saleData['customer_id'],
                'sale_date' => $saleData['sale_date'] ?? date('Y-m-d'),
                'subtotal' => $subtotal,
                'discount_amount' => $totalDiscount,
                'tax_amount' => $totalTax,
                'net_amount' => $netAmount,
                'paid_amount' => $paidAmount,
                'due_amount' => $dueAmount,
                'payment_status' => $paymentStatus,
                'status' => 'posted',
                'notes' => $saleData['notes'] ?? null,
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 4. Insert Sale Items & Deduct Stock
            foreach ($lineItems as $item) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                $linePrice = (float)$item['unit_price'];
                $qty = (float)$item['quantity'];
                $itemSubtotal = ($qty * $linePrice) - (float)($item['discount'] ?? 0.00) + (float)($item['tax'] ?? 0.00);

                DB::table('sale_items')->insert([
                    'sale_id' => $saleId,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_price' => $linePrice,
                    'discount_amount' => $item['discount'] ?? 0.00,
                    'tax_amount' => $item['tax'] ?? 0.00,
                    'subtotal' => $itemSubtotal,
                    'cost_price' => $product->purchase_price,
                ]);

                // Stock deduction
                StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $item['product_id'],
                    0.000,
                    $qty,
                    $product->purchase_price,
                    'sale',
                    $saleId,
                    "Sale Invoice #{$invoiceNo}"
                );
            }

            // 5. Post Customer Ledger Entry
            $prevBalance = (float) DB::table('customer_ledger')
                ->where('tenant_id', $tenantId)
                ->where('customer_id', $saleData['customer_id'])
                ->orderBy('id', 'desc')
                ->value('running_balance') ?: 0.00;

            // Invoice Debit (Increases Receivable)
            $newBalance = $prevBalance + $netAmount;
            DB::table('customer_ledger')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $saleData['customer_id'],
                'entry_date' => $saleData['sale_date'] ?? date('Y-m-d'),
                'reference_type' => 'sale',
                'reference_id' => $saleId,
                'reference_no' => $invoiceNo,
                'description' => "Sales Invoice #{$invoiceNo}",
                'debit' => $netAmount,
                'credit' => 0.00,
                'running_balance' => $newBalance,
                'created_at' => now(),
            ]);

            // Payment Credit if paid on spot
            if ($paidAmount > 0) {
                $newBalance -= $paidAmount;
                DB::table('customer_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $saleData['customer_id'],
                    'entry_date' => $saleData['sale_date'] ?? date('Y-m-d'),
                    'reference_type' => 'cash_receipt',
                    'reference_id' => $saleId,
                    'reference_no' => $invoiceNo,
                    'description' => "Payment for Invoice #{$invoiceNo}",
                    'debit' => 0.00,
                    'credit' => $paidAmount,
                    'running_balance' => $newBalance,
                    'created_at' => now(),
                ]);

                // Update Payment Account balance
                $accountId = $saleData['account_id'] ?? DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');
                if ($accountId) {
                    DB::table('accounts')->where('id', $accountId)->increment('current_balance', $paidAmount);
                }
            }

            // 6. Double-Entry Financial Accounting Entries
            // Credit Sales Revenue
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $invoiceNo,
                'transaction_date' => $saleData['sale_date'] ?? date('Y-m-d'),
                'reference_type' => 'sale',
                'reference_id' => $saleId,
                'party_type' => 'customer',
                'party_id' => $saleData['customer_id'],
                'debit' => 0.00,
                'credit' => $netAmount,
                'description' => "Sales Revenue — Invoice #{$invoiceNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            // Debit Cash/Bank for Paid Amount
            if ($paidAmount > 0) {
                $accountId = $saleData['account_id'] ?? DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $invoiceNo,
                    'transaction_date' => $saleData['sale_date'] ?? date('Y-m-d'),
                    'reference_type' => 'sale',
                    'reference_id' => $saleId,
                    'account_id' => $accountId,
                    'party_type' => 'customer',
                    'party_id' => $saleData['customer_id'],
                    'debit' => $paidAmount,
                    'credit' => 0.00,
                    'description' => "Cash Received for Invoice #{$invoiceNo}",
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            // Debit Customer Receivable for Due Amount
            if ($dueAmount > 0) {
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $invoiceNo,
                    'transaction_date' => $saleData['sale_date'] ?? date('Y-m-d'),
                    'reference_type' => 'sale',
                    'reference_id' => $saleId,
                    'party_type' => 'customer',
                    'party_id' => $saleData['customer_id'],
                    'debit' => $dueAmount,
                    'credit' => 0.00,
                    'description' => "Customer Receivable — Invoice #{$invoiceNo}",
                    'created_by' => auth()->id() ?: 1,
                    'created_at' => now(),
                ]);
            }

            AuditService::log('create', 'sales', $saleId, null, ['invoice_no' => $invoiceNo, 'net_amount' => $netAmount]);

            return $saleId;
        });
    }

    /**
     * Post a sale return atomically across inventory, customer ledger, and financial transactions.
     */
    public static function postSaleReturn(array $returnData, array $lineItems)
    {
        $tenantId = active_tenant_id();
        $branchId = active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $returnData, $lineItems) {
            $returnNo = DocumentSequenceService::generateNextNumber($tenantId, 'sale_return', $branchId);

            $netAmount = 0.00;
            foreach ($lineItems as $item) {
                $netAmount += ((float)$item['quantity'] * (float)$item['unit_price']);
            }

            $refundedAmount = (float)($returnData['refunded_amount'] ?? 0.00);

            // 1. Insert Return Header
            $returnId = DB::table('sale_returns')->insertGetId([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'return_no' => $returnNo,
                'sale_id' => $returnData['sale_id'] ?? null,
                'customer_id' => $returnData['customer_id'],
                'return_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'net_amount' => $netAmount,
                'refunded_amount' => $refundedAmount,
                'status' => 'posted',
                'reason' => $returnData['reason'] ?? 'Customer Return',
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Insert Items & Restock
            foreach ($lineItems as $item) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                $qty = (float)$item['quantity'];
                $itemSubtotal = $qty * (float)$item['unit_price'];

                DB::table('sale_return_items')->insert([
                    'sale_return_id' => $returnId,
                    'product_id' => $item['product_id'],
                    'quantity' => $qty,
                    'unit_price' => $item['unit_price'],
                    'subtotal' => $itemSubtotal,
                ]);

                // Restock inventory
                StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $item['product_id'],
                    $qty,
                    0.000,
                    $product->purchase_price,
                    'sale_return',
                    $returnId,
                    "Sale Return #{$returnNo}"
                );
            }

            // 3. Customer Ledger Posting (Credit reduces debt)
            $prevBalance = (float) DB::table('customer_ledger')
                ->where('tenant_id', $tenantId)
                ->where('customer_id', $returnData['customer_id'])
                ->orderBy('id', 'desc')
                ->value('running_balance') ?: 0.00;

            $newBalance = $prevBalance - $netAmount;
            DB::table('customer_ledger')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'customer_id' => $returnData['customer_id'],
                'entry_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'reference_type' => 'sale_return',
                'reference_id' => $returnId,
                'reference_no' => $returnNo,
                'description' => "Sales Return #{$returnNo}",
                'debit' => 0.00,
                'credit' => $netAmount,
                'running_balance' => $newBalance,
                'created_at' => now(),
            ]);

            // If cash refunded, debit account and credit ledger
            if ($refundedAmount > 0) {
                $accountId = $returnData['account_id'] ?? DB::table('accounts')->where('tenant_id', $tenantId)->where('account_type', 'cash')->value('id');
                if ($accountId) {
                    DB::table('accounts')->where('id', $accountId)->decrement('current_balance', $refundedAmount);
                }
            }

            // 4. Double-Entry Financial Posting
            DB::table('financial_transactions')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'voucher_no' => $returnNo,
                'transaction_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'reference_type' => 'sale_return',
                'reference_id' => $returnId,
                'party_type' => 'customer',
                'party_id' => $returnData['customer_id'],
                'debit' => $netAmount,
                'credit' => 0.00,
                'description' => "Sales Return Adjustment — #{$returnNo}",
                'created_by' => auth()->id() ?: 1,
                'created_at' => now(),
            ]);

            AuditService::log('create', 'sale_returns', $returnId, null, ['return_no' => $returnNo, 'net_amount' => $netAmount]);

            return $returnId;
        });
    }
}
