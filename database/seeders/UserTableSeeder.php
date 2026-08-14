<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = [
            [
                'name'      => 'أحمد محمود مصطفى',
                'email'     => 'ahmed.mustafa@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
            [
                'name'      => 'محمد علي عبد الرحمن',
                'email'     => 'mohamed.ali@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
            [
                'name'      => 'سارة أحمد حسن',
                'email'     => 'sara.ahmed@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
            [
                'name'      => 'رنا محمود ابراهيم',
                'email'     => 'rana.mahmoud@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
        ];

        foreach ($users as $user) {
            User::updateOrCreate(['email' => $user['email']], $user);
        }
    }
}
