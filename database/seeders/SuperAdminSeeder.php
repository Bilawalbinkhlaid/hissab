<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SuperAdminSeeder extends Seeder
{
    public function run()
    {
        DB::table('users')->updateOrInsert(
            ['email' => 'superadmin@hissab.com'],
            [
                'tenant_id' => null,
                'branch_id' => null,
                'name' => 'Super Administrator',
                'phone' => '+92 300 0000000',
                'password' => Hash::make('password'),
                'is_super_admin' => true,
                'all_branches_access' => true,
                'status' => 'active',
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }
}
