<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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
                'slug'     => 'super-admin',
                'email'    => 'super_admin@gmail.com',
                'password' => bcrypt('123456789'),
                'phone'    => '01015949894',
            ],
            [
                'id'       => 2,
                'name'     => 'محمد العباسي',
                'email'     => 'mohamed.elabasy@gmail.com',
                'password' => bcrypt('123456789'),
                'phone'    => '01228772551',
            ],
        ];

        foreach ($admins as $admin) {
            User::create($admin);
        }
    }
}
