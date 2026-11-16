<?php

namespace Modules\Appointment\Database\Factories;

use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Appointment\Models\ScheduleException;
use Illuminate\Database\Eloquent\Factories\Factory;

class ScheduleExceptionFactory extends Factory
{
    protected $model = \Modules\Appointment\Models\ScheduleException::class;

    public function definition(): array
    {
        $reasons = [
            'إجازة رسمية بمناسبة عيد الفطر المبارك',
            'سفر الطبيب لحضور مؤتمر طبي دولي',
            'إغلاق مؤقت للفرع لأعمال الصيانة والتعقيم',
            'إجازة سنوية طارئة للطبيب المعالج',
        ];

        return [
            'branch_id' => Branch::factory(),
            'clinic_staff_id' => ClinicStaff::factory(),
            'date' => fake()->dateTimeBetween('+1 day', '+60 days')->format('Y-m-d'),
            'is_closed' => true,
            'start_time' => null,
            'end_time' => null,
            'reason' => fake()->randomElement($reasons),
        ];
    }
}
