<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdversarialSection1And2AuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected Branch $branch1;

    protected Branch $branch2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Patient $patient1;

    protected Patient $patient2;

    protected Service $service1;

    protected string $patient1Token;

    protected string $patient2Token;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create(['name' => 'طب عام', 'is_active' => true]);

        // Clinic 1
        $this->clinic1 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل',
            'doctor_name' => 'د. حسام عادل',
            'doctor_phone' => '01011112222',
            'primary_color' => '#1e3a8a',
            'slug' => 'hope-clinic',
            'status' => 'active',
        ]);
        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'فرع سموحة',
            'phone' => '035441122',
            'address' => 'الإسكندرية',
            'status' => 'active',
        ]);
        $role1 = Role::create(['clinic_id' => $this->clinic1->id, 'name' => 'طبيب', 'is_default' => true]);
        $this->doctor1 = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $role1->id,
            'name' => 'د. حسام عادل',
            'phone' => '01011112222',
            'password' => bcrypt('Secret123!'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);
        $this->service1 = Service::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'title' => 'كشف أطفال',
            'price' => 200.00,
            'is_active' => true,
        ]);

        $chatFeature = \App\Models\Feature::firstOrCreate(['key' => 'medical-chat'], [
            'name' => 'المحادثات الطبية',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        $bookingFeature = \App\Models\Feature::firstOrCreate(['key' => 'online-booking'], [
            'name' => 'الحجز الإلكتروني',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        $videoFeature = \App\Models\Feature::firstOrCreate(['key' => 'video-consultations'], [
            'name' => 'الاستشارات المرئية',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        foreach ([$chatFeature, $bookingFeature, $videoFeature] as $feat) {
            \App\Models\ClinicFeature::firstOrCreate([
                'clinic_id' => $this->clinic1->id,
                'feature_id' => $feat->id,
            ], [
                'price' => 0,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }

        // Clinic 2 (Separate tenant)
        $this->clinic2 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور',
            'doctor_name' => 'د. كريم سامي',
            'doctor_phone' => '01033334444',
            'primary_color' => '#059669',
            'slug' => 'nour-clinic',
            'status' => 'active',
        ]);
        $this->branch2 = Branch::create([
            'clinic_id' => $this->clinic2->id,
            'name' => 'فرع المعادي',
            'phone' => '022334455',
            'address' => 'القاهرة',
            'status' => 'active',
        ]);
        $role2 = Role::create(['clinic_id' => $this->clinic2->id, 'name' => 'طبيب', 'is_default' => true]);
        $this->doctor2 = ClinicStaff::create([
            'clinic_id' => $this->clinic2->id,
            'role_id' => $role2->id,
            'name' => 'د. كريم سامي',
            'phone' => '01033334444',
            'password' => bcrypt('Secret123!'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        // Schedules
        foreach (['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'] as $day) {
            Schedule::create([
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'day_of_week' => $day,
                'start_time' => '08:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }

        // Patients
        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'محمد أحمد',
            'phone' => '01099887766',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);
        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'سارة علي',
            'phone' => '01122334455',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
        ]);

        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:'.$this->clinic1->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:'.$this->clinic1->id])->plainTextToken;
    }

    /**
     * ADVERSARIAL TEST 1: IDOR Attack on Appointment Cancellation
     * Can Patient 2 cancel Patient 1's appointment?
     */
    public function test_idor_rejection_patient_cannot_cancel_another_patients_appointment(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // Patient 2 attempts to cancel Patient 1's appointment
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'هجوم خبيث لإلغاء موعد مريض آخر',
            ]);

        // Must strictly reject with 403 or 404
        $this->assertContains($response->status(), [403, 404], "IDOR vulnerability: Patient 2 was able to access or cancel Patient 1's appointment!");

        // Assert appointment is still confirmed in database
        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    /**
     * ADVERSARIAL TEST 2: IDOR Attack on Rescheduling
     * Can Patient 2 reschedule Patient 1's appointment?
     */
    public function test_idor_rejection_patient_cannot_reschedule_another_patients_appointment(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'appointment_date' => $tomorrow,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'confirmed',
        ]);

        // Patient 2 attempts to reschedule Patient 1's appointment
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->postJson("/api/v1/appointments/{$appointment->id}/reschedule", [
                'appointment_date' => $tomorrow,
                'start_time' => '14:00',
                'end_time' => '14:30',
                'reason' => 'هجوم تعديل موعد',
            ]);

        $this->assertContains($response->status(), [403, 404], "IDOR vulnerability: Patient 2 was able to reschedule Patient 1's appointment!");
        $this->assertEquals('10:00:00', $appointment->fresh()->start_time);
    }

    /**
     * ADVERSARIAL TEST 3: State Machine Violation
     * Can an already completed appointment be cancelled?
     */
    public function test_state_machine_completed_appointment_cannot_be_cancelled(): void
    {
        $yesterday = Carbon::yesterday()->format('Y-m-d');
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'appointment_date' => $yesterday,
            'start_time' => '10:00:00',
            'end_time' => '10:30:00',
            'status' => 'completed',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson("/api/v1/appointments/{$appointment->id}/cancel", [
                'reason' => 'محاولة إلغاء كشف مكتمل بالفعل',
            ]);

        // Must reject state reversal on completed appointment
        $this->assertNotEquals(200, $response->status(), 'State-machine violation: Completed appointment was transitioned to cancelled!');
        $this->assertEquals('completed', $appointment->fresh()->status);
    }

    /**
     * ADVERSARIAL TEST 4: Cross-Tenant Booking Injection
     * Can a user book an appointment pointing to a branch or doctor from another clinic?
     */
    public function test_cross_tenant_branch_mismatch_is_rejected(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        // Patient 1 books with doctor from Clinic 1, but branch_id from Clinic 2!
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch2->id, // Clinic 2!
                'clinic_staff_id' => $this->doctor1->id, // Clinic 1!
                'appointment_date' => $tomorrow,
                'start_time' => '11:00',
                'end_time' => '11:30',
                'service_id' => $this->service1->id,
            ]);

        $this->assertContains($response->status(), [422, 403, 404], 'Cross-tenant boundary violation: Branch of Clinic 2 accepted for Clinic 1 appointment!');
    }

    /**
     * ADVERSARIAL TEST 5: Booking in the Past
     */
    public function test_booking_in_the_past_is_rejected(): void
    {
        $pastDate = Carbon::yesterday()->format('Y-m-d');

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch1->id,
                'clinic_staff_id' => $this->doctor1->id,
                'appointment_date' => $pastDate,
                'start_time' => '10:00',
                'end_time' => '10:30',
                'service_id' => $this->service1->id,
            ]);

        $response->assertStatus(422);
    }

    /**
     * ADVERSARIAL TEST 6: Telehealth Chat Malicious File Upload (Remote Code Execution / Script Injection)
     */
    public function test_chat_attachment_rejects_executable_files(): void
    {
        Storage::fake('public');

        $phpPayload = UploadedFile::fake()->create('exploit.php', 100, 'application/x-php');

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->postJson('/mobile/telehealth/chat/send', [
                'attachment' => $phpPayload,
                'type' => 'attachment',
            ]);

        $this->assertContains($response->status(), [422, 403], 'Critical Security Risk: .php file was accepted in chat attachment!');
    }

    /**
     * ADVERSARIAL TEST 7: Open Redirect Vulnerability via return_to
     */
    public function test_open_redirect_detection_on_return_to_parameter(): void
    {
        // Testing malicious external targets
        $maliciousUrls = [
            'https://attacker-evil-site.com',
            '//attacker-evil-site.com',
            'javascript:alert(1)',
        ];

        foreach ($maliciousUrls as $evilUrl) {
            $response = $this->get('/mobile/login?return_to='.urlencode($evilUrl));
            $response->assertStatus(200);

            // Check if backend or view sanitizes or reflects unsafe URLs
            $content = $response->getContent();
            // If the view prints the evil URL directly without escaping or validation, flag it
            if (str_contains($content, 'href="'.$evilUrl.'"')) {
                $this->fail("Open Redirect Vulnerability: External URL {$evilUrl} rendered as active link target!");
            }
            if (str_contains($content, urlencode($evilUrl))) {
                $this->fail("Open Redirect Vulnerability: External URL {$evilUrl} forwarded in registration link!");
            }
        }
    }

    /**
     * ADVERSARIAL TEST 8: Middleware enforces internal relative return_to path
     */
    public function test_ensure_mobile_patient_access_generates_safe_relative_return_to(): void
    {
        $this->app->detectEnvironment(fn () => 'production');

        $response = $this->withHeader('X-Native-App', '1')->get('/mobile/telehealth/chat?clinic_id='.$this->clinic1->id);
        $response->assertRedirect();

        $targetUrl = $response->headers->get('Location');
        $this->assertNotNull($targetUrl);

        $parsedTarget = parse_url($targetUrl);
        parse_str($parsedTarget['query'] ?? '', $queryParams);

        $this->assertArrayHasKey('return_to', $queryParams);
        $returnTo = $queryParams['return_to'];

        // Must start with internal /mobile/ path and not full protocol or scheme
        $this->assertStringStartsWith('/mobile/', $returnTo);
        $this->assertStringStartsNotWith('http', $returnTo);
        $this->assertStringStartsNotWith('//', $returnTo);
    }

    /**
     * ADVERSARIAL TEST 9: Chat interactive components provide standard data-testid selectors
     */
    public function test_chat_screen_contains_standard_data_testid_selectors(): void
    {
        $response = $this->withSession([
            'active_clinic_id' => $this->clinic1->id,
            'mobile_patient_id' => $this->patient1->id,
        ])->get('/mobile/telehealth/chat?clinic_id='.$this->clinic1->id);

        $response->assertStatus(200);
        $response->assertSee('data-testid="chat-input"', false);
        $response->assertSee('data-testid="chat-send-btn"', false);
        $response->assertSee('data-testid="chat-attach-btn"', false);
    }
}
