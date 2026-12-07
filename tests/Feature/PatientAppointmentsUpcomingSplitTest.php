<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Modules\Appointment\Services\AppointmentService;
use Tests\TestCase;

/**
 * A booking earlier today whose time is over must not stay under "upcoming".
 */
class PatientAppointmentsUpcomingSplitTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_today_booking_moves_to_past_after_its_end_time(): void
    {
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant', '--force' => true]);
        Carbon::setTestNow(Carbon::parse('2026-12-07 21:30:00'));
        \Illuminate\Database\Eloquent\Model::preventLazyLoading(false);

        $clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => '01019990011',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);
        $patient = Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض الاختبار',
            'phone' => '01019990012',
        ]);

        $earlierToday = Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_date' => '2026-12-07',
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);
        $laterToday = Appointment::factory()->create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
            'appointment_date' => '2026-12-07',
            'start_time' => '22:00:00',
            'end_time' => '22:30:00',
            'status' => 'confirmed',
        ]);

        $data = app(AppointmentService::class)->getPatientAppointments($patient, $clinic->id);

        $upcomingIds = collect($data['upcoming'])->pluck('id')->all();
        $pastIds = collect($data['past'])->pluck('id')->all();

        $this->assertContains($laterToday->id, $upcomingIds);
        $this->assertNotContains($earlierToday->id, $upcomingIds);
        $this->assertContains($earlierToday->id, $pastIds);
    }
}
