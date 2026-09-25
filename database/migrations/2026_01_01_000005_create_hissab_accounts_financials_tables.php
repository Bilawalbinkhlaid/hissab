<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHissabAccountsFinancialsTables extends Migration
{
    public function up()
    {
        // 1. Cash & Bank Accounts
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->string('account_name', 150)->index();
            $table->string('account_number', 100)->nullable();
            $table->enum('account_type', ['cash', 'bank'])->default('cash')->index();
            $table->string('bank_name', 100)->nullable();
            $table->decimal('opening_balance', 18, 2)->default(0.00);
            $table->decimal('current_balance', 18, 2)->default(0.00)->index();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 2. Expense Heads
        Schema::create('expense_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('name', 150);
            $table->string('description', 255)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 3. Central Double-Entry Financial Transactions
        Schema::create('financial_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('voucher_no', 50)->index();
            $table->date('transaction_date')->index();
            $table->enum('reference_type', [
                'sale', 'sale_return', 'purchase', 'purchase_return',
                'cash_receipt', 'cash_payment', 'bank_receipt', 'bank_payment',
                'expense', 'opening_balance'
            ])->index();
            $table->unsignedBigInteger('reference_id')->index();
            $table->foreignId('account_id')->nullable()->constrained('accounts');
            $table->enum('party_type', ['customer', 'vendor', 'none'])->default('none')->index();
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->foreignId('expense_head_id')->nullable()->constrained('expense_heads');
            $table->decimal('debit', 18, 2)->default(0.00);
            $table->decimal('credit', 18, 2)->default(0.00);
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamp('created_at')->useCurrent();
        });

        // 4. Customer Ledger
        Schema::create('customer_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->date('entry_date')->index();
            $table->enum('reference_type', ['opening_balance', 'sale', 'sale_return', 'cash_receipt', 'bank_receipt', 'adjustment'])->index();
            $table->unsignedBigInteger('reference_id')->index();
            $table->string('reference_no', 50)->nullable()->index();
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 18, 2)->default(0.00);
            $table->decimal('credit', 18, 2)->default(0.00);
            $table->decimal('running_balance', 18, 2)->default(0.00);
            $table->timestamp('created_at')->useCurrent();
        });

        // 5. Vendor Ledger
        Schema::create('vendor_ledger', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
            $table->date('entry_date')->index();
            $table->enum('reference_type', ['opening_balance', 'purchase', 'purchase_return', 'cash_payment', 'bank_payment', 'adjustment'])->index();
            $table->unsignedBigInteger('reference_id')->index();
            $table->string('reference_no', 50)->nullable()->index();
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 18, 2)->default(0.00);
            $table->decimal('credit', 18, 2)->default(0.00);
            $table->decimal('running_balance', 18, 2)->default(0.00);
            $table->timestamp('created_at')->useCurrent();
        });

        // 6. Cash Receipts
        Schema::create('cash_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('receipt_no', 50)->index();
            $table->foreignId('account_id')->constrained('accounts');
            $table->enum('party_type', ['customer', 'vendor', 'other'])->default('customer');
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->date('receipt_date')->index();
            $table->decimal('amount', 18, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 7. Cash Payments
        Schema::create('cash_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('payment_no', 50)->index();
            $table->foreignId('account_id')->constrained('accounts');
            $table->enum('party_type', ['vendor', 'customer', 'other'])->default('vendor');
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->date('payment_date')->index();
            $table->decimal('amount', 18, 2)->default(0.00);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 8. Bank Receipts
        Schema::create('bank_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('receipt_no', 50)->index();
            $table->foreignId('account_id')->constrained('accounts');
            $table->enum('party_type', ['customer', 'vendor', 'other'])->default('customer');
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->date('receipt_date')->index();
            $table->decimal('amount', 18, 2)->default(0.00);
            $table->string('cheque_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 9. Bank Payments
        Schema::create('bank_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('payment_no', 50)->index();
            $table->foreignId('account_id')->constrained('accounts');
            $table->enum('party_type', ['vendor', 'customer', 'other'])->default('vendor');
            $table->unsignedBigInteger('party_id')->nullable()->index();
            $table->date('payment_date')->index();
            $table->decimal('amount', 18, 2)->default(0.00);
            $table->string('cheque_no', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        // 10. Expenses
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('cascade');
            $table->string('voucher_no', 50)->index();
            $table->foreignId('expense_head_id')->constrained('expense_heads');
            $table->foreignId('account_id')->constrained('accounts');
            $table->date('expense_date')->index();
            $table->decimal('amount', 18, 2)->default(0.00);
            $table->text('description')->nullable();
            $table->string('attachment', 255)->nullable();
            $table->enum('status', ['posted', 'cancelled'])->default('posted')->index();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('bank_payments');
        Schema::dropIfExists('bank_receipts');
        Schema::dropIfExists('cash_payments');
        Schema::dropIfExists('cash_receipts');
        Schema::dropIfExists('vendor_ledger');
        Schema::dropIfExists('customer_ledger');
        Schema::dropIfExists('financial_transactions');
        Schema::dropIfExists('expense_heads');
        Schema::dropIfExists('accounts');
    }
}
