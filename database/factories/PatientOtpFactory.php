<?php

namespace Database\Factories;

use App\Models\Patient;
use App\Models\PatientOtp;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientOtpFactory extends Factory
{
    protected $model = PatientOtp::class;

    public function definition(): array
    {
        return [
            'patient_id' => Patient::factory(),
            'phone' => fake()->phoneNumber(),
            'code' => (string) fake()->numberBetween(1000, 9999),
            'expires_at' => now()->addMinutes(10),
            'is_used' => false,
        ];
    }
}
