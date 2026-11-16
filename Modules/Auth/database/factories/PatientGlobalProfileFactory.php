<?php

namespace Modules\Auth\Database\Factories;

use Modules\Auth\Models\PatientGlobalProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientGlobalProfileFactory extends Factory
{
    protected $model = \Modules\Auth\Models\PatientGlobalProfile::class;

    public function definition(): array
    {
        $arabicFirstNames = ['محمود', 'إسلام', 'خالد', 'فاطمة', 'مي', 'هدى', 'عبد الرحمن', 'علي', 'دينا', 'رانيا', 'أحمد', 'محمد', 'سارة', 'ندى', 'عمر', 'يوسف', 'مصطفى', 'شريف', 'ياسمين', 'زينب'];
        $arabicLastNames = ['السيد', 'كمال', 'عفيفي', 'رمضان', 'شحاتة', 'فاروق', 'عثمان', 'عبد اللطيف', 'حسين', 'إبراهيم', 'حسن', 'عبد العزيز', 'طه', 'صالح'];

        $name = fake()->randomElement($arabicFirstNames) . ' ' . fake()->randomElement($arabicLastNames);

        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->unique()->numerify('#######');

        return [
            'name' => $name,
            'phone' => $phone,
            'email' => fake()->unique()->safeEmail(),
            'password' => bcrypt('123456789'),
            'age' => fake()->numberBetween(18, 75),
            'gender' => fake()->randomElement(['male', 'female']),
            'terms_accepted_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'phone_verified_at' => now()->subDays(fake()->numberBetween(1, 30)),
        ];
    }
}
