<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admins = [
            [
                'id'       => 1,
                'name'     => 'المدير العام',
                'email'    => 'super_admin@gmail.com',
                'password' => bcrypt('123456789'),
            ],
            [
                'id'       => 2,
                'name'     => 'محمد العباسي',
                'email'    => 'mohamed.elabasy@gmail.com',
                'password' => bcrypt('123456789'),
            ],
        ];

        foreach ($admins as $admin) {
            User::updateOrCreate(['email' => $admin['email']], $admin);
        }
    }
}
