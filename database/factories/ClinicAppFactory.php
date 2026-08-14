<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\ClinicApp;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicAppFactory extends Factory
{
    protected $model = ClinicApp::class;

    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'app_name' => fake()->word() . ' App',
            'icon' => null,
            'splash_screen' => null,
            'primary_color' => fake()->hexColor(),
            'secondary_color' => fake()->hexColor(),
            'android_package_name' => 'com.clinic.' . fake()->unique()->domainWord(),
            'ios_bundle_id' => 'com.clinic.' . fake()->unique()->domainWord(),
            'version' => '1.0.0',
            'build_number' => 1,
            'store_description' => fake()->paragraph(),
            'store_keywords' => 'clinic, health, doctor',
            'status' => 'draft',
        ];
    }
}
