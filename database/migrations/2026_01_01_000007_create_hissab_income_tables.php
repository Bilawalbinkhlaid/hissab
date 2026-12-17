<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class CreateHissabIncomeTables extends Migration
{
    public function up()
    {
        // 1. Income Heads
        Schema::create('income_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 2. Direct Incomes Log
        Schema::create('incomes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('voucher_no', 50)->index();
            $table->foreignId('income_head_id')->constrained('income_heads');
            $table->foreignId('account_id')->constrained('accounts');
            $table->date('income_date')->index();
            $table->decimal('amount', 18, 2)->default(0.00);
            $table->text('description')->nullable();
            $table->enum('status', ['posted', 'cancelled'])->default('posted')->index();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 3. Modify reference_type and party_type in financial_transactions to varchar(50) to allow all voucher reference & party types
        try {
            DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN reference_type VARCHAR(50) NOT NULL");
            DB::statement("ALTER TABLE financial_transactions MODIFY COLUMN party_type VARCHAR(50) NOT NULL DEFAULT 'none'");
        } catch (\Exception $e) {
            // Log fallback
        }
    }

    public function down()
    {
        Schema::dropIfExists('incomes');
        Schema::dropIfExists('income_heads');
    }
}
