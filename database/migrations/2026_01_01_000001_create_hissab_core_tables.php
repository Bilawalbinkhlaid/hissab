<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateHissabCoreTables extends Migration
{
    public function up()
    {
        // 1. Tenants Table
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->string('name', 150);
            $table->string('legal_name', 150)->nullable();
            $table->string('email', 150)->index();
            $table->string('phone', 50);
            $table->text('address')->nullable();
            $table->string('logo', 255)->nullable();
            $table->string('website', 150)->nullable();
            $table->string('tax_number', 50)->nullable();
            $table->string('registration_no', 50)->nullable();
            $table->string('currency', 10)->default('PKR');
            $table->string('date_format', 20)->default('Y-m-d');
            $table->enum('status', ['active', 'suspended', 'inactive'])->default('active')->index();
            $table->timestamp('subscription_expires_at')->nullable();
            $table->timestamps();
        });

        // 2. Tenant Settings Table
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('setting_key', 100)->index();
            $table->longText('setting_value')->nullable();
            $table->enum('setting_type', ['string', 'boolean', 'integer', 'json', 'decimal'])->default('string');
            $table->timestamps();

            $table->unique(['tenant_id', 'setting_key']);
        });

        // 3. Branches Table
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->onDelete('cascade');
            $table->string('branch_code', 20)->index();
            $table->string('name', 150);
            $table->string('phone', 50)->nullable();
            $table->string('email', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('city', 100)->nullable()->index();
            $table->string('manager_name', 150)->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active')->index();
            $table->timestamps();
        });

        // 4. Users Table
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');
            $table->string('name', 150);
            $table->string('email', 150)->unique();
            $table->string('phone', 50)->nullable();
            $table->string('password', 255);
            $table->boolean('is_super_admin')->default(false)->index();
            $table->boolean('all_branches_access')->default(false);
            $table->enum('status', ['active', 'inactive', 'blocked'])->default('active')->index();
            $table->rememberToken();
            $table->timestamps();
        });

        // Password Resets
        Schema::create('password_resets', function (Blueprint $table) {
            $table->string('email')->index();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        // 5. Roles Table
        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained('tenants')->onDelete('cascade');
            $table->string('name', 100);
            $table->string('slug', 100)->index();
            $table->string('description', 255)->nullable();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        // 6. Permissions Table
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->string('module', 50)->index();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
        });

        // 7. Role Permissions Table
        Schema::create('role_permissions', function (Blueprint $table) {
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->foreignId('permission_id')->constrained('permissions')->onDelete('cascade');
            $table->primary(['role_id', 'permission_id']);
        });

        // 8. User Roles Table
        Schema::create('user_roles', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('role_id')->constrained('roles')->onDelete('cascade');
            $table->primary(['user_id', 'role_id']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('role_permissions');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('password_resets');
        Schema::dropIfExists('users');
        Schema::dropIfExists('branches');
        Schema::dropIfExists('tenant_settings');
        Schema::dropIfExists('tenants');
    }
}
