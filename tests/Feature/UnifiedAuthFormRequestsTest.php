<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientOtp;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class UnifiedAuthFormRequestsTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب وجراحة القلب',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة القلب التخصصية',
            'doctor_name' => 'د. حسام غالي',
            'doctor_phone' => '01055555555',
            'primary_color' => '#1E6BFF',
            'slug' => 'heart-center',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);
    }

    /** @test */
    public function patient_register_step1_validates_required_fields_with_arabic_messages(): void
    {
        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone', 'name', 'password', 'terms_accepted', 'birth_date']);

        $errors = $response->json('errors');
        $this->assertEquals('رقم الهاتف مطلوب.', $errors['phone'][0]);
        $this->assertEquals('الاسم مطلوب.', $errors['name'][0]);
        $this->assertEquals('تاريخ الميلاد مطلوب.', $errors['birth_date'][0]);
        $this->assertEquals('يجب الموافقة على الشروط والأحكام لتسجيل حساب جديد.', $errors['terms_accepted'][0]);
    }

    /** @test */
    public function patient_register_step1_validates_birth_date_must_be_valid_and_in_the_past(): void
    {
        // Future date test
        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'clinic_id' => $this->clinic->id,
            'phone' => '01011112222',
            'name' => 'أحمد علي',
            'birth_date' => now()->addDays(2)->format('Y-m-d'),
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms_accepted' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['birth_date']);

        $this->assertEquals('تاريخ الميلاد يجب أن يكون تاريخاً سابقاً لتاريخ اليوم.', $response->json('errors.birth_date.0'));

        // Invalid format test
        $response = $this->postJson('/api/v1/auth/patient-register-step1', [
            'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
            'clinic_id' => $this->clinic->id,
            'phone' => '01011112222',
            'name' => 'أحمد علي',
            'birth_date' => 'invalid-date',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms_accepted' => true,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['birth_date']);
    }

    /** @test */
    public function patient_login_validates_required_fields_with_arabic_messages(): void
    {
        $response = $this->postJson('/api/v1/auth/patient-login', [
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone', 'password']);

        $errors = $response->json('errors');
        $this->assertEquals('رقم الهاتف مطلوب.', $errors['phone'][0]);
        $this->assertEquals('كلمة المرور مطلوبة.', $errors['password'][0]);
    }

    /** @test */
    public function forgot_password_validates_phone_field(): void
    {
        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        $errors = $response->json('errors');
        $this->assertEquals('رقم الهاتف مطلوب.', $errors['phone'][0]);
    }

    /** @test */
    public function reset_password_validates_otp_and_password_confirmation(): void
    {
        $response = $this->postJson('/api/v1/auth/reset-password', [
            'phone' => '01000000000',
            'otp_code' => '12', // too short
            'password' => '123', // too short
            'password_confirmation' => '456', // mismatch
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['otp_code', 'password']);

        $errors = $response->json('errors');
        $this->assertEquals('كود التحقق يجب أن يتكون من 6 أرقام.', $errors['otp_code'][0]);
        $this->assertEquals('يجب ألا تقل كلمة المرور عن 6 أحرف.', $errors['password'][0]);
    }

    /** @test */
    public function complete_patient_profile_requires_authentication(): void
    {
        $response = $this->postJson('/api/v1/auth/patient-complete-profile', [
            'name' => 'مريض تجريبي',
        ]);

        $response->assertStatus(401);
    }

    /** @test */
    public function patient_login_fails_with_wrong_password(): void
    {
        Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض تجريبي',
            'phone' => '01011112222',
            'password' => Hash::make('correctpassword'),
        ]);

        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01011112222',
            'password' => 'wrongpassword',
            'clinic_id' => $this->clinic->id,
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'message' => 'بيانات الدخول غير صحيحة.',
            ]);
    }

    /** @test */
    public function authenticated_user_can_logout_and_revoke_sanctum_token(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض خروج',
            'phone' => '01033334444',
            'password' => Hash::make('password123'),
        ]);

        $token = $patient->createToken('test_token', ['guard:patient'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل الخروج بنجاح.',
            ]);

        $this->assertDatabaseMissing('personal_access_tokens', [
            'tokenable_id' => $patient->id,
            'tokenable_type' => Patient::class,
        ]);
    }

    /** @test */
    public function check_phone_fails_for_non_existent_clinic(): void
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '01000000000',
            'clinic_id' => 99999,
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['clinic_id']);
    }
}
