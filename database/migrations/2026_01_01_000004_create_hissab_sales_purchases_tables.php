<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHissabSalesPurchasesTables extends Migration
{
    public function up()
    {
        // 1. Sales Header
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('invoice_no', 50)->index();
            $table->foreignId('customer_id')->constrained('customers');
            $table->date('sale_date')->index();
            $table->decimal('subtotal', 18, 2)->default(0.00);
            $table->decimal('discount_amount', 18, 2)->default(0.00);
            $table->decimal('tax_amount', 18, 2)->default(0.00);
            $table->decimal('net_amount', 18, 2)->default(0.00);
            $table->decimal('paid_amount', 18, 2)->default(0.00);
            $table->decimal('due_amount', 18, 2)->default(0.00)->index();
            $table->enum('payment_status', ['paid', 'partial', 'unpaid'])->default('unpaid')->index();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 2. Sale Line Items
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained('sales')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 18, 3)->default(1.000);
            $table->decimal('unit_price', 18, 2)->default(0.00);
            $table->decimal('discount_amount', 18, 2)->default(0.00);
            $table->decimal('tax_amount', 18, 2)->default(0.00);
            $table->decimal('subtotal', 18, 2)->default(0.00);
            $table->decimal('cost_price', 18, 2)->default(0.00);
        });

        // 3. Sale Returns Header
        Schema::create('sale_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('return_no', 50)->index();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->onDelete('set null');
            $table->foreignId('customer_id')->constrained('customers');
            $table->date('return_date')->index();
            $table->decimal('net_amount', 18, 2)->default(0.00);
            $table->decimal('refunded_amount', 18, 2)->default(0.00);
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted')->index();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 4. Sale Return Items
        Schema::create('sale_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_return_id')->constrained('sale_returns')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 18, 3)->default(1.000);
            $table->decimal('unit_price', 18, 2)->default(0.00);
            $table->decimal('subtotal', 18, 2)->default(0.00);
        });

        // 5. Purchases Header
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('purchase_no', 50)->index();
            $table->string('vendor_invoice_no', 100)->nullable()->index();
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->date('purchase_date')->index();
            $table->decimal('subtotal', 18, 2)->default(0.00);
            $table->decimal('discount_amount', 18, 2)->default(0.00);
            $table->decimal('tax_amount', 18, 2)->default(0.00);
            $table->decimal('net_amount', 18, 2)->default(0.00);
            $table->decimal('paid_amount', 18, 2)->default(0.00);
            $table->decimal('due_amount', 18, 2)->default(0.00)->index();
            $table->enum('payment_status', ['paid', 'partial', 'unpaid'])->default('unpaid')->index();
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 6. Purchase Items
        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained('purchases')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 18, 3)->default(1.000);
            $table->decimal('unit_cost', 18, 2)->default(0.00);
            $table->decimal('discount_amount', 18, 2)->default(0.00);
            $table->decimal('tax_amount', 18, 2)->default(0.00);
            $table->decimal('subtotal', 18, 2)->default(0.00);
        });

        // 7. Purchase Returns Header
        Schema::create('purchase_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('return_no', 50)->index();
            $table->foreignId('purchase_id')->nullable()->constrained('purchases')->onDelete('set null');
            $table->foreignId('vendor_id')->constrained('vendors');
            $table->date('return_date')->index();
            $table->decimal('net_amount', 18, 2)->default(0.00);
            $table->enum('status', ['draft', 'posted', 'cancelled'])->default('posted')->index();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 8. Purchase Return Items
        Schema::create('purchase_return_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_return_id')->constrained('purchase_returns')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products');
            $table->decimal('quantity', 18, 3)->default(1.000);
            $table->decimal('unit_cost', 18, 2)->default(0.00);
            $table->decimal('subtotal', 18, 2)->default(0.00);
        });
    }

    public function down()
    {
        Schema::dropIfExists('purchase_return_items');
        Schema::dropIfExists('purchase_returns');
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('sale_return_items');
        Schema::dropIfExists('sale_returns');
        Schema::dropIfExists('sale_items');
        Schema::dropIfExists('sales');
    }
}
