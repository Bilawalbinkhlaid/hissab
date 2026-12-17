<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('products', 'unit_qty')) {
            Schema::table('products', function (Blueprint $table) {
                $table->decimal('unit_qty', 18, 3)->default(1.000)->after('unit_id');
            });
        }

        if (!Schema::hasColumn('sale_items', 'unit_qty')) {
            Schema::table('sale_items', function (Blueprint $table) {
                $table->decimal('unit_qty', 18, 3)->default(1.000)->after('product_id');
                $table->decimal('sale_qty', 18, 3)->default(1.000)->after('unit_qty');
                $table->decimal('total_qty', 18, 3)->default(1.000)->after('sale_qty');
                $table->decimal('gross_total', 18, 2)->default(0.00)->after('unit_price');
                $table->decimal('discount_percent', 5, 2)->default(0.00)->after('gross_total');
                $table->decimal('extra_discount_percent', 5, 2)->default(0.00)->after('discount_amount');
                $table->decimal('extra_discount_amount', 18, 2)->default(0.00)->after('extra_discount_percent');
            });
        }

        if (!Schema::hasColumn('purchase_items', 'unit_qty')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->decimal('unit_qty', 18, 3)->default(1.000)->after('product_id');
                $table->decimal('purchase_qty', 18, 3)->default(1.000)->after('unit_qty');
                $table->decimal('total_qty', 18, 3)->default(1.000)->after('purchase_qty');
                $table->decimal('gross_total', 18, 2)->default(0.00)->after('unit_cost');
                $table->decimal('discount_percent', 5, 2)->default(0.00)->after('gross_total');
                $table->decimal('extra_discount_percent', 5, 2)->default(0.00)->after('discount_amount');
                $table->decimal('extra_discount_amount', 18, 2)->default(0.00)->after('extra_discount_percent');
            });
        }

        if (!Schema::hasColumn('sale_return_items', 'unit_qty')) {
            Schema::table('sale_return_items', function (Blueprint $table) {
                $table->decimal('unit_qty', 18, 3)->default(1.000)->after('product_id');
                $table->decimal('return_qty', 18, 3)->default(1.000)->after('unit_qty');
                $table->decimal('total_qty', 18, 3)->default(1.000)->after('return_qty');
                $table->decimal('gross_total', 18, 2)->default(0.00)->after('unit_price');
                $table->decimal('discount_percent', 5, 2)->default(0.00)->after('gross_total');
                $table->decimal('discount_amount', 18, 2)->default(0.00)->after('discount_percent');
                $table->decimal('extra_discount_percent', 5, 2)->default(0.00)->after('discount_amount');
                $table->decimal('extra_discount_amount', 18, 2)->default(0.00)->after('extra_discount_percent');
            });
        }

        if (!Schema::hasColumn('purchase_return_items', 'unit_qty')) {
            Schema::table('purchase_return_items', function (Blueprint $table) {
                $table->decimal('unit_qty', 18, 3)->default(1.000)->after('product_id');
                $table->decimal('return_qty', 18, 3)->default(1.000)->after('unit_qty');
                $table->decimal('total_qty', 18, 3)->default(1.000)->after('return_qty');
                $table->decimal('gross_total', 18, 2)->default(0.00)->after('unit_cost');
                $table->decimal('discount_percent', 5, 2)->default(0.00)->after('gross_total');
                $table->decimal('discount_amount', 18, 2)->default(0.00)->after('discount_percent');
                $table->decimal('extra_discount_percent', 5, 2)->default(0.00)->after('discount_amount');
                $table->decimal('extra_discount_amount', 18, 2)->default(0.00)->after('extra_discount_percent');
            });
        }
    }

    public function down(): void
    {
        // No down needed for testing additions
    }
};
