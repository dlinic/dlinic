<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\ScheduleException;
use App\Models\Appointment;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;

class ScheduleAndSlotsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretaryWithPermission;
    protected ClinicStaff $secretaryWithoutPermission;
    protected Branch $branch;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Specialty
        $specialty = \App\Models\Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        // Create Clinic
        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة السلام التخصصية',
            'doctor_name' => 'د. حسام حسن',
            'doctor_phone' => '01011122233',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-salam',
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

        // Create Branch
        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع مدينة نصر',
            'phone' => '02221144',
            'address' => 'شارع عباس العقاد، القاهرة',
            'status' => 'active',
        ]);

        // Create permissions
        $manageSchedulePerm = Permission::create([
            'key' => 'manage_branch_schedule',
            'name' => 'إدارة مواعيد عمل الفروع والإجازات',
            'is_active' => true,
        ]);

        $manageApptPerm = Permission::create([
            'key' => 'manage_appointments',
            'name' => 'إدارة المواعيد والحجوزات',
            'is_active' => true,
        ]);

        // Create Roles
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'دكتور مالك',
            'is_default' => true,
        ]);
        $doctorRole->permissions()->sync([$manageSchedulePerm->id, $manageApptPerm->id]);

        $roleWithPerm = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة مسؤولة',
            'is_default' => false,
        ]);
        $roleWithPerm->permissions()->sync([$manageSchedulePerm->id, $manageApptPerm->id]);

        $roleWithoutPerm = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة متدربة',
            'is_default' => false,
        ]);

        // Create Staff
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. حسام حسن',
            'phone' => '01011122233',
            'email' => 'dr.hosam@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->secretaryWithPermission = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleWithPerm->id,
            'staff_type' => 'secretary',
            'name' => 'سارة أحمد',
            'phone' => '01122233344',
            'email' => 'sara@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $this->secretaryWithoutPermission = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleWithoutPerm->id,
            'staff_type' => 'secretary',
            'name' => 'منى محمد',
            'phone' => '01233344455',
            'email' => 'mona@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        // Create Patient
        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمد علي فهمي',
            'phone' => '01511122233',
            'email' => 'patient@gmail.com',
        ]);
    }

    /** @test */
    public function unauthorized_staff_cannot_store_weekly_schedule()
    {
        $token = $this->secretaryWithoutPermission->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/schedules', [
                'branch_id' => $this->branch->id,
                'schedules' => [
                    [
                        'day_of_week' => 0, // Sunday
                        'shifts' => [
                            ['start_time' => '09:00', 'end_time' => '13:00', 'slot_duration' => 15]
                        ]
                    ]
                ]
            ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'ليس لديك صلاحية لإدارة جداول الفروع والاستثناءات.'
            ]);
    }

    /** @test */
    public function doctor_can_store_weekly_schedule_with_multiple_shifts()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/schedules', [
                'branch_id' => $this->branch->id,
                'schedules' => [
                    [
                        'day_of_week' => 0, // Sunday
                        'shifts' => [
                            ['start_time' => '09:00', 'end_time' => '13:00', 'slot_duration' => 20],
                            ['start_time' => '17:00', 'end_time' => '21:00', 'slot_duration' => 20]
                        ]
                    ]
                ]
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حفظ جدول الدوام الأسبوعي للفرع بنجاح.'
            ]);

        $this->assertDatabaseCount('schedules', 2);
        $this->assertDatabaseHas('schedules', [
            'branch_id'  => $this->branch->id,
            'day_of_week' => 'sunday',
            'start_time' => '09:00:00',
            'end_time'   => '13:00:00',
        ]);
    }

    /** @test */
    public function cannot_store_overlapping_shifts_on_same_day()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/schedules', [
                'branch_id' => $this->branch->id,
                'schedules' => [
                    [
                        'day_of_week' => 1,
                        'shifts' => [
                            ['start_time' => '09:00', 'end_time' => '13:00', 'slot_duration' => 20],
                            ['start_time' => '12:00', 'end_time' => '15:00', 'slot_duration' => 20] // Overlap
                        ]
                    ]
                ]
            ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'success' => false,
            ]);
    }

    /** @test */
    public function authorized_staff_can_store_exception()
    {
        $token = $this->secretaryWithPermission->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $futureDate = Carbon::now()->addDays(30)->format('Y-m-d');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/schedules/exceptions', [
                'branch_id'       => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'date'            => $futureDate,
                'is_closed'       => true,
                'reason'          => 'إجازة المؤتمر السنوي للقلب',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حفظ الاستثناء بنجاح.',
            ]);

        $this->assertDatabaseHas('schedule_exceptions', [
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'is_closed'       => true,
            'reason'          => 'إجازة المؤتمر السنوي للقلب',
        ]);
    }

    /** @test */
    public function storing_closure_exception_cancels_and_notifies_existing_appointments()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $futureDate = Carbon::now()->addDays(15)->format('Y-m-d');

        // Create an existing confirmed appointment for the date
        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $futureDate,
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'confirmed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/schedules/exceptions', [
                'branch_id'       => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'date'            => $futureDate,
                'is_closed'       => true,
                'reason'          => 'عطلة طارئة لظرف عائلي',
            ]);

        $response->assertStatus(200);

        // Verify the existing appointment was automatically cancelled
        $appointment->refresh();
        $this->assertEquals('cancelled', $appointment->status);
        $this->assertStringContainsString('عطلة طارئة', (string) $appointment->rejection_reason);

        // Verify patient received the cancellation & reschedule notification
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'patient_id' => $this->patient->id,
            'type'       => 'emergency_closure_cancellation',
        ]);
    }

    /** @test */
    public function closing_a_day_refunds_bookings_paid_online_and_leaves_cash_to_reception()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $futureDate = Carbon::now()->addDays(16)->format('Y-m-d');
        $base = [
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id, 'appointment_date' => $futureDate, 'status' => 'confirmed',
            'payment_status' => 'paid', 'paid_amount' => 200,
        ];
        $online = Appointment::create($base + ['start_time' => '10:00:00', 'end_time' => '10:30:00', 'payment_method' => 'paymob_card']);
        $cash = Appointment::create($base + ['start_time' => '11:00:00', 'end_time' => '11:30:00', 'payment_method' => 'cash']);

        // The gateway call itself is covered by the refund tests; here: the closure asks for it.
        $service = \Mockery::mock(\Modules\Appointment\Services\AppointmentService::class)->makePartial();
        $service->shouldReceive('refundForClinicCancellation')
            ->withArgs(fn ($apt) => (int) $apt->id === (int) $online->id)
            ->once()
            ->andReturn(['refunded', ' تم رد المبلغ المسدد إلكترونياً.']);
        $service->shouldReceive('refundForClinicCancellation')
            ->withArgs(fn ($apt) => (int) $apt->id === (int) $cash->id)
            ->once()
            ->andReturn(['paid', ' يجب رد المبلغ نقداً من استقبال العيادة.']);
        $this->app->instance(\Modules\Appointment\Services\AppointmentService::class, $service);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/schedules/exceptions', [
                'branch_id' => $this->branch->id, 'clinic_staff_id' => $this->doctor->id,
                'date' => $futureDate, 'is_closed' => true, 'reason' => 'عطلة طارئة',
            ])->assertStatus(200);

        $online->refresh();
        $cash->refresh();
        $this->assertSame('cancelled', $online->status);
        $this->assertSame('refunded', $online->payment_status);
        $this->assertStringContainsString('تم رد المبلغ', (string) $online->rejection_reason);
        $this->assertSame('cancelled', $cash->status);
        $this->assertSame('paid', $cash->payment_status);
        $this->assertStringContainsString('نقداً', (string) $cash->rejection_reason);
    }

    /** @test */
    public function generate_slots_for_regular_schedule()
    {
        // 1. Save schedule for doctor on Monday
        Schedule::create([
            'branch_id'        => $this->branch->id,
            'clinic_staff_id'  => $this->doctor->id,
            'day_of_week'      => 'monday',
            'start_time'       => '10:00:00',
            'end_time'         => '11:00:00',
            'slot_duration'    => 20,
            'is_active'        => true,
        ]);

        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        // Next Monday
        $mondayDate = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$mondayDate}");

        $response->assertStatus(200)
            ->assertJsonCount(3, 'data.morning')
            ->assertJsonFragment([
                'start_time' => '10:00:00',
                'end_time' => '10:20:00',
                'is_available' => true,
                'status' => 'available'
            ]);
    }

    /** @test */
    public function noon_slots_are_listed_in_the_evening_period()
    {
        Schedule::create([
            'branch_id'        => $this->branch->id,
            'clinic_staff_id'  => $this->doctor->id,
            'day_of_week'      => 'monday',
            'start_time'       => '11:00:00',
            'end_time'         => '13:00:00',
            'slot_duration'    => 30,
            'is_active'        => true,
        ]);

        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $mondayDate = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');

        $data = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$mondayDate}")
            ->assertStatus(200)
            ->json('data');

        $this->assertSame(['11:00:00', '11:30:00'], array_column($data['morning'], 'start_time'));
        $this->assertSame(['12:00:00', '12:30:00'], array_column($data['evening'], 'start_time'));
    }

    /** @test */
    public function generate_slots_respects_closure_exception()
    {
        // 1. Save schedule for Monday
        Schedule::create([
            'branch_id'        => $this->branch->id,
            'clinic_staff_id'  => $this->doctor->id,
            'day_of_week'      => 'monday',
            'start_time'       => '10:00:00',
            'end_time'         => '11:00:00',
            'slot_duration'    => 20,
            'is_active'        => true,
        ]);

        // 2. Create exception closure
        $mondayDate = Carbon::now()->next(Carbon::MONDAY)->format('Y-m-d');
        ScheduleException::create([
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'date' => $mondayDate,
            'is_closed' => true,
            'reason' => 'إجازة طارئة'
        ]);

        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctor->id}&date={$mondayDate}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'الفرع أو الطبيب في إجازة أو مغلق في هذا اليوم.',
                'data' => [
                    'morning' => [],
                    'evening' => []
                ]
            ]);
    }

    /** @test */
    public function booking_appointment_prevents_double_booking()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $futureDate = Carbon::now()->addDays(7)->format('Y-m-d');
        $futureDayName = strtolower(Carbon::now()->addDays(7)->format('l')); // e.g., 'tuesday'

        // Create schedule for that specific day so slot validation passes
        Schedule::create([
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => $futureDayName,
            'start_time'      => '08:00:00',
            'end_time'        => '20:00:00',
            'slot_duration'   => 30,
            'is_active'       => true,
        ]);

        // 1. Create a confirmed appointment from 10:00 to 10:30
        Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $futureDate,
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'confirmed',
        ]);

        // 2. Attempt to book another appointment overlapping with it (e.g. 10:15 - 10:45)
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'appointment_date' => $futureDate,
                'start_time'       => '10:15',
                'end_time'         => '10:45',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'يوجد تعارض في الموعد المختار. الموعد غير متاح للحجز.',
            ]);

        // 3. Attempt to book a non-overlapping appointment (e.g. 11:00 - 11:30)
        $responseSuccess = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/appointments', [
                'branch_id'        => $this->branch->id,
                'clinic_staff_id'  => $this->doctor->id,
                'patient_id'       => $this->patient->id,
                'appointment_date' => $futureDate,
                'start_time'       => '11:00',
                'end_time'         => '11:30',
            ]);

        $responseSuccess->assertStatus(201)
            ->assertJsonFragment([
                'success' => true,
                'message' => 'تم تأكيد حجز الموعد بنجاح دون أي تعارض.',
            ]);
    }

    /** @test */
    public function authorized_staff_can_delete_exception()
    {
        $token = $this->secretaryWithPermission->createToken('test_token', ['guard:staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $futureDate = Carbon::now()->addDays(20)->format('Y-m-d');

        $exception = \Modules\Appointment\Models\ScheduleException::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $this->branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'date'            => $futureDate,
            'is_closed'       => true,
            'reason'          => 'إجازة للتجربة',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/schedules/exceptions/{$exception->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف الاستثناء بنجاح.',
            ]);

        $this->assertDatabaseMissing('schedule_exceptions', [
            'id' => $exception->id,
        ]);
    }
}
