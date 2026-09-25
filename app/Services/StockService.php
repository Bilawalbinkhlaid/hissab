<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Exception;

class StockService
{
    /**
     * Check if sufficient stock is available in a branch.
     */
    public static function checkStockAvailability($tenantId, $branchId, $productId, $requiredQty)
    {
        $allowZeroStockSale = tenant_setting('allow_zero_stock_sale', false);
        $allowNegativeStock = tenant_setting('allow_negative_stock', false);

        if ($allowZeroStockSale || $allowNegativeStock) {
            return true;
        }

        $stock = DB::table('product_branch')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->value('current_stock');

        return ($stock !== null && (float)$stock >= (float)$requiredQty);
    }

    /**
     * Adjust stock for a product in a specific branch and log stock transaction.
     */
    public static function adjustStock($tenantId, $branchId, $productId, $qtyIn, $qtyOut, $unitCost, $referenceType, $referenceId, $notes = null)
    {
        // 1. Ensure product_branch row exists
        $branchStock = DB::table('product_branch')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->lockForUpdate()
            ->first();

        if (!$branchStock) {
            DB::table('product_branch')->insert([
                'tenant_id' => $tenantId,
                'branch_id' => $branchId,
                'product_id' => $productId,
                'current_stock' => 0.000,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $currentStock = 0.000;
        } else {
            $currentStock = (float) $branchStock->current_stock;
        }

        $netMovement = (float)$qtyIn - (float)$qtyOut;
        $newStock = $currentStock + $netMovement;

        // 2. Update product_branch stock
        DB::table('product_branch')
            ->where('tenant_id', $tenantId)
            ->where('branch_id', $branchId)
            ->where('product_id', $productId)
            ->update([
                'current_stock' => $newStock,
                'updated_at' => now(),
            ]);

        // 3. Log stock transaction history
        DB::table('stock_transactions')->insert([
            'tenant_id' => $tenantId,
            'branch_id' => $branchId,
            'product_id' => $productId,
            'transaction_date' => date('Y-m-d'),
            'reference_type' => $referenceType,
            'reference_id' => $referenceId,
            'quantity_in' => $qtyIn,
            'quantity_out' => $qtyOut,
            'unit_cost' => $unitCost,
            'balance_after' => $newStock,
            'notes' => $notes,
            'created_by' => auth()->id() ?: 1,
            'created_at' => now(),
        ]);

        return $newStock;
    }
}
