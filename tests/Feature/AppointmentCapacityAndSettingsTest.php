<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;

class AppointmentCapacityAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected Branch $branch;
    protected Patient $patient1;
    protected Patient $patient2;
    protected Patient $patient3;
    protected string $doctorToken;
    protected string $patient1Token;
    protected string $patient2Token;
    protected string $patient3Token;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور التخصصية',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01099887766',
            'primary_color' => '#0d9488',
            'slug' => 'al-nour',
            'status' => 'active',
        ]);

        $onlineBooking = Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'Online booking', 'description' => 'Test booking feature', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]
        );
        ClinicFeature::updateOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $onlineBooking->id],
            ['is_enabled' => true, 'is_active' => true, 'price' => 0]
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '022334455',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $manageSchedulePerm = Permission::create([
            'key' => 'manage_branch_schedule',
            'name' => 'إدارة مواعيد عمل الفروع',
            'is_active' => true,
        ]);

        $manageApptPerm = Permission::create([
            'key' => 'manage_appointments',
            'name' => 'إدارة المواعيد',
            'is_active' => true,
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);
        $doctorRole->permissions()->sync([$manageSchedulePerm->id, $manageApptPerm->id]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. محمد علي',
            'phone' => '01099887766',
            'password' => bcrypt('Password123'),
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم محمود',
            'phone' => '01111111111',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريم خالد',
            'phone' => '01222222222',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient3 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'يوسف إبراهيم',
            'phone' => '01333333333',
            'password' => bcrypt('Secret123'),
            'phone_verified_at' => now(),
        ]);

        $this->doctorToken = $this->doctor->createToken('doctor-token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:' . $this->clinic->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:' . $this->clinic->id])->plainTextToken;
        $this->patient3Token = $this->patient3->createToken('token', ['guard:patient', 'clinic:' . $this->clinic->id])->plainTextToken;
    }

    public function test_get_appointment_settings_returns_default_time_slots()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->getJson('/api/v1/appointment-settings');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic_id' => $this->clinic->id,
                    'is_time_slot_enabled' => true,
                    'booking_mode' => 'time_slots',
                ],
            ]);
    }

    public function test_doctor_can_switch_appointment_setting_to_capacity_mode()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->putJson('/api/v1/appointment-settings', [
                'is_time_slot_enabled' => false,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic_id' => $this->clinic->id,
                    'is_time_slot_enabled' => false,
                    'booking_mode' => 'capacity',
                ],
            ]);

        $this->assertDatabaseHas('clinic_appointment_settings', [
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
        ]);
    }

    public function test_doctor_can_store_schedule_with_capacity_per_shift()
    {
        $payload = [
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'schedules' => [
                [
                    'day_of_week' => 'saturday',
                    'shifts' => [
                        [
                            'start_time' => '10:00',
                            'end_time' => '14:00',
                            'capacity' => 15,
                            'slot_duration' => 30,
                            'is_active' => true,
                        ],
                        [
                            'start_time' => '17:00',
                            'end_time' => '21:00',
                            'capacity' => 25,
                            'slot_duration' => 30,
                            'is_active' => true,
                        ],
                    ],
                ],
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->postJson('/api/v1/schedules', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('schedules', [
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '10:00:00',
            'end_time' => '14:00:00',
            'capacity' => 15,
        ]);

        $this->assertDatabaseHas('schedules', [
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'capacity' => 25,
        ]);

        // Verify GET /api/v1/schedules returns capacity
        $getScheduleResponse = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->getJson('/api/v1/schedules?branch_id=' . $this->branch->id . '&clinic_staff_id=' . $this->doctor->id);

        $getScheduleResponse->assertStatus(200)
            ->assertJsonFragment([
                'capacity' => 15,
            ])
            ->assertJsonFragment([
                'capacity' => 25,
            ]);
    }

    public function test_slots_api_returns_shift_capacity_info_when_time_slots_disabled()
    {
        // 1. Enable capacity mode
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
        ]);

        // 2. Target upcoming Saturday
        $saturday = Carbon::now()->next(Carbon::SATURDAY)->format('Y-m-d');

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'capacity' => 2,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // 3. One appointment booked
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $saturday,
            'start_time' => '17:00:00',
            'end_time' => '17:30:00',
            'status' => 'confirmed',
        ]);

        // 4. Call slots API
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient2Token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$saturday}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'booking_mode' => 'capacity',
                'data' => [
                    'shifts' => [
                        [
                            'start_time' => '17:00',
                            'end_time' => '21:00',
                            'capacity' => 2,
                            'booked_count' => 1,
                            'remaining_capacity' => 1,
                            'is_full' => false,
                        ],
                    ],
                ],
            ]);
    }

    public function test_booking_under_capacity_mode_allows_multiple_patients_and_enforces_limit()
    {
        // 1. Enable capacity mode
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
        ]);

        $saturday = Carbon::now()->next(Carbon::SATURDAY)->format('Y-m-d');

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'capacity' => 2,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // Booking 1 (Patient 1)
        $booking1 = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $saturday,
                'start_time' => '17:00',
                'end_time' => '21:00',
            ]);

        $booking1->assertStatus(201)
            ->assertJson(['success' => true]);

        // Booking 2 (Patient 2) - same shift! In capacity mode this must SUCCEED because capacity = 2
        $booking2 = $this->withHeader('Authorization', 'Bearer ' . $this->patient2Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $saturday,
                'start_time' => '17:00',
                'end_time' => '21:00',
            ]);

        $booking2->assertStatus(201)
            ->assertJson(['success' => true]);

        // Booking 3 (Patient 3) - capacity is now FULL (2 out of 2) -> must FAIL with 422
        $booking3 = $this->withHeader('Authorization', 'Bearer ' . $this->patient3Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $saturday,
                'start_time' => '17:00',
                'end_time' => '21:00',
            ]);

        $booking3->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إضافة حجز جديد.',
            ]);
    }

    public function test_capacity_mode_rejects_a_patient_booking_outside_every_shift()
    {
        // The mobile app used to send 10:00 for every capacity booking; a time outside
        // every shift must be refused rather than booked.
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
        ]);

        $saturday = Carbon::now()->next(Carbon::SATURDAY)->format('Y-m-d');

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'capacity' => 1,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $saturday,
                'start_time' => '10:00',
            ])
            ->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'الوقت المختار لا يقع ضمن أي فترة عمل نشطة في هذا اليوم.',
            ]);

        $this->assertSame(0, Appointment::whereDate('appointment_date', $saturday)->count());
    }

    public function test_reschedule_under_capacity_mode_enforces_limit()
    {
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
        ]);

        $saturday = Carbon::now()->next(Carbon::SATURDAY)->format('Y-m-d');
        $sunday = Carbon::now()->next(Carbon::SUNDAY)->format('Y-m-d');

        // Saturday: capacity 2
        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'capacity' => 2,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // Sunday: capacity 1
        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'sunday',
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'capacity' => 1,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // Patient 1 has an appointment on Saturday
        $apt1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $saturday,
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'status' => 'confirmed',
        ]);

        // Patient 2 has an appointment on Sunday (filling Sunday's capacity of 1)
        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient2->id,
            'appointment_date' => $sunday,
            'start_time' => '17:00:00',
            'end_time' => '21:00:00',
            'status' => 'confirmed',
        ]);

        // Patient 1 tries to reschedule to Sunday (which is full) -> fails
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson("/api/v1/appointments/{$apt1->id}/reschedule", [
                'appointment_date' => $sunday,
                'start_time' => '17:00',
                'end_time' => '21:00',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إعادة الجدولة إليه.',
            ]);
    }

    public function test_exception_with_custom_capacity_is_respected()
    {
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
        ]);

        $nextMonday = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');

        // Regular Monday schedule has capacity 20
        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'monday',
            'start_time' => '10:00:00',
            'end_time' => '14:00:00',
            'capacity' => 20,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // Doctor creates an exception on this specific Monday with capacity = 1
        ScheduleException::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'date' => $nextMonday,
            'is_closed' => false,
            'start_time' => '10:00:00',
            'end_time' => '14:00:00',
            'capacity' => 1,
            'reason' => 'دوام استثنائي قصير',
        ]);

        // Slots API should reflect capacity = 1
        $slotsResponse = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$nextMonday}");

        $slotsResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'shifts' => [
                        [
                            'capacity' => 1,
                            'remaining_capacity' => 1,
                            'is_full' => false,
                        ],
                    ],
                ],
            ]);

        // Patient 1 books successfully
        $b1 = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $nextMonday,
                'start_time' => '10:00',
                'end_time' => '14:00',
            ]);

        $b1->assertStatus(201);

        // Patient 2 booking is rejected because exception capacity of 1 is reached
        $b2 = $this->withHeader('Authorization', 'Bearer ' . $this->patient2Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $nextMonday,
                'start_time' => '10:00',
                'end_time' => '14:00',
            ]);

        $b2->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'اكتملت سعة الحجوزات لهذا الشيفت. لا يمكن إضافة حجز جديد.',
            ]);
    }

    public function test_appointment_settings_includes_booking_window_days_and_can_be_updated()
    {
        // 1. Check default value is 7
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->getJson('/api/v1/appointment-settings');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking_window_days' => 7,
                ],
            ]);

        // 2. Doctor updates booking_window_days to 15
        $updateResponse = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->putJson('/api/v1/appointment-settings', [
                'is_time_slot_enabled' => true,
                'booking_window_days' => 15,
            ]);

        $updateResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking_window_days' => 15,
                ],
            ]);

        $this->assertDatabaseHas('clinic_appointment_settings', [
            'clinic_id' => $this->clinic->id,
            'booking_window_days' => 15,
        ]);

        // 3. Doctor can set booking_window_days to null (unlimited)
        $unlimitedResponse = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->putJson('/api/v1/appointment-settings', [
                'booking_window_days' => null,
            ]);

        $unlimitedResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking_window_days' => null,
                ],
            ]);

        $this->assertDatabaseHas('clinic_appointment_settings', [
            'clinic_id' => $this->clinic->id,
            'booking_window_days' => null,
        ]);
    }

    public function test_slots_generation_and_booking_rejects_dates_beyond_booking_window()
    {
        // Set window to 7 days
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => true,
            'booking_window_days' => 7,
        ]);

        $dateWithinWindow = Carbon::today()->addDays(3)->format('Y-m-d');
        $dateBeyondWindow = Carbon::today()->addDays(10)->format('Y-m-d');
        $dayNameWithin = strtolower(Carbon::parse($dateWithinWindow)->englishDayOfWeek);
        $dayNameBeyond = strtolower(Carbon::parse($dateBeyondWindow)->englishDayOfWeek);

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => $dayNameWithin,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => $dayNameBeyond,
            'start_time' => '10:00:00',
            'end_time' => '12:00:00',
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        // Slots for date within window succeeds
        $resWithin = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$dateWithinWindow}");
        $resWithin->assertStatus(200);

        // Slots for date beyond window fails with 422
        $resBeyond = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$dateBeyondWindow}");
        $resBeyond->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        // Booking on date beyond window is rejected
        $bookBeyond = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'service_id' => $this->pricedService()->id,
                'appointment_date' => $dateBeyondWindow,
                'start_time' => '10:00',
                'end_time' => '10:30',
            ]);
        $bookBeyond->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
    }

    public function test_calendar_days_endpoint_respects_booking_window_and_doctor_schedule()
    {
        // Doctor works only on Saturday and Tuesday
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => false,
            'booking_window_days' => 7,
        ]);

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday',
            'start_time' => '18:00:00',
            'end_time' => '22:00:00',
            'capacity' => 30,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        Schedule::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'tuesday',
            'start_time' => '18:00:00',
            'end_time' => '22:00:00',
            'capacity' => 20,
            'slot_duration' => 30,
            'is_active' => true,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->getJson("/api/v1/schedules/calendar-days?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&days_count=14");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'booking_window_days' => 7,
                    'is_time_slot_enabled' => false,
                ],
            ]);

        $days = $response->json('data.days');
        $this->assertCount(14, $days);

        foreach ($days as $day) {
            $date = Carbon::parse($day['date']);
            $dayOfWeek = strtolower($date->englishDayOfWeek);
            $diffFromToday = Carbon::today()->diffInDays($date);

            if ($diffFromToday > 7) {
                // Beyond 7-day window -> must not be available
                $this->assertFalse($day['is_within_window']);
                $this->assertFalse($day['is_available']);
            } else {
                $this->assertTrue($day['is_within_window']);
                if (in_array($dayOfWeek, ['saturday', 'tuesday'])) {
                    $this->assertTrue($day['is_working_day']);
                    $this->assertTrue($day['is_available']);
                } else {
                    $this->assertFalse($day['is_working_day']);
                    $this->assertFalse($day['is_available']);
                }
            }
        }
    }

    public function test_mobile_calendar_days_endpoint_works()
    {
        ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic->id,
            'is_time_slot_enabled' => true,
            'booking_window_days' => 7,
        ]);

        $response = $this->getJson("/mobile/booking/calendar-days?branch={$this->branch->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'data' => [
                    'booking_window_days',
                    'is_time_slot_enabled',
                    'days',
                ],
            ]);
    }

    public function test_queue_numbers_follow_visit_order_and_freeze_once_the_doctor_starts(): void
    {
        $day = now()->addDays(3)->toDateString();
        $make = fn (string $start) => Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $day,
            'start_time' => $start,
            'end_time' => $start,
            'status' => 'confirmed',
        ]);
        $numbers = fn () => Appointment::withoutGlobalScopes()->whereDate('appointment_date', $day)
            ->orderBy('id')->pluck('queue_number')->map(fn ($n) => $n === null ? null : (int) $n)->all();

        $evening = $make('18:00:00');
        $lateNoon = $make('12:30:00');
        $noon = $make('12:00:00');
        // Booked last but seen first: numbered by visiting time, not booking order.
        $this->assertSame([3, 2, 1], $numbers());

        // Moving the noon patient to the evening puts them after the earlier evening booking.
        $noon->update(['start_time' => '18:00:00', 'end_time' => '18:00:00']);
        $this->assertSame([2, 1, 3], $numbers());
        $this->assertSame(3, (int) $noon->queue_number);

        // Cancelling closes the gap.
        $lateNoon->update(['status' => 'cancelled']);
        $this->assertSame([1, 1, 2], $numbers());

        // Once the doctor calls someone, numbers stay put and new bookings go to the end.
        $evening->update(['queue_status' => 'in_consultation', 'called_in_at' => now()]);
        $early = $make('09:00:00');
        $this->assertSame(3, (int) $early->fresh()->queue_number);
        $this->assertSame(1, (int) $evening->fresh()->queue_number);
    }

    /** Patients can only book a service the clinic has priced. */
    public function test_a_booking_moved_onto_a_day_the_doctor_already_started_gets_the_next_number(): void
    {
        $started = now()->addDays(3)->toDateString();
        $other = now()->addDays(4)->toDateString();
        $make = fn (string $day, string $start) => Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient1->id,
            'appointment_date' => $day,
            'start_time' => $start,
            'end_time' => $start,
            'status' => 'confirmed',
        ]);

        $first = $make($started, '09:00:00');
        $make($started, '10:00:00');
        $first->update(['queue_status' => 'in_consultation', 'called_in_at' => now()]);
        $moving = $make($other, '08:00:00');
        $this->assertSame(1, (int) $moving->fresh()->queue_number);

        // Number 1 is taken on the started day: the moved booking goes to the end (3), never a second 1.
        // As a real request would: the booking is read again before it is moved.
        $moving = $moving->fresh();
        $moving->update(['appointment_date' => $started]);

        $numbers = Appointment::withoutGlobalScopes()->where('appointment_date', $started)
            ->orderBy('queue_number')->pluck('queue_number')->map(fn ($n) => (int) $n)->all();
        $this->assertSame([1, 2, 3], $numbers);
        $this->assertSame(3, (int) $moving->fresh()->queue_number);
    }

    public function test_follow_up_price_is_known_before_booking_and_charged_instead_of_the_service_price(): void
    {
        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['followup_window_days' => 14, 'followup_fee' => 150]
        );
        $service = $this->pricedService();
        $day = now()->addDays(2)->toDateString();
        $svc = app(\Modules\Appointment\Services\AppointmentService::class);

        $this->assertNull($svc->followupFeeFor($this->clinic->id, $this->patient1->id, $this->doctor->id, $day));

        Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient1->id, 'appointment_date' => now()->subDays(3)->toDateString(),
            'start_time' => '10:00:00', 'end_time' => '10:30:00', 'status' => 'completed',
        ]);
        $this->assertSame(150.0, $svc->followupFeeFor($this->clinic->id, $this->patient1->id, $this->doctor->id, $day));

        $followup = Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctor->id,
            'patient_id' => $this->patient1->id, 'service_id' => $service->id, 'appointment_date' => $day,
            'start_time' => '11:00:00', 'end_time' => '11:30:00', 'status' => 'pending', 'is_followup' => true,
        ]);
        $this->assertSame(150.0, $svc->bookingPrice($followup->fresh()));
        $followup->update(['is_followup' => false]);
        $this->assertSame((float) $service->price, $svc->bookingPrice($followup->fresh()));
    }

    public function test_in_fixed_slots_a_service_cannot_be_longer_than_the_slot(): void
    {
        $this->assertSame(40, \App\Support\ServiceSlotFit::minutes('40 دقيقة'));
        $this->assertSame(60, \App\Support\ServiceSlotFit::minutes('ساعة'));
        $this->assertSame(30, \App\Support\ServiceSlotFit::minutes('نصف ساعة'));
        $this->assertSame(90, \App\Support\ServiceSlotFit::minutes('1.5 hours'));
        $this->assertSame(25, \App\Support\ServiceSlotFit::minutes('٢٥'));

        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(['clinic_id' => $this->clinic->id], ['is_time_slot_enabled' => true]);
        \Modules\Appointment\Models\Schedule::where('clinic_id', $this->clinic->id)->delete();
        $schedule = \Modules\Appointment\Models\Schedule::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctor->id,
            'day_of_week' => 'saturday', 'start_time' => '17:00:00', 'end_time' => '21:00:00', 'slot_duration' => 30, 'is_active' => true,
        ]);
        $service = $this->pricedService();
        $service->update(['estimated_duration' => '30']);

        try {
            $service->update(['estimated_duration' => '40 دقيقة']);
            $this->fail('A 40-minute service was accepted with 30-minute slots.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('estimated_duration', $e->errors());
        }
        $this->assertSame('30', (string) $service->fresh()->estimated_duration);

        try {
            $schedule->update(['slot_duration' => 20]);
            $this->fail('A 20-minute slot was accepted with a 30-minute service.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $this->assertArrayHasKey('slot_duration', $e->errors());
        }

        // Capacity clinics have no slots, so longer services are fine there.
        \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $this->clinic->id)->update(['is_time_slot_enabled' => false]);
        $service->update(['estimated_duration' => '90']);
        $this->assertSame('90', (string) $service->fresh()->estimated_duration);

        // ...but switching back to fixed slots is refused while it would not fit.
        $this->expectException(\Illuminate\Validation\ValidationException::class);
        \Modules\Appointment\Models\ClinicAppointmentSetting::where('clinic_id', $this->clinic->id)->first()->update(['is_time_slot_enabled' => true]);
    }

    private function pricedService(): \Modules\Appointment\Models\Service
    {
        return \Modules\Appointment\Models\Service::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'title' => 'كشف'],
            ['branch_id' => $this->branch->id, 'price' => 200, 'is_active' => true]
        );
    }
}
