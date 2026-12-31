<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHrPayrollTables extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('hr_employees')) {
            Schema::create('hr_employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
                $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
                $table->string('employee_code', 40)->index();
                $table->string('name', 150);
                $table->string('father_name', 150)->nullable();
                $table->string('phone', 50);
                $table->string('cnic', 50)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('department', 100)->nullable();
                $table->string('designation', 100)->nullable();
                $table->date('joining_date')->nullable();
                $table->enum('employment_type', ['full_time', 'part_time', 'contract'])->default('full_time');
                $table->decimal('basic_salary', 18, 2)->default(0.00);
                $table->enum('payment_mode', ['cash', 'bank'])->default('cash');
                $table->unsignedBigInteger('default_account_id')->nullable()->index();
                $table->string('bank_name', 100)->nullable();
                $table->string('bank_account_title', 150)->nullable();
                $table->string('bank_account_number', 100)->nullable();
                $table->text('address')->nullable();
                $table->text('notes')->nullable();
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_pay_components')) {
            Schema::create('hr_pay_components', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
                $table->string('name', 120);
                $table->enum('type', ['allowance', 'deduction'])->default('allowance')->index();
                $table->enum('calculation_type', ['fixed', 'percentage'])->default('fixed');
                $table->decimal('default_value', 18, 2)->default(0.00);
                $table->enum('status', ['active', 'inactive'])->default('active')->index();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_employee_pay_components')) {
            Schema::create('hr_employee_pay_components', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
                $table->foreignId('employee_id')->constrained('hr_employees')->onDelete('cascade');
                $table->foreignId('pay_component_id')->constrained('hr_pay_components')->onDelete('cascade');
                $table->enum('calculation_type', ['fixed', 'percentage'])->default('fixed');
                $table->decimal('amount_or_rate', 18, 2)->default(0.00);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_payrolls')) {
            Schema::create('hr_payrolls', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
                $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
                $table->string('payroll_no', 50)->index();
                $table->string('payroll_month', 7)->index();
                $table->date('payment_date');
                $table->unsignedInteger('total_employees')->default(0);
                $table->decimal('total_basic', 18, 2)->default(0.00);
                $table->decimal('total_allowances', 18, 2)->default(0.00);
                $table->decimal('total_deductions', 18, 2)->default(0.00);
                $table->decimal('total_net_salary', 18, 2)->default(0.00);
                $table->decimal('paid_amount', 18, 2)->default(0.00);
                $table->enum('status', ['draft', 'partial', 'paid', 'cancelled'])->default('draft')->index();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_payroll_items')) {
            Schema::create('hr_payroll_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
                $table->unsignedBigInteger('branch_id')->nullable()->index();
                $table->foreignId('payroll_id')->constrained('hr_payrolls')->onDelete('cascade');
                $table->foreignId('employee_id')->constrained('hr_employees')->onDelete('cascade');
                $table->string('slip_no', 50)->index();
                $table->decimal('basic_salary', 18, 2)->default(0.00);
                $table->decimal('total_allowances', 18, 2)->default(0.00);
                $table->decimal('total_deductions', 18, 2)->default(0.00);
                $table->decimal('gross_salary', 18, 2)->default(0.00);
                $table->decimal('net_salary', 18, 2)->default(0.00);
                $table->enum('payment_mode', ['cash', 'bank'])->default('cash');
                $table->unsignedBigInteger('account_id')->nullable()->index();
                $table->enum('payment_status', ['unpaid', 'paid'])->default('unpaid')->index();
                $table->date('paid_at')->nullable();
                $table->unsignedBigInteger('paid_by')->nullable();
                $table->string('payment_ref', 100)->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_payroll_item_components')) {
            Schema::create('hr_payroll_item_components', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payroll_item_id')->constrained('hr_payroll_items')->onDelete('cascade');
                $table->unsignedBigInteger('pay_component_id')->nullable();
                $table->string('component_name', 120);
                $table->enum('component_type', ['allowance', 'deduction'])->default('allowance');
                $table->decimal('amount', 18, 2)->default(0.00);
                $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('hr_payroll_item_components');
        Schema::dropIfExists('hr_payroll_items');
        Schema::dropIfExists('hr_payrolls');
        Schema::dropIfExists('hr_employee_pay_components');
        Schema::dropIfExists('hr_pay_components');
        Schema::dropIfExists('hr_employees');
    }
}
