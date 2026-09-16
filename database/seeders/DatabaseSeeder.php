<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminTableSeeder::class,
            UserTableSeeder::class,
            SpecialtyTableSeeder::class,
            FeatureSeeder::class,
            PermissionSeeder::class,
            PackageSeeder::class,
            CentralTenantSeeder::class,
            ClinicSeeder::class,
        ]);
    }
}
