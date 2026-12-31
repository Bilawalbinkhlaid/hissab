<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class AddApprovalAndExpiryNoticeColumns extends Migration
{
    public function up()
    {
        // Expand tenants.status enum to include 'pending' for self-registered organizations
        DB::statement("ALTER TABLE `tenants` MODIFY COLUMN `status` ENUM('pending', 'active', 'suspended', 'inactive') NOT NULL DEFAULT 'active'");

        if (!Schema::hasColumn('tenants', 'subscription_expires_at')) {
            Schema::table('tenants', function (Blueprint $table) {
                $table->timestamp('subscription_expires_at')->nullable()->after('status');
            });
        }

        if (!Schema::hasColumn('users', 'last_expiry_notice_date')) {
            Schema::table('users', function (Blueprint $table) {
                $table->date('last_expiry_notice_date')->nullable()->after('status');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('users', 'last_expiry_notice_date')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('last_expiry_notice_date');
            });
        }
    }
}
