<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\PatientOtp;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            'doctor_phone' => '0500000000',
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
            'phone' => '0501112223',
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
            'phone' => '0509998887',
            'email' => 'mona@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => false,
        ]);
    }

    /** @test */
    public function it_identifies_existing_active_staff_user_on_check_phone()
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '0501112223',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'staff',
                'requires_password' => true,
            ]);
    }

    /** @test */
    public function it_denies_check_phone_for_inactive_staff_user()
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '0509998887',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'عذراً، هذا الحساب معطل حالياً من قِبل الإدارة.',
            ]);
    }

    /** @test */
    public function it_identifies_patient_user_and_sends_otp_on_check_phone()
    {
        $phone = '0555555555';

        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => $phone,
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'user_type' => 'patient',
                'requires_otp' => true,
            ]);

        $this->assertDatabaseHas('patient_otps', [
            'phone' => $phone,
            'is_used' => false,
        ]);
    }

    /** @test */
    public function it_enforces_60_second_resend_lock_for_otp()
    {
        $phone = '0554443332';

        // First OTP request
        $this->postJson('/api/v1/auth/check-phone', [
            'phone' => $phone,
        ]);

        // Immediate second OTP request (resend lock trigger)
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => $phone,
        ]);

        $response->assertStatus(429)
            ->assertJson([
                'success' => false,
            ]);
    }

    /** @test */
    public function it_enforces_hourly_limit_of_5_otp_attempts()
    {
        $phone = '0557778899';

        // Create 5 OTP records manually within the past hour
        for ($i = 0; $i < 5; $i++) {
            PatientOtp::create([
                'phone' => $phone,
                'code' => '12345' . $i,
                'expires_at' => now()->addMinutes(5),
                'created_at' => now()->subMinutes(10 * $i + 2),
            ]);
        }

        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => $phone,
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
            'phone' => '0501112223',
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
            'phone' => '0501112223',
            'password' => 'wrongpassword',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة.',
            ]);
    }

    /** @test */
    public function patient_can_verify_otp_and_login()
    {
        $phone = '0566667777';
        $otpCode = '654321';

        PatientOtp::create([
            'phone' => $phone,
            'code' => $otpCode,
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
        $phone = '0566667777';
        $otpCode = '654321';

        PatientOtp::create([
            'phone' => $phone,
            'code' => $otpCode,
            'expires_at' => now()->addMinutes(5),
            'is_used' => true, // Already used
        ]);

        $response = $this->postJson('/api/v1/auth/patient-verify-otp', [
            'phone' => $phone,
            'otp_code' => $otpCode,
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
            'phone' => '0599991111',
            'name' => 'مريض جديد',
        ]);

        $token = $patient->createToken('test_token', ['guard:patient'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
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
                ]
            ]);

        $this->assertDatabaseHas('patients', [
            'id' => $patient->id,
            'name' => 'خالد عبد الله',
            'email' => 'khaled@example.com',
        ]);
    }
}
