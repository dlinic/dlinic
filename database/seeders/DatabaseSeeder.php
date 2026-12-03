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
            PlatformSettingSeeder::class,
            ClinicSeeder::class,
            ClinicPoliciesSeeder::class,
            StorySeeder::class,
            QaCategoriesSeeder::class,
            ClinicStoreSeeder::class,
            DemoPaymentGatewaySeeder::class,
        ]);

        if ((bool) config('clinicflows.fixtures', false) && ! app()->environment('production')) {
            $this->call(ClinicFlowBaselineSeeder::class);
        }
    }
}
