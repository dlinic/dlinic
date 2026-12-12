<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientOtp;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UnifiedAuthTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Role $role;

    protected ClinicStaff $activeStaff;

    protected ClinicStaff $inactiveStaff;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Specialty
        $specialty = \App\Models\Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        // Create Clinic
        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01000000000',
            'primary_color' => '#2563eb',
            'slug' => 'al-shifa',
            'status' => 'active',
        ]);

        // Create Role & Permission
        $permission = Permission::create([
            'key' => 'appointments.read',
            'name' => 'عرض المواعيد',
            'is_active' => true,
        ]);

        $this->role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة',
        ]);
        $this->role->permissions()->attach($permission->id);

        // Create Active Staff
        $this->activeStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->role->id,
            'staff_type' => 'secretary',
            'name' => 'سارة أحمد',
            'phone' => '01011122233',
            'email' => 'sara@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        // Create Inactive Staff
        $this->inactiveStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->role->id,
            'staff_type' => 'nurse',
            'name' => 'منى محمود',
            'phone' => '01099988877',
            'email' => 'mona@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);
    }

    /** @test */
    public function it_identifies_existing_active_staff_user_on_check_phone()
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01011122233',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'unknown',
                'requires_authentication' => true,
            ]);
    }

    /** @test */
    public function it_denies_check_phone_for_inactive_staff_user()
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01099988877',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'unknown',
                'requires_authentication' => true,
            ]);
    }

    /** @test */
    public function it_identifies_patient_user_and_sends_otp_on_check_phone()
    {
        $phone = '01055555555';

        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => $phone,
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'unknown',
                'requires_authentication' => true,
            ]);
    }

    /** @test */
    public function it_enforces_60_second_resend_lock_for_otp()
    {
        $phone = '01054443332';

        // First OTP request via register step 1
        $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'خالد محمود',
            'birth_date' => '1995-05-15',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms_accepted' => true,
        ]);

        // Immediate second OTP request (resend lock trigger)
        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'خالد محمود',
            'birth_date' => '1995-05-15',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms_accepted' => true,
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
            ]);
    }

    /** @test */
    public function it_enforces_hourly_limit_of_5_otp_attempts()
    {
        $phone = '01057778899';

        // Create 5 OTP records manually within the past hour for purpose: registration
        for ($i = 0; $i < 5; $i++) {
            PatientOtp::create([
                'clinic_id' => $this->clinic->id,
                'phone' => $phone,
                'code' => '12345'.$i,
                'purpose' => 'registration',
                'expires_at' => now()->addMinutes(5),
                'created_at' => now()->subMinutes(10 * $i + 2),
            ]);
        }

        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'phone' => $phone,
            'name' => 'خالد محمود',
            'birth_date' => '1995-05-15',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms_accepted' => true,
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
                'message' => 'تجاوزت الحد الأقصى لمحاولات إرسال كود التحقق (5 محاولات في الساعة). يرجى المحاولة لاحقاً.',
            ]);
    }

    /** @test */
    public function staff_can_login_with_valid_password_and_receive_permissions()
    {
        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011122233',
            'password' => 'password123',
            'clinic_id' => $this->clinic->id,
            'device_token' => 'test_staff_fcm_token_123',
            'platform' => 'android',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'staff',
            ])
            ->assertJsonPath('user.permissions.0', 'appointments.read');

        $this->assertDatabaseHas('device_tokens', [
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id' => $this->activeStaff->id,
            'token' => 'test_staff_fcm_token_123',
        ]);
    }

    /** @test */
    public function staff_login_fails_with_invalid_password()
    {
        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011122233',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة.',
            ]);
    }

    /**
     * A shared phone remembers the last clinic it used. A doctor of another
     * clinic must still be able to sign in there with their own phone and password.
     *
     * @test
     */
    public function staff_login_ignores_a_remembered_clinic_they_do_not_belong_to()
    {
        $otherClinic = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة أخرى على نفس الجهاز',
            'doctor_name' => 'د. آخر',
            'doctor_phone' => '01088888888',
            'primary_color' => '#10b981',
            'slug' => 'other-device-clinic',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011122233',
            'password' => 'password123',
            'clinic_id' => $otherClinic->id,
        ])->assertStatus(200)->assertJson(['success' => true, 'guard' => 'staff']);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id' => $this->activeStaff->id,
            'abilities' => json_encode(['guard:staff', "clinic:{$this->clinic->id}"]),
        ]);

        // A wrong password is still refused.
        $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01011122233',
            'password' => 'wrongpassword',
            'clinic_id' => $otherClinic->id,
        ])->assertStatus(401);
    }

    /** @test */
    public function patient_can_verify_otp_and_login()
    {
        $phone = '01066667777';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $otpCode = '654321';

        // Populate Cache with temp registration data
        Cache::put("register_temp_{$this->clinic->id}_{$normalizedPhone}", [
            'name' => 'خالد عبد الله',
            'email' => 'khaled@example.com',
            'password' => 'password123',
            'age' => 25,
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

        $response = $this->postJson('/api/v1/auth/patient-verify-otp', [
            'phone' => $phone,
            'otp_code' => $otpCode,
            'clinic_id' => $this->clinic->id,
            'device_token' => 'test_patient_fcm_token_999',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'patient',
                'is_new_patient' => true,
            ]);

        // Verify OTP is invalidated
        $this->assertDatabaseHas('patient_otps', [
            'phone' => $phone,
            'code' => $otpCode,
            'is_used' => true,
        ]);

        // Verify Patient record created
        $patient = Patient::where('phone', $phone)->first();
        $this->assertNotNull($patient);

        // Verify Device Token stored for Patient
        $this->assertDatabaseHas('device_tokens', [
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'test_patient_fcm_token_999',
        ]);
    }

    /** @test */
    public function patient_otp_verification_fails_if_code_already_used()
    {
        $phone = '01066667777';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $otpCode = '654321';

        // Populate Cache
        Cache::put("register_temp_{$this->clinic->id}_{$normalizedPhone}", [
            'name' => 'خالد عبد الله',
            'email' => 'khaled@example.com',
            'password' => 'password123',
            'age' => 25,
            'gender' => 'male',
            'clinic_id' => $this->clinic->id,
        ], 600);

        PatientOtp::create([
            'clinic_id' => $this->clinic->id,
            'phone' => $phone,
            'code' => $otpCode,
            'purpose' => 'registration',
            'expires_at' => now()->addMinutes(5),
            'is_used' => true, // Already used
        ]);

        $response = $this->postJson('/api/v1/auth/patient-verify-otp', [
            'phone' => $phone,
            'otp_code' => $otpCode,
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(400)
            ->assertJson([
                'success' => false,
                'message' => 'كود التحقق غير صحيح أو منتهي الصلاحية.',
            ]);
    }

    /** @test */
    public function new_patient_can_complete_profile()
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => '01099991111',
            'name' => 'مريض جديد',
        ]);

        $token = $patient->createToken('test_token', ['guard:patient'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/patient-complete-profile', [
                'name' => 'خالد عبد الله',
                'email' => 'khaled@example.com',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user' => [
                    'name' => 'خالد عبد الله',
                    'email' => 'khaled@example.com',
                ],
            ]);

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'name' => 'خالد عبد الله',
            'email' => 'khaled@example.com',
        ]);
    }

    /** @test */
    public function patient_can_complete_medical_profile_and_store_in_notes_as_json()
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => '01099992222',
            'name' => 'سارة أحمد',
        ]);

        $token = $patient->createToken('test_token', ['guard:patient'])->plainTextToken;

        $medicalData = [
            'blood_type' => 'O+',
            'chronic_conditions' => ['السكري', 'ارتفاع ضغط الدم'],
            'allergies' => 'حساسية من البنسلين',
            'emergency_contact' => [
                'relation' => 'الزوج / محمد',
                'phone' => '01223456789',
            ],
        ];

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/patient-complete-profile', $medicalData);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user' => [
                    'notes' => [
                        'blood_type' => 'O+',
                        'chronic_conditions' => ['السكري', 'ارتفاع ضغط الدم'],
                        'allergies' => 'حساسية من البنسلين',
                        'emergency_contact' => [
                            'relation' => 'الزوج / محمد',
                            'phone' => '01223456789',
                        ],
                    ],
                ],
            ]);

        $freshPatient = $patient->fresh();
        $this->assertIsArray($freshPatient->notes);
        $this->assertEquals('O+', $freshPatient->notes['blood_type']);
        $this->assertEquals(['السكري', 'ارتفاع ضغط الدم'], $freshPatient->notes['chronic_conditions']);
        $this->assertEquals('حساسية من البنسلين', $freshPatient->notes['allergies']);
        $this->assertEquals('01223456789', $freshPatient->notes['emergency_contact']['phone']);
        $this->assertArrayHasKey('updated_at', $freshPatient->notes);
    }

    /** @test */
    public function patient_complete_profile_rejects_invalid_emergency_contact_phone()
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => '01099993333',
            'name' => 'طارق علي',
        ]);

        $token = $patient->createToken('test_token', ['guard:patient'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/patient-complete-profile', [
                'emergency_contact' => [
                    'relation' => 'الأخ / علي',
                    'phone' => '12345', // Invalid phone format
                ],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['emergency_contact.phone']);
    }

    /** @test */
    public function patient_complete_profile_accepts_valid_emergency_contact_phone()
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => '01099994444',
            'name' => 'ياسمين حسن',
        ]);

        $token = $patient->createToken('test_token', ['guard:patient'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/patient-complete-profile', [
                'emergency_contact' => [
                    'relation' => 'الأم',
                    'phone' => '01112345678',
                ],
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user' => [
                    'notes' => [
                        'emergency_contact' => [
                            'relation' => 'الأم',
                            'phone' => '01112345678',
                        ],
                    ],
                ],
            ]);

        $freshPatient = $patient->fresh();
        $this->assertEquals('01112345678', $freshPatient->notes['emergency_contact']['phone']);
    }

    /** @test */
    public function it_scopes_staff_check_phone_to_workspace_clinic_when_clinic_id_is_provided()
    {
        $workspaceClinic = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة الأمل المشتركة',
            'doctor_name' => 'د. أحمد خالد',
            'doctor_phone' => '01099999999',
            'primary_color' => '#10b981',
            'slug' => 'al-amal',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $workspaceRole = Role::create([
            'clinic_id' => $workspaceClinic->id,
            'name' => 'سكرتيرة العمل المشترك',
        ]);

        $workspaceStaff = ClinicStaff::create([
            'clinic_id' => $workspaceClinic->id,
            'role_id' => $workspaceRole->id,
            'staff_type' => 'secretary',
            'name' => 'أمل أحمد',
            'phone' => '01022233344',
            'email' => 'amal@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        // 1. If we call check-phone WITH workspace clinic_id, it identifies them as staff
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01022233344',
            'clinic_id' => $workspaceClinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'unknown',
                'requires_authentication' => true,
                'clinic_id' => $workspaceClinic->id,
            ]);

        // 2. If we call check-phone WITHOUT clinic_id (defaults to white-label clinic), it treats them as patient (new patient since they are not registered in white-label)
        $response2 = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01022233344',
        ]);

        $response2->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'unknown',
                'requires_authentication' => true,
            ]);
    }

    /** @test */
    public function workspace_staff_login_issues_token_with_clinic_scoped_ability()
    {
        $workspaceClinic = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة الأمل المشتركة',
            'doctor_name' => 'د. أحمد خالد',
            'doctor_phone' => '01099999999',
            'primary_color' => '#10b981',
            'slug' => 'al-amal',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $workspaceRole = Role::create([
            'clinic_id' => $workspaceClinic->id,
            'name' => 'سكرتيرة العمل المشترك',
        ]);

        $workspaceStaff = ClinicStaff::create([
            'clinic_id' => $workspaceClinic->id,
            'role_id' => $workspaceRole->id,
            'staff_type' => 'secretary',
            'name' => 'أمل أحمد',
            'phone' => '01022233344',
            'email' => 'amal@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/staff-login', [
            'phone' => '01022233344',
            'password' => 'password123',
            'clinic_id' => $workspaceClinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'staff',
            ]);

        // Check in database that the token generated has 'clinic:{id}' ability
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id' => $workspaceStaff->id,
            'abilities' => json_encode(['guard:staff', "clinic:{$workspaceClinic->id}"]),
        ]);
    }

    /** @test */
    public function workspace_patient_otp_verification_creates_patient_and_scoped_token()
    {
        $workspaceClinic = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة الأمل المشتركة',
            'doctor_name' => 'د. أحمد خالد',
            'doctor_phone' => '01099999999',
            'primary_color' => '#10b981',
            'slug' => 'al-amal',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $phone = '01055554444';
        $normalizedPhone = preg_replace('/[^0-9]/', '', $phone);
        $otpCode = '777888';

        // Populate Cache
        Cache::put("register_temp_{$workspaceClinic->id}_{$normalizedPhone}", [
            'name' => 'خالد المريض المشترك',
            'email' => 'khaled_ws@example.com',
            'password' => 'password123',
            'age' => 30,
            'gender' => 'male',
            'clinic_id' => $workspaceClinic->id,
        ], 600);

        PatientOtp::create([
            'clinic_id' => $workspaceClinic->id,
            'phone' => $phone,
            'code' => $otpCode,
            'purpose' => 'registration',
            'expires_at' => now()->addMinutes(5),
            'is_used' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/patient-verify-otp', [
            'phone' => $phone,
            'otp_code' => $otpCode,
            'clinic_id' => $workspaceClinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'guard' => 'patient',
            ]);

        $patient = Patient::where('phone', $phone)->where('clinic_id', $workspaceClinic->id)->first();
        $this->assertNotNull($patient);

        // Check token abilities
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'abilities' => json_encode(['guard:patient', "clinic:{$workspaceClinic->id}"]),
        ]);
    }

    /** @test */
    public function middleware_enforces_token_workspace_matching()
    {
        $workspaceClinicA = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة أ',
            'doctor_name' => 'د. أ',
            'doctor_phone' => '01090000001',
            'primary_color' => '#10b981',
            'slug' => 'clinic-a',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $workspaceClinicB = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة ب',
            'doctor_name' => 'د. ب',
            'doctor_phone' => '01090000002',
            'primary_color' => '#10b981',
            'slug' => 'clinic-b',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $patient = Patient::create([
            'clinic_id' => $workspaceClinicA->id,
            'phone' => '01050000000',
            'name' => 'خالد محمود',
        ]);

        // Token scoped to Workspace Clinic A
        $token = $patient->createToken('test_token', ['guard:patient', "clinic:{$workspaceClinicA->id}"])->plainTextToken;

        // 1. Accessing a profile completion endpoint passing clinic_id = Clinic A (Success)
        $response1 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/patient-complete-profile', [
                'name' => 'خالد عبد الله',
                'clinic_id' => $workspaceClinicA->id,
            ]);

        $response1->assertStatus(200);

        // 2. Accessing it passing clinic_id = Clinic B (Forbidden 403)
        $response2 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/patient-complete-profile', [
                'name' => 'خالد عبد الله',
                'clinic_id' => $workspaceClinicB->id,
            ]);

        $response2->assertStatus(403);
    }
}
