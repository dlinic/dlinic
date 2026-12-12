<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorAdminAppointmentScenariosTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretary;
    protected Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::today()->setTime(10, 0, 0));

        $specialty = Specialty::create([
            'name' => 'الباطنة العامة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'shifa-specialty',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المهندسين',
            'phone' => '01011112223',
            'address' => 'شارع جامعة الدول العربية',
            'is_active' => true,
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتارية واستقبال',
            'is_default' => false,
        ]);

        $permManage = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'manage_appointments', 'description' => 'Manage appointments', 'is_active' => true]
        );
        $secretaryRole->permissions()->attach($permManage->id);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. محمد علي',
            'email' => 'doctor@shifa.com',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'role_id' => $secretaryRole->id,
            'name' => 'فاطمة الاستقبال',
            'email' => 'fatma@shifa.com',
            'phone' => '01011112224',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'status' => 'active',
            'is_active' => true,
        ]);

        $this->service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'كشف باطنة عام',
            'price' => 300.00,
            'duration_minutes' => 30,
            'is_active' => true,
        ]);

        foreach (['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'] as $day) {
            \App\Models\Schedule::create([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctor->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '23:00:00',
                'slot_duration' => 30,
                'capacity' => 50,
                'is_active' => true,
            ]);
        }
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_reception_searches_and_books_a_registered_patient_without_retyping(): void
    {
        $viewPatients = Permission::firstOrCreate(['key' => 'view_patients'], ['name' => 'view_patients', 'is_active' => true]);
        $this->secretary->role->permissions()->attach($viewPatients->id);
        $ahmed = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'أحمد سامي', 'phone' => '01090000201', 'age' => 38]);
        $otherClinic = Clinic::create(['specialty_id' => $this->clinic->specialty_id, 'name' => 'عيادة أخرى', 'doctor_name' => 'د. آخر', 'doctor_phone' => '01011113333', 'primary_color' => '#0284c7', 'slug' => 'other-clinic', 'status' => 'active']);
        $stranger = Patient::create(['clinic_id' => $otherClinic->id, 'name' => 'أحمد آخر', 'phone' => '01090000999']);

        $found = $this->actingAs($this->secretary, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/mobile/doctor-admin/queue/walk-in/patients?q='.urlencode('أحمد'))
            ->assertOk()->json('data.patients');
        $this->assertSame([$ahmed->id], array_column($found, 'id'));
        $this->assertSame('01090000201', $found[0]['phone']);

        $byPhone = $this->actingAs($this->secretary, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->getJson('/mobile/doctor-admin/queue/walk-in/patients?q=0000201')->json('data.patients');
        $this->assertSame([$ahmed->id], array_column($byPhone, 'id'));

        // Booking by patient_id alone: no name or phone typed, booked under the existing record.
        $this->actingAs($this->secretary, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/appointments/walk-in', [
                'patient_id' => $ahmed->id,
                'branch_id' => $this->branch->id,
                'service_id' => $this->service->id,
                'appointment_date' => Carbon::today()->toDateString(),
                'start_time' => '17:00',
            ])->assertStatus(201);
        $this->assertSame(1, Appointment::where('patient_id', $ahmed->id)->count());
        $this->assertSame(1, Patient::where('clinic_id', $this->clinic->id)->where('phone', '01090000201')->count());

        // Another clinic's patient cannot be booked here.
        $this->actingAs($this->secretary, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/appointments/walk-in', [
                'patient_id' => $stranger->id,
                'branch_id' => $this->branch->id,
                'service_id' => $this->service->id,
                'appointment_date' => Carbon::today()->toDateString(),
                'start_time' => '18:00',
            ])->assertStatus(422);
        $this->assertSame(0, Appointment::where('patient_id', $stranger->id)->count());
    }

    private function walkIn(array $extra): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->secretary, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/appointments/walk-in', array_merge([
                'branch_id' => $this->branch->id,
                'service_id' => $this->service->id,
                'appointment_date' => Carbon::today()->toDateString(),
            ], $extra));
    }

    public function test_walk_in_on_a_phone_that_has_patients_asks_then_adds_a_second_patient(): void
    {
        $mother = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'يوسف (طفل)', 'phone' => '01055550001']);

        // Same number, new name: reception is asked who it is instead of booking on Youssef's file.
        $ask = $this->walkIn(['patient_name' => 'عمر', 'patient_phone' => '01055550001', 'start_time' => '17:00'])
            ->assertStatus(409)
            ->assertJsonPath('code', 'PHONE_HAS_PATIENTS');
        $this->assertSame([$mother->id], array_column($ask->json('data.patients'), 'id'));
        $this->assertSame(0, Appointment::count());

        // "Add a new patient on the same number": a second file on that phone.
        $this->walkIn(['patient_name' => 'عمر', 'patient_phone' => '01055550001', 'start_time' => '17:00', 'new_patient' => true])
            ->assertStatus(201);
        $files = Patient::where('clinic_id', $this->clinic->id)->where('phone', '01055550001')->orderBy('id')->get();
        $this->assertSame(['يوسف (طفل)', 'عمر'], $files->pluck('name')->all());
        $this->assertSame($files[1]->id, (int) Appointment::value('patient_id'));

        // Picking Youssef from the list books on his own file.
        $this->walkIn(['patient_id' => $mother->id, 'start_time' => '18:00'])->assertStatus(201);
        $this->assertSame(1, Appointment::where('patient_id', $mother->id)->count());
    }

    public function test_walk_in_for_an_app_user_of_another_clinic_joins_their_account(): void
    {
        $account = \Modules\Auth\Models\PatientGlobalProfile::create([
            'phone' => '01055550002', 'name' => 'منى من عيادة أخرى', 'password' => bcrypt('secret123'), 'phone_verified_at' => now(),
        ]);

        $this->walkIn(['patient_name' => 'منى', 'patient_phone' => '01055550002', 'start_time' => '17:00'])->assertStatus(201);
        $file = Patient::where('clinic_id', $this->clinic->id)->where('phone', '01055550002')->sole();
        $this->assertSame($account->id, (int) $file->global_profile_id, 'the new clinic file belongs to her app account');

        // A second person on her number (her child) is a separate file, not her account.
        $this->walkIn(['patient_name' => 'ابنها', 'patient_phone' => '01055550002', 'start_time' => '18:00', 'new_patient' => true])->assertStatus(201);
        $child = Patient::where('clinic_id', $this->clinic->id)->where('name', 'ابنها')->sole();
        $this->assertNull($child->global_profile_id);
    }

    public function test_sign_up_links_the_reception_file_and_leaves_shared_phone_files(): void
    {
        $reception = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'الحاج محمود', 'phone' => '01055550003', 'phone_verified_at' => now()]);
        $visit = Appointment::create([
            'clinic_id' => $this->clinic->id, 'branch_id' => $this->branch->id, 'patient_id' => $reception->id,
            'clinic_staff_id' => $this->doctor->id, 'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->toDateString(), 'start_time' => '11:00:00', 'end_time' => '11:30:00',
            'status' => 'completed', 'payment_method' => 'cash', 'payment_status' => 'paid',
        ]);
        $other = Clinic::create(['specialty_id' => $this->clinic->specialty_id, 'name' => 'عيادة أطفال', 'doctor_name' => 'د. آخر', 'doctor_phone' => '01011113334', 'primary_color' => '#0284c7', 'slug' => 'kids-clinic', 'status' => 'active']);
        $kidA = Patient::create(['clinic_id' => $other->id, 'name' => 'طفل 1', 'phone' => '01055550003']);
        $kidB = Patient::create(['clinic_id' => $other->id, 'name' => 'طفل 2', 'phone' => '01055550003']);

        \Illuminate\Support\Facades\Cache::put("register_temp_{$this->clinic->id}_01055550003", [
            'name' => 'محمود أحمد', 'phone' => '01055550003', 'password_hash' => bcrypt('secret123'),
            'gender' => 'male', 'birth_date' => '1960-01-01', 'clinic_id' => $this->clinic->id,
        ], 600);
        \App\Models\PatientOtp::create([
            'clinic_id' => $this->clinic->id, 'phone' => '01055550003', 'code' => '998877',
            'purpose' => 'registration', 'is_used' => false, 'expires_at' => now()->addMinutes(5),
        ]);

        $result = app(\App\Services\Auth\UnifiedAuthService::class)->patientRegisterStep2('01055550003', '998877', $this->clinic->id);
        $this->assertTrue($result['success']);
        $account = \Modules\Auth\Models\PatientGlobalProfile::where('phone', '01055550003')->sole();

        // The reception file (with its past visit) is now the account's file in this clinic; no duplicate.
        $this->assertSame($reception->id, (int) $result['user']->id);
        $this->assertSame($account->id, (int) $reception->fresh()->global_profile_id);
        $this->assertSame(1, Patient::where('clinic_id', $this->clinic->id)->where('phone', '01055550003')->count());
        $this->assertSame($reception->id, (int) $visit->fresh()->patient_id);

        // Two files on the number in the other clinic: who is the account holder is left for the family work.
        $this->assertNull($kidA->fresh()->global_profile_id);
        $this->assertNull($kidB->fresh()->global_profile_id);
    }

    public function test_joining_a_clinic_by_code_reuses_the_reception_file(): void
    {
        $account = \Modules\Auth\Models\PatientGlobalProfile::create([
            'phone' => '01055550004', 'name' => 'سلمى', 'password' => bcrypt('secret123'), 'phone_verified_at' => now(),
        ]);
        $reception = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'سلمى', 'phone' => '01055550004']);

        $claimed = app(\App\Services\Patient\PatientAccountLinker::class)->claimClinicFile($account, (int) $this->clinic->id);
        $this->assertSame($reception->id, $claimed?->id);
        $this->assertSame($account->id, (int) $reception->fresh()->global_profile_id);

        // Two unlinked files on the number: nothing is claimed.
        $account2 = \Modules\Auth\Models\PatientGlobalProfile::create(['phone' => '01055550005', 'name' => 'أم', 'password' => bcrypt('x12345678')]);
        Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'طفل أ', 'phone' => '01055550005']);
        Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'طفل ب', 'phone' => '01055550005']);
        $this->assertNull(app(\App\Services\Patient\PatientAccountLinker::class)->claimClinicFile($account2, (int) $this->clinic->id));
    }

    public function test_booking_message_goes_only_to_a_no_app_patient_when_switched_on(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        config(['services.booking_message.enabled' => false]);
        $this->walkIn(['patient_name' => 'بدون تطبيق', 'patient_phone' => '01055550006', 'start_time' => '17:00'])->assertStatus(201);
        \Illuminate\Support\Facades\Queue::assertNothingPushed();

        config(['services.booking_message.enabled' => true, 'services.booking_message.app_link' => 'https://dlinic.tech/app']);
        $this->walkIn(['patient_name' => 'بدون تطبيق 2', 'patient_phone' => '01055550007', 'start_time' => '18:00'])->assertStatus(201);
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendBookingMessageToPatientJob::class, 1);

        $appointment = Appointment::where('patient_id', Patient::where('phone', '01055550007')->value('id'))->sole();
        $message = \App\Jobs\SendBookingMessageToPatientJob::messageFor($appointment->load(['patient', 'clinic']));
        $this->assertStringContainsString('بدون تطبيق 2', $message);
        $this->assertStringContainsString($this->clinic->name, $message);
        $this->assertStringContainsString('https://dlinic.tech/app', $message);

        // The job sends nothing to a patient who has the app (they get the in-app notification).
        $sent = [];
        $this->app->instance(\App\Services\OtpSenderService::class, new class($sent) extends \App\Services\OtpSenderService {
            public function __construct(public array &$log) {}
            public function sendMessage(string $phone, string $message, string $channel = 'whatsapp'): bool { $this->log[] = $phone; return true; }
        });
        (new \App\Jobs\SendBookingMessageToPatientJob($appointment->id))->handle();
        $this->assertSame(['01055550007'], $sent);
        Patient::whereKey($appointment->patient_id)->update(['global_profile_id' => \Modules\Auth\Models\PatientGlobalProfile::create(['phone' => '01055550007', 'name' => 'x', 'password' => bcrypt('x12345678')])->id]);
        (new \App\Jobs\SendBookingMessageToPatientJob($appointment->id))->handle();
        $this->assertSame(['01055550007'], $sent);
    }

    public function test_staff_can_create_walk_in_appointment_for_unregistered_patient(): void
    {
        $payload = [
            'patient_name' => 'الحاج محمود أحمد',
            'patient_phone' => '01199998888',
            'branch_id' => $this->branch->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '17:00',
            'notes' => 'مريض مسن حضر العيادة مباشرة بدون تطبيق',
        ];

        $response = $this->actingAs($this->secretary, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/appointments/walk-in', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
            ]);

        // Patient record should be created automatically in database
        $this->assertDatabaseHas('patients', [
            'clinic_id' => $this->clinic->id,
            'phone' => '01199998888',
            'name' => 'الحاج محمود أحمد',
        ]);

        $patient = Patient::where('phone', '01199998888')->first();
        $this->assertNotNull($patient);

        // Appointment should be created with confirmed status
        $this->assertDatabaseHas('appointments', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'branch_id' => $this->branch->id,
            'status' => 'confirmed',
            'payment_method' => 'cash',
        ]);
    }

    public function test_staff_can_mark_appointment_as_no_show(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سارة حسن',
            'phone' => '01233334444',
            'password' => bcrypt('password123'),
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::today()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->secretary, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/doctor-admin/appointments/{$appointment->id}/no-show");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertEquals('no_show', $appointment->fresh()->status);
    }

    public function test_staff_can_reschedule_appointment(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'ياسر خالد',
            'phone' => '01255556666',
            'password' => bcrypt('password123'),
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $newDate = Carbon::today()->addDays(3)->toDateString();

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/doctor-admin/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => $newDate,
                'start_time' => '14:00',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $fresh = $appointment->fresh();
        $this->assertEquals($newDate, Carbon::parse($fresh->appointment_date)->toDateString());
        $this->assertStringStartsWith('14:00', $fresh->start_time);
    }

    public function test_staff_can_cancel_appointment_with_emergency_reason(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'منى كمال',
            'phone' => '01277778888',
            'password' => bcrypt('password123'),
        ]);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/doctor-admin/appointments/{$appointment->id}/cancel", [
                'reason' => 'اعتذار طارئ للطبيب بسبب مؤتمر طبي',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $fresh = $appointment->fresh();
        $this->assertEquals('cancelled', $fresh->status);
        $this->assertStringContainsString('اعتذار طارئ للطبيب', $fresh->rejection_reason);
    }

    public function test_staff_can_preview_and_execute_cancel_day(): void
    {
        $targetDate = Carbon::today()->addDays(2)->toDateString();

        $patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض 1',
            'phone' => '01099990001',
            'password' => bcrypt('password123'),
        ]);

        $patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض 2',
            'phone' => '01099990002',
            'password' => bcrypt('password123'),
        ]);

        $apt1 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $targetDate,
            'start_time' => '15:00:00',
            'end_time' => '15:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        $apt2 = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'service_id' => $this->service->id,
            'appointment_date' => $targetDate,
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'status' => 'confirmed',
            'consultation_type' => 'clinic',
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
        ]);

        // Step 1: Preview without executing
        $previewResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/calendar/cancel-day', [
                'branch_id' => $this->branch->id,
                'date' => $targetDate,
                'confirmed' => false,
            ]);

        $previewResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'requires_confirm' => true,
                'affected_count' => 2,
            ]);

        // Mappings should still be confirmed
        $this->assertEquals('confirmed', $apt1->fresh()->status);
        $this->assertEquals('confirmed', $apt2->fresh()->status);

        // Step 2: Confirmed execution
        $executeResponse = $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/calendar/cancel-day', [
                'branch_id' => $this->branch->id,
                'date' => $targetDate,
                'confirmed' => true,
            ]);

        $executeResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'affected_count' => 2,
            ]);

        $this->assertEquals('cancelled', $apt1->fresh()->status);
        $this->assertEquals('cancelled', $apt2->fresh()->status);
    }
}
