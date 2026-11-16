<?php

namespace Modules\Appointment\Database\Factories;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class AppointmentFactory extends Factory
{
    protected $model = \Modules\Appointment\Models\Appointment::class;

    public function definition(): array
    {
        $arabicNotes = [
            'كشف جديد وشكوى من ألم في الظهر',
            'متابعة بعد الفحوصات والتحاليل الطبية',
            'استشارة طارئة وفحص دوري',
            'إعادة كشف ومراجعة الروشتة الطبية',
            'طلب استشارة بشأن العملية الجراحية',
            'متابعة ضغط الدم ومستوى السكر',
        ];

        $rejectionReasons = [
            'الطبيب في إجازة رسمية في هذا التاريخ',
            'الفرع مغلق لأعمال الصيانة الطارئة',
            'الجدول اكمل الفترات المتاحة لهذا اليوم',
        ];

        $status = fake()->randomElement([
            'pending',
            'confirmed',
            'rescheduled',
            'completed',
            'cancelled',
            'no_show',
            'rejected',
        ]);

        return [
            'clinic_id' => Clinic::factory(),
            'branch_id' => Branch::factory(),
            'patient_id' => Patient::factory(),
            'clinic_staff_id' => ClinicStaff::factory(),
            'appointment_date' => fake()->dateTimeBetween('now', '+30 days')->format('Y-m-d'),
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'status' => $status,
            'notes' => fake()->randomElement($arabicNotes),
            'rejection_reason' => $status === 'rejected' ? fake()->randomElement($rejectionReasons) : null,
        ];
    }
}
