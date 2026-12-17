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
    public static function postSale(array $saleData, array $lineItems, array $payments = [], ?int $existingId = null, ?string $existingInvoiceNo = null)
    {
        $tenantId = $saleData['tenant_id'] ?? active_tenant_id();
        $branchId = $saleData['branch_id'] ?? active_branch_id();

        // 1. Validate Stock for all items
        foreach ($lineItems as $item) {
            $unitQty = (float)($item['unit_qty'] ?? 1.000);
            $saleQty = (float)($item['sale_qty'] ?? ($item['quantity'] ?? 1.000));
            $totalQty = (float)($item['total_qty'] ?? ($saleQty * $unitQty));
            $available = StockService::checkStockAvailability($tenantId, $branchId, $item['product_id'], $totalQty);
            if (!$available) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                throw new \Exception("Insufficient stock for product {$product->name} in active branch.");
            }
        }

        return DB::transaction(function () use ($tenantId, $branchId, $saleData, $lineItems, $payments, $existingId, $existingInvoiceNo) {
            // 2. Generate Invoice Number
            $invoiceNo = $existingInvoiceNo ?? $saleData['invoice_no'] ?? null;
            if (!$invoiceNo) {
                $invoiceNo = DocumentSequenceService::generateNextNumber($tenantId, 'sale', $branchId);
            }

            $subtotal = 0.00;
            $totalTax = 0.00;
            $totalDiscount = (float)($saleData['discount_amount'] ?? 0.00);

            // Calculate totals
            foreach ($lineItems as $item) {
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $saleQty = (float)($item['sale_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($saleQty * $unitQty));
                $unitPrice = (float)($item['unit_price'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitPrice));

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
            $paidAmount = (float)($saleData['paid_amount'] ?? 0.00);
            $dueAmount = max(0, $netAmount - $paidAmount);

            $paymentStatus = 'unpaid';
            if ($paidAmount >= $netAmount) {
                $paymentStatus = 'paid';
                $dueAmount = 0.00;
            } elseif ($paidAmount > 0) {
                $paymentStatus = 'partial';
            }

            // 3. Insert or Update Sale Header
            $insertData = [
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
                'updated_at' => now(),
            ];

            if ($existingId) {
                $saleId = $existingId;
                DB::table('sales')->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $saleId = DB::table('sales')->insertGetId($insertData);
            }

            // 4. Insert Sale Items & Deduct Stock
            foreach ($lineItems as $item) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $saleQty = (float)($item['sale_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($saleQty * $unitQty));
                $unitPrice = (float)($item['unit_price'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitPrice));

                $discPct = (float)($item['discount_percent'] ?? 0.00);
                $discAmt = (float)($item['discount_amount'] ?? ($grossTotal * ($discPct / 100)));
                $subAfterDisc = $grossTotal - $discAmt;

                $extraPct = (float)($item['extra_discount_percent'] ?? 0.00);
                $extraAmt = (float)($item['extra_discount_amount'] ?? ($subAfterDisc * ($extraPct / 100)));

                $itemSubtotal = max(0, $subAfterDisc - $extraAmt);

                DB::table('sale_items')->insert([
                    'sale_id' => $saleId,
                    'product_id' => $item['product_id'],
                    'unit_qty' => $unitQty,
                    'sale_qty' => $saleQty,
                    'total_qty' => $totalQty,
                    'quantity' => $totalQty,
                    'unit_price' => $unitPrice,
                    'gross_total' => $grossTotal,
                    'discount_percent' => $discPct,
                    'discount_amount' => $discAmt,
                    'extra_discount_percent' => $extraPct,
                    'extra_discount_amount' => $extraAmt,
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
                    $totalQty,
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

            $newAudit = [
                'invoice_no' => $invoiceNo,
                'net_amount' => $netAmount,
                'item_count' => count($lineItems)
            ];

            if ($existingId) {
                AuditService::log('update', 'sales', $saleId, $saleData['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', 'sales', $saleId, null, $newAudit);
            }

            return $saleId;
        });
    }

    /**
     * Post a sale return atomically across inventory, customer ledger, and financial transactions.
     */
    public static function postSaleReturn(array $returnData, array $lineItems, ?int $existingId = null, ?string $existingReturnNo = null)
    {
        $tenantId = $returnData['tenant_id'] ?? active_tenant_id();
        $branchId = $returnData['branch_id'] ?? active_branch_id();

        return DB::transaction(function () use ($tenantId, $branchId, $returnData, $lineItems, $existingId, $existingReturnNo) {
            $returnNo = $existingReturnNo ?? $returnData['return_no'] ?? null;
            if (!$returnNo) {
                $returnNo = DocumentSequenceService::generateNextNumber($tenantId, 'sale_return', $branchId);
            }

            $netAmount = 0.00;
            foreach ($lineItems as $item) {
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $returnQty = (float)($item['return_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($returnQty * $unitQty));
                $unitPrice = (float)($item['unit_price'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitPrice));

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

            if (!empty($returnData['sale_id'])) {
                $sale = DB::table('sales')->where('id', $returnData['sale_id'])->first();
                if ($sale) {
                    $prevCashRefunds = (float) DB::table('sale_returns')
                        ->where('sale_id', $sale->id)
                        ->sum('refunded_amount');

                    $remainingPaid = max(0, (float)$sale->paid_amount - $prevCashRefunds);
                    $remainingDue = max(0, (float)$sale->due_amount);

                    $maxRefundable = max(0, min($netAmount - $remainingDue, $remainingPaid));
                    $refundedAmount = min($refundedAmount, $maxRefundable);
                }
            }

            // 1. Insert or Update Return Header
            $insertData = [
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'return_no' => $returnNo,
                'sale_id' => $returnData['sale_id'] ?? null,
                'customer_id' => $returnData['customer_id'],
                'account_id' => $accountId,
                'return_date' => $returnData['return_date'] ?? date('Y-m-d'),
                'net_amount' => $netAmount,
                'refunded_amount' => $refundedAmount,
                'status' => 'posted',
                'reason' => $returnData['reason'] ?? 'Customer Return',
                'created_by' => auth()->id() ?: 1,
                'updated_at' => now(),
            ];

            if ($existingId) {
                $returnId = $existingId;
                DB::table('sale_returns')->where('id', $existingId)->update($insertData);
            } else {
                $insertData['created_at'] = now();
                $returnId = DB::table('sale_returns')->insertGetId($insertData);
            }

            // 2. Insert Items & Restock
            foreach ($lineItems as $item) {
                $product = DB::table('products')->where('id', $item['product_id'])->first();
                $unitQty = (float)($item['unit_qty'] ?? 1.000);
                $returnQty = (float)($item['return_qty'] ?? ($item['quantity'] ?? 1.000));
                $totalQty = (float)($item['total_qty'] ?? ($returnQty * $unitQty));
                $unitPrice = (float)($item['unit_price'] ?? 0.00);
                $grossTotal = (float)($item['gross_total'] ?? ($totalQty * $unitPrice));

                $discPct = (float)($item['discount_percent'] ?? 0.00);
                $discAmt = (float)($item['discount_amount'] ?? ($grossTotal * ($discPct / 100)));
                $subAfterDisc = $grossTotal - $discAmt;

                $extraPct = (float)($item['extra_discount_percent'] ?? 0.00);
                $extraAmt = (float)($item['extra_discount_amount'] ?? ($subAfterDisc * ($extraPct / 100)));

                $itemSubtotal = max(0, $subAfterDisc - $extraAmt);

                DB::table('sale_return_items')->insert([
                    'sale_return_id' => $returnId,
                    'product_id' => $item['product_id'],
                    'unit_qty' => $unitQty,
                    'return_qty' => $returnQty,
                    'total_qty' => $totalQty,
                    'quantity' => $totalQty,
                    'unit_price' => $unitPrice,
                    'gross_total' => $grossTotal,
                    'discount_percent' => $discPct,
                    'discount_amount' => $discAmt,
                    'extra_discount_percent' => $extraPct,
                    'extra_discount_amount' => $extraAmt,
                    'subtotal' => $itemSubtotal,
                ]);

                // Restock inventory
                StockService::adjustStock(
                    $tenantId,
                    $branchId,
                    $item['product_id'],
                    $totalQty,
                    0.000,
                    $product->purchase_price,
                    'sale_return',
                    $returnId,
                    "Sale Return #{$returnNo}"
                );
            }

            // 3. Customer Ledger Posting
            $prevBalance = (float) DB::table('customer_ledger')
                ->where('tenant_id', $tenantId)
                ->where('customer_id', $returnData['customer_id'])
                ->orderBy('id', 'desc')
                ->value('running_balance') ?: 0.00;

            // Return Credit (reduces customer receivable)
            $balanceAfterReturn = $prevBalance - $netAmount;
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
                'running_balance' => $balanceAfterReturn,
                'created_at' => now(),
            ]);

            // If cash refunded to customer, post cash refund debit to customer ledger & decrement cash account balance
            if ($refundedAmount > 0) {
                $finalBalance = $balanceAfterReturn + $refundedAmount;
                DB::table('customer_ledger')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'customer_id' => $returnData['customer_id'],
                    'entry_date' => $returnData['return_date'] ?? date('Y-m-d'),
                    'reference_type' => 'cash_payment',
                    'reference_id' => $returnId,
                    'reference_no' => $returnNo,
                    'description' => "Cash Refund for Return #{$returnNo}",
                    'debit' => $refundedAmount,
                    'credit' => 0.00,
                    'running_balance' => $finalBalance,
                    'created_at' => now(),
                ]);

                if ($accountId) {
                    DB::table('accounts')->where('id', $accountId)->where('tenant_id', $tenantId)->decrement('current_balance', $refundedAmount);
                }
            }

            // 4. Double-Entry Financial Posting
            // Debit Sales Return / Contra Revenue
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

            // Credit Cash/Bank for Cash Refunded
            if ($refundedAmount > 0 && $accountId) {
                DB::table('financial_transactions')->insert([
                    'tenant_id' => $tenantId,
                    'branch_id' => $branchId,
                    'voucher_no' => $returnNo,
                    'transaction_date' => $returnData['return_date'] ?? date('Y-m-d'),
                    'reference_type' => 'sale_return',
                    'reference_id' => $returnId,
                    'account_id' => $accountId,
                    'party_type' => 'customer',
                    'party_id' => $returnData['customer_id'],
                    'debit' => 0.00,
                    'credit' => $refundedAmount,
                    'description' => "Cash Refund for Sales Return #{$returnNo}",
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
                AuditService::log('update', 'sale_returns', $returnId, $returnData['old_audit_values'] ?? null, $newAudit);
            } else {
                AuditService::log('create', 'sale_returns', $returnId, null, $newAudit);
            }

            return $returnId;
        });
    }
}
