<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicStaffFactory extends Factory
{
    protected $model = ClinicStaff::class;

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
            'password' => '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', // password
            'is_active' => true,
            'last_login_at' => now(),
        ];
    }
}
