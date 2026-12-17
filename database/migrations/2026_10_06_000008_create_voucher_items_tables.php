<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateVoucherItemsTables extends Migration
{
    public function up()
    {
        // 1. Make header columns nullable on existing voucher tables
        try {
            DB::statement("ALTER TABLE cash_receipts MODIFY party_type VARCHAR(50) NULL");
            DB::statement("ALTER TABLE cash_receipts MODIFY party_id BIGINT UNSIGNED NULL");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE cash_payments MODIFY party_type VARCHAR(50) NULL");
            DB::statement("ALTER TABLE cash_payments MODIFY party_id BIGINT UNSIGNED NULL");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE bank_receipts MODIFY party_type VARCHAR(50) NULL");
            DB::statement("ALTER TABLE bank_receipts MODIFY party_id BIGINT UNSIGNED NULL");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE bank_payments MODIFY party_type VARCHAR(50) NULL");
            DB::statement("ALTER TABLE bank_payments MODIFY party_id BIGINT UNSIGNED NULL");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE expenses MODIFY expense_head_id BIGINT UNSIGNED NULL");
        } catch (\Exception $e) {}

        try {
            DB::statement("ALTER TABLE incomes MODIFY income_head_id BIGINT UNSIGNED NULL");
        } catch (\Exception $e) {}

        // 2. Create Cash Receipt Items
        if (!Schema::hasTable('cash_receipt_items')) {
            Schema::create('cash_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cash_receipt_id')->constrained('cash_receipts')->onDelete('cascade');
                $table->string('party_type', 50)->default('customer');
                $table->unsignedBigInteger('party_id')->nullable()->index();
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 3. Create Cash Payment Items
        if (!Schema::hasTable('cash_payment_items')) {
            Schema::create('cash_payment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('cash_payment_id')->constrained('cash_payments')->onDelete('cascade');
                $table->string('party_type', 50)->default('vendor');
                $table->unsignedBigInteger('party_id')->nullable()->index();
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 4. Create Bank Receipt Items
        if (!Schema::hasTable('bank_receipt_items')) {
            Schema::create('bank_receipt_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bank_receipt_id')->constrained('bank_receipts')->onDelete('cascade');
                $table->string('party_type', 50)->default('customer');
                $table->unsignedBigInteger('party_id')->nullable()->index();
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->string('cheque_no', 100)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 5. Create Bank Payment Items
        if (!Schema::hasTable('bank_payment_items')) {
            Schema::create('bank_payment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('bank_payment_id')->constrained('bank_payments')->onDelete('cascade');
                $table->string('party_type', 50)->default('vendor');
                $table->unsignedBigInteger('party_id')->nullable()->index();
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->string('cheque_no', 100)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        // 6. Create Expense Items
        if (!Schema::hasTable('expense_items')) {
            Schema::create('expense_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('expense_id')->constrained('expenses')->onDelete('cascade');
                $table->foreignId('expense_head_id')->constrained('expense_heads')->onDelete('cascade');
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }

        // 7. Create Income Items
        if (!Schema::hasTable('income_items')) {
            Schema::create('income_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('income_id')->constrained('incomes')->onDelete('cascade');
                $table->foreignId('income_head_id')->constrained('income_heads')->onDelete('cascade');
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->text('description')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('income_items');
        Schema::dropIfExists('expense_items');
        Schema::dropIfExists('bank_payment_items');
        Schema::dropIfExists('bank_receipt_items');
        Schema::dropIfExists('cash_payment_items');
        Schema::dropIfExists('cash_receipt_items');
    }
}
