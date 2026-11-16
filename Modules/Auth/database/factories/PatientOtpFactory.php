<?php

namespace Modules\Auth\Database\Factories;

use Modules\Patient\Models\Patient;
use Modules\Auth\Models\PatientOtp;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientOtpFactory extends Factory
{
    protected $model = \Modules\Auth\Models\PatientOtp::class;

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
