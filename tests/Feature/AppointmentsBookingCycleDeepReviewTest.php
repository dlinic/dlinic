<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AppointmentHistory;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use App\Services\Schedule\SlotGenerationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AppointmentsBookingCycleDeepReviewTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;

    protected Clinic $clinicB;

    protected Branch $branchA;

    protected Branch $branchB;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected Patient $patient1;

    protected Patient $patient2;

    protected PatientGlobalProfile $globalProfile1;

    protected Service $serviceA;

    protected string $patient1Token;

    protected string $patient2Token;

    protected string $doctorAToken;

    protected string $doctorBToken;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال والجراحة',
            'is_active' => true,
        ]);

        // Clinic A
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. حسام عادل',
            'doctor_phone' => '01012349999',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-nour',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي - المعادي',
            'phone' => '0225112233',
            'address' => 'شارع النصر، المعادي',
            'status' => 'active',
        ]);

        // Clinic B
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل الطبية',
            'doctor_name' => 'د. مروان سامي',
            'doctor_phone' => '01055554444',
            'primary_color' => '#059669',
            'slug' => 'al-amal',
            'status' => 'active',
        ]);

        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'نظام الحجز المباشر', 'is_active' => true, 'price' => 0, 'price_type' => 'monthly']
        );
        foreach ([$this->clinicA, $this->clinicB] as $clinic) {
            ClinicFeature::updateOrCreate(
                ['clinic_id' => $clinic->id, 'feature_id' => $onlineBooking->id],
                ['is_enabled' => true, 'is_active' => true, 'price' => 0]
            );
        }

        $this->branchB = Branch::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'فرع مدينة نصر',
            'phone' => '0224115566',
            'address' => 'شارع عباس العقاد',
            'status' => 'active',
        ]);

        // Permissions
        $manageSchedulePerm = Permission::create([
            'key' => 'manage_branch_schedule',
            'name' => 'إدارة مواعيد العمل',
            'is_active' => true,
        ]);

        $manageApptPerm = Permission::create([
            'key' => 'manage_appointments',
            'name' => 'إدارة المواعيد',
            'is_active' => true,
        ]);

        $confirmApptPerm = Permission::create([
            'key' => 'confirm_appointments',
            'name' => 'تأكيد وإلغاء المواعيد',
            'is_active' => true,
        ]);

        // Roles
        $roleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب رئيسي A',
            'is_default' => true,
        ]);
        $roleA->permissions()->sync([$manageSchedulePerm->id, $manageApptPerm->id, $confirmApptPerm->id]);

        $roleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب رئيسي B',
            'is_default' => true,
        ]);
        $roleB->permissions()->sync([$manageSchedulePerm->id, $manageApptPerm->id, $confirmApptPerm->id]);

        // Doctors / Staff
        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleA->id,
            'name' => 'د. حسام عادل',
            'phone' => '01012349999',
            'password' => bcrypt('Secret123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleB->id,
            'name' => 'د. مروان سامي',
            'phone' => '01055554444',
            'password' => bcrypt('Secret123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // Global Profile & Patients
        $this->globalProfile1 = PatientGlobalProfile::create([
            'phone' => '01122334455',
            'name' => 'طارق كمال إبراهيم',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'global_profile_id' => $this->globalProfile1->id,
            'name' => 'طارق كمال إبراهيم',
            'phone' => '01122334455',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'منى السيد محمود',
            'phone' => '01233445566',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        // Tokens
        $this->patient1Token = $this->patient1->createToken('patient-1', ['guard:patient', 'clinic:'.$this->clinicA->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('patient-2', ['guard:patient', 'clinic:'.$this->clinicA->id])->plainTextToken;
        $this->doctorAToken = $this->doctorA->createToken('doctor-a', ['guard:staff', 'clinic:'.$this->clinicA->id])->plainTextToken;
        $this->doctorBToken = $this->doctorB->createToken('doctor-b', ['guard:staff', 'clinic:'.$this->clinicB->id])->plainTextToken;

        // Service
        $this->serviceA = Service::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'title' => 'كشف أطفال استشاري',
            'price' => 200.00,
            'is_active' => true,
        ]);

        // Weekly Schedule for all days
        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'capacity' => 15,
                'is_active' => true,
            ]);
        }
    }

    protected function authenticateAs(string $token): self
    {
        \Illuminate\Support\Facades\Auth::forgetGuards();
        app(\App\Services\Tenancy\TenantManager::class)->forget();

        return $this->withHeader('Authorization', 'Bearer '.$token);
    }

    /**
     * 1. High concurrency double booking prevention on identical slot.
     */
    public function test_double_booking_prevention_on_same_slot(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        // First patient books 10:00
        $res1 = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);

        $this->assertSame(201, $res1->getStatusCode(), $res1->getContent());
        $this->assertTrue($res1->json('success'));

        // Second patient attempts booking the exact same slot
        $res2 = $this->authenticateAs($this->patient2Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);

        $res2->assertStatus(422);
        $this->assertFalse($res2->json('success'));
        $this->assertStringContainsString('تعارض', $res2->json('message'));
    }

    /**
     * 2. Shift capacity limit enforcement when time slots are disabled.
     */
    public function test_shift_capacity_enforcement_in_capacity_mode(): void
    {
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinicA->id],
            ['is_time_slot_enabled' => false, 'booking_window_days' => 14]
        );

        $targetDate = Carbon::tomorrow()->format('Y-m-d');
        $dayName = strtolower(Carbon::tomorrow()->format('l'));

        // Update schedule capacity to exactly 2
        Schedule::where('branch_id', $this->branchA->id)
            ->where('day_of_week', $dayName)
            ->update(['capacity' => 2]);

        // Booking 1
        $res1 = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '09:00',
                'end_time' => '13:00',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $res1->assertStatus(201);

        // Booking 2 (different patient)
        $res2 = $this->authenticateAs($this->patient2Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '09:00',
                'end_time' => '13:00',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $res2->assertStatus(201);

        // Booking 3 exceeds capacity
        $res3 = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '09:00',
                'end_time' => '13:00',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);

        $res3->assertStatus(422);
        $this->assertStringContainsString('سعة', $res3->json('message'));
    }

    /**
     * 3. Booking a past slot on today's date is rejected.
     */
    public function test_booking_past_slot_on_today_is_rejected(): void
    {
        Carbon::setTestNow();
        Carbon::setTestNow(Carbon::now()->setTime(12, 0, 0));

        try {
            $today = Carbon::today()->format('Y-m-d');

            // Keep the expired slot inside the clinic's 08:00–22:00 schedule.
            $pastStartTime = Carbon::now()->subHours(2)->format('H:i');

            $res = $this->authenticateAs($this->patient1Token)
                ->postJson('/api/v1/appointments', [
                    'branch_id' => $this->branchA->id,
                    'clinic_staff_id' => $this->doctorA->id,
                    'appointment_date' => $today,
                    'start_time' => $pastStartTime,
                    'end_time' => Carbon::parse($pastStartTime)->addMinutes(30)->format('H:i'),
                    'service_id' => $this->serviceA->id,
                    'payment_method' => 'cash',
                ]);

            $res->assertStatus(422);
            $this->assertStringContainsString('انقضى', $res->json('message'));
        } finally {
            Carbon::setTestNow();
        }
    }

    /**
     * 4. Rescheduled appointment slot is reflected as unavailable in slot generation.
     */
    public function test_rescheduled_appointment_slot_is_marked_unavailable_in_slot_generation(): void
    {
        $date1 = Carbon::tomorrow()->format('Y-m-d');
        $date2 = Carbon::tomorrow()->addDay()->format('Y-m-d');

        // Book initial appointment on date1
        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $date1,
                'start_time' => '11:00',
                'end_time' => '11:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Reschedule to date2 at 14:00
        $reschedRes = $this->authenticateAs($this->patient1Token)
            ->postJson("/api/v1/appointments/{$appointmentId}/reschedule", [
                'appointment_date' => $date2,
                'start_time' => '14:00',
                'end_time' => '14:30',
            ]);
        $reschedRes->assertStatus(200);

        // Verify status in DB is rescheduled
        $appointment = Appointment::find($appointmentId);
        $this->assertEquals('rescheduled', $appointment->status);

        // Run SlotGenerationService for date2
        $slotService = app(SlotGenerationService::class);
        $slots = $slotService->generateSlots($this->branchA->id, $this->doctorA->id, $date2, $this->clinicA->id);

        $eveningSlots = collect($slots['data']['evening']);
        $targetSlot = $eveningSlots->firstWhere('start_time', '14:00:00');

        $this->assertNotNull($targetSlot);
        $this->assertFalse($targetSlot['is_available']);
        $this->assertEquals('booked', $targetSlot['status']);
    }

    /**
     * 5. Completed appointment is terminal: cannot be cancelled or refunded.
     */
    public function test_completed_appointment_cannot_be_cancelled_or_refunded(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '12:00',
                'end_time' => '12:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Doctor completes the visit
        $compRes = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/complete");
        $compRes->assertStatus(200);

        // Patient attempting to cancel completed appointment -> rejected 400
        $cancelRes = $this->authenticateAs($this->patient1Token)
            ->postJson("/api/v1/appointments/{$appointmentId}/cancel", [
                'reason' => 'أريد إلغاء الزيارة',
            ]);
        $cancelRes->assertStatus(400);

        // Staff attempting to refund completed appointment -> rejected 422
        $refundRes = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/refund", [
                'reason' => 'استرداد بعد الإكمال',
            ]);
        $refundRes->assertStatus(422);
        $this->assertStringContainsString('مكتمل', $refundRes->json('message'));

        // State remains completed
        $this->assertEquals('completed', Appointment::find($appointmentId)->status);
    }

    /**
     * 6. Cancelled appointment is terminal: cannot be confirmed or completed.
     */
    public function test_cancelled_appointment_cannot_be_confirmed_or_completed(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '15:00',
                'end_time' => '15:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Patient cancels
        $cancelRes = $this->authenticateAs($this->patient1Token)
            ->postJson("/api/v1/appointments/{$appointmentId}/cancel", [
                'reason' => 'عذراً لا أستطيع الحضور',
            ]);
        $cancelRes->assertStatus(200);

        // Staff attempting to confirm cancelled appointment -> rejected 400
        $confRes = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/confirm");
        $confRes->assertStatus(400);

        // Staff attempting to complete cancelled appointment -> rejected 400
        $compRes = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/complete");
        $compRes->assertStatus(400);
    }

    /**
     * 7. Anti-IDOR: Patient cannot view, cancel, or reschedule another patient's appointment.
     */
    public function test_patient_cannot_tamper_with_another_patients_appointment(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        // Patient 1 books
        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '16:00',
                'end_time' => '16:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Patient 2 attempts to view Patient 1's appointment
        $viewRes = $this->authenticateAs($this->patient2Token)
            ->getJson("/api/v1/appointments/{$appointmentId}");
        $viewRes->assertStatus(403);

        // Patient 2 attempts to cancel Patient 1's appointment
        $cancelRes = $this->authenticateAs($this->patient2Token)
            ->postJson("/api/v1/appointments/{$appointmentId}/cancel", [
                'reason' => 'محاولة تخريب موعد مريض آخر',
            ]);
        $cancelRes->assertStatus(403);

        // Patient 2 attempts to reschedule Patient 1's appointment
        $reschedRes = $this->authenticateAs($this->patient2Token)
            ->postJson("/api/v1/appointments/{$appointmentId}/reschedule", [
                'appointment_date' => Carbon::tomorrow()->addDays(2)->format('Y-m-d'),
                'start_time' => '11:00',
                'end_time' => '11:30',
            ]);
        $reschedRes->assertStatus(403);
    }

    /**
     * 8. Multi-Tenancy: Staff cannot view, confirm, or complete appointments of another clinic.
     */
    public function test_staff_cannot_manage_another_clinics_appointments(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        // Patient books in Clinic A
        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '17:00',
                'end_time' => '17:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Doctor B (Clinic B) attempts to complete Clinic A's appointment
        $compRes = $this->authenticateAs($this->doctorBToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/complete");
        $this->assertContains($compRes->status(), [403, 404]);

        // Doctor B attempts to refund Clinic A's appointment
        $refundRes = $this->authenticateAs($this->doctorBToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/refund", [
                'reason' => 'محاولة تلاعب',
            ]);
        $this->assertContains($refundRes->status(), [403, 404]);
    }

    /**
     * 9. Emergency closure exception cancels appointments, cleans reservations, and records history.
     */
    public function test_emergency_closure_exception_cancels_appointments_and_releases_reservations(): void
    {
        $targetDate = Carbon::tomorrow()->addDays(3)->format('Y-m-d');

        // Patient books appointment
        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Ensure slot reservation exists if table exists
        if (\Illuminate\Support\Facades\Schema::hasTable('slot_reservations')) {
            DB::table('slot_reservations')->insertOrIgnore([
                'clinic_id' => $this->clinicA->id,
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '10:00:00',
                'appointment_id' => $appointmentId,
                'state' => 'booked',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Doctor stores full-day closure exception
        $excRes = $this->authenticateAs($this->doctorAToken)
            ->postJson('/api/v1/schedules/exceptions', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'date' => $targetDate,
                'is_closed' => true,
                'reason' => 'مؤتمر طبي دولي في دبي',
            ]);
        $excRes->assertStatus(200);

        // Appointment must be cancelled
        $freshAppt = Appointment::find($appointmentId);
        $this->assertEquals('cancelled', $freshAppt->status);
        $this->assertStringContainsString('مؤتمر طبي', $freshAppt->rejection_reason);

        // Slot reservation must be released
        if (\Illuminate\Support\Facades\Schema::hasTable('slot_reservations')) {
            $hasReservation = DB::table('slot_reservations')->where('appointment_id', $appointmentId)->exists();
            $this->assertFalse($hasReservation);
        }

        // AppointmentHistory record must exist
        if (\Illuminate\Support\Facades\Schema::hasTable('appointment_histories')) {
            $history = AppointmentHistory::where('appointment_id', $appointmentId)->latest()->first();
            $this->assertNotNull($history);
            $this->assertEquals('cancelled', $history->to_status);
        }
    }

    /**
     * 10. Schedule creation rejects overlapping shifts with 422.
     */
    public function test_overlapping_shifts_in_schedule_creation_are_rejected(): void
    {
        $payload = [
            'branch_id' => $this->branchA->id,
            'clinic_staff_id' => $this->doctorA->id,
            'schedules' => [
                [
                    'day_of_week' => 'monday',
                    'shifts' => [
                        [
                            'start_time' => '09:00',
                            'end_time' => '14:00',
                            'slot_duration' => 30,
                        ],
                        [
                            'start_time' => '13:00', // Overlaps with 09:00-14:00
                            'end_time' => '17:00',
                            'slot_duration' => 30,
                        ],
                    ],
                ],
            ],
        ];

        $res = $this->authenticateAs($this->doctorAToken)
            ->postJson('/api/v1/schedules', $payload);

        $res->assertStatus(422);
        $this->assertStringContainsString('متداخلة', $res->json('message'));
    }

    /**
     * 11. PatientGlobalProfile can view linked appointment.
     */
    public function test_patient_global_profile_can_view_linked_appointment(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '18:00',
                'end_time' => '18:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        $appointment = Appointment::find($appointmentId);
        $this->assertTrue(app(\App\Services\Booking\AppointmentService::class)->canViewAppointment($appointment, $this->globalProfile1));
        $this->assertTrue(app(\App\Services\Booking\AppointmentService::class)->canActOnAppointment($appointment, $this->globalProfile1));
    }

    /**
     * 12. Cannot refund an unpaid appointment.
     */
    public function test_cannot_refund_unpaid_appointment(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '19:00',
                'end_time' => '19:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        // Appointment is unpaid cash
        $refundRes = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/refund", [
                'reason' => 'استرداد لموعد غير مسدد',
            ]);

        $refundRes->assertStatus(400);
        $this->assertStringContainsString('لم يتم سداده', $refundRes->json('message'));
    }

    /**
     * 13. Cannot double refund an already refunded appointment.
     */
    public function test_cannot_double_refund_already_refunded_appointment(): void
    {
        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        $bookRes = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $targetDate,
                'start_time' => '19:30',
                'end_time' => '20:00',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);
        $appointmentId = $bookRes->json('data.id');

        $appointment = Appointment::find($appointmentId);
        $appointment->update([
            'payment_status' => 'paid',
            'paid_amount' => 200.00,
            'payment_method' => 'cash',
        ]);

        // First refund -> success
        $refund1 = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/refund", [
                'refund_type' => 'cash',
                'reason' => 'استرداد نقدي بالعيادة',
            ]);
        $refund1->assertStatus(200);

        // Second refund -> rejected 422
        $refund2 = $this->authenticateAs($this->doctorAToken)
            ->postJson("/api/v1/appointments/{$appointmentId}/refund", [
                'refund_type' => 'cash',
                'reason' => 'محاولة استرداد مكرر',
            ]);
        $refund2->assertStatus(422);
        $this->assertStringContainsString('مسبقاً', $refund2->json('message'));
    }

    /**
     * 14. Booking window rejects dates beyond the allowed advance window.
     */
    public function test_booking_window_rejection_for_dates_beyond_allowed_window(): void
    {
        ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinicA->id],
            ['booking_window_days' => 5]
        );

        $tooFarDate = Carbon::today()->addDays(10)->format('Y-m-d');

        $res = $this->authenticateAs($this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branchA->id,
                'clinic_staff_id' => $this->doctorA->id,
                'appointment_date' => $tooFarDate,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->serviceA->id,
                'payment_method' => 'cash',
            ]);

        $res->assertStatus(422);
        $this->assertStringContainsString('أقصى موعد متاح للحجز مسبقاً', $res->json('message'));
    }
}
