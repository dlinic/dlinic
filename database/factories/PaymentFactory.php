<?php

namespace Database\Factories;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'appointment_id' => Appointment::factory(),
            'patient_id' => Patient::factory(),
            'amount' => fake()->randomFloat(2, 100, 1000),
            'currency' => 'EGP',
            'paymob_order_id' => (string) fake()->unique()->numberBetween(100000, 999999),
            'transaction_id' => (string) fake()->unique()->numberBetween(1000000, 9999999),
            'status' => 'paid',
            'paid_at' => now(),
        ];
    }
}
