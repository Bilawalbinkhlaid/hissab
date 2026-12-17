<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class UpdateBankVoucherItemsTable extends Migration
{
    public function up()
    {
        Schema::table('bank_receipt_items', function (Blueprint $table) {
            if (!Schema::hasColumn('bank_receipt_items', 'bank_account_id')) {
                $table->foreignId('bank_account_id')->nullable()->after('bank_receipt_id')->constrained('accounts')->onDelete('set null');
            }
        });

        Schema::table('bank_payment_items', function (Blueprint $table) {
            if (!Schema::hasColumn('bank_payment_items', 'bank_account_id')) {
                $table->foreignId('bank_account_id')->nullable()->after('bank_payment_id')->constrained('accounts')->onDelete('set null');
            }
        });
    }

    public function down()
    {
        Schema::table('bank_receipt_items', function (Blueprint $table) {
            if (Schema::hasColumn('bank_receipt_items', 'bank_account_id')) {
                $table->dropForeign(['bank_account_id']);
                $table->dropColumn('bank_account_id');
            }
        });

        Schema::table('bank_payment_items', function (Blueprint $table) {
            if (Schema::hasColumn('bank_payment_items', 'bank_account_id')) {
                $table->dropForeign(['bank_account_id']);
                $table->dropColumn('bank_account_id');
            }
        });
    }
}
