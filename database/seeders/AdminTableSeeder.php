<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\Admin\AdminPermissionSetupService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class AdminTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admins = [
            [
                'id'                => 1,
                'name'              => 'إسلام خالد',
                'email'             => 'islam.hegazy72@gmail.com',
                'phone'             => '01015949894',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'is_super_admin'    => true,
                'email_verified_at' => now(),
                'password'          => bcrypt('123456789'),
            ],
            [
                'id'                => 2,
                'name'              => 'محمد صابر',
                'email'             => 'dm305233@gmail.com',
                'phone'             => '01099248764',
                'locale'            => 'ar',
                'theme_mode'        => 'light',
                'is_super_admin'    => true,
                'email_verified_at' => now(),
                'password'          => bcrypt('123456789'),
            ],
        ];

        foreach ($admins as $admin) {
            $user = User::firstOrNew(['email' => $admin['email']]);
            $user->forceFill($admin)->save();
        }

        if (Schema::connection(config('tenancy.central_connection', 'central'))->hasTable('admin_roles')) {
            app(AdminPermissionSetupService::class)->initialize(array_column($admins, 'email'));
        }
    }
}
