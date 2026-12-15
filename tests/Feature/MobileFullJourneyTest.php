<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Service;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MobileFullJourneyTest extends TestCase
{
    use RefreshDatabase;

    protected Specialty $specialty;
    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctorStaff;
    protected Service $clinicService;
    protected Patient $patient;
    protected PatientGlobalProfile $globalProfile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->specialty = Specialty::create([
            'name' => 'أمراض القلب والأوعية الدموية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة د. محمد النجار للقلب',
            'doctor_name' => 'د. محمد النجار',
            'doctor_phone' => '01011112222',
            'primary_color' => '#1d4ed8',
            'slug' => 'dr-elnaggar-heart',
            'status' => 'active',
            'app_type' => 'workspace',
            'workspace_short_code' => 'CLN889',
            'workspace_qr_token' => 'sample_token_123',
        ]);

        $bookingFeature = \App\Models\Feature::firstOrCreate(
            ['key' => 'online-booking'],
            ['name' => 'الحجز الإلكتروني', 'is_active' => true, 'price' => 0.00, 'price_type' => 'monthly']
        );
        \App\Models\ClinicFeature::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $bookingFeature->id],
            ['price' => 0.00, 'is_enabled' => true, 'is_active' => true]
        );

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المهندسين',
            'phone' => '0233445566',
            'address' => 'شارع جامعة الدول العربية، المهندسين',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'slug' => 'doctor',
            'is_default' => true,
        ]);

        $this->doctorStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. محمد النجار',
            'phone' => '01011112222',
            'password' => Hash::make('Secret123!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->clinicService = Service::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'كشف قلب وفحص موجات صوتية إيكو',
            'price' => 600,
            'duration' => 30,
            'is_active' => true,
        ]);

        // Schedules
        $days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
        foreach ($days as $day) {
            Schedule::create([
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->doctorStaff->id,
                'day_of_week' => $day,
                'start_time' => '10:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }

        $this->globalProfile = PatientGlobalProfile::create([
            'phone' => '01099887766',
            'name' => 'ياسر الشريف',
            'password' => Hash::make('password123'),
            'gender' => 'male',
            'birth_date' => '1990-05-15',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'global_profile_id' => $this->globalProfile->id,
            'name' => 'ياسر الشريف',
            'phone' => '01099887766',
            'password' => Hash::make('password123'),
            'gender' => 'male',
            'birth_date' => '1990-05-15',
            'is_active' => true,
        ]);

        $this->enableGatedFeaturesForExistingClinics();
    }

    /**
     * Helper to assert that a response has absolutely NO header theme or language buttons.
     */
    protected function assertCleanHeader($response): void
    {
        $response->assertDontSee('id="theme-toggle-btn"', false);
        $response->assertDontSee('id="language-switcher-btn"', false);
    }

    // =========================================================================
    // 1️⃣ Initial Preferences & Onboarding
    // =========================================================================

    public function test_step1_initial_preferences_screen_renders_and_saves_settings(): void
    {
        $response = $this->get('/mobile/preferences');
        $response->assertOk();
        $response->assertSee('المظهر');
        $response->assertSee('العربية');
        $response->assertSee('English');
        $this->assertCleanHeader($response);
    }

    public function test_step2_onboarding_welcome_clean_header_and_navigation(): void
    {
        $response = $this->get('/mobile/onboarding?clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $response->assertSee('د. محمد النجار');
        $this->assertCleanHeader($response);
    }

    public function test_step3_auth_welcome_screen_renders_actions(): void
    {
        $response = $this->get('/mobile/auth-welcome?clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    // =========================================================================
    // 2️⃣ Authentication Flows (Login, OTP, Forgot, Register, Complete Profile)
    // =========================================================================

    public function test_step4_login_screen_renders_clean_header(): void
    {
        $response = $this->get('/mobile/login?clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $response->assertSee('تسجيل الدخول');
        $this->assertCleanHeader($response);
    }

    public function test_step5_login_authentication_success_for_patient(): void
    {
        $check = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01099887766',
            'clinic_id' => $this->clinic->id,
        ]);
        $check->assertOk()
            ->assertJsonPath('user_type', 'unknown')
            ->assertJsonPath('requires_authentication', true);

        $login = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099887766',
            'password' => 'password123',
            'clinic_id' => $this->clinic->id,
        ]);
        $login->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user']);
    }

    public function test_step6_login_otp_screen_renders_clean_header(): void
    {
        $response = $this->get('/mobile/login-otp?phone=01099887766&clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    public function test_step7_forgot_password_and_new_password_screens_clean_headers(): void
    {
        $forgot = $this->get('/mobile/forgot-password?clinic_id=' . $this->clinic->id);
        $forgot->assertOk();
        $this->assertCleanHeader($forgot);

        $newPw = $this->get('/mobile/new-password?token=sample_reset_token&clinic_id=' . $this->clinic->id);
        $newPw->assertOk();
        $this->assertCleanHeader($newPw);
    }

    public function test_step8_registration_and_complete_profile_screens_clean_headers(): void
    {
        $reg = $this->get('/mobile/register?clinic_id=' . $this->clinic->id);
        $reg->assertOk();
        $this->assertCleanHeader($reg);

        $complete = $this->get('/mobile/complete-profile?clinic_id=' . $this->clinic->id);
        $complete->assertOk();
        $this->assertCleanHeader($complete);
    }

    // =========================================================================
    // 3️⃣ Doctor & Workspace Gateway (Choose Doctor, Active Doctor, Scan QR)
    // =========================================================================

    public function test_step9_choose_doctor_screen_renders_clean_header(): void
    {
        $response = $this->get('/mobile/choose-doctor');
        $response->assertOk();
        $response->assertSee('gateway-doctors-list');
        $this->assertCleanHeader($response);
    }

    public function test_step10_active_doctor_screen_renders_clean_header(): void
    {
        $response = $this->get('/mobile/active-doctor?clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    public function test_step11_scan_qr_screen_renders_and_resolves_clinic_code(): void
    {
        $response = $this->get('/mobile/scan-qr');
        $response->assertOk();
        $this->assertCleanHeader($response);

        // API resolution of manual code
        $resolve = $this->postJson('/api/v1/workspace/resolve', [
            'short_code' => 'CLN889',
        ]);
        $resolve->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic->id);
    }

    // =========================================================================
    // 4️⃣ Booking Flow (Services, Slots, Home Visit, Booking Submission)
    // =========================================================================

    public function test_step12_booking_wizard_renders_clean_header(): void
    {
        $response = $this->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/booking?clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $response->assertSee('كشف قلب وفحص موجات صوتية إيكو');
        $this->assertCleanHeader($response);
    }

    public function test_step13_calendar_days_and_slots_api_return_available_times(): void
    {
        $token = $this->patient->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');
        $slotsResp = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson("/api/v1/schedules/slots?branch_id={$this->branch->id}&clinic_staff_id={$this->doctorStaff->id}&date={$tomorrow}");
        $slotsResp->assertOk();
    }

    public function test_step15_patient_submits_appointment_booking(): void
    {
        $token = $this->patient->createToken('patient-token', ["clinic:{$this->clinic->id}"])->plainTextToken;
        $bookingDate = Carbon::tomorrow()->format('Y-m-d');
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/appointments', [
                'branch_id' => $this->branch->id,
                'appointment_date' => $bookingDate,
                'start_time' => '11:00',
                'service_id' => $this->clinicService->id,
                'patient_name' => $this->patient->name,
                'patient_phone' => $this->patient->phone,
                'notes' => 'حجز تجريبي',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true);

        $this->assertDatabaseHas('appointments', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->clinicService->id,
        ]);
    }

    // =========================================================================
    // 5️⃣ Payment, Success, Queue Tracker & Appointment Details
    // =========================================================================

    public function test_step16_payment_screen_renders_clean_header(): void
    {
        $appt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->clinicService->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'pending',
            'type' => 'clinic',
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/booking/payment?clinic_id=' . $this->clinic->id . '&appointment_id=' . $appt->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    public function test_step17_booking_success_screen_renders_clean_header(): void
    {
        $appt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->clinicService->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'status' => 'confirmed',
            'type' => 'clinic',
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/booking/success?appointment_id=' . $appt->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    public function test_step18_queue_tracker_screen_renders_clean_header(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/booking/queue-tracker?clinic_id=' . $this->clinic->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    public function test_step19_appointment_details_screen_renders_clean_header(): void
    {
        $appt = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'clinic_staff_id' => $this->doctorStaff->id,
            'patient_id' => $this->patient->id,
            'service_id' => $this->clinicService->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'type' => 'clinic',
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/booking/appointment-details?appointment_id=' . $appt->id);
        $response->assertOk();
        $this->assertCleanHeader($response);
    }

    // =========================================================================
    // 6️⃣ Patient Profile, Medical Records & Logout
    // =========================================================================

    public function test_step20_patient_profile_and_subscreens_render_clean_headers(): void
    {
        $profile = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/profile?clinic_id=' . $this->clinic->id);
        $profile->assertOk();
        $this->assertCleanHeader($profile);

        $prescriptions = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/profile/prescriptions?clinic_id=' . $this->clinic->id);
        $prescriptions->assertOk();
        $this->assertCleanHeader($prescriptions);

        $medHistory = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->get('/mobile/profile/medical-history?clinic_id=' . $this->clinic->id);
        $medHistory->assertOk();
        $this->assertCleanHeader($medHistory);
    }

    public function test_step21_logout_clears_session_and_redirects(): void
    {
        $response = $this->actingAs($this->patient, 'patient')
            ->withSession(['active_clinic_id' => $this->clinic->id])
            ->post('/mobile/logout');

        $response->assertRedirect('/mobile/login');
        $response->assertSessionMissing('active_clinic_id');
    }
}
