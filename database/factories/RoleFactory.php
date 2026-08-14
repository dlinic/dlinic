<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;

class RoleFactory extends Factory
{
    protected $model = Role::class;

    public function definition(): array
    {
        $roles = ['طبيب معالج الرئيسي', 'مدير العيادة والتشغيل', 'مسؤول السكرتارية والاستقبال', 'تمريض ومساعد طبيب', 'محاسب العيادة'];

        return [
            'clinic_id' => Clinic::factory(),
            'name' => fake()->randomElement($roles) . ' (' . fake()->unique()->numberBetween(1, 1000) . ')',
            'is_default' => false,
        ];
    }
}
