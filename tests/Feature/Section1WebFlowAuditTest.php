<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\PatientOtp;
use App\Models\Role;
use Database\Seeders\FullDemoSystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Section 1 Web Flow Audit & Verification Test Suite (S1.1 -> S1.11).
 * Tests all Onboarding, Auth Gateway, Multi-Clinic Workspace, Security, and Session tasks.
 */
class Section1WebFlowAuditTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;

    protected Clinic $clinic2;

    protected ClinicStaff $doctor1;

    protected ClinicStaff $doctor2;

    protected Patient $patientA1;

    protected Patient $patientB1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(FullDemoSystemSeeder::class);

        $this->clinic1 = Clinic::where('slug', 'dr-yassin-pediatrics')->firstOrFail();
        $this->clinic2 = Clinic::where('slug', 'dr-farida-internal')->firstOrFail();

        $this->doctor1 = ClinicStaff::where('phone', '01011111111')->firstOrFail();
        $this->doctor2 = ClinicStaff::where('phone', '01022222222')->firstOrFail();

        $this->patientA1 = Patient::where('clinic_id', $this->clinic1->id)->where('phone', '01099990001')->firstOrFail();
        $this->patientB1 = Patient::where('clinic_id', $this->clinic2->id)->where('phone', '01099990001')->firstOrFail();

        // Ensure online-booking feature is enabled for clinic 1 & 2
        $bookingFeature = Feature::firstOrCreate(['key' => 'online-booking'], [
            'name' => 'Online Booking',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        foreach ([$this->clinic1, $this->clinic2] as $c) {
            ClinicFeature::firstOrCreate([
                'clinic_id' => $c->id,
                'feature_id' => $bookingFeature->id,
            ], [
                'price' => 0,
                'is_enabled' => true,
                'is_active' => true,
            ]);
        }
    }

    /**
     * S1.1: Verify preferences, language/theme settings, cookies, session persistence, and RTL direction.
     */
    public function test_s1_1_preferences_and_onboarding_persistence_and_direction(): void
    {
        // 1. Unconfigured visitor accessing /mobile is redirected to /mobile/preferences
        $resFresh = $this->get('/mobile');
        $resFresh->assertRedirect(route('mobile.preferences'));

        // 2. Fresh visitor requesting /mobile/preferences sees RTL markup
        $res = $this->get('/mobile/preferences');
        $res->assertOk();
        $res->assertSee('dir="rtl"', false);

        // 3. Set language and theme mode via set-locale endpoint
        $resLocale = $this->call('GET', '/mobile/set-locale/ar', ['theme_mode' => 'dark']);
        $resLocale->assertRedirect();
        $resLocale->assertPlainCookie('mobile_locale', 'ar');
        $resLocale->assertPlainCookie('myclinic_theme_mode', 'dark');
        $resLocale->assertPlainCookie('myclinic_preferences_configured', '1');

        // 4. Configured visitor who hasn't seen onboarding is redirected to /mobile/onboarding
        $resConfigured = $this->withSession([
            'myclinic_preferences_configured' => true,
        ])->get('/mobile');
        $resConfigured->assertRedirect(route('mobile.onboarding'));

        // 5. Visitor who completed onboarding is redirected to login
        $resSeenOnboarding = $this->withSession([
            'myclinic_preferences_configured' => true,
            'myclinic_has_seen_onboarding' => true,
        ])->get('/mobile');
        $resSeenOnboarding->assertRedirect(route('mobile.login'));
    }

    /**
     * S1.2: Execute doctor login for Dr. Yassin & Dr. Farida without clinic_id, verify staff guard and dashboard routing.
     */
    public function test_s1_2_doctor_staff_login_without_clinic_id_and_proper_dashboard_routing(): void
    {
        // 1. Dr. Yassin logs in without specifying clinic_id
        $resDoctor1 = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011111111',
            'password' => 'Password123',
        ]);
        $resDoctor1->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic_id', $this->clinic1->id)
            ->assertJsonPath('role', 'doctor');

        // 2. Dr. Farida logs in without specifying clinic_id
        $resDoctor2 = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01022222222',
            'password' => 'Password123',
        ]);
        $resDoctor2->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic_id', $this->clinic2->id)
            ->assertJsonPath('role', 'doctor');

        // 3. Staff session redirects directly to doctor-admin dashboard on gateway endpoints
        $this->actingAs($this->doctor1, 'staff');

        $this->get('/mobile')->assertRedirect(route('mobile.doctor-admin.dashboard'));
        $this->get('/mobile/preferences')->assertRedirect(route('mobile.doctor-admin.dashboard'));
        $this->get('/mobile/onboarding')->assertRedirect(route('mobile.doctor-admin.dashboard'));
        $this->get('/mobile/auth-welcome')->assertRedirect(route('mobile.doctor-admin.dashboard'));
        $this->get('/mobile/active-doctor')->assertRedirect(route('mobile.doctor-admin.dashboard'));

        // 4. Staff cannot access patient-only mobile home (redirected to doctor dashboard)
        $this->get('/mobile/home')->assertRedirect(route('mobile.doctor-admin.dashboard'));
    }

    /**
     * S1.3: Execute patient login and verify active clinic workspace context.
     */
    public function test_s1_3_patient_login_and_workspace_context(): void
    {
        // Patient logs in with phone and password
        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099990001',
            'password' => 'Password123',
            'clinic_id' => $this->clinic1->id,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['token', 'user']);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        // Authenticated patient accessing /mobile/home sees home screen
        $this->actingAs($this->patientA1, 'patient');
        $homeRes = $this->get('/mobile/home?clinic_id='.$this->clinic1->id);
        $homeRes->assertOk();
        $this->assertSame($this->clinic1->id, (int) $homeRes->viewData('clinic')->id);
        $this->assertSame($this->patientA1->id, (int) $homeRes->viewData('patient')->id);
        $this->assertTrue(collect($homeRes->viewData('branches'))->every(
            fn (array $branch) => \App\Models\Branch::whereKey($branch['id'])->where('clinic_id', $this->clinic1->id)->exists()
        ));

        // A valid patient session cannot use a different clinic ID to render another workspace.
        $this->get('/mobile/home?clinic_id='.$this->clinic2->id)->assertForbidden();
    }

    /**
     * S1.4: Execute new patient registration flow (step 1 -> OTP verification -> complete profile) and clinic binding.
     */
    public function test_s1_4_new_patient_registration_flow_and_clinic_binding(): void
    {
        $newPhone = '01088776655';

        // Step 1: Register Step 1
        $resStep1 = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $newPhone,
            'name' => 'علي عبد الله',
            'birth_date' => '1998-07-20',
            'password' => 'Pass123456!',
            'password_confirmation' => 'Pass123456!',
            'clinic_id' => $this->clinic1->id,
            'terms_accepted' => true,
        ]);
        $resStep1->assertOk()->assertJsonPath('success', true);

        // Retrieve generated OTP and set known code
        $otp = PatientOtp::where('phone', $newPhone)
            ->where('purpose', 'registration')
            ->latest('id')
            ->first();
        $this->assertNotNull($otp);
        $otp->update(['code' => Hash::make('123456')]);

        // Step 2: Verify OTP
        $resVerify = $this->postJson('/api/v1/auth/patient-verify-otp', [
            'phone' => $newPhone,
            'otp_code' => '123456',
            'clinic_id' => $this->clinic1->id,
        ]);
        $resVerify->assertOk()->assertJsonPath('success', true);

        // Verify patient created and bound to clinic1
        $createdPatient = Patient::where('phone', $newPhone)->where('clinic_id', $this->clinic1->id)->first();
        $this->assertNotNull($createdPatient);
        $this->assertSame('علي عبد الله', $createdPatient->name);

        // Complete profile preserves return_to query parameter
        $this->actingAs($createdPatient, 'patient');
        $returnUrl = '/mobile/booking?clinic_id='.$this->clinic1->id;
        $profileRes = $this->get('/mobile/complete-profile?clinic_id='.$this->clinic1->id.'&return_to='.urlencode($returnUrl));
        $profileRes->assertOk();
        $profileRes->assertSee(e($returnUrl));
    }

    /**
     * S1.5: Execute reset password for patient & staff, verify anti-enumeration, anti-replay, and password persistence.
     */
    public function test_s1_5_forgot_password_anti_enumeration_anti_replay_and_password_update(): void
    {
        // 1. Anti-enumeration: un-registered phone returns neutral 200 without error
        $unknownRes = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => '01099999999',
            'clinic_id' => $this->clinic1->id,
        ]);
        $unknownRes->assertOk()->assertJsonPath('success', true);

        // 2. Existing patient requests forgot password
        $patientRes = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => '01099990001',
            'clinic_id' => $this->clinic1->id,
        ]);
        $patientRes->assertOk()->assertJsonPath('success', true);

        $otp = PatientOtp::where('phone', '01099990001')
            ->where('purpose', 'password_reset')
            ->latest('id')
            ->first();
        $this->assertNotNull($otp);
        $otp->update(['code' => Hash::make('654321')]);

        // 3. Verify reset OTP returns reset_token
        $verifyRes = $this->postJson('/api/v1/auth/verify-reset-otp', [
            'phone' => '01099990001',
            'otp_code' => '654321',
            'clinic_id' => $this->clinic1->id,
        ]);
        $verifyRes->assertOk()->assertJsonPath('success', true);
        $resetToken = $verifyRes->json('reset_token');
        $this->assertNotEmpty($resetToken);

        // 4. Reset password with new credentials
        $newPass = 'BrandNewPass2026!';
        $resetRes = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => '01099990001',
            'reset_token' => $resetToken,
            'password' => $newPass,
            'password_confirmation' => $newPass,
            'clinic_id' => $this->clinic1->id,
        ]);
        $resetRes->assertOk()->assertJsonPath('success', true);

        // 5. Anti-replay: reusing the consumed reset token fails
        $replayRes = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => '01099990001',
            'reset_token' => $resetToken,
            'password' => $newPass,
            'password_confirmation' => $newPass,
            'clinic_id' => $this->clinic1->id,
        ]);
        $replayRes->assertStatus(400);

        // 6. Patient can now log in with the new password
        $loginRes = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099990001',
            'password' => $newPass,
            'clinic_id' => $this->clinic1->id,
        ]);
        $loginRes->assertOk()->assertJsonPath('success', true);

        // Old password fails
        $oldLoginRes = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099990001',
            'password' => 'Password123',
            'clinic_id' => $this->clinic1->id,
        ]);
        $oldLoginRes->assertStatus(401);
    }

    /**
     * S1.6: Test QR code and short code resolution, and verify clean views without mock strings or Unsplash URLs.
     */
    public function test_s1_6_workspace_qr_resolution_and_clean_views_without_mocks(): void
    {
        // 1. Setup workspace QR token on clinic
        $this->clinic1->update([
            'app_type' => 'workspace',
            'workspace_qr_token' => 'VALIDQRTOKEN1234567890ABCDEF',
            'workspace_short_code' => 'YASSIN-PEDS',
        ]);

        // 2. Valid QR resolution returns clinic
        $resQr = $this->postJson('/api/v1/workspace/resolve', [
            'token' => 'VALIDQRTOKEN1234567890ABCDEF',
        ]);
        $resQr->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic1->id);

        // 3. Short code resolution returns clinic
        $resCode = $this->postJson('/api/v1/workspace/resolve', [
            'short_code' => 'YASSIN-PEDS',
        ]);
        $resCode->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic.id', $this->clinic1->id);

        // 4. Non-existent QR token returns 422
        $resInvalid = $this->postJson('/api/v1/workspace/resolve', [
            'token' => 'NONEXISTENTTOKEN999999999999',
        ]);
        $resInvalid->assertStatus(422);

        // 5. Render /mobile/workspace/scan-qr and verify NO hardcoded mock array or Unsplash URL
        $scanView = $this->get('/mobile/scan-qr');
        $scanView->assertOk();
        $scanView->assertDontSee('images.unsplash.com', false);
        $scanView->assertDontSee('$scannedDoctor', false);

        // 6. Render /mobile/active-doctor and verify NO static hardcoded 'د. سارة' or file '#1'
        $activeDocView = $this->get('/mobile/active-doctor');
        $activeDocView->assertOk();
        $activeDocView->assertDontSee('د. سارة أحمد حسن', false);
        $activeDocView->assertDontSee('#1', false);
    }

    /**
     * S1.7: Test adversarial security: deactivated doctor, tampered clinic_id, open redirect prevention.
     */
    public function test_s1_7_adversarial_security_and_boundary_checks(): void
    {
        // 1. Deactivated doctor cannot log in
        $this->doctor1->update(['is_active' => false]);
        $resInactive = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011111111',
            'password' => 'Password123',
        ]);
        $resInactive->assertStatus(403);

        // 2. Tampered clinic_id (negative or non-numeric) is rejected
        $token = $this->patientA1->createToken('patient-token', ['clinic:'.$this->clinic1->id])->plainTextToken;
        $resTampered = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/v1/workspace/switch', [
                'clinic_id' => -50,
            ]);
        $resTampered->assertStatus(422);

        // 3. Malformed non-numeric clinic_id on payment screen redirects
        $resBadClinic = $this->get('/mobile/booking/payment?clinic_id=invalid_text');
        $this->assertTrue($resBadClinic->isRedirect());

        // 4. Unauthenticated access to protected API is denied
        $this->app['auth']->forgetGuards();
        $this->flushHeaders();
        $unauthApi = $this->getJson('/api/v1/workspace/my-clinics');
        $unauthApi->assertStatus(401);

        // 5. Unauthenticated action on patient protected route is denied
        $unauthAction = $this->postJson('/mobile/profile/lab-reports/upload');
        $unauthAction->assertStatus(403);
    }

    /**
     * S1.8: Test rate limiting and anti-spam lock on OTP endpoints.
     */
    public function test_s1_8_rate_limiting_and_anti_spam(): void
    {
        $phone = '01033445566';

        // 1st request succeeds
        $first = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'جمال حسن',
            'birth_date' => '1995-01-01',
            'password' => 'pass123456!',
            'password_confirmation' => 'pass123456!',
            'terms_accepted' => true,
        ]);
        $first->assertOk();

        // Immediate 2nd request triggers 429 resend lock
        $second = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'جمال حسن',
            'birth_date' => '1995-01-01',
            'password' => 'pass123456!',
            'password_confirmation' => 'pass123456!',
            'terms_accepted' => true,
        ]);
        $second->assertStatus(429);
    }

    /**
     * S1.9: Verify sensitive data protection and clean logout session revocation.
     */
    public function test_s1_9_sensitive_data_protection_and_session_revocation(): void
    {
        // 1. Verify login response does NOT leak password hash or OTP code
        $loginRes = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099990001',
            'password' => 'Password123',
            'clinic_id' => $this->clinic1->id,
        ]);
        $loginRes->assertOk();
        $payload = $loginRes->getContent();
        foreach (['password', 'password_hash', 'otp', 'otp_code', 'remember_token'] as $secret) {
            $this->assertArrayNotHasKey($secret, $loginRes->json());
            $this->assertArrayNotHasKey($secret, $loginRes->json('user'));
        }
        $this->assertStringNotContainsString('$2y$', $payload);

        // 2. Verify logout endpoint clears session and redirects
        $this->actingAs($this->patientA1, 'patient');
        $logoutRes = $this->post('/mobile/logout');
        $logoutRes->assertRedirect(route('mobile.login'));
        $this->assertFalse(auth('patient')->check());
    }

    /**
     * S1.10: Empty states, Arabic RTL layout, and graceful handling.
     */
    public function test_s1_10_empty_states_and_arabic_rtl(): void
    {
        // Authenticated patient with no prescriptions
        $freshPatient = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name' => 'فارس أحمد',
            'phone' => '01055554433',
            'password' => bcrypt('Pass123!'),
            'gender' => 'male',
            'birth_date' => '2000-01-01',
            'is_active' => true,
        ]);
        $this->actingAs($freshPatient, 'patient');

        // Prescriptions empty state includes CTA
        $rxRes = $this->get('/mobile/profile/prescriptions?clinic_id='.$this->clinic1->id);
        $rxRes->assertOk();
        $rxRes->assertSee('dir="rtl"', false);
        $rxRes->assertSee('احجز موعد كشف');

        // Lab reports empty state includes RTL
        $labRes = $this->get('/mobile/profile/lab-reports?clinic_id='.$this->clinic1->id);
        $labRes->assertOk();
        $labRes->assertSee('dir="rtl"', false);
    }

    /**
     * S1.11: Session lifecycle and performance benchmark across Section 1 routes.
     */
    public function test_s1_11_performance_and_role_matrix(): void
    {
        // Measure response times for core Section 1 gateway routes
        $start = microtime(true);
        $this->get('/mobile/preferences')->assertOk();
        $prefDuration = microtime(true) - $start;
        $this->assertLessThan(1.0, $prefDuration, 'Preferences response time exceeds 1.0s budget');

        $startLogin = microtime(true);
        $this->get('/mobile/login')->assertOk();
        $loginDuration = microtime(true) - $startLogin;
        $this->assertLessThan(1.0, $loginDuration, 'Login response time exceeds 1.0s budget');

        // Doctor Staff vs Patient role boundary verification
        $staffToken = $this->doctor1->createToken('staff-token', ['clinic:'.$this->clinic1->id])->plainTextToken;
        $workspacesRes = $this->withHeader('Authorization', "Bearer {$staffToken}")
            ->getJson('/api/v1/workspace/my-clinics');
        $workspacesRes->assertOk()->assertJsonPath('success', true);
    }
}
