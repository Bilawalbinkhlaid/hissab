<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddServiceChargesColumnsToCustomersAndCashReceiptItems extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('customers', 'has_monthly_service_charges')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->boolean('has_monthly_service_charges')->default(false)->after('status');
            });
        }

        if (!Schema::hasColumn('customers', 'monthly_service_charges')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->decimal('monthly_service_charges', 12, 2)->default(0.00)->after('has_monthly_service_charges');
            });
        }

        if (!Schema::hasColumn('cash_receipt_items', 'service_charge_month')) {
            Schema::table('cash_receipt_items', function (Blueprint $table) {
                $table->string('service_charge_month', 7)->nullable()->after('amount');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('customers', 'monthly_service_charges')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('monthly_service_charges');
            });
        }

        if (Schema::hasColumn('customers', 'has_monthly_service_charges')) {
            Schema::table('customers', function (Blueprint $table) {
                $table->dropColumn('has_monthly_service_charges');
            });
        }

        if (Schema::hasColumn('cash_receipt_items', 'service_charge_month')) {
            Schema::table('cash_receipt_items', function (Blueprint $table) {
                $table->dropColumn('service_charge_month');
            });
        }
    }
}
