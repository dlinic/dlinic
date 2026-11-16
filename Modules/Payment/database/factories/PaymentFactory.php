<?php

namespace Modules\Payment\Database\Factories;

use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\Patient;
use Modules\Payment\Models\Payment;
use Illuminate\Database\Eloquent\Factories\Factory;

class PaymentFactory extends Factory
{
    protected $model = \Modules\Payment\Models\Payment::class;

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
