<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\ClinicStaff;
use App\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

class ScheduleFactory extends Factory
{
    protected $model = Schedule::class;

    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'clinic_staff_id' => ClinicStaff::factory(),
            'day_of_week' => fake()->numberBetween(0, 6),
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ];
    }
}
