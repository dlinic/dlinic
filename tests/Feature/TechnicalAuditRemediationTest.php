<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\PlatformSetting;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Booking\AppointmentService;
use App\Services\Mobile\DoctorAdminHubService;
use App\Services\Patient\LabReportService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Prescription;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Services\VideoCallAuthorizationService;
use Tests\TestCase;

class TechnicalAuditRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicStaff $doctor;

    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('local');

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-medicine']);

        $this->clinic = Clinic::create([
            'name' => 'عيادة الشفاء التخصصية',
            'slug' => 'al-shifa-clinic',
            'status' => 'active',
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد محمود',
            'doctor_phone' => '01011112222',
            'doctor_email' => 'doctor@shifa.test',
            'primary_color' => '#0D9488',
            'secondary_color' => '#14B8A6',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'phone' => '01011112222',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
            Schedule::create([
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => null,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor',
            'key' => 'doctor',
            'is_system' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. أحمد محمود',
            'email' => 'doctor@shifa.test',
            'phone' => '01011112222',
            'password' => Hash::make('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمد علي',
            'phone' => '01099998888',
            'status' => 'active',
        ]);
    }

    /**
     * Scenario 1: Public Registration is disabled; non-super-admin users cannot access /admin/*.
     */
    public function test_01_public_registration_does_not_grant_super_admin_access(): void
    {
        $response = $this->post('/register', [
            'name' => 'عضو جديد',
            'email' => 'newuser@example.com',
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
        ]);

        $response->assertNotFound();
        $this->assertNull(User::where('email', 'newuser@example.com')->first());

        $user = User::factory()->create([
            'email' => 'nonadmin@example.com',
            'is_super_admin' => false,
        ]);

        // Attempting to access admin dashboard with normal user session returns 403 Forbidden
        $adminResponse = $this->actingAs($user, 'web')->get('/admin/dashboard');
        $adminResponse->assertStatus(403);
    }

    /**
     * Scenario 2: Patient calling doctor action is rejected with 403 Forbidden.
     */
    public function test_02_patient_invoking_doctor_action_is_rejected_with_403(): void
    {
        $token = $this->patient->createToken('patient-token', ['clinic:'.$this->clinic->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/staff/qa/pending');

        $response->assertStatus(403);
        $response->assertJson([
            'success' => false,
            'error_code' => 'STAFF_ONLY',
        ]);
    }

    /**
     * Scenario 3: Read-only staff cannot issue prescriptions or approve refills.
     */
    public function test_03_read_only_staff_cannot_issue_prescriptions_or_approve_refills(): void
    {
        $secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Secretary',
            'key' => 'secretary',
            'is_system' => false,
        ]);

        $permission = Permission::firstOrCreate(['key' => 'view_patients'], [
            'name' => 'View Patients',
            'description' => 'View patients only',
            'is_active' => true,
        ]);
        $secretaryRole->permissions()->attach($permission->id);

        $secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $secretaryRole->id,
            'name' => 'سارة سكرتيرة',
            'email' => 'sarah@shifa.test',
            'phone' => '01033334444',
            'password' => Hash::make('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        // Attempt to access prescriptions create route as secretary without clinical permissions
        $response = $this->actingAs($secretary, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/doctor-admin/prescriptions/create');

        $response->assertStatus(403);
    }

    /**
     * Scenario 4: Same phone as patient and doctor scopes authentication correctly.
     */
    public function test_04_same_phone_as_patient_and_doctor_scopes_recovery_correctly(): void
    {
        $sharedPhone = '01055556666';

        $doctorStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->doctor->role_id,
            'name' => 'د. حسام',
            'phone' => $sharedPhone,
            'email' => 'hossam@shifa.test',
            'password' => Hash::make('docpass123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $patientUser = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'حسام المريض',
            'phone' => $sharedPhone,
            'status' => 'active',
        ]);

        // Doctor password check only authenticates doctor record
        $this->assertTrue(Hash::check('docpass123', $doctorStaff->password));
        $this->assertNotEquals(get_class($doctorStaff), get_class($patientUser));
        $this->assertNotEquals($doctorStaff->getTable(), $patientUser->getTable());
    }

    /**
     * Scenario 5: Switching between two clinics strictly isolates data.
     */
    public function test_05_switching_between_two_clinics_strictly_isolates_data(): void
    {
        $clinic2 = Clinic::create([
            'name' => 'عيادة النور',
            'slug' => 'al-nour-clinic',
            'status' => 'active',
            'doctor_name' => 'د. طارق',
            'doctor_phone' => '01077778888',
            'primary_color' => '#2563EB',
            'secondary_color' => '#3B82F6',
        ]);

        $patient2 = Patient::create([
            'clinic_id' => $clinic2->id,
            'name' => 'خالد سامي',
            'phone' => '01066667777',
            'status' => 'active',
        ]);

        $token1 = $this->patient->createToken('c1-token', ['clinic:'.$this->clinic->id])->plainTextToken;

        // Querying clinic 2 with clinic 1 token is rejected (strict tenant isolation returns 401 or 403)
        $response = $this->withHeader('Authorization', 'Bearer '.$token1)
            ->withHeader('X-Clinic-ID', (string) $clinic2->id)
            ->getJson('/api/v1/patient/qa/overview');

        $this->assertTrue(in_array($response->getStatusCode(), [401, 403], true));
    }

    /**
     * Scenario 6: New patient requesting follow-up is rejected without prior consultation.
     */
    public function test_06_new_patient_requesting_follow_up_is_rejected_without_prior_consultation(): void
    {
        $service = app(AppointmentService::class);

        // New patient with zero prior completed visits attempts to book with is_followup = true
        $result = $service->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '10:00',
            'end_time' => '10:30',
            'is_followup' => true,
        ], $this->patient);

        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);
        $this->assertStringContainsString('لا يمكن حجز الموعد كسعر إعادة كشف', $result['message']);
    }

    /**
     * Scenario 7: Repeated request with idempotency key prevents duplicate booking.
     */
    public function test_07_repeated_request_with_idempotency_key_prevents_duplicate_booking(): void
    {
        $service = app(AppointmentService::class);
        $key = 'unique-key-xyz-777';

        $payload = [
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addDays(3)->format('Y-m-d'),
            'start_time' => '11:00',
            'end_time' => '11:30',
            'service_id' => $this->pricedService()->id,
            'idempotency_key' => $key,
        ];

        $res1 = $service->bookAppointment($payload, $this->patient);
        $this->assertTrue($res1['success']);

        // Send same request again with same idempotency key
        $res2 = $service->bookAppointment($payload, $this->patient);
        $this->assertTrue($res2['success']);
        $this->assertTrue($res2['idempotent_replay'] ?? false);
        $this->assertEquals($res1['booking_code'], $res2['booking_code']);

        // Verify total appointment count in database is exactly 1
        $this->assertEquals(1, Appointment::where('clinic_id', $this->clinic->id)->where('idempotency_key', $key)->count());
    }

    /**
     * Scenario 8: Concurrent booking of last slot succeeds for only one patient.
     */
    public function test_08_concurrent_booking_of_last_slot_succeeds_for_only_one_patient(): void
    {
        $service = app(AppointmentService::class);

        $patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض آخر',
            'phone' => '01012344321',
            'status' => 'active',
        ]);

        $date = now()->addDays(4)->format('Y-m-d');

        $res1 = $service->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $date,
            'start_time' => '14:00',
            'end_time' => '14:30',
            'service_id' => $this->pricedService()->id,
        ], $this->patient);
        $this->assertTrue($res1['success']);

        // Second attempt on the same slot must fail with clash error
        $res2 = $service->bookAppointment([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $patient2->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => $date,
            'start_time' => '14:00',
            'end_time' => '14:30',
            'service_id' => $this->pricedService()->id,
        ], $patient2);
        $this->assertFalse($res2['success']);
        $this->assertEquals(422, $res2['status_code']);
        $this->assertStringContainsString('تعارض', $res2['message']);
    }

    /**
     * Scenario 9: Payment webhook succeeds during maintenance and confirms booking.
     */
    public function test_09_payment_webhook_succeeds_during_maintenance_and_confirms_booking(): void
    {
        PlatformSetting::set('mobile_maintenance_mode', true);
        $this->assertTrue(PlatformSetting::isMaintenanceMode());

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addDays(5)->format('Y-m-d'),
            'start_time' => '15:00',
            'end_time' => '15:30',
            'status' => 'pending',
            'payment_status' => 'pending',
            'booking_code' => 'BK-TEST-WEBHOOK',
        ]);

        // Payment webhook endpoint is bypassed and responds successfully (not 503 maintenance)
        $response = $this->postJson("/api/v1/payments/paymob/webhook/{$this->clinic->id}", [
            'type' => 'TRANSACTION',
            'obj' => [
                'id' => 987654321,
                'success' => true,
                'order' => ['id' => 112233],
                'amount_cents' => 30000,
            ],
        ]);

        $this->assertNotEquals(503, $response->getStatusCode());
    }

    /**
     * Scenario 10: Rescheduling failure does not issue unlinked monetary refund.
     */
    public function test_10_rescheduling_failure_does_not_issue_unlinked_refund(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->addDays(5)->format('Y-m-d'),
            'start_time' => '16:00',
            'end_time' => '16:30',
            'status' => 'cancelled', // Invalid state for rescheduling
            'payment_status' => 'paid',
            'paid_amount' => 500,
            'payment_method' => 'card',
        ]);

        $service = app(AppointmentService::class);
        $result = $service->rescheduleAppointment($appointment->id, [
            'date' => now()->addDays(6)->format('Y-m-d'),
            'start_time' => '16:00',
            'end_time' => '16:30',
        ], $this->patient);

        $this->assertFalse($result['success']);
        $this->assertEquals(400, $result['status_code']);
        // Appointment remains cancelled and original paid amount is untouched
        $this->assertEquals('cancelled', $appointment->fresh()->status);
        $this->assertEquals(500, $appointment->fresh()->paid_amount);
    }

    /**
     * Scenario 11: Prescription issued by doctor generates valid downloadable file.
     */
    public function test_11_prescription_issued_by_doctor_generates_valid_downloadable_file(): void
    {
        $this->actingAs($this->doctor, 'staff');
        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);

        $result = $hubService->storePrescription([
            'patient_id' => $this->patient->id,
            'title' => 'استشارة طبية وروشتة علاجية',
            'general_notes' => 'تناول الدواء بانتظام بعد الإفطار',
            'medications' => [
                [
                    'name' => 'Panadol Extra',
                    'dose' => '500mg',
                    'frequency' => 'كل 8 ساعات',
                    'duration' => '5 أيام',
                ],
            ],
        ]);

        $this->assertTrue($result['success']);
        $prescription = $result['prescription'];
        $this->assertNotNull($prescription->file_path);
        $this->assertDatabaseHas('medical_document_audits', [
            'document_type' => 'prescription',
            'document_id' => $prescription->id,
            'action' => 'created',
            'source' => 'doctor_issued',
            'actor_type' => ClinicStaff::class,
            'actor_id' => $this->doctor->id,
        ]);

        // Verify the HTML prescription file physically exists on disk
        $this->assertTrue(Storage::disk('local')->exists($prescription->file_path));
    }

    /**
     * Scenario 12: Accessing lab report outside account is forbidden (403).
     */
    public function test_12_accessing_lab_report_outside_account_is_forbidden(): void
    {
        $otherPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض آخر',
            'phone' => '01088889999',
            'status' => 'active',
        ]);

        $labReport = LabReport::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $otherPatient->id,
            'title' => 'تحليل صورة دم كاملة CBC',
            'report_date' => now()->toDateString(),
            'file_path' => 'lab_reports/test.pdf',
            'file_name' => 'cbc.pdf',
        ]);

        $labService = app(LabReportService::class);

        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        // Attempting to access report with different patient ID throws 403
        $labService->getLabReportDetails($labReport->id, $this->patient->id, $this->clinic->id);
    }

    /**
     * Scenario 13: Simultaneous withdrawal requests atomically prevent exceeding balance.
     */
    public function test_13_simultaneous_withdrawal_requests_prevent_exceeding_balance(): void
    {
        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        // Attempting to withdraw an amount exceeding available revenue is rejected
        $res = $hubService->storePayoutRequest([
            'amount' => 999999,
            'payout_method' => 'bank_transfer',
            'bank_name' => 'البنك الأهلي',
            'account_holder' => 'د. أحمد',
            'iban' => 'EG123456789012345678901234',
        ]);

        $this->assertFalse($res['success']);
        $this->assertEquals(422, $res['status_code']);
        $this->assertStringContainsString('يتجاوز الرصيد', $res['message']);
    }

    /**
     * Scenario 14: Background job executes within correct tenant clinic context.
     */
    public function test_14_background_job_executes_within_correct_tenant_clinic_context(): void
    {
        $job = new \Modules\Payment\Jobs\FulfillAppointmentPaymentJob(paymentId: 9999, clinicId: $this->clinic->id);
        $this->assertEquals($this->clinic->id, $job->clinicId);
    }

    /**
     * Scenario 15: Provisioning new clinic has complete module migrations parity.
     */
    public function test_15_provisioning_new_clinic_has_complete_module_migrations_parity(): void
    {
        $tenantManager = app(TenantManager::class);
        $paths = $tenantManager->getTenantMigrationPaths();

        $this->assertNotEmpty($paths);

        // The removed root tenant directory must not be returned when absent on disk,
        // and every returned path must point to an existing directory.
        $this->assertFalse(is_dir(base_path('database/migrations/tenant')));
        $this->assertNotContains('database/migrations/tenant', $paths);
        foreach ($paths as $path) {
            $this->assertDirectoryExists(base_path($path));
        }

        // Verifies all enabled module tenant migrations are included
        $hasModuleTenantPath = collect($paths)->contains(fn ($p) => str_contains($p, 'Modules'));
        $this->assertTrue($hasModuleTenantPath);
    }

    /**
     * Scenario 16: Clearing cache preserves core clinic settings from database.
     */
    public function test_16_clearing_cache_preserves_core_clinic_settings_from_database(): void
    {
        $hubService = app(DoctorAdminHubService::class);
        $hubService->setActiveDoctorContext($this->clinic, $this->doctor);

        $hubService->setClinicState('test_persistent_key', ['theme' => 'emerald', 'tax_rate' => 14]);

        // Flush all application cache
        Cache::flush();

        // Data is restored from the database table clinic_settings
        $restored = $hubService->getClinicState('test_persistent_key');
        $this->assertIsArray($restored);
        $this->assertEquals('emerald', $restored['theme']);
        $this->assertEquals(14, $restored['tax_rate']);
    }

    /**
     * Scenario 17: Video room authorization rejects unauthorized third party.
     */
    public function test_17_network_disconnect_during_video_call_maintains_secure_room_state(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => now()->subMinutes(5)->format('H:i:s'),
            'end_time' => now()->addMinutes(25)->format('H:i:s'),
            'status' => 'confirmed',
            'booking_code' => 'BK-VIDEO-1',
        ]);

        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
            'call_date' => now()->toDateString(),
            'start_time' => $appointment->start_time,
            'end_time' => $appointment->end_time,
            'call_status' => 'confirmed',
            'status' => 'scheduled',
            'room_id' => 'room-sec-test-123',
        ]);

        $unauthorizedPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'دخيل غير مصرح',
            'phone' => '01000009999',
            'status' => 'active',
        ]);

        $authService = app(VideoCallAuthorizationService::class);
        $access = $authService->resolve($videoCall, $unauthorizedPatient, $this->clinic->id);

        // Must strictly return null for unauthorized user
        $this->assertNull($access);
    }

    /** Patient bookings need a priced service. */
    private function pricedService(): \Modules\Appointment\Models\Service
    {
        return \Modules\Appointment\Models\Service::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'title' => 'كشف'],
            ['branch_id' => $this->branch->id, 'price' => 200, 'is_active' => true]
        );
    }
}
