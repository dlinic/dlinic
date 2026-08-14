<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Waitlist;
use Illuminate\Database\Eloquent\Factories\Factory;

class WaitlistFactory extends Factory
{
    protected $model = Waitlist::class;

    public function definition(): array
    {
        return [
            'clinic_id' => Clinic::factory(),
            'branch_id' => Branch::factory(),
            'patient_id' => Patient::factory(),
            'preferred_date' => fake()->date(),
            'status' => 'waiting',
        ];
    }
}
