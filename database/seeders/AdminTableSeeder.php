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
                'name'     => 'islam khaled',
                'email'    => 'islam.hegazy72@gmail.com',
                'phone'    => '01015949894',
                'password' => bcrypt('123456789'),
            ],
            [
                'id'       => 2,
                'name'     => 'محمد صابر',
                'email'    => 'dm305233@gmail.com',
                'phone'    => '01099248764',
                'password' => bcrypt('mosaber305'),
            ],
        ];

        foreach ($admins as $admin) {
            User::updateOrCreate(['email' => $admin['email']], $admin);
        }
    }
}
