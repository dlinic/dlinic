<?php

namespace Database\Factories;

use App\Models\Clinic;
use App\Models\ClinicBilling;
use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

class ClinicBillingFactory extends Factory
{
    protected $model = ClinicBilling::class;

    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'package_id' => Package::factory(),
            'amount' => fake()->randomFloat(2, 200, 2000),
            'billing_cycle' => fake()->randomElement(['monthly', 'yearly']),
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'auto_renew' => true,
            'payment_status' => 'paid',
        ];
    }
}
