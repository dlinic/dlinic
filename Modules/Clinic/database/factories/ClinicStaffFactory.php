<?php

namespace Modules\Clinic\Database\Factories;

use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class ClinicStaffFactory extends Factory
{
    protected $model = \Modules\Clinic\Models\ClinicStaff::class;

    protected static ?string $password = null;

    public function definition(): array
    {
        $arabicFirstNames = ['أحمد', 'محمد', 'محمود', 'سامح', 'سارة', 'نورهان', 'منى', 'ياسمين', 'عمر', 'كريم'];
        $arabicLastNames = ['مصطفى', 'عبد الفتاح', 'الشريف', 'منصور', 'إبراهيم', 'حسن', 'جابر', 'خليل'];

        $name = fake()->randomElement($arabicFirstNames) . ' ' . fake()->randomElement($arabicLastNames);

        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->numerify('#######');

        return [
            'clinic_id' => Clinic::factory(),
            'role_id' => Role::factory(),
            'staff_type' => fake()->randomElement(['doctor', 'secretary', 'nurse']),
            'name' => $name,
            'phone' => $phone,
            'email' => fake()->safeEmail(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'last_login_at' => now(),
        ];
    }
}
