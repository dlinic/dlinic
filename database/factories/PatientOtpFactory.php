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
        $egyptPhones = ['010', '011', '012', '015'];
        $phone = fake()->randomElement($egyptPhones) . fake()->numerify('#######');

        return [
            'patient_id' => Patient::factory(),
            'purpose' => 'registration',
            'staff_id' => null,
            'phone' => $phone,
            'code' => (string) fake()->numberBetween(1000, 9999),
            'expires_at' => now()->addMinutes(10),
            'is_used' => false,
        ];
    }
}
