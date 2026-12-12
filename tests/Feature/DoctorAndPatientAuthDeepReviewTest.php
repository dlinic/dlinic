<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Services\Auth\UnifiedAuthService;
use App\Services\Mobile\MobileBrowserSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DoctorAndPatientAuthDeepReviewTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $activeClinic;

    protected Clinic $suspendedClinic;

    protected Role $doctorRole;

    protected Role $nurseRole;

    protected ClinicStaff $doctor;

    protected ClinicStaff $nurse;

    protected ClinicStaff $inactiveDoctor;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'الباطنة العامة',
            'is_active' => true,
        ]);

        $this->activeClinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. أحمد حامد',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'al-shifa-active',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $this->suspendedClinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة موقوفة مؤقتاً',
            'doctor_name' => 'د. حسام موقوف',
            'doctor_phone' => '01033334444',
            'primary_color' => '#dc2626',
            'slug' => 'clinic-suspended',
            'status' => 'suspended',
            'app_type' => 'white_label',
        ]);

        $permManage = Permission::create([
            'key' => 'manage_appointments',
            'name' => 'إدارة المواعيد',
            'is_active' => true,
        ]);

        $this->doctorRole = Role::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'طبيب معالج',
        ]);
        $this->doctorRole->permissions()->attach($permManage->id);

        $this->nurseRole = Role::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'تمريض',
        ]);
        $this->nurseRole->permissions()->attach($permManage->id);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->activeClinic->id,
            'role_id' => $this->doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. أحمد حامد',
            'phone' => '01011112222',
            'email' => 'dr.ahmed@clinic.com',
            'password' => Hash::make('DoctorPass123!'),
            'is_active' => true,
        ]);

        $this->nurse = ClinicStaff::create([
            'clinic_id' => $this->activeClinic->id,
            'role_id' => $this->nurseRole->id,
            'staff_type' => 'nurse',
            'name' => 'ممرضة منى',
            'phone' => '01022223333',
            'email' => 'nurse.mona@clinic.com',
            'password' => Hash::make('NursePass123!'),
            'is_active' => true,
        ]);

        $this->inactiveDoctor = ClinicStaff::create([
            'clinic_id' => $this->activeClinic->id,
            'role_id' => $this->doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. معطل الحساب',
            'phone' => '01044445555',
            'email' => 'inactive.dr@clinic.com',
            'password' => Hash::make('DoctorPass123!'),
            'is_active' => false,
        ]);
    }

    // =========================================================================
    // 🩺 DOCTOR AUTHENTICATION DEEP TESTS
    // =========================================================================

    /** @test */
    public function doctor_can_login_with_valid_credentials_and_receives_doctor_role_and_abilities(): void
    {
        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011112222',
            'password' => 'DoctorPass123!',
            'clinic_id' => $this->activeClinic->id,
            'device_token' => 'fcm_dr_token_abc_123',
            'platform' => 'android',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'staff',
                'role' => 'doctor',
            ])
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'staff_type', 'permissions']]);

        $token = $response->json('token');
        $this->assertNotEmpty($token);

        // Verify Sanctum token abilities include guard:staff and role:doctor
        $tokenRecord = $this->doctor->tokens()->latest()->first();
        $this->assertNotNull($tokenRecord);
        $this->assertContains('guard:staff', $tokenRecord->abilities);
        $this->assertContains('role:doctor', $tokenRecord->abilities);

        // Verify Device Token recorded
        $this->assertDatabaseHas('device_tokens', [
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id' => $this->doctor->id,
            'token' => 'fcm_dr_token_abc_123',
            'platform' => 'android',
        ]);
    }

    /** @test */
    public function doctor_login_fails_when_clinic_is_suspended_or_inactive(): void
    {
        // 1. Controller HTTP level
        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011112222',
            'password' => 'DoctorPass123!',
            'clinic_id' => $this->suspendedClinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['clinic_id']);

        // 2. Service level guard
        $authService = app(UnifiedAuthService::class);
        $serviceResult = $authService->staffLogin(
            '01011112222',
            'DoctorPass123!',
            $this->suspendedClinic->id
        );

        $this->assertFalse($serviceResult['success']);
        $this->assertEquals(422, $serviceResult['status_code']);
        $this->assertEquals('CLINIC_INACTIVE', $serviceResult['error_code']);
    }

    /** @test */
    public function doctor_login_fails_when_staff_account_is_deactivated(): void
    {
        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01044445555',
            'password' => 'DoctorPass123!',
            'clinic_id' => $this->activeClinic->id,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'error_code' => 'ACCOUNT_DISABLED',
            ]);
    }

    /** @test */
    public function doctor_login_fails_with_invalid_password(): void
    {
        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011112222',
            'password' => 'WrongPassword123!',
            'clinic_id' => $this->activeClinic->id,
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'error_code' => 'INVALID_CREDENTIALS',
            ]);
    }

    /** @test */
    public function doctor_can_establish_mobile_browser_session_and_access_doctor_admin(): void
    {
        $token = $this->doctor->createToken('doctor_test_token', ['guard:staff', 'role:doctor'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'staff',
            ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true])
            ->assertJsonStructure(['csrf_token']);

        // Assert session has active_doctor_id and active_staff_id
        $this->assertEquals($this->doctor->id, session('active_doctor_id'));
        $this->assertEquals($this->doctor->id, session('active_staff_id'));
        $this->assertEquals($this->activeClinic->id, session('active_clinic_id'));
        $this->assertEquals('staff', session(MobileBrowserSession::GUARD_KEY));

        // Assert doctor can access doctor-admin dashboard
        $hubResponse = $this->get('/mobile/doctor-admin/dashboard?clinic_id='.$this->activeClinic->id);
        $hubResponse->assertStatus(200);
    }

    /** @test */
    public function non_doctor_staff_can_establish_mobile_session_without_becoming_the_doctor(): void
    {
        // Secretaries and nurses may sign in on the phone; each panel screen then
        // checks their role's permissions (see SecretaryMobilePanelAccessTest).
        $token = $this->nurse->createToken('nurse_test_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'staff',
            ]);

        $response->assertOk();
        $this->assertSame($this->nurse->id, session('active_staff_id'));
        $this->assertNull(session('active_doctor_id'));
    }

    /** @test */
    public function doctor_can_reset_password_via_otp_and_revokes_all_active_tokens_on_other_devices(): void
    {
        // 1. Issue multiple active tokens to simulate active sessions across devices
        $token1 = $this->doctor->createToken('phone_token')->plainTextToken;
        $token2 = $this->doctor->createToken('tablet_token')->plainTextToken;
        $this->assertEquals(2, $this->doctor->tokens()->count());

        // 2. Forgot Password Request
        $forgotRes = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => '01011112222',
            'clinic_id' => $this->activeClinic->id,
        ]);
        $forgotRes->assertStatus(200);

        $otpCode = $forgotRes->json('otp_debug_code');
        $this->assertNotEmpty($otpCode);

        // 3. Verify Reset OTP
        $verifyRes = $this->postJson('/api/v1/auth/verify-reset-otp', [
            'phone' => '01011112222',
            'otp_code' => $otpCode,
            'clinic_id' => $this->activeClinic->id,
        ]);
        $verifyRes->assertStatus(200);
        $resetToken = $verifyRes->json('reset_token');
        $this->assertNotEmpty($resetToken);

        // 4. Reset Password with reset_token
        $resetRes = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => '01011112222',
            'reset_token' => $resetToken,
            'password' => 'NewDoctorPass2026!',
            'password_confirmation' => 'NewDoctorPass2026!',
            'clinic_id' => $this->activeClinic->id,
        ]);
        $resetRes->assertStatus(200);

        // 5. Verify password updated in DB
        $this->doctor->refresh();
        $this->assertTrue(Hash::check('NewDoctorPass2026!', $this->doctor->password));

        // 6. Verify all existing Sanctum tokens were revoked
        $this->assertEquals(0, $this->doctor->tokens()->count());

        // 7. Verify doctor can log in with new password
        $loginRes = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011112222',
            'password' => 'NewDoctorPass2026!',
            'clinic_id' => $this->activeClinic->id,
        ]);
        $loginRes->assertStatus(200);
    }

    /** @test */
    public function doctor_cannot_use_patient_otp_to_reset_password_account_binding(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'مريض تجريبي',
            'phone' => '01099990000',
            'password' => Hash::make('PatientPass123!'),
        ]);

        // Request OTP for patient
        $patientForgot = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => '01099990000',
            'clinic_id' => $this->activeClinic->id,
        ]);
        $patientOtp = $patientForgot->json('otp_debug_code');

        // Attacker attempts to use patient OTP to reset doctor password
        $response = $this->postJson('/api/v1/auth/verify-reset-otp', [
            'phone' => '01011112222',
            'otp_code' => $patientOtp,
            'clinic_id' => $this->activeClinic->id,
        ]);

        $response->assertStatus(400); // Invalid OTP for doctor's phone
    }

    /** @test */
    public function legacy_staff_login_succeeds_for_active_doctor_and_fails_for_inactive_clinic(): void
    {
        // 1. Success for active clinic
        $response = $this->postJson('/api/staff/login', [
            'email' => 'dr.ahmed@clinic.com',
            'password' => 'DoctorPass123!',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure(['token', 'staff' => ['id', 'name', 'staff_type']]);

        // 2. Fails for suspended clinic
        $suspendedDoctor = ClinicStaff::create([
            'clinic_id' => $this->suspendedClinic->id,
            'role_id' => $this->doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. حسام موقوف',
            'phone' => '01033334444',
            'email' => 'dr.suspended@clinic.com',
            'password' => Hash::make('DoctorPass123!'),
            'is_active' => true,
        ]);

        $suspendedRes = $this->postJson('/api/staff/login', [
            'email' => 'dr.suspended@clinic.com',
            'password' => 'DoctorPass123!',
        ]);

        $suspendedRes->assertStatus(422);
    }

    // =========================================================================
    // 👤 PATIENT AUTHENTICATION DEEP TESTS
    // =========================================================================

    /** @test */
    public function patient_can_register_via_step1_and_step2_and_auto_login(): void
    {
        $phone = '01066665555';

        // Step 1: Submit details
        $step1Res = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'يوسف عبد الرحمن',
            'email' => 'youssef@example.com',
            'password' => 'PatientSecret123!',
            'password_confirmation' => 'PatientSecret123!',
            'birth_date' => '1998-07-20',
            'gender' => 'male',
            'terms_accepted' => true,
            'clinic_id' => $this->activeClinic->id,
        ]);

        $step1Res->assertStatus(200)->assertJson(['success' => true]);
        $otp = $step1Res->json('otp_debug_code');
        $this->assertNotEmpty($otp);

        // Step 2: Verify OTP
        $step2Res = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => $otp,
            'clinic_id' => $this->activeClinic->id,
            'device_token' => 'patient_fcm_token_789',
            'platform' => 'android',
        ]);

        $step2Res->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'patient',
                'is_new_patient' => true,
            ]);

        $this->assertDatabaseHas('patients', [
            'phone' => $phone,
            'name' => 'يوسف عبد الرحمن',
            'clinic_id' => $this->activeClinic->id,
        ]);

        $this->assertDatabaseHas('device_tokens', [
            'token' => 'patient_fcm_token_789',
            'platform' => 'android',
        ]);
    }

    /** @test */
    public function patient_registration_fails_when_clinic_is_suspended(): void
    {
        // 1. Controller HTTP level
        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => '01077778888',
            'name' => 'أحمد سمير',
            'password' => 'Pass123456!',
            'password_confirmation' => 'Pass123456!',
            'birth_date' => '1995-01-01',
            'terms_accepted' => true,
            'clinic_id' => $this->suspendedClinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['clinic_id']);

        // 2. Service level guard
        $authService = app(UnifiedAuthService::class);
        $serviceResult = $authService->patientRegisterStep1([
            'phone' => '01077778888',
            'name' => 'أحمد سمير',
            'password' => 'Pass123456!',
            'birth_date' => '1995-01-01',
        ], $this->suspendedClinic->id);

        $this->assertFalse($serviceResult['success']);
        $this->assertEquals(422, $serviceResult['status_code']);
        $this->assertEquals('CLINIC_INACTIVE', $serviceResult['error_code']);
    }

    /** @test */
    public function patient_can_login_with_password_and_receives_patient_role(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'سارة كمال',
            'phone' => '01055556666',
            'password' => Hash::make('SaraSecret123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01055556666',
            'password' => 'SaraSecret123!',
            'clinic_id' => $this->activeClinic->id,
            'platform' => 'android',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'patient',
                'role' => 'patient',
            ])
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'phone']]);
    }

    /** @test */
    public function patient_login_fails_when_clinic_is_suspended(): void
    {
        // 1. Controller HTTP level
        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01012345678',
            'password' => 'Password123!',
            'clinic_id' => $this->suspendedClinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['clinic_id']);

        // 2. Service level guard
        $authService = app(UnifiedAuthService::class);
        $serviceResult = $authService->patientLogin(
            '01012345678',
            'Password123!',
            $this->suspendedClinic->id
        );

        $this->assertFalse($serviceResult['success']);
        $this->assertEquals(422, $serviceResult['status_code']);
        $this->assertEquals('CLINIC_INACTIVE', $serviceResult['error_code']);
    }

    /** @test */
    public function patient_login_rejects_invalid_platform_type(): void
    {
        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01011112222',
            'password' => 'SomePassword123!',
            'clinic_id' => $this->activeClinic->id,
            'platform' => 'invalid_platform_string',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['platform']);
    }

    /** @test */
    public function patient_cannot_access_doctor_admin_hub_routes(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'مريض عادي',
            'phone' => '01088887777',
            'password' => Hash::make('Password123!'),
        ]);

        $token = $patient->createToken('patient_token', ['guard:patient'])->plainTextToken;

        // Attempting to hit doctor admin route with patient token
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->get('/mobile/doctor-admin/dashboard?clinic_id='.$this->activeClinic->id);

        // EnsureDoctorAdminAccess strictly redirects patients to mobile.home
        $response->assertRedirect(route('mobile.home'));
    }

    /** @test */
    public function switching_from_doctor_to_patient_on_mobile_session_clears_doctor_state(): void
    {
        // 1. Establish doctor session first
        $doctorToken = $this->doctor->createToken('doctor_tok', ['guard:staff', 'role:doctor'])->plainTextToken;
        $doctorTokenRecord = $this->doctor->tokens()->latest('id')->firstOrFail();
        $oldSessionId = session()->getId();
        $docRes = $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'staff',
            ]);
        $docRes->assertStatus(200);

        $doctorSessionId = session()->getId();
        $this->assertNotSame($oldSessionId, $doctorSessionId, 'Establishing an authenticated browser session must rotate its identifier.');
        $this->assertEquals($this->doctor->id, session('active_doctor_id'));
        $this->assertEquals('staff', session(MobileBrowserSession::GUARD_KEY));

        // 2. Patient logs in on same browser (flush cached user on auth guard to simulate new request with patient token)
        Auth::forgetGuards();

        $patient = Patient::create([
            'clinic_id' => $this->activeClinic->id,
            'name' => 'مريض جديد',
            'phone' => '01099998888',
            'password' => Hash::make('Password123!'),
        ]);
        $patientToken = $patient->createToken('patient_tok', ['guard:patient'])->plainTextToken;

        $patRes = $this->withHeader('Authorization', 'Bearer '.$patientToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'patient',
            ]);
        $patRes->assertStatus(200);

        // 3. Assert active_doctor_id is cleared and guard is patient
        $this->assertNotSame($doctorSessionId, session()->getId(), 'Switching actors must invalidate the previous browser session identifier.');
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $doctorTokenRecord->id]);
        $this->assertNull(session('active_doctor_id'));
        $this->assertNull(session('active_staff_id'));
        $this->assertEquals('patient', session(MobileBrowserSession::GUARD_KEY));
    }

    /** @test */
    public function expired_mobile_browser_session_is_cleared_and_can_be_reestablished(): void
    {
        $expiredToken = $this->doctor->createToken('expired_mobile_session', ['guard:staff', 'role:doctor']);
        $expiredTokenId = $expiredToken->accessToken->getKey();

        $this->withHeader('Authorization', 'Bearer '.$expiredToken->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'staff',
            ])
            ->assertOk();

        \App\Models\PersonalAccessToken::query()->whereKey($expiredTokenId)->update([
            'expires_at' => now()->subMinute(),
        ]);
        Auth::forgetGuards();

        $this->assertNull(app(MobileBrowserSession::class)->resolveStaff(request()));
        $this->assertNull(session(MobileBrowserSession::GUARD_KEY));
        $this->assertNull(session(MobileBrowserSession::TOKEN_ID_KEY));

        $replacementToken = $this->doctor->createToken('replacement_mobile_session', ['guard:staff', 'role:doctor']);
        Auth::forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$replacementToken->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'staff',
            ])
            ->assertOk();

        $this->assertEquals('staff', session(MobileBrowserSession::GUARD_KEY));
        $this->assertEquals($this->doctor->id, session('active_doctor_id'));
        $this->get('/mobile/doctor-admin/dashboard?clinic_id='.$this->activeClinic->id)->assertOk();
    }

    /** @test */
    public function mobile_logout_revokes_the_browser_bound_token_and_invalidates_the_session(): void
    {
        $token = $this->doctor->createToken('mobile_logout_session', ['guard:staff', 'role:doctor']);
        $tokenId = $token->accessToken->getKey();

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $this->activeClinic->id,
                'user_type' => 'staff',
            ])
            ->assertOk();

        $this->post('/mobile/logout')->assertRedirect(route('mobile.login'));

        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
        $this->assertNull(session(MobileBrowserSession::GUARD_KEY));
        $this->assertNull(session(MobileBrowserSession::TOKEN_ID_KEY));
    }

    /** @test */
    public function logout_revokes_current_token_and_deletes_device_token(): void
    {
        $token = $this->doctor->createToken('dr_token')->plainTextToken;
        $deviceToken = 'test_fcm_token_to_delete';

        DeviceToken::create([
            'token' => $deviceToken,
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id' => $this->doctor->id,
            'platform' => 'android',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout', [
                'device_token' => $deviceToken,
            ]);

        $response->assertStatus(200);

        // Assert token was deleted
        $this->assertEquals(0, $this->doctor->tokens()->count());

        // Assert device token was deleted
        $this->assertDatabaseMissing('device_tokens', [
            'token' => $deviceToken,
        ]);
    }
}
