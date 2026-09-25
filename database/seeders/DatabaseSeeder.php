<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call([
            PermissionsSeeder::class,
            SuperAdminSeeder::class,
            DemoTenantSeeder::class,
            MasterDataSeeder::class,
        ]);
    }
}
