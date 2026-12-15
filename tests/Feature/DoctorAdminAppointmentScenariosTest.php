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

        $this->enableGatedFeaturesForExistingClinics();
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

    private function scan(ClinicStaff $staff, string $code): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($staff, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson('/mobile/doctor-admin/queue/scan', ['code' => $code]);
    }

    public function test_ticket_qr_is_signed_and_a_changed_qr_fails_the_check(): void
    {
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550201'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();

        $qr = \App\Support\BookingQr::forAppointment($appointment);
        $payload = \App\Support\BookingQr::verify($qr);
        $this->assertSame($appointment->id, $payload['i']);
        $this->assertSame('أحمد', $payload['n']);

        // Same signature, data changed to another queue number: rejected.
        [$prefix, , $signature] = explode('.', $qr);
        $forgedData = rtrim(strtr(base64_encode(json_encode(array_merge($payload, ['q' => 99]), JSON_UNESCAPED_UNICODE)), '+/', '-_'), '=');
        $this->assertNull(\App\Support\BookingQr::verify("{$prefix}.{$forgedData}.{$signature}"));
        $this->assertNull(\App\Support\BookingQr::verify('DLQ1.abc.def'));
    }

    public function test_scanning_the_ticket_checks_the_patient_in_once(): void
    {
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550202'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();
        $appointment->update(['queue_status' => 'waiting', 'checked_in_at' => null]); // booked from the app: not here yet
        $qr = \App\Support\BookingQr::forAppointment($appointment);

        $this->scan($this->secretary, $qr)->assertOk()
            ->assertJsonPath('data.patient_name', 'أحمد');
        $this->assertSame('checked_in', $appointment->fresh()->queue_status);

        // Scanning again (or the offline check-in arriving later) changes nothing.
        $this->scan($this->secretary, $qr)->assertOk()->assertJsonPath('code', 'ALREADY_CHECKED_IN');

        // An older ticket with the plain booking code still works.
        $this->walkIn(['patient_name' => 'منى', 'patient_phone' => '01055550203', 'start_time' => '11:00'])->assertStatus(201);
        $second = Appointment::latest('id')->firstOrFail();
        $this->scan($this->secretary, (string) $second->booking_code)->assertOk();
        $this->assertSame('checked_in', $second->fresh()->queue_status);
    }

    public function test_scan_refuses_changed_cancelled_other_day_and_other_clinic_tickets(): void
    {
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550204'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();
        // As if booked from the app (a walk-in arrives at once): not checked in yet.
        $appointment->update(['queue_status' => 'waiting', 'checked_in_at' => null]);
        $qr = \App\Support\BookingQr::forAppointment($appointment);

        $this->scan($this->secretary, substr($qr, 0, -3).'AAA')->assertStatus(422)->assertJsonPath('code', 'QR_INVALID');

        $appointment->update(['status' => 'cancelled']);
        $this->scan($this->secretary, $qr)->assertStatus(422)->assertJsonPath('code', 'CANCELLED');

        $appointment->update(['status' => 'confirmed', 'appointment_date' => Carbon::tomorrow()->toDateString()]);
        $this->scan($this->secretary, \App\Support\BookingQr::forAppointment($appointment->fresh()))
            ->assertStatus(422)->assertJsonPath('code', 'NOT_TODAY');

        $appointment->update(['appointment_date' => Carbon::today()->toDateString(), 'clinic_id' => $this->clinic->id + 999]);
        $this->scan($this->secretary, $qr)->assertStatus(404);
        $this->assertNotSame('checked_in', Appointment::withoutGlobalScopes()->find($appointment->id)->queue_status);
    }

    public function test_offline_copy_holds_upcoming_bookings_and_the_check_in_code_only_once_approved(): void
    {
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550205'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();
        $patient = Patient::findOrFail($appointment->patient_id);

        $this->app['auth']->forgetGuards();
        $snapshot = $this->actingAs($patient, 'patient')->getJson('/mobile/offline/snapshot')->assertOk()->json();
        $this->assertSame('patient', $snapshot['kind']);
        $this->assertSame('patient:'.$patient->clinic_id.':'.$patient->id, $snapshot['identity']); // same as the layout's dlinic-identity meta
        $this->assertCount(1, $snapshot['bookings']);
        $this->assertSame($appointment->id, \App\Support\BookingQr::verify($snapshot['bookings'][0]['qr'])['i']);

        // Signed in through the app's session only (as on the phone): still their bookings.
        $this->app['auth']->forgetGuards();
        $token = \Modules\Patient\Models\Patient::withoutGlobalScopes()->findOrFail($patient->id)->createToken('mobile')->accessToken;
        $this->flushSession();
        $viaApp = $this->withSession([
            \App\Services\Mobile\MobileBrowserSession::GUARD_KEY => 'patient',
            \App\Services\Mobile\MobileBrowserSession::TOKEN_ID_KEY => $token->id,
            \App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY => $appointment->clinic_id,
            'active_clinic_id' => $appointment->clinic_id,
        ])->getJson('/mobile/offline/snapshot')->assertOk()->json();
        $this->assertSame('patient:'.$patient->clinic_id.':'.$patient->id, $viaApp['identity']);
        $this->assertCount(1, $viaApp['bookings']);
        $this->flushSession();

        $appointment->update(['status' => 'pending']);
        $pending = $this->actingAs($patient, 'patient')->getJson('/mobile/offline/snapshot')->json('bookings.0');
        $this->assertNull($pending['qr']);
        $this->assertTrue($pending['awaiting_approval']);
    }

    public function test_queue_keeps_bookings_not_arrived_apart_until_reception_marks_them_arrived(): void
    {
        // Booked at the desk for today: the patient is here.
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550208'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();
        $this->assertSame('checked_in', $appointment->queue_status);
        $this->assertNotNull($appointment->checked_in_at);

        // A booking from the app: not here yet.
        $appointment->update(['queue_status' => 'waiting', 'checked_in_at' => null]);
        $page = fn () => $this->actingAs($this->doctor, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/doctor-admin/queue-manager');
        $page()->assertOk()->assertSee('لم يصلوا بعد')->assertSee('checkInQueuePatient(', false)
            ->assertSee('id="summary-waiting-count">0<', false);

        $this->actingAs($this->secretary, 'staff')->withSession(['active_clinic_id' => $this->clinic->id])
            ->postJson("/mobile/doctor-admin/queue/{$appointment->id}/check-in")->assertOk();
        $this->assertSame('checked_in', $appointment->fresh()->queue_status);
        $page()->assertOk()->assertDontSee('لم يصلوا بعد')
            ->assertSee('id="summary-waiting-count">1<', false);
    }

    public function test_opening_the_app_signed_in_goes_straight_home_not_through_login(): void
    {
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550207'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();
        $patient = \Modules\Patient\Models\Patient::withoutGlobalScopes()->findOrFail($appointment->patient_id);
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $asPatient = fn () => $this->withSession([
            \App\Services\Mobile\MobileBrowserSession::GUARD_KEY => 'patient',
            \App\Services\Mobile\MobileBrowserSession::TOKEN_ID_KEY => $patient->createToken('mobile')->accessToken->id,
            \App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY => $appointment->clinic_id,
        ]);
        $asPatient()->get('/mobile/login')->assertRedirect(route('mobile.active-doctor'));
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $staff = \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()->findOrFail($this->secretary->id);
        $this->withSession([
            \App\Services\Mobile\MobileBrowserSession::GUARD_KEY => 'staff',
            \App\Services\Mobile\MobileBrowserSession::TOKEN_ID_KEY => $staff->createToken('mobile')->accessToken->id,
            \App\Services\Mobile\MobileBrowserSession::CLINIC_ID_KEY => $this->clinic->id,
        ])->get('/mobile/login')->assertRedirect(route('mobile.doctor-admin.dashboard'));
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        // Not signed in: the login screen.
        $this->get('/mobile/login')->assertOk();
    }

    public function test_offline_copy_holds_only_this_clinics_bookings_still_ahead(): void
    {
        $this->walkIn(['patient_name' => 'أحمد', 'patient_phone' => '01055550206'])->assertStatus(201);
        $appointment = Appointment::firstOrFail();
        $patient = Patient::findOrFail($appointment->patient_id);
        $snapshot = fn () => $this->actingAs($patient, 'patient')->getJson('/mobile/offline/snapshot')->json('bookings');
        $this->app['auth']->forgetGuards();

        Carbon::setTestNow(Carbon::today()->setTime(12, 0));
        $appointment->update(['start_time' => '10:00:00', 'end_time' => '10:30:00']);
        $this->assertCount(0, $snapshot(), 'its time is over');

        $appointment->update(['start_time' => '13:00:00', 'end_time' => '13:30:00']);
        $this->assertCount(1, $snapshot());
        $this->assertSame('13:30', $snapshot()[0]['ends']);

        $other = \App\Models\Clinic::factory()->create();
        $appointment->update(['clinic_id' => $other->id]);
        $this->assertCount(0, $snapshot(), 'another clinic');
        Carbon::setTestNow();
    }

    public function test_offline_copy_for_the_clinic_team_carries_the_key_only_for_who_can_check_in(): void
    {
        $this->actingAs($this->secretary, 'staff')->getJson('/mobile/offline/snapshot')->assertOk()
            ->assertJsonPath('kind', 'staff')
            ->assertJsonPath('staff.clinic_id', $this->clinic->id)
            ->assertJsonPath('staff.can_check_in', true)
            ->assertJsonPath('staff.qr_public_key', \App\Support\BookingQr::publicKeySpki());

        $this->app['auth']->forgetGuards();
        $this->getJson('/mobile/offline/snapshot')->assertOk()->assertJsonPath('kind', 'guest');
    }

    public function test_offline_page_lists_the_files_it_needs_to_open_with_no_internet(): void
    {
        $html = $this->get('/mobile/offline')->assertOk()->getContent();
        $this->assertStringContainsString('id="offline-page-root"', $html);
        $this->assertStringContainsString('id="offline-precache"', $html);
        $this->assertStringContainsString('/mobile-i18n/ar', $html);
    }

    public function test_today_walk_in_is_booked_even_when_the_shift_number_limit_is_reached(): void
    {
        \Modules\Appointment\Models\ClinicAppointmentSetting::updateOrCreate(
            ['clinic_id' => $this->clinic->id],
            ['is_time_slot_enabled' => false]
        );
        \App\Models\Schedule::where('clinic_id', $this->clinic->id)->update(['capacity' => 1]);

        // A booking for another day still respects the limit of 1.
        $tomorrow = Carbon::tomorrow()->toDateString();
        $this->walkIn(['patient_name' => 'سامي', 'patient_phone' => '01055550101', 'appointment_date' => $tomorrow])
            ->assertStatus(201);
        $this->walkIn(['patient_name' => 'هاني', 'patient_phone' => '01055550102', 'appointment_date' => $tomorrow])
            ->assertStatus(422);

        // Patients standing at reception today are all booked, past the limit.
        $this->walkIn(['patient_name' => 'كريم', 'patient_phone' => '01055550103'])->assertStatus(201);
        $this->walkIn(['patient_name' => 'نادر', 'patient_phone' => '01055550104'])->assertStatus(201);
        $this->assertSame(2, Appointment::whereDate('appointment_date', Carbon::today())->count());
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

        // Reception is asked first: the number may have been typed wrong or belong to someone else now.
        $this->walkIn(['patient_name' => 'منى', 'patient_phone' => '01055550002', 'start_time' => '17:00'])
            ->assertStatus(409)->assertJsonPath('code', 'PHONE_HAS_APP_ACCOUNT')->assertJsonPath('data.account.name', 'منى من عيادة أخرى');
        $this->assertSame(0, Patient::where('phone', '01055550002')->count());
        $this->walkIn(['patient_name' => 'منى', 'patient_phone' => '01055550002', 'start_time' => '17:00', 'link_account' => true])->assertStatus(201);
        $file = Patient::where('clinic_id', $this->clinic->id)->where('phone', '01055550002')->sole();
        $this->assertSame($account->id, (int) $file->global_profile_id, 'the new clinic file belongs to her app account');

        // A second person on her number (her child) is a separate file, not her account.
        $this->walkIn(['patient_name' => 'ابنها', 'patient_phone' => '01055550002', 'start_time' => '18:00', 'new_patient' => true])->assertStatus(201);
        $child = Patient::where('clinic_id', $this->clinic->id)->where('name', 'ابنها')->sole();
        $this->assertNull($child->global_profile_id);
    }

    public function test_sign_up_links_the_reception_file_and_leaves_shared_phone_files(): void
    {
        $reception = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'محمود', 'phone' => '01055550003', 'age' => 66, 'phone_verified_at' => now()]);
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
            'phone' => '01055550004', 'name' => 'سلمى محمد', 'birth_date' => '1990-05-05', 'password' => bcrypt('secret123'), 'phone_verified_at' => now(),
        ]);
        $reception = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'سلمى', 'phone' => '01055550004', 'age' => 36]);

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

    private function registerWithOtp(string $phone, array $data): array
    {
        \Illuminate\Support\Facades\Cache::put("register_temp_{$this->clinic->id}_{$phone}", $data + [
            'phone' => $phone, 'password_hash' => bcrypt('secret123'), 'clinic_id' => $this->clinic->id,
        ], 600);
        \App\Models\PatientOtp::create([
            'clinic_id' => $this->clinic->id, 'phone' => $phone, 'code' => '998877',
            'purpose' => 'registration', 'is_used' => false, 'expires_at' => now()->addMinutes(5),
        ]);

        return app(\App\Services\Auth\UnifiedAuthService::class)->patientRegisterStep2($phone, '998877', $this->clinic->id);
    }

    public function test_a_sold_number_does_not_hand_over_the_old_owners_file(): void
    {
        $oldOwner = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'أحمد', 'phone' => '01055550010', 'age' => 30]);

        $result = $this->registerWithOtp('01055550010', ['name' => 'كريم سامي فؤاد عادل', 'birth_date' => '2001-02-02', 'gender' => 'male']);
        $this->assertTrue($result['success']);

        $this->assertNull($oldOwner->fresh()->global_profile_id, 'a different person on the same number gets nothing');
        $this->assertNotSame($oldOwner->id, (int) $result['user']->id);
    }

    public function test_sign_up_with_national_id_links_the_file_even_after_a_phone_change(): void
    {
        $fileWithId = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'هدى', 'phone' => '01055550011']
            + Patient::identityAttributes('national_id', '29005150123461'));

        $result = $this->registerWithOtp('01055550012', [
            'name' => 'هدى علي حسن محمود', 'birth_date' => '1990-05-15', 'gender' => 'female',
            'id_document_type' => 'national_id', 'national_id_encrypted' => \Illuminate\Support\Facades\Crypt::encryptString('29005150123461'),
        ]);
        $this->assertTrue($result['success']);
        $fresh = $fileWithId->fresh();
        $this->assertSame($fileWithId->id, (int) $result['user']->id);
        $this->assertNotNull($fresh->global_profile_id);
        $this->assertSame('01055550012', $fresh->phone, 'the verified new number replaces the old one');
    }

    public function test_walk_in_child_without_phone_and_adult_needs_one(): void
    {
        $this->walkIn(['patient_name' => 'مالك', 'patient_age' => 8, 'start_time' => '17:00'])->assertStatus(201);
        $child = Patient::where('name', 'مالك')->sole();
        $this->assertNull($child->phone);
        $this->assertSame(8, (int) $child->age);

        $this->walkIn(['patient_name' => 'بالغ', 'patient_age' => 30, 'start_time' => '18:00'])->assertStatus(422);
        $this->walkIn(['patient_name' => 'بدون سن', 'start_time' => '18:00'])->assertStatus(422);
    }

    public function test_walk_in_national_id_is_checked_stored_encrypted_and_not_duplicated(): void
    {
        $this->walkIn(['patient_name' => 'خطأ', 'patient_phone' => '01055550013', 'national_id' => '29013450123451', 'start_time' => '17:00'])
            ->assertStatus(422);

        // A child with a birth-certificate number and no phone: age, birth date and gender come from it.
        $this->walkIn(['patient_name' => 'ليلى', 'national_id' => '٣١٨٠٣١٠٢١٠٠١٢٣', 'start_time' => '17:00'])->assertStatus(201);
        $kid = Patient::where('name', 'ليلى')->sole();
        $this->assertSame('2018-03-10', $kid->birth_date->toDateString());
        $this->assertSame('female', $kid->gender);
        $this->assertSame('31803102100123', $kid->national_id);
        $raw = \Illuminate\Support\Facades\DB::connection($kid->getConnectionName())->table('patients')->where('id', $kid->id)->value('national_id');
        $this->assertStringNotContainsString('31803102100123', (string) $raw, 'stored encrypted');
        $this->assertArrayNotHasKey('national_id', $kid->toArray());

        $this->walkIn(['patient_name' => 'ليلى تاني', 'patient_phone' => '01055550014', 'national_id' => '31803102100123', 'start_time' => '18:00'])
            ->assertStatus(409)->assertJsonPath('code', 'NATIONAL_ID_EXISTS')->assertJsonPath('data.patients.0.id', $kid->id);
    }

    public function test_walk_in_number_now_belongs_to_someone_else(): void
    {
        $old = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'صاحب الرقم القديم', 'phone' => '01055550015']);

        $this->walkIn(['patient_name' => 'صاحب الرقم الجديد', 'patient_phone' => '01055550015', 'start_time' => '17:00', 'new_patient' => 'number_moved'])
            ->assertStatus(201);

        $old->refresh();
        $this->assertNull($old->phone, 'the old file no longer carries the number');
        $this->assertSame('01055550015', $old->notes['old_phone'] ?? null);
        $this->assertSame(1, Patient::where('phone', '01055550015')->count());
    }

    public function test_walk_in_with_the_national_id_of_an_app_account_links_without_asking(): void
    {
        $account = \Modules\Auth\Models\PatientGlobalProfile::create([
            'phone' => '01055550016', 'name' => 'سامح', 'password' => bcrypt('secret123'),
        ] + \Modules\Auth\Models\PatientGlobalProfile::identityAttributes('national_id', '29005150123451'));

        $this->walkIn(['patient_name' => 'سامح', 'patient_phone' => '01055550016', 'national_id' => '29005150123451', 'start_time' => '17:00'])
            ->assertStatus(201);
        $this->assertSame($account->id, (int) Patient::where('name', 'سامح')->value('global_profile_id'));

        // Same phone, different ID: someone else, not linked and not asked about.
        \Modules\Auth\Models\PatientGlobalProfile::create(['phone' => '01055550017', 'name' => 'x', 'password' => bcrypt('secret123')]
            + \Modules\Auth\Models\PatientGlobalProfile::identityAttributes('national_id', '29005150123461'));
        $this->walkIn(['patient_name' => 'آخر', 'patient_phone' => '01055550017', 'national_id' => '28001010112342', 'start_time' => '18:00'])
            ->assertStatus(201);
        $this->assertNull(Patient::where('name', 'آخر')->value('global_profile_id'));
    }

    public function test_sign_up_requires_national_id_four_part_name_and_one_account_per_id(): void
    {
        $this->withoutMiddleware([\Illuminate\Routing\Middleware\ThrottleRequests::class, \Illuminate\Routing\Middleware\ThrottleRequestsWithRedis::class]);
        $base = [
            'phone' => '01055550020', 'password' => 'secret123', 'password_confirmation' => 'secret123',
            'terms_accepted' => true, 'id_document_type' => 'national_id',
        ];
        $this->postJson('/api/v1/auth/patient-register-step1', $base + ['name' => 'محمد أحمد'])
            ->assertStatus(422)->assertJsonValidationErrors(['national_id']);
        $this->postJson('/api/v1/auth/patient-register-step1', $base + ['name' => 'محمد أحمد', 'national_id' => '29005150123451'])
            ->assertStatus(422)->assertJsonValidationErrors(['name']);
        $this->postJson('/api/v1/auth/patient-register-step1', $base + ['name' => 'محمد أحمد محمود علي', 'national_id' => '29005150123451', 'birth_date' => '1991-01-01'])
            ->assertStatus(422)->assertJsonValidationErrors(['birth_date']);
        $this->postJson('/api/v1/auth/patient-register-step1', $base + ['name' => 'محمد أحمد محمود علي', 'national_id' => '29005150123451', 'gender' => 'female'])
            ->assertStatus(422)->assertJsonValidationErrors(['gender']);

        $this->postJson('/api/v1/auth/patient-register-step1', $base + ['name' => 'محمد أحمد محمود علي', 'national_id' => '29005150123451'])
            ->assertOk();
        $cached = \Illuminate\Support\Facades\Cache::get('register_temp_01055550020');
        $this->assertSame('1990-05-15', $cached['birth_date']);
        $this->assertSame('male', $cached['gender']);
        $this->assertStringNotContainsString('29005150123451', json_encode($cached));

        \Modules\Auth\Models\PatientGlobalProfile::create(['phone' => '01055550021', 'name' => 'y', 'password' => bcrypt('secret123')]
            + \Modules\Auth\Models\PatientGlobalProfile::identityAttributes('national_id', '29005150123461'));
        $this->postJson('/api/v1/auth/patient-register-step1', array_merge($base, ['phone' => '01055550022', 'name' => 'منى أحمد محمود علي', 'national_id' => '29005150123461']))
            ->assertStatus(400)->assertJsonPath('error_code', 'NATIONAL_ID_ALREADY_REGISTERED');

        // Non-Egyptian: passport, two names, birth date typed.
        $this->postJson('/api/v1/auth/patient-register-step1', array_merge($base, ['phone' => '01055550023', 'name' => 'John Smith', 'id_document_type' => 'passport', 'national_id' => 'A1234567', 'birth_date' => '1985-03-03']))
            ->assertOk();
    }

    public function test_new_account_keeps_the_device_theme_and_language(): void
    {
        $this->withoutMiddleware([\Illuminate\Routing\Middleware\ThrottleRequests::class]);
        \Illuminate\Support\Facades\Cache::put('register_temp_01055550030', [
            'name' => 'رامي سمير عادل فؤاد', 'phone' => '01055550030', 'password_hash' => bcrypt('secret123'), 'clinic_id' => null,
        ], 600);
        \App\Models\PatientOtp::create(['clinic_id' => null, 'phone' => '01055550030', 'code' => '998877', 'purpose' => 'registration', 'is_used' => false, 'expires_at' => now()->addMinutes(5)]);

        $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => '01055550030', 'otp_code' => '998877', 'locale' => 'en', 'theme_mode' => 'dark',
        ])->assertOk();

        $account = \Modules\Auth\Models\PatientGlobalProfile::where('phone', '01055550030')->sole();
        $this->assertSame('dark', $account->theme_mode);
        $this->assertSame('en', $account->locale);
    }

    public function test_national_id_rules(): void
    {
        $id = \App\Support\NationalId::parse('29005150123451');
        $this->assertSame('1990-05-15', $id['birth_date']->toDateString());
        $this->assertSame('male', $id['gender']);
        $this->assertSame('female', \App\Support\NationalId::parse('29005150123461')['gender']);
        $this->assertNull(\App\Support\NationalId::parse('29002300123451'), 'no 30 February');
        $this->assertNull(\App\Support\NationalId::parse('29005159923451'), 'unknown governorate');
        $this->assertNull(\App\Support\NationalId::parse('39905150123451'), 'future birth date');
        $this->assertNull(\App\Support\NationalId::parse('2900515012345'), '13 digits');
        $this->assertSame('••••••••••3451', \App\Support\NationalId::mask('29005150123451'));
        $this->assertTrue(\App\Support\NationalId::firstNamesMatch('أحمد علي', 'احمد'));
        $this->assertTrue(\App\Support\NationalId::firstNamesMatch('عبد الله محمد', 'عبدالله'));
        $this->assertFalse(\App\Support\NationalId::firstNamesMatch('أحمد', 'كريم'));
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
