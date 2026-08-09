<?php
namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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
                'phone'     => '01023456789',
                'email'     => 'ahmed.mustafa@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
            [
                'name'      => 'محمد علي عبد الرحمن',
                'phone'     => '01145678901',
                'email'     => 'mohamed.ali@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
            [
                'name'      => 'سارة أحمد حسن',
                'phone'     => '01278901234',
                'email'     => 'sara.ahmed@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
            [
                'name'      => 'رنا محمود ابراهيم',
                'phone'     => '01555667788',
                'email'     => 'rana.mahmoud@gmail.com',
                'password'  => bcrypt('123456789'),
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}
