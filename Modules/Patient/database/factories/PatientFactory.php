<?php

namespace Modules\Patient\Database\Factories;

use App\Models\Clinic;
use Modules\Patient\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = \Modules\Patient\Models\Patient::class;

    public function definition(): array
    {
        $arabicFirstNames = ['محمود', 'إسلام', 'خالد', 'فاطمة', 'مي', 'هدى', 'عبد الرحمن', 'علي', 'دينا', 'رانيا'];
        $arabicLastNames = ['السيد', 'كمال', 'عفيفي', 'رمضان', 'شحاتة', 'فاروق', 'عثمان', 'عبد اللطيف'];

        $name = fake()->randomElement($arabicFirstNames) . ' ' . fake()->randomElement($arabicLastNames);

        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->numerify('#######');

        return [
            'clinic_id' => Clinic::factory(),
            'name' => $name,
            'phone' => $phone,
            'email' => fake()->safeEmail(),
            'password' => bcrypt('123456789'),
            'phone_verified_at' => now()->subDays(fake()->numberBetween(1, 30)),
            'global_profile_id' => null,
        ];
    }
}
