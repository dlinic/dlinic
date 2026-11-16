<?php

namespace Modules\Appointment\Database\Factories;

use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Appointment\Models\Schedule;
use Illuminate\Database\Eloquent\Factories\Factory;

class ScheduleFactory extends Factory
{
    protected $model = \Modules\Appointment\Models\Schedule::class;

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
