<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHissabInventoryTransfersTables extends Migration
{
    public function up()
    {
        // 1. Stock Transactions (Central Stock Audit Log)
        Schema::create('stock_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->date('transaction_date')->index();
            $table->enum('reference_type', [
                'opening_stock', 'purchase', 'purchase_return',
                'sale', 'sale_return', 'stock_transfer_in',
                'stock_transfer_out', 'adjustment_in', 'adjustment_out', 'damage'
            ])->index();
            $table->unsignedBigInteger('reference_id')->index();
            $table->decimal('quantity_in', 18, 3)->default(0.000);
            $table->decimal('quantity_out', 18, 3)->default(0.000);
            $table->decimal('unit_cost', 18, 2)->default(0.00);
            $table->decimal('balance_after', 18, 3)->default(0.000);
            $table->string('notes', 255)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        // 2. Stock Transfers Header
        Schema::create('stock_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('transfer_number', 50)->index();
            $table->foreignId('from_branch_id')->constrained('branches');
            $table->foreignId('to_branch_id')->constrained('branches');
            $table->date('transfer_date')->index();
            $table->enum('status', ['draft', 'requested', 'approved', 'in_transit', 'received', 'cancelled'])->default('in_transit')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 3. Stock Transfer Items
        Schema::create('stock_transfer_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_transfer_id')->constrained('stock_transfers')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 18, 3)->default(0.000);
            $table->decimal('unit_cost', 18, 2)->default(0.00);
        });
    }

    public function down()
    {
        Schema::dropIfExists('stock_transfer_items');
        Schema::dropIfExists('stock_transfers');
        Schema::dropIfExists('stock_transactions');
    }
}
