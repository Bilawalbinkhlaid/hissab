<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHissabMasterCatalogTables extends Migration
{
    public function up()
    {
        // 1. Categories
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name', 150);
            $table->string('slug', 150)->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 2. Brands
        Schema::create('brands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name', 150);
            $table->string('slug', 150)->index();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 3. Units
        Schema::create('units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name', 50);
            $table->string('short_name', 20);
            $table->boolean('allow_decimal')->default(false);
            $table->timestamps();
        });

        // 4. Products
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('category_id')->nullable()->constrained('categories')->onDelete('set null');
            $table->foreignId('brand_id')->nullable()->constrained('brands')->onDelete('set null');
            $table->foreignId('unit_id')->constrained('units');
            $table->string('sku', 100)->index();
            $table->string('barcode', 100)->nullable()->index();
            $table->string('name', 190)->index();
            $table->decimal('purchase_price', 18, 2)->default(0.00);
            $table->decimal('sale_price', 18, 2)->default(0.00);
            $table->decimal('wholesale_price', 18, 2)->nullable();
            $table->decimal('min_sale_price', 18, 2)->nullable();
            $table->decimal('tax_percent', 5, 2)->default(0.00);
            $table->decimal('reorder_level', 18, 3)->default(0.000);
            $table->string('image', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 5. Product Branch Stock
        Schema::create('product_branch', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->decimal('current_stock', 18, 3)->default(0.000)->index();
            $table->string('rack_location', 50)->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'branch_id', 'product_id']);
        });

        // 6. Customers
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->string('customer_code', 50)->index();
            $table->string('name', 150)->index();
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 50)->index();
            $table->string('alt_phone', 50)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('cnic_tax_no', 50)->nullable();
            $table->enum('customer_type', ['retail', 'wholesale', 'corporate', 'other'])->default('retail')->index();
            $table->decimal('opening_balance', 18, 2)->default(0.00);
            $table->enum('opening_balance_type', ['debit', 'credit'])->default('debit');
            $table->decimal('credit_limit', 18, 2)->default(0.00);
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 7. Vendors
        Schema::create('vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->string('vendor_code', 50)->index();
            $table->string('name', 150)->index();
            $table->string('contact_person', 100)->nullable();
            $table->string('phone', 50)->index();
            $table->string('alt_phone', 50)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('tax_no', 50)->nullable();
            $table->decimal('opening_balance', 18, 2)->default(0.00);
            $table->enum('opening_balance_type', ['debit', 'credit'])->default('credit');
            $table->decimal('credit_limit', 18, 2)->default(0.00);
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('product_branch');
        Schema::dropIfExists('products');
        Schema::dropIfExists('units');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
}
