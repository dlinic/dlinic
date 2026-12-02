<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\Booking\AppointmentService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppointmentCancellationReasonsAndRemindersTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Service $service;

    protected string $patient1Token;

    protected string $patient2Token;

    protected AppointmentService $appointmentService;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال وحديثي الولادة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النخبة التخصصية',
            'doctor_name' => 'د. محمد طارق',
            'doctor_phone' => '01012349999',
            'primary_color' => '#1e3a8a',
            'slug' => 'elite-pediatrics',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '0225190000',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. محمد طارق',
            'phone' => '01012349999',
            'password' => bcrypt('Secret123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمود مصطفى',
            'phone' => '01099887766',
            'gender' => 'male',
            'is_active' => true,
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'علي عبد الله',
            'phone' => '01055443322',
            'gender' => 'male',
            'is_active' => true,
        ]);

        $this->patient1Token = $this->patient1->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'كشف أطفال استشاري',
            'price' => 350.00,
            'is_active' => true,
        ]);

        $this->appointmentService = app(AppointmentService::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_patient_can_cancel_appointment_with_category_and_detailed_reason(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->addDays(2)->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'cancellation_category' => 'schedule_conflict',
                'cancellation_reason' => 'تعارض مع موعد عمل طارئ خارج المدينة',
                'custom_notes' => 'نأمل إعادة الحجز الأسبوع القادم',
                'reason' => 'تعارض مع موعد عمل طارئ خارج المدينة',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertSame('cancelled', $appointment->status);
        $this->assertSame('schedule_conflict', $appointment->cancellation_category);
        $this->assertSame('تعارض مع موعد عمل طارئ خارج المدينة', $appointment->cancellation_reason);
        $this->assertNotNull($appointment->cancelled_at);
        $this->assertNotNull($appointment->rejection_reason);

        // Assert record in appointment_histories
        $this->assertDatabaseHas('appointment_histories', [
            'appointment_id' => $appointment->id,
            'to_status' => 'cancelled',
        ]);
    }

    public function test_patient_cannot_cancel_another_patients_appointment(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->addDays(2)->format('Y-m-d'),
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'cancellation_category' => 'emergency',
                'reason' => 'محاولة غير مصرح بها',
            ]);

        $response->assertStatus(403);

        $appointment->refresh();
        $this->assertSame('confirmed', $appointment->status);
    }

    public function test_cancellation_analytics_computes_breakdown_correctly(): void
    {
        // Create 3 cancelled appointments with distinct categories
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'cancelled',
            'cancellation_category' => 'emergency',
            'cancellation_reason' => 'ظرف طارئ',
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'cancelled',
            'cancellation_category' => 'emergency',
            'cancellation_reason' => 'ظرف عائلي',
        ]);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'cancelled',
            'cancellation_category' => 'health_improved',
            'cancellation_reason' => 'تحسنت حالة الطفل',
        ]);

        $analytics = $this->appointmentService->getCancellationAnalytics($this->clinic->id);

        $this->assertSame(3, $analytics['total_cancelled']);
        $this->assertSame(2, $analytics['categories']['emergency']['count']);
        $this->assertSame(66.7, $analytics['categories']['emergency']['percentage']);
        $this->assertSame(1, $analytics['categories']['health_improved']['count']);
        $this->assertSame(33.3, $analytics['categories']['health_improved']['percentage']);
        $this->assertNotEmpty($analytics['recent_cancellations']);
    }

    public function test_patient_can_confirm_attendance_for_upcoming_appointment(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/appointments/{$appointment->id}/confirm-attendance");

        $response->assertOk()
            ->assertJsonPath('success', true);

        $appointment->refresh();
        $this->assertNotNull($appointment->confirmed_by_patient_at);

        // Assert record in appointment_histories
        $this->assertDatabaseHas('appointment_histories', [
            'appointment_id' => $appointment->id,
            'reason' => 'patient.confirmed_attendance',
        ]);
    }

    public function test_upcoming_appointment_reminders_dispatches_and_updates_timestamps_idempotently(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(12, 0));
        $tomorrow = Carbon::today()->addDay()->format('Y-m-d');
        $today = Carbon::today()->format('Y-m-d');

        // Appointment 1: Tomorrow (Eligible for 24h reminder)
        $aptTomorrow = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // Appointment 2: Today in 90 minutes (Eligible for 2h reminder)
        $aptTodayIn2Hours = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient2->id,
            'appointment_date' => $today,
            'start_time' => Carbon::now()->addMinutes(90)->format('H:i:s'),
            'end_time' => Carbon::now()->addMinutes(120)->format('H:i:s'),
            'status' => 'confirmed',
        ]);

        // First execution: should send both reminders without dispatching WhatsApp/SMS
        $this->mock(\Modules\Auth\Services\OtpSenderService::class, function ($mock) {
            $mock->shouldNotReceive('send');
            $mock->shouldNotReceive('sendMessage');
        });

        $result = $this->appointmentService->sendUpcomingAppointmentReminders($this->clinic->id);

        $this->assertSame(1, $result['reminders_24h_sent']);
        $this->assertSame(1, $result['reminders_2h_sent']);
        $this->assertSame(2, $result['total_sent']);

        $aptTomorrow->refresh();
        $aptTodayIn2Hours->refresh();
        $this->assertNotNull($aptTomorrow->attendance_reminder_24h_sent_at);
        $this->assertNotNull($aptTodayIn2Hours->attendance_reminder_2h_sent_at);

        // Second execution: must be idempotent and send 0
        $result2 = $this->appointmentService->sendUpcomingAppointmentReminders($this->clinic->id);
        $this->assertSame(0, $result2['reminders_24h_sent']);
        $this->assertSame(0, $result2['reminders_2h_sent']);
        $this->assertSame(0, $result2['total_sent']);
    }

    public function test_two_hour_reminder_window_handles_late_evening_without_wrapping_today_to_past_times(): void
    {
        Carbon::setTestNow(Carbon::today()->setTime(21, 30));
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '23:00:00',
            'end_time' => '23:30:00',
            'status' => 'confirmed',
        ]);

        $result = $this->appointmentService->sendUpcomingAppointmentReminders($this->clinic->id);

        $this->assertSame(1, $result['reminders_2h_sent']);
        $this->assertNotNull($appointment->fresh()->attendance_reminder_2h_sent_at);
    }

    public function test_send_attendance_reminders_artisan_command(): void
    {
        $tomorrow = Carbon::today()->addDay()->format('Y-m-d');

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $tomorrow,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
        ]);

        $this->artisan('appointments:send-attendance-reminders', ['--clinic' => $this->clinic->id])
            ->expectsOutputToContain('بدء فحص الحجوزات المؤكدة لإرسال تذكيرات الحضور الذكية...')
            ->assertSuccessful();
    }
}
