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
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Patient\Models\Prescription;
use Modules\Patient\Models\QaQuestion;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class AdversarialSection3And4AuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected Branch $branch1;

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

        // Run tenant migrations for SQLite test db
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Patient/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Clinic/database/migrations/tenant']);

        $specialty = Specialty::create(['name' => 'باطنة عامة', 'is_active' => true]);

        // Clinic 1
        $this->clinic1 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مركز النخبة الطبي',
            'doctor_name' => 'د. محمود سالم',
            'doctor_phone' => '01011113333',
            'primary_color' => '#0284c7',
            'slug' => 'nokhba-medical',
            'status' => 'active',
        ]);
        foreach (['video-consultations', 'health-tracker'] as $featKey) {
            $f = \App\Models\Feature::firstOrCreate(['key' => $featKey], [
                'name' => $featKey,
                'price' => 0,
                'price_type' => 'monthly',
                'is_active' => true,
            ]);
            \App\Models\ClinicFeature::create([
                'clinic_id' => $this->clinic1->id,
                'feature_id' => $f->id,
                'price' => 0,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }
        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'فرع المهندسين',
            'phone' => '0233445566',
            'address' => 'شارع جامعة الدول',
            'status' => 'active',
        ]);
        $role = Role::create(['clinic_id' => $this->clinic1->id, 'name' => 'طبيب', 'is_default' => true]);
        $this->doctor1 = ClinicStaff::create([
            'clinic_id' => $this->clinic1->id,
            'role_id' => $role->id,
            'name' => 'د. محمود سالم',
            'phone' => '01011113333',
            'password' => bcrypt('Password123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $this->service1 = Service::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'title' => 'كشف باطنة واستشارة',
            'price' => 300.00,
            'is_active' => true,
        ]);

        // Clinic 2 (Separate Clinic)
        $this->clinic2 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. شريف رمزي',
            'doctor_phone' => '01055556666',
            'primary_color' => '#10b981',
            'slug' => 'shifa-medical',
            'status' => 'active',
        ]);
        $role2 = Role::create(['clinic_id' => $this->clinic2->id, 'name' => 'طبيب', 'is_default' => true]);
        $this->doctor2 = ClinicStaff::create([
            'clinic_id' => $this->clinic2->id,
            'role_id' => $role2->id,
            'name' => 'د. شريف رمزي',
            'phone' => '01055556666',
            'password' => bcrypt('Password123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // Patients in Clinic 1
        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'سامح عبد الرحمن',
            'phone' => '01012345671',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
            'notes' => [
                'blood_type' => 'A+',
                'allergies' => [['name' => 'بنسلين', 'notes' => 'حساسية مفرطة']],
                'chronic_diseases' => [['name' => 'ضغط دم مرتفع']],
            ],
        ]);
        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'منى إبراهيم',
            'phone' => '01012345672',
            'password' => bcrypt('Secret123!'),
            'phone_verified_at' => now(),
            'notes' => ['blood_type' => 'O-'],
        ]);

        $this->patient1Token = $this->patient1->createToken('token', ['guard:patient', 'clinic:'.$this->clinic1->id])->plainTextToken;
        $this->patient2Token = $this->patient2->createToken('token', ['guard:patient', 'clinic:'.$this->clinic1->id])->plainTextToken;
    }

    /**
     * ADVERSARIAL TEST 1: Section 4 - Medication Refill Unauthorized Prescriptions (IDOR)
     * Patient 2 attempts to submit a refill request for Patient 1's prescription.
     */
    public function test_refill_request_rejects_unowned_prescription(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('prescriptions') || ! \Illuminate\Support\Facades\Schema::hasTable('medication_refill_requests')) {
            $this->markTestSkipped('Prescriptions or Refill table not migrated in test environment');
        }

        // Prescription owned by Patient 1
        $prescription1 = Prescription::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'doctor_id' => $this->doctor1->id,
            'title' => 'علاج ضغط الدم المزمن',
            'file_path' => 'prescriptions/rx1001.pdf',
            'is_refillable' => true,
            'refills_allowed' => 3,
            'refills_used' => 0,
        ]);

        // Patient 2 attempts to refill Patient 1's prescription
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->actingAs($this->patient2, 'patient')
            ->postJson('/mobile/profile/refill-request', [
                'medications' => [$prescription1->id],
                'delivery_method' => 'pickup',
            ]);

        // Must fail with 422 because Patient 2 does not own this prescription
        $response->assertUnprocessable();
        $this->assertDatabaseMissing('medication_refill_requests', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient2->id,
            'prescription_id' => $prescription1->id,
        ]);
    }

    /**
     * ADVERSARIAL TEST 2: Section 4 - Refill Request when Refills Exceeded
     */
    public function test_refill_request_rejects_when_refills_exhausted(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('prescriptions') || ! \Illuminate\Support\Facades\Schema::hasTable('medication_refill_requests')) {
            $this->markTestSkipped('Prescriptions or Refill table not migrated in test environment');
        }

        // Prescription with 0 refills left (allowed = used)
        $prescription = Prescription::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'doctor_id' => $this->doctor1->id,
            'title' => 'علاج السكر المنتهي',
            'file_path' => 'prescriptions/rx1002.pdf',
            'is_refillable' => true,
            'refills_allowed' => 2,
            'refills_used' => 2, // ALL USED!
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/profile/refill-request', [
                'medications' => [$prescription->id],
                'delivery_method' => 'pickup',
            ]);

        $response->assertUnprocessable();
        $this->assertDatabaseMissing('medication_refill_requests', [
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'prescription_id' => $prescription->id,
        ]);
        $this->assertSame(2, $prescription->fresh()->refills_used);
    }

    /**
     * ADVERSARIAL TEST 3: Section 4 - Video Call Room IDOR Protection
     * Patient 2 attempts to access Patient 1's private consultation room
     */
    public function test_telehealth_video_room_unauthorized_patient_access_is_blocked(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('video_calls')) {
            $this->markTestSkipped('Video calls table not present');
        }

        $privateRoomId = 'room_secret_patient_1_'.uniqid();
        $videoCall = VideoCall::create([
            'clinic_id' => $this->clinic1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'room_id' => $privateRoomId,
            'call_status' => 'confirmed',
            'call_date' => now()->toDateString(),
        ]);

        // Patient 2 attempts to open the room URL
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->actingAs($this->patient2, 'patient')
            ->get("/mobile/telehealth/video-call/room/{$privateRoomId}");

        $response->assertStatus(200);
        // The view data should explicitly have authorized = false or access_denied = true
        $viewData = $response->viewData('data');
        $this->assertFalse($viewData['authorized'] ?? true, 'Security Failure: Unauthorized patient was marked authorized for another patient video room!');
        $this->assertTrue($viewData['access_denied'] ?? false, 'Security Failure: access_denied must be true for unauthorized viewer!');
    }

    /**
     * ADVERSARIAL TEST 4: Section 4 - Blood Pressure Validation Boundaries
     * Extreme / invalid vitals must be rejected by backend.
     */
    public function test_blood_pressure_rejects_impossible_vital_signs(): void
    {
        // Systolic > 220 or Diastolic > 140 (Medically fatal/corrupted data)
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->postJson('/mobile/profile/blood-pressure', [
                'systolic' => 999, // Impossible
                'diastolic' => 500, // Impossible
                'heart_rate' => 300,
            ]);

        $response->assertStatus(422);
    }

    /**
     * ADVERSARIAL TEST 5: Section 4 - Public Q&A Identity Protection (Zero ID Leakage)
     */
    public function test_doctor_qa_public_feed_does_not_leak_patient_ids(): void
    {
        if (! \Illuminate\Support\Facades\Schema::hasTable('qa_questions')) {
            $this->markTestSkipped('qa_questions table not migrated');
        }

        $question = QaQuestion::create([
            'clinic_id' => $this->clinic1->id,
            'doctor_id' => $this->doctor1->id,
            'patient_id' => $this->patient1->id,
            'question' => 'هل أدوية الضغط تسبب خمول دائم؟',
            'answer' => 'الخمول قد يحدث في أول أسبوعين فقط كأثر جانبي طبيعي.',
            'status' => 'answered',
            'is_published' => true,
            'published_at' => now(),
            'is_anonymous' => true,
            'views_count' => 10,
            'likes_count' => 5,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->actingAs($this->patient2, 'patient')
            ->get('/mobile/telehealth/qa');

        $response->assertStatus(200);
        $faqs = $response->viewData('data')['faqs'] ?? [];
        $targetFaq = collect($faqs)->firstWhere('id', $question->id);

        $this->assertNotNull($targetFaq, 'Published FAQ must be displayed');
        $this->assertArrayNotHasKey('patient_id', $targetFaq, 'Data Privacy Breach: patient_id is leaked in public FAQ feed!');
        $this->assertArrayNotHasKey('patient_name', $targetFaq, 'Data Privacy Breach: patient name is leaked on anonymous question!');
    }

    /**
     * ADVERSARIAL TEST 6: Section 3 - Doctor Profile Cross-Tenant Isolation
     * Passing invalid or mismatched clinic_id/doctor_id should not leak other clinic staff.
     */
    public function test_doctor_profile_prevents_cross_tenant_doctor_spoofing(): void
    {
        // Clinic 1 with Doctor 2 (belonging to Clinic 2!)
        $response = $this->get("/mobile/doctor-profile?clinic_id={$this->clinic1->id}&doctor_id={$this->doctor2->id}");
        $response->assertStatus(200);

        // The controller must set doctor to null or not show Doctor 2 under Clinic 1!
        $doctor = $response->viewData('doctor');
        if ($doctor) {
            $this->assertNotEquals($this->doctor2->id, $doctor->id, 'Cross-tenant leak: Doctor 2 displayed under Clinic 1!');
        }
    }

    /**
     * ADVERSARIAL TEST 7: Section 3 - Home Screen Upcoming Appointment Privacy Isolation
     * Patient 2 should NOT see Patient 1's upcoming appointment on their Home dashboard!
     */
    public function test_home_screen_displays_only_authenticated_patients_appointments(): void
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        // Patient 1 has an upcoming appointment
        $appointment1 = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'service_id' => $this->service1->id,
            'appointment_date' => $tomorrow,
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);

        // Patient 2 opens Home screen
        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient2Token)
            ->actingAs($this->patient2, 'patient')
            ->get("/mobile/home?clinic_id={$this->clinic1->id}");

        $response->assertStatus(200);
        $upcoming = $response->viewData('upcomingAppointment');

        // Patient 2 must NOT have Patient 1's appointment
        $this->assertNull($upcoming, 'Data Privacy Leak: Patient 2 can see Patient 1 upcoming appointment on Home screen!');
    }

    public function test_home_uses_saved_service_title_and_links_to_the_matching_appointment_ticket(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'service_id' => $this->service1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
            'notes' => 'ملاحظة داخلية خاصة يجب ألا تظهر للمريض',
        ]);

        \Modules\Appointment\Models\ClinicAppointmentSetting::create([
            'clinic_id' => $this->clinic1->id,
            'preparation_instructions' => [
                'title' => 'تعليمات العيادة',
                'items' => ['إحضار نتائج التحاليل السابقة'],
                'notes' => 'الحضور قبل الموعد بعشر دقائق',
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->get("/mobile/home?clinic_id={$this->clinic1->id}");

        $response->assertOk()
            ->assertSee($this->service1->title)
            ->assertSee('appointment-details?appointment_id='.$appointment->id)
            ->assertSee('booking_code='.$appointment->booking_code)
            ->assertSee(route('mobile.booking', ['clinic_id' => $this->clinic1->id]), false)
            ->assertSee(route('mobile.profile.prescriptions', ['clinic_id' => $this->clinic1->id]), false)
            ->assertSee(route('mobile.profile.lab-reports', ['clinic_id' => $this->clinic1->id]), false)
            ->assertSee('maps/search/?api=1&query='.rawurlencode($this->branch1->address))
            ->assertSee('إحضار نتائج التحاليل السابقة')
            ->assertSee('الحضور قبل الموعد بعشر دقائق')
            ->assertDontSee('ملاحظة داخلية خاصة يجب ألا تظهر للمريض');

        $upcoming = $response->viewData('upcomingAppointment');
        $this->assertSame($this->service1->title, $upcoming['type']);
        $this->assertSame($appointment->booking_code, $upcoming['bookingCode']);
        $this->assertStringContainsString('إحضار نتائج التحاليل السابقة', $upcoming['prep']);
        $this->assertStringNotContainsString('ملاحظة داخلية خاصة يجب ألا تظهر للمريض', $upcoming['prep']);
    }

    public function test_home_rejects_untrusted_configured_map_urls(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic1->id,
            'branch_id' => $this->branch1->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor1->id,
            'service_id' => $this->service1->id,
            'appointment_date' => Carbon::tomorrow()->toDateString(),
            'start_time' => '09:00:00',
            'end_time' => '09:30:00',
            'status' => 'confirmed',
        ]);
        $this->branch1->update(['google_maps_url' => 'https://attacker.example/steal']);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->get("/mobile/home?clinic_id={$this->clinic1->id}");

        $response->assertOk()
            ->assertDontSee('https://attacker.example/steal')
            ->assertSee('maps/search/?api=1&query='.rawurlencode($this->branch1->address));

        $this->assertNotSame('https://attacker.example/steal', $response->viewData('upcomingAppointment')['mapHref']);
        $this->assertSame($appointment->booking_code, $response->viewData('upcomingAppointment')['bookingCode']);
    }

    /**
     * ADVERSARIAL TEST 8: Section 3 - Doctor Profile Title Prefix Deduplication
     * Ensures "د. د." is never rendered in title or header.
     */
    public function test_doctor_profile_does_not_duplicate_doctor_title_prefix(): void
    {
        // doctor1 is created with name "د. محمود سالم"
        $response = $this->get("/mobile/doctor-profile?clinic_id={$this->clinic1->id}&doctor_id={$this->doctor1->id}");
        $response->assertStatus(200);

        $content = $response->getContent();
        $this->assertStringNotContainsString('د. د.', $content, 'Design Defect: Duplicate doctor title prefix "د. د." found in doctor profile!');
        $this->assertStringContainsString('د. محمود سالم', $content);
    }

    /**
     * ADVERSARIAL TEST 9: Section 4 - Insurance Screen Null Coalescing Protection
     * Ensures insurance screen renders safely when coverage_rate / copay are undefined.
     */
    public function test_insurance_screen_renders_safely_when_coverage_rate_is_missing(): void
    {
        if (! \Illuminate\Support\Facades\Route::has('mobile.profile.insurance')) {
            $this->markTestSkipped('Insurance screen consolidated into profile in adc9175');
        }

        $this->patient1->update([
            'notes' => [
                'insurance' => [
                    'provider' => 'بوبا للتأمين',
                    // coverage_rate, copay_amount, policy_number are missing
                ],
            ],
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$this->patient1Token)
            ->actingAs($this->patient1, 'patient')
            ->get("/mobile/profile/insurance?clinic_id={$this->clinic1->id}");

        $response->assertStatus(200);
        $response->assertSee('بوبا للتأمين');
        $response->assertSee('غير محدد');
    }
}
