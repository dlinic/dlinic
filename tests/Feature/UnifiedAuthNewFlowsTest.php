<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\PatientOtp;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedAuthNewFlowsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة النور',
            'doctor_name' => 'د. أحمد النور',
            'doctor_phone' => '01090001112',
            'primary_color' => '#10b981',
            'slug' => 'al-noor',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);
    }

    /** @test */
    public function patient_register_step1_caches_data_and_sends_otp()
    {
        $phone = '01099999999';

        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'سليم محمد',
            'email' => 'saleem@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
            'birth_date' => '1996-03-20',
            'age' => 28,
            'gender' => 'male',
            'terms_accepted' => true,
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure(['otp_debug_code']);

        // Assert cached temporary data
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $cachedData = Cache::get("register_temp_{$this->clinic->id}_{$normalizedPhone}");
        $this->assertNotNull($cachedData);
        $this->assertArrayNotHasKey('password', $cachedData);
        $this->assertArrayHasKey('password_hash', $cachedData);
        $this->assertTrue(Hash::check('secret123', $cachedData['password_hash']));

        // Assert OTP created in database
        $this->assertDatabaseHas('patient_otps', [
            'phone' => $phone,
            'purpose' => 'registration',
            'is_used' => false,
        ]);
    }

    /** @test */
    public function patient_register_step2_creates_user_and_logs_in()
    {
        $phone = '01099999998';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $otpCode = '112233';

        Cache::put("register_temp_{$this->clinic->id}_{$normalizedPhone}", [
            'name' => 'جمال سعيد',
            'email' => 'jamal@example.com',
            'password_hash' => Hash::make('secret123'),
            'age' => 35,
            'gender' => 'male',
            'clinic_id' => $this->clinic->id,
        ], 600);

        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => $otpCode,
            'purpose' => 'registration',
            'expires_at' => now()->addMinutes(5),
            'is_used' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => $otpCode,
            'clinic_id' => $this->clinic->id,
            'device_token' => 'fcm_token_xyz',
            'platform' => 'android',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'patient',
            ])
            ->assertJsonStructure(['token', 'user']);

        // Assert patient was created
        $this->assertDatabaseHas('patients', [
            'phone' => $phone,
            'name' => 'جمال سعيد',
            'email' => 'jamal@example.com',
            'clinic_id' => $this->clinic->id,
        ]);

        // Assert cache cleared
        $this->assertNull(Cache::get("register_temp_{$this->clinic->id}_{$normalizedPhone}"));
    }

    /** @test */
    public function patient_password_login_works_correctly()
    {
        $phone = '01099999997';

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'name' => 'أحمد سمير',
            'email' => 'ahmed@example.com',
            'password' => Hash::make('secret123'),
        ]);

        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => $phone,
            'password' => 'secret123',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'patient',
            ])
            ->assertJsonStructure(['token', 'user']);
    }

    /** @test */
    public function forgot_password_sends_otp_and_reset_password_revokes_tokens()
    {
        $phone = '01099999996';

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'name' => 'كريم محمود',
            'password' => Hash::make('old_password'),
        ]);

        // Issue some tokens first to check revocation later
        $token1 = $patient->createToken('token1')->plainTextToken;
        $token2 = $patient->createToken('token2')->plainTextToken;

        // Step 1: Forgot Password Request
        $response1 = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => $phone,
            'clinic_id' => $this->clinic->id,
        ]);

        $response1->assertStatus(200);

        $otpRecord = PatientOtp::where('phone', $phone)
            ->where('purpose', 'password_reset')
            ->first();
        $this->assertNotNull($otpRecord);
        $this->assertTrue(Hash::check($response1->json('otp_debug_code'), $otpRecord->code));

        // Step 2: Reset Password Request
        $response2 = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'otp_code' => $response1->json('otp_debug_code'),
            'password' => 'new_password123',
            'password_confirmation' => 'new_password123',
            'clinic_id' => $this->clinic->id,
        ]);

        $response2->assertStatus(200);

        // Assert password updated
        $patient->refresh();
        $this->assertTrue(Hash::check('new_password123', $patient->password));

        // Assert tokens revoked
        $this->assertEquals(0, $patient->tokens()->count());
    }

    /** @test */
    public function workspace_patient_can_join_additional_clinics()
    {
        $workspaceClinicA = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة أ',
            'doctor_name' => 'د. أ',
            'doctor_phone' => '01090000001',
            'primary_color' => '#10b981',
            'slug' => 'clinic-a',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $workspaceClinicB = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة ب',
            'doctor_name' => 'د. ب',
            'doctor_phone' => '01090000002',
            'primary_color' => '#10b981',
            'slug' => 'clinic-b',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01077777777',
            'name' => 'رامي منصور',
            'password' => Hash::make('password123'),
        ]);

        $patient = Patient::create([
            'clinic_id' => $workspaceClinicA->id,
            'phone' => '01077777777',
            'name' => 'رامي منصور',
            'password' => $globalProfile->password,
            'global_profile_id' => $globalProfile->id,
        ]);

        $token = $patient->createToken('test_token', ['guard:patient', "clinic:{$workspaceClinicA->id}"])->plainTextToken;

        // Join clinic B
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/workspace/join', [
                'token' => $workspaceClinicB->workspace_qr_token,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Assert record created in clinic B patients
        $this->assertDatabaseHas('patients', [
            'clinic_id' => $workspaceClinicB->id,
            'phone' => '01077777777',
            'global_profile_id' => $globalProfile->id,
        ]);

        // Assert new ability added to token
        $tokenModel = $patient->tokens()->first();
        $this->assertContains("clinic:{$workspaceClinicB->id}", $tokenModel->abilities);
    }

    /** @test */
    public function workspace_patient_can_join_additional_clinics_via_short_code()
    {
        $workspaceClinicA = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة أ',
            'doctor_name' => 'د. أ',
            'doctor_phone' => '01090000001',
            'primary_color' => '#10b981',
            'slug' => 'clinic-a',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $workspaceClinicB = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة ب',
            'doctor_name' => 'د. ب',
            'doctor_phone' => '01090000002',
            'primary_color' => '#10b981',
            'slug' => 'clinic-b',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01077777777',
            'name' => 'رامي منصور',
            'password' => Hash::make('password123'),
        ]);

        $patient = Patient::create([
            'clinic_id' => $workspaceClinicA->id,
            'phone' => '01077777777',
            'name' => 'رامي منصور',
            'password' => $globalProfile->password,
            'global_profile_id' => $globalProfile->id,
        ]);

        $token = $patient->createToken('test_token', ['guard:patient', "clinic:{$workspaceClinicA->id}"])->plainTextToken;

        // Join clinic B via short code
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/workspace/join', [
                'short_code' => $workspaceClinicB->workspace_short_code,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Assert record created in clinic B patients
        $this->assertDatabaseHas('patients', [
            'clinic_id' => $workspaceClinicB->id,
            'phone' => '01077777777',
            'global_profile_id' => $globalProfile->id,
        ]);

        // Assert new ability added to token
        $tokenModel = $patient->tokens()->first();
        $this->assertContains("clinic:{$workspaceClinicB->id}", $tokenModel->abilities);
    }

    /**
     * The clinic code / QR is for patients only: a doctor, secretary or nurse
     * can never add a clinic to their list with it.
     *
     * @test
     */
    public function doctors_and_staff_cannot_join_a_clinic_by_code()
    {
        $otherClinic = Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => 'عيادة أخرى',
            'doctor_name' => 'د. أخرى',
            'doctor_phone' => '01090000003',
            'primary_color' => '#10b981',
            'slug' => 'other-clinic',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $roleId = \Illuminate\Support\Facades\DB::table('roles')->insertGetId([
            'clinic_id' => $this->clinic->id,
            'name' => 'Staff',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (['doctor', 'secretary', 'nurse'] as $i => $type) {
            $staff = ClinicStaff::create([
                'clinic_id' => $this->clinic->id,
                'role_id' => $roleId,
                'staff_type' => $type,
                'name' => 'طاقم '.$type,
                'phone' => '0109876543'.$i,
                'password' => Hash::make('password123'),
                'is_active' => true,
            ]);
            $token = $staff->createToken('staff_token', ['guard:staff', "clinic:{$this->clinic->id}"])->plainTextToken;

            $this->withHeader('Authorization', 'Bearer '.$token)
                ->postJson('/api/v1/auth/workspace/join', [
                    'short_code' => $otherClinic->workspace_short_code,
                ])
                ->assertStatus(403);

            $this->app['auth']->forgetGuards();
        }

        $this->assertDatabaseMissing('patients', ['clinic_id' => $otherClinic->id]);
    }
}
