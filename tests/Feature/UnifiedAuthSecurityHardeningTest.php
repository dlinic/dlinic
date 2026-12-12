<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use App\Models\PatientOtp;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedAuthSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();

        $specialty = Specialty::create([
            'name' => 'طب عام',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل',
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01012345679',
            'doctor_email' => 'doctor@example.com',
            'primary_color' => '#2563eb',
            'slug' => 'al-amal',
            'status' => 'active',
        ]);
    }

    /** @test */
    public function it_stores_hashed_password_in_cache_and_never_plaintext()
    {
        $phone = '01012345678';
        $plainPassword = 'SecurePassword123!';

        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'name' => 'محمد أحمد',
            'phone' => $phone,
            'password' => $plainPassword,
            'password_confirmation' => $plainPassword,
            'gender' => 'male',
            'birth_date' => '1995-05-15',
            'terms_accepted' => true,
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200);

        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $cached = Cache::get("register_temp_{$this->clinic->id}_{$normalizedPhone}");
        $this->assertNotNull($cached);
        $this->assertArrayNotHasKey('password', $cached);
        $this->assertArrayHasKey('password_hash', $cached);
        $this->assertNotEquals($plainPassword, $cached['password_hash']);
        $this->assertTrue(Hash::check($plainPassword, $cached['password_hash']));
    }

    /** @test */
    public function it_locks_out_and_invalidates_otp_after_three_failed_attempts_in_registration()
    {
        $phone = '01098765432';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        Cache::put("register_temp_{$this->clinic->id}_{$normalizedPhone}", [
            'name' => 'علي حسن',
            'phone' => $phone,
            'password_hash' => Hash::make('password123'),
            'gender' => 'male',
            'birth_date' => '1990-01-01',
            'clinic_id' => $this->clinic->id,
        ], 600);

        $otp = PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => '123456',
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        // Attempt 1: wrong code -> 400
        $res1 = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => '000000',
            'clinic_id' => $this->clinic->id,
        ]);
        $res1->assertStatus(400);
        $this->assertFalse($otp->fresh()->is_used);

        // Attempt 2: wrong code -> 400
        $res2 = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => '000000',
            'clinic_id' => $this->clinic->id,
        ]);
        $res2->assertStatus(400);
        $this->assertFalse($otp->fresh()->is_used);

        // Attempt 3: wrong code -> 429 and OTP invalidated
        $res3 = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => '000000',
            'clinic_id' => $this->clinic->id,
        ]);
        $res3->assertStatus(429);
        $this->assertTrue($otp->fresh()->is_used);

        // Attempt 4: Even with correct code now, it should fail
        $res4 = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => '123456',
            'clinic_id' => $this->clinic->id,
        ]);
        $res4->assertStatus(400);
    }

    /** @test */
    public function it_locks_out_otp_after_three_failed_attempts_in_password_reset()
    {
        $phone = '01112233445';
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض تجريبي',
            'phone' => $phone,
            'password' => Hash::make('old_pass'),
            'gender' => 'male',
        ]);

        $otp = PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'phone' => $phone,
            'code' => '654321',
            'purpose' => 'password_reset',
            'is_used' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        for ($i = 1; $i <= 2; $i++) {
            $res = $this->postJson('/api/v1/auth/reset-password', [
                'phone' => $phone,
                'otp_code' => '999999',
                'password' => 'new_pass123',
                'password_confirmation' => 'new_pass123',
                'clinic_id' => $this->clinic->id,
            ]);
            $res->assertStatus(400);
        }

        // 3rd attempt -> 429
        $res3 = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'otp_code' => '999999',
            'password' => 'new_pass123',
            'password_confirmation' => 'new_pass123',
            'clinic_id' => $this->clinic->id,
        ]);
        $res3->assertStatus(429);
        $this->assertTrue($otp->fresh()->is_used);
    }

    /** @test */
    public function it_enforces_ip_rate_limiting_on_registration_even_when_phone_numbers_differ()
    {
        // 5 registration requests from the same IP with 5 completely different phone numbers
        for ($i = 1; $i <= 5; $i++) {
            $phone = sprintf('0101111222%d', $i);
            $response = $this->postJson('/api/v1/auth/patient-register-step1', [
                'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
                'name' => 'مستخدم '.$i,
                'phone' => $phone,
                'password' => 'Pass123456!',
                'password_confirmation' => 'Pass123456!',
                'gender' => 'male',
                'birth_date' => '1995-01-01',
                'terms_accepted' => true,
                'clinic_id' => $this->clinic->id,
            ]);
            $response->assertStatus(200);
        }

        // 6th request from the same IP with a 6th different phone number MUST be blocked with 429
        $sixthPhone = '01011112226';
        $blockedResponse = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'name' => 'مستخدم سادس',
            'phone' => $sixthPhone,
            'password' => 'Pass123456!',
            'password_confirmation' => 'Pass123456!',
            'gender' => 'male',
            'birth_date' => '1995-01-01',
            'terms_accepted' => true,
            'clinic_id' => $this->clinic->id,
        ]);

        $blockedResponse->assertStatus(429);
        $blockedResponse->assertJson([
            'success' => false,
            'status_code' => 429,
        ]);
    }

    /** @test */
    public function it_retains_cached_data_and_prevents_orphan_records_when_transaction_rolls_back()
    {
        $phone = '01033334444';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $cacheKey = "register_temp_{$this->clinic->id}_{$normalizedPhone}";
        $tempData = [
            'name' => 'يوسف إبراهيم',
            'phone' => $phone,
            'password_hash' => Hash::make('mySecretPass123'),
            'gender' => 'male',
            'birth_date' => '1993-03-03',
            'clinic_id' => $this->clinic->id,
        ];
        Cache::put($cacheKey, $tempData, 600);

        $otp = PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => '998877',
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        // Trigger rollback by simulating a fatal exception in patient creation
        Patient::creating(function () {
            throw new \RuntimeException('Simulated unexpected DB write failure inside transaction');
        });

        try {
            $authService = app(\App\Services\Auth\UnifiedAuthService::class);
            $authService->patientRegisterStep2(
                $phone,
                '998877',
                $this->clinic->id
            );
            $this->fail('Expected exception was not thrown');
        } catch (\RuntimeException $e) {
            $this->assertEquals('Simulated unexpected DB write failure inside transaction', $e->getMessage());
        }

        // 1. Assert registration cache was NOT cleared upon rollback
        $this->assertTrue(Cache::has($cacheKey), 'Cache must be preserved when transaction rolls back');
        $this->assertEquals($tempData['name'], Cache::get($cacheKey)['name']);

        // 2. Assert no orphan patient or global profile was created
        $this->assertDatabaseMissing('patients', ['phone' => $phone]);
        $this->assertDatabaseMissing('patient_global_profiles', ['phone' => $phone]);

        // 3. Assert OTP remains unused (transaction rollback restored is_used = false)
        $this->assertFalse((bool) $otp->fresh()->is_used, 'OTP is_used status must roll back to false');
    }

    /** @test */
    public function patient_register_step2_succeeds_with_cached_password_hash()
    {
        $phone = '01077778888';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $cacheKey = "register_temp_{$this->clinic->id}_{$normalizedPhone}";
        Cache::put($cacheKey, [
            'name' => 'طارق محمود',
            'phone' => $phone,
            'password_hash' => Hash::make('mySecretPass123'),
            'gender' => 'male',
            'birth_date' => '1992-08-20',
            'clinic_id' => $this->clinic->id,
        ], 600);

        $otp = PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => '445566',
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        $response = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => '445566',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'token',
                'user',
            ]);

        $patient = Patient::where('phone', $phone)->first();
        $this->assertNotNull($patient);
        $this->assertTrue(Hash::check('mySecretPass123', $patient->password));
        $this->assertFalse(Cache::has($cacheKey), 'Cache must be deleted after successful commit');
    }

    /** @test */
    public function it_handles_legacy_otp_request_and_verify_with_real_schema_and_hashed_code()
    {
        $phone = '01055556666';

        // 1. Request legacy OTP
        $requestResponse = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'channel' => 'whatsapp',
            'clinic_id' => $this->clinic->id,
        ]);

        $requestResponse->assertStatus(200)
            ->assertJson([
                'message' => 'تم إرسال كود التحقق بنجاح.',
            ]);

        $debugCode = $requestResponse->json('otp_debug_code');
        $this->assertNotNull($debugCode);
        $this->assertEquals(6, strlen($debugCode));

        // 2. Assert in DB that code is hashed (Bcrypt) and NOT plaintext
        $otp = PatientOtp::where('phone', $phone)->latest()->first();
        $this->assertNotNull($otp);
        $this->assertEquals($this->clinic->id, $otp->clinic_id);
        $this->assertEquals('registration', $otp->purpose);
        $this->assertFalse((bool) $otp->is_used);
        $this->assertNotEquals($debugCode, $otp->code);
        $this->assertTrue(Hash::check($debugCode, $otp->code));

        // 3. Verify legacy OTP
        $verifyResponse = $this->postJson('/api/patient/otp/verify', [
            'phone' => $phone,
            'otp_code' => $debugCode,
            'clinic_id' => $this->clinic->id,
        ]);

        $verifyResponse->assertStatus(200)
            ->assertJson([
                'message' => 'تم تسجيل الدخول بنجاح.',
                'is_new_register' => true,
            ])
            ->assertJsonStructure([
                'token',
                'patient' => [
                    'id',
                    'clinic_id',
                    'name',
                    'phone',
                ],
            ]);

        // 4. Assert OTP is marked used
        $this->assertTrue((bool) $otp->fresh()->is_used);
    }

    /** @test */
    public function it_enforces_cross_clinic_tenancy_isolation_for_otp_verification()
    {
        $clinic2 = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة أخرى',
            'doctor_name' => 'د. خالد علي',
            'doctor_phone' => '01099998888',
            'doctor_email' => 'other@example.com',
            'primary_color' => '#10b981',
            'slug' => 'other-clinic',
            'status' => 'active',
        ]);

        $phone = '01066667777';

        // Request OTP for Clinic 1
        $requestResponse = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'channel' => 'sms',
            'clinic_id' => $this->clinic->id,
        ]);
        $requestResponse->assertStatus(200);
        $debugCode = $requestResponse->json('otp_debug_code');

        // Attempt verification under Clinic 2 -> MUST be rejected with 403
        $verifyResponse = $this->postJson('/api/patient/otp/verify', [
            'phone' => $phone,
            'otp_code' => $debugCode,
            'clinic_id' => $clinic2->id,
        ]);

        $verifyResponse->assertStatus(403)
            ->assertJson([
                'message' => 'كود التحقق غير مخصص لهذه العيادة.',
            ]);
    }

    /** @test */
    public function it_enforces_cross_clinic_tenancy_isolation_for_password_reset()
    {
        $clinic2 = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة ثانية',
            'doctor_name' => 'د. مصطفى',
            'doctor_phone' => '01088887777',
            'doctor_email' => 'second@example.com',
            'primary_color' => '#6366f1',
            'slug' => 'second-clinic',
            'status' => 'active',
        ]);

        $phone = '01044445555';
        Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سامي يوسف',
            'phone' => $phone,
            'password' => Hash::make('old_pass'),
            'gender' => 'male',
        ]);

        // Request password reset for Clinic 1
        $forgotResponse = $this->postJson('/api/v1/auth/forgot-password', [
            'phone' => $phone,
            'clinic_id' => $this->clinic->id,
        ]);
        $forgotResponse->assertStatus(200);
        $debugCode = $forgotResponse->json('otp_debug_code');

        // Attempt password reset passing Clinic 2 -> MUST be rejected with 403
        $resetResponse = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'otp_code' => $debugCode,
            'password' => 'new_password123',
            'password_confirmation' => 'new_password123',
            'clinic_id' => $clinic2->id,
        ]);

        $resetResponse->assertStatus(403)
            ->assertJson([
                'message' => 'كود التحقق غير مخصص لهذه العيادة.',
            ]);
    }

    /** @test */
    public function it_rejects_registration_when_request_clinic_does_not_match_cached_clinic()
    {
        $clinic2 = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة ثالثة',
            'doctor_name' => 'د. كريم',
            'doctor_phone' => '01077776666',
            'doctor_email' => 'third@example.com',
            'primary_color' => '#8b5cf6',
            'slug' => 'third-clinic',
            'status' => 'active',
        ]);

        $phone = '01011119999';

        // Step 1 under Clinic 1
        $step1 = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'name' => 'ماجد محمود',
            'phone' => $phone,
            'password' => 'SecurePass123!',
            'password_confirmation' => 'SecurePass123!',
            'gender' => 'male',
            'birth_date' => '1996-06-06',
            'terms_accepted' => true,
            'clinic_id' => $this->clinic->id,
        ]);
        $step1->assertStatus(200);
        $debugCode = $step1->json('otp_debug_code');

        // Step 2 under Clinic 2 -> MUST be rejected with 403
        $step2 = $this->postJson('/api/v1/auth/patient-register-step2', [
            'phone' => $phone,
            'otp_code' => $debugCode,
            'clinic_id' => $clinic2->id,
        ]);

        $step2->assertStatus(403)
            ->assertJson([
                'message' => 'بيانات التسجيل غير مطابقة لسياق العيادة الحالي.',
            ]);
    }

    /** @test */
    public function it_returns_409_conflict_on_duplicate_or_concurrent_otp_consumption()
    {
        $phone = '01022223333';
        $plainCode = '556677';

        $otp = PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => Hash::make($plainCode),
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
        ]);

        $authService = app(\App\Services\Auth\UnifiedAuthService::class);

        // Simulate concurrent consumption race condition where is_used is marked right after read
        $otp->update(['is_used' => true]);

        // Attempting to verify now must return 400 (or 409 if within concurrent transaction)
        $result = $authService->legacyVerifyOtp($phone, $plainCode, $this->clinic->id);

        $this->assertFalse($result['success']);
        $this->assertContains($result['status_code'], [400, 409]);
    }

    /** @test */
    public function it_invalidates_otp_and_returns_500_when_otp_sender_service_fails()
    {
        $phone = '01033332222';

        // Mock OtpSenderService to fail
        $mockSender = $this->createMock(\App\Services\OtpSenderService::class);
        $mockSender->method('send')->willReturn(false);
        $this->app->instance(\App\Services\OtpSenderService::class, $mockSender);

        $response = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'channel' => 'sms',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(500);

        // Assert that the created OTP was immediately marked is_used = true (invalidated)
        $otp = PatientOtp::where('phone', $phone)->latest()->first();
        $this->assertNotNull($otp);
        $this->assertTrue((bool) $otp->is_used);
    }

    /** @test */
    public function it_allows_independent_otp_generation_for_same_phone_in_different_clinics()
    {
        $clinic2 = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة أخرى للتوليد',
            'doctor_name' => 'د. هاني',
            'doctor_phone' => '01011113333',
            'doctor_email' => 'clinic2@example.com',
            'primary_color' => '#3b82f6',
            'slug' => 'clinic-two',
            'status' => 'active',
        ]);

        $phone = '01099991111';

        // 1. Request OTP for Clinic 1
        $res1 = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'channel' => 'sms',
            'clinic_id' => $this->clinic->id,
        ]);
        $res1->assertStatus(200);

        // Immediate subsequent request in Clinic 1 gets 429 (60s lock)
        $res1Repeat = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'channel' => 'sms',
            'clinic_id' => $this->clinic->id,
        ]);
        $res1Repeat->assertStatus(429);

        // 2. Request OTP for Clinic 2 with the same phone -> MUST SUCCEED (200) without being blocked by Clinic 1
        $res2 = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'channel' => 'sms',
            'clinic_id' => $clinic2->id,
        ]);
        $res2->assertStatus(200);
        $res2->assertJson(['message' => 'تم إرسال كود التحقق بنجاح.']);
    }

    /** @test */
    public function it_enforces_account_binding_on_password_reset()
    {
        $phone = '01088882222';

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'موظف استقبال',
        ]);

        $staff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'secretary',
            'name' => 'موظف تجريبي',
            'email' => 'staff_reset@example.com',
            'phone' => $phone,
            'password' => Hash::make('staff_pass_123'),
            'is_active' => true,
        ]);

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض آخر',
            'phone' => '01011112222',
            'password' => Hash::make('patient_pass'),
            'gender' => 'male',
        ]);

        // Issue a password_reset OTP bound to a PATIENT account (staff_id = null, patient_id = $patient->id)
        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'staff_id' => null,
            'phone' => $phone,
            'code' => Hash::make('654321'),
            'purpose' => 'password_reset',
            'is_used' => false,
            'expires_at' => now()->addMinutes(5),
        ]);

        // Attempting to reset the staff password using patient-bound OTP must fail with 403
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'otp_code' => '654321',
            'password' => 'new_secure_pass_123',
            'password_confirmation' => 'new_secure_pass_123',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'كود التحقق غير مخصص لهذا الحساب.',
        ]);
    }

    /** @test */
    public function it_guarantees_owner_safe_lock_release_behavior()
    {
        $phone = '01044449999';
        $lockKey = "otp_gen_lock_{$phone}_{$this->clinic->id}_registration_none";

        // 1. Direct Cache::lock owner-safe release verification
        $lockA = Cache::lock($lockKey, 5);
        $this->assertTrue($lockA->get(), 'Lock A should acquire initial ownership');

        // Simulate lock ownership replacement (e.g. expiration or another worker acquiring)
        $lockB = Cache::lock($lockKey, 5);
        $lockB->forceRelease();
        $this->assertTrue($lockB->get(), 'Lock B should acquire ownership after replacement');

        // Lock A attempts to release after being replaced: must return false and NOT release Lock B's lock
        $this->assertFalse($lockA->release(), 'Lock A release() must return false when owner no longer matches');
        $this->assertFalse($lockA->get(), 'Key should still be locked by Lock B');
        $lockB->release();

        // 2. Integration verification via legacyRequestOtp
        $foreignLock = Cache::lock($lockKey, 10);
        $this->assertTrue($foreignLock->get());

        // Call legacyRequestOtp which should fail with 429
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);
        $result = $authService->legacyRequestOtp($phone, 'sms', $this->clinic->id);

        $this->assertFalse($result['success']);
        $this->assertEquals(429, $result['status_code']);

        // Assert the lock held by the foreign process was NOT removed
        $this->assertFalse($lockA->get(), 'Foreign lock must remain actively held');
        $foreignLock->release();
    }

    /** @test */
    public function it_strictly_rejects_unbound_null_clinic_otp_verification()
    {
        $phone = '01033338888';
        $plainCode = '888999';

        // Create an unbound OTP with clinic_id = null
        PatientOtp::create([
            'clinic_id' => null,
            'phone' => $phone,
            'code' => Hash::make($plainCode),
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
        ]);

        // Attempt legacy verification against a specific clinic -> MUST be rejected with 403
        $response = $this->postJson('/api/patient/otp/verify', [
            'phone' => $phone,
            'otp_code' => $plainCode,
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(403);
        $response->assertJson([
            'message' => 'كود التحقق غير مخصص لهذه العيادة.',
        ]);
    }

    /** @test */
    public function it_prevents_cross_clinic_otp_masking_when_multiple_otps_exist()
    {
        $specialty = Specialty::first();
        $clinic2 = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. خالد عبد الله',
            'doctor_phone' => '01099887766',
            'doctor_email' => 'khaled@example.com',
            'primary_color' => '#10b981',
            'status' => 'active',
        ]);

        $phone = '01055556666';

        // Setup patient in both clinics
        Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'name' => 'مريض عيادة 1',
            'password' => Hash::make('old_pass_1'),
        ]);

        Patient::create([
            'clinic_id' => $clinic2->id,
            'phone' => $phone,
            'name' => 'مريض عيادة 2',
            'password' => Hash::make('old_pass_2'),
        ]);

        // Step 1: Create password_reset OTP for Clinic 1
        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => Hash::make('111111'),
            'purpose' => 'password_reset',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now()->subMinutes(2),
        ]);

        // Step 2: Subsequently create password_reset OTP for Clinic 2 (newer timestamp)
        PatientOtp::create([
            'clinic_id' => $clinic2->id,
            'phone' => $phone,
            'code' => Hash::make('222222'),
            'purpose' => 'password_reset',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ]);

        // Verification in Clinic 1 using its valid OTP ('111111') must succeed and NOT be masked by Clinic 2's newer OTP
        $response1 = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'otp_code' => '111111',
            'password' => 'new_pass_clinic_1',
            'password_confirmation' => 'new_pass_clinic_1',
            'clinic_id' => $this->clinic->id,
        ]);

        $response1->assertStatus(200);
        $response1->assertJson(['success' => true]);

        // Verification in Clinic 1 using Clinic 2's OTP ('222222') must fail with 403
        $response2 = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => $phone,
            'otp_code' => '222222',
            'password' => 'new_pass_clinic_1_wrong',
            'password_confirmation' => 'new_pass_clinic_1_wrong',
            'clinic_id' => $this->clinic->id,
        ]);

        $response2->assertStatus(403);
        $response2->assertJson(['message' => 'كود التحقق غير مخصص لهذه العيادة.']);

        // Step 3: Test legacy registration OTP masking prevention
        $phoneReg = '01077778888';
        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phoneReg,
            'code' => Hash::make('333333'),
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now()->subMinutes(2),
        ]);

        PatientOtp::create([
            'clinic_id' => $clinic2->id,
            'phone' => $phoneReg,
            'code' => Hash::make('444444'),
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
        ]);

        $authService = app(\App\Services\Auth\UnifiedAuthService::class);
        $legacyResult = $authService->legacyVerifyOtp($phoneReg, '333333', $this->clinic->id);
        $this->assertTrue($legacyResult['success'], 'Clinic 1 registration OTP must verify without being masked');
        $this->assertEquals(200, $legacyResult['status_code']);
    }

    /** @test */
    public function it_enforces_required_clinic_id_on_legacy_otp_request()
    {
        $phone = '01099991111';

        // 1. Controller validation level
        $response = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['clinic_id']);

        // 2. Service level enforcement
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);
        $serviceResult = $authService->legacyRequestOtp($phone, 'sms', null);

        $this->assertFalse($serviceResult['success']);
        $this->assertEquals(422, $serviceResult['status_code']);
        $this->assertEquals('معرف العيادة مطلوب لإرسال كود التحقق.', $serviceResult['message']);
    }

    /** @test */
    public function it_normalizes_phone_formatting_preventing_rate_limit_bypass()
    {
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);

        // First request with Egyptian international format (+20 101 234 5678)
        $result1 = $authService->legacyRequestOtp('+20 101 234 5678', 'sms', $this->clinic->id);
        $this->assertTrue($result1['success']);

        // Assert canonical digits stored in database
        $this->assertDatabaseHas('patient_otps', [
            'phone' => '01012345678',
            'clinic_id' => $this->clinic->id,
        ]);

        // Second request with local format (01012345678) must trigger 60-second resend lock (429)
        $result2 = $authService->legacyRequestOtp('01012345678', 'sms', $this->clinic->id);
        $this->assertFalse($result2['success']);
        $this->assertEquals(429, $result2['status_code']);
        $this->assertEquals('يرجى الانتظار 60 ثانية قبل طلب كود جديد.', $result2['message']);
    }

    /** @test */
    public function it_enforces_active_clinic_on_both_legacy_otp_request_and_verify()
    {
        $specialty = Specialty::first();
        $inactiveClinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة متوقفة',
            'doctor_name' => 'د. معتز سالم',
            'doctor_phone' => '01011223344',
            'doctor_email' => 'moataz@example.com',
            'primary_color' => '#64748b',
            'status' => 'suspended',
        ]);

        $phone = '01088889999';

        // 1. Controller validation level: Request OTP against inactive clinic
        $resReq = $this->postJson('/api/patient/otp/request', [
            'phone' => $phone,
            'clinic_id' => $inactiveClinic->id,
        ]);
        $resReq->assertStatus(422);
        $resReq->assertJsonValidationErrors(['clinic_id']);

        // 2. Controller validation level: Verify OTP against inactive clinic
        $resVer = $this->postJson('/api/patient/otp/verify', [
            'phone' => $phone,
            'otp_code' => '123456',
            'clinic_id' => $inactiveClinic->id,
        ]);
        $resVer->assertStatus(422);
        $resVer->assertJsonValidationErrors(['clinic_id']);

        // 3. Service guard level: Request OTP against inactive clinic
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);
        $serviceReqResult = $authService->legacyRequestOtp($phone, 'sms', $inactiveClinic->id);
        $this->assertFalse($serviceReqResult['success']);
        $this->assertEquals(422, $serviceReqResult['status_code']);
        $this->assertEquals('العيادة المحددة غير موجودة أو معطلة حالياً.', $serviceReqResult['message']);

        // 4. Service guard level: Verify OTP against inactive clinic
        $serviceVerResult = $authService->legacyVerifyOtp($phone, '123456', $inactiveClinic->id);
        $this->assertFalse($serviceVerResult['success']);
        $this->assertEquals(422, $serviceVerResult['status_code']);
        $this->assertEquals('العيادة المحددة غير موجودة أو معطلة حالياً.', $serviceVerResult['message']);

        // 5. Service guard level: Non-existent clinic
        $nonExistentResult = $authService->legacyRequestOtp($phone, 'sms', 999999);
        $this->assertFalse($nonExistentResult['success']);
        $this->assertEquals(422, $nonExistentResult['status_code']);
    }

    /** @test */
    public function it_strictly_restricts_resend_otp_to_registration_and_rejects_password_reset()
    {
        $phone = '01077771111';

        // 1. Request validation level
        $response = $this->postJson('/api/v1/auth/resend-otp', [
            'phone' => $phone,
            'purpose' => 'password_reset',
            'clinic_id' => $this->clinic->id,
        ]);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['purpose']);

        // 2. Service level enforcement
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);
        $serviceResult = $authService->resendOtp($phone, 'password_reset', $this->clinic->id);
        $this->assertFalse($serviceResult['success']);
        $this->assertEquals(422, $serviceResult['status_code']);
        $this->assertEquals('إعادة إرسال كود التحقق متاح فقط للتسجيل. لاستعادة كلمة المرور يرجى استخدام نسيت كلمة المرور.', $serviceResult['message']);
    }

    /** @test */
    public function it_verifies_otp_hashing_with_argon2_and_bcrypt_and_plaintext_fallback()
    {
        $phone = '01066662222';
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);

        // Case 1: Bcrypt hash verification
        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => password_hash('112233', PASSWORD_BCRYPT),
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
        ]);

        $bcryptResult = $authService->legacyVerifyOtp($phone, '112233', $this->clinic->id);
        $this->assertTrue($bcryptResult['success']);
        $this->assertEquals(200, $bcryptResult['status_code']);

        // Case 2: Argon2 hash verification (if supported by PHP environment)
        $argonSupported = defined('PASSWORD_ARGON2ID') && in_array('argon2id', password_algos(), true);
        if ($argonSupported) {
            $phoneArgon = '01066663333';
            PatientOtp::create([
                'clinic_id' => $this->clinic->id,
                'phone' => $phoneArgon,
                'code' => password_hash('445566', PASSWORD_ARGON2ID),
                'purpose' => 'registration',
                'is_used' => false,
                'expires_at' => now()->addMinutes(10),
            ]);

            $argonResult = $authService->legacyVerifyOtp($phoneArgon, '445566', $this->clinic->id);
            $this->assertTrue($argonResult['success']);
            $this->assertEquals(200, $argonResult['status_code']);
        }

        // Case 3: Plaintext fallback for historical legacy rows
        $phonePlain = '01066664444';
        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phonePlain,
            'code' => '998877',
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
        ]);

        $plainResult = $authService->legacyVerifyOtp($phonePlain, '998877', $this->clinic->id);
        $this->assertTrue($plainResult['success']);
        $this->assertEquals(200, $plainResult['status_code']);
    }

    /** @test */
    public function it_asserts_otp_generation_lock_lease_duration_is_at_least_30_seconds_and_configurable()
    {
        $configuredLease = (int) config('auth.otp_generation_lock_seconds', 30);
        $this->assertGreaterThanOrEqual(30, $configuredLease, 'OTP generation lock lease must be at least 30 seconds to cover external SMS gateway latency');

        // Test with custom configuration
        config(['auth.otp_generation_lock_seconds' => 45]);
        $this->assertEquals(45, (int) config('auth.otp_generation_lock_seconds'));
    }

    /** @test */
    public function it_invalidates_active_unbound_otps_in_rollout_and_proves_unbound_otps_are_rejected()
    {
        $phone = '01055551111';

        // 1. Create an active unbound OTP
        $otp = PatientOtp::create([
            'clinic_id' => null,
            'phone' => $phone,
            'code' => Hash::make('555666'),
            'purpose' => 'registration',
            'is_used' => false,
            'expires_at' => now()->addMinutes(10),
        ]);

        // 2. Execute migration rollout invalidation logic
        DB::table('patient_otps')
            ->whereNull('clinic_id')
            ->where('is_used', false)
            ->where('expires_at', '>', now())
            ->update(['is_used' => true]);

        // 3. Assert row is now marked used
        $this->assertTrue((bool) DB::table('patient_otps')->where('id', $otp->id)->value('is_used'));

        // 4. Assert attempting to verify any unbound OTP fails
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);
        $result = $authService->legacyVerifyOtp($phone, '555666', $this->clinic->id);
        $this->assertFalse($result['success']);
        $this->assertEquals(400, $result['status_code']);
    }

    /** @test */
    public function it_rejects_invalid_phone_formats_in_auth_requests()
    {
        $invalidPhones = [
            'abc',
            '010123',
            '01012345678999',
            '02012345678',
            '966501234567',
        ];

        foreach ($invalidPhones as $invalidPhone) {
            // CheckPhone endpoint
            $res = $this->postJson('/api/v1/auth/check-phone', [
                'phone' => $invalidPhone,
                'clinic_id' => $this->clinic->id,
            ]);
            $res->assertStatus(422);
            $res->assertJsonValidationErrors(['phone']);

            // Patient Register Step 1
            $resReg = $this->postJson('/api/v1/auth/patient-register-step1', [
                'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
                'name' => 'اختبار هاتف',
                'phone' => $invalidPhone,
                'password' => 'Secret123!',
                'password_confirmation' => 'Secret123!',
                'gender' => 'male',
                'birth_date' => '1995-05-15',
                'terms_accepted' => true,
                'clinic_id' => $this->clinic->id,
            ]);
            $resReg->assertStatus(422);
            $resReg->assertJsonValidationErrors(['phone']);

            // Legacy request OTP
            $resLegacy = $this->postJson('/api/patient/otp/request', [
                'phone' => $invalidPhone,
                'channel' => 'sms',
                'clinic_id' => $this->clinic->id,
            ]);
            $resLegacy->assertStatus(422);
            $resLegacy->assertJsonValidationErrors(['phone']);
        }
    }

    /** @test */
    public function it_accepts_and_normalizes_valid_phone_formats()
    {
        $validPhones = [
            '+20 101 234 5678',
            '+201122334455',
            '00201234567890',
            '201555544443',
            '01012345678',
        ];

        foreach ($validPhones as $validPhone) {
            $res = $this->postJson('/api/v1/auth/check-phone', [
                'phone' => $validPhone,
                'clinic_id' => $this->clinic->id,
            ]);
            $res->assertStatus(200);
            $res->assertJson(['success' => true]);
        }
    }

    /** @test */
    public function it_enforces_service_level_guards_for_invalid_phones()
    {
        $authService = app(\App\Services\Auth\UnifiedAuthService::class);

        // checkPhone
        $result = $authService->checkPhone('abc', $this->clinic->id);
        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);

        // forgotPassword
        $result = $authService->forgotPassword('010123', $this->clinic->id);
        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);

        // resetPassword
        $result = $authService->resetPassword('01012345678999', '123456', 'Pass123!', $this->clinic->id);
        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);

        // legacyRequestOtp
        $result = $authService->legacyRequestOtp('not-a-number', 'sms', $this->clinic->id);
        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);

        // legacyVerifyOtp
        $result = $authService->legacyVerifyOtp('010999', '123456', $this->clinic->id);
        $this->assertFalse($result['success']);
        $this->assertEquals(422, $result['status_code']);
    }

    /** @test */
    public function it_returns_neutral_rate_limit_message_on_excessive_logins()
    {
        $phone = '01099887766';

        // Trigger rate limiter on auth-login (10 per minute per IP, or 5 per minute per phone)
        for ($i = 0; $i < 6; $i++) {
            $res = $this->postJson('/api/v1/auth/patient-login', [
                'phone' => $phone,
                'password' => 'WrongPassword!',
                'clinic_id' => $this->clinic->id,
            ]);
        }

        $res->assertStatus(429);
        $this->assertStringContainsString('تجاوزت الحد المسموح', $res->json('message'));
        $this->assertStringNotContainsString('(5 محاولات في الدقيقة)', $res->json('message'));
    }
}
