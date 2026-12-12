<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use App\Services\Admin\ClinicFeatureService;
use Tests\TestCase;

class UnifiedAuthLocalizationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();
        config(['clinicapps.multi_language_enabled' => true]);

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
    public function patient_login_with_wrong_password_returns_english_message_and_error_code(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'John Doe',
            'phone' => '01012345678',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $response = $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/auth/patient-login', [
                'phone' => '01012345678',
                'password' => 'wrong-pass',
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'status_code' => 401,
                'error_code' => 'INVALID_CREDENTIALS',
                'message' => 'Invalid login credentials.',
            ]);

        // Assert strictly zero Arabic characters in response body
        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $response->getContent());
    }

    /** @test */
    public function patient_login_with_wrong_password_returns_arabic_message_in_arabic_mode(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'علي حسن',
            'phone' => '01012345678',
            'password' => Hash::make('secret123'),
            'status' => 'active',
        ]);

        $response = $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/auth/patient-login', [
                'phone' => '01012345678',
                'password' => 'wrong-pass',
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertStatus(401)
            ->assertJson([
                'success' => false,
                'status_code' => 401,
                'error_code' => 'INVALID_CREDENTIALS',
                'message' => 'بيانات الدخول غير صحيحة.',
            ]);
    }

    /** @test */
    public function forgot_password_returns_english_message_when_patient_not_found(): void
    {
        $response = $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/auth/forgot-password', [
                'phone' => '01099999999',
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status_code' => 200,
                'message' => 'If an account exists, a verification code will be sent.',
            ])
            ->assertJsonMissing(['error_code' => 'PHONE_NOT_FOUND']);

        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $response->getContent());
    }

    /** @test */
    public function forgot_password_returns_arabic_message_when_patient_not_found_in_arabic_mode(): void
    {
        $response = $this->withHeader('Accept-Language', 'ar')
            ->postJson('/api/v1/auth/forgot-password', [
                'phone' => '01099999999',
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status_code' => 200,
                'message' => 'إذا كان الرقم مرتبطاً بحساب، فسيتم إرسال كود التحقق.',
            ])
            ->assertJsonMissing(['error_code' => 'PHONE_NOT_FOUND']);
    }

    /** @test */
    public function validation_errors_return_english_messages_when_accept_language_en(): void
    {
        $response = $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/auth/patient-register-step1', [
                'id_document_type' => 'passport', 'national_id' => 'P'.strtoupper(substr(md5(uniqid('', true)), 0, 9)), // identity is now required
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['phone', 'name', 'password', 'terms_accepted', 'birth_date']);

        $errors = $response->json('errors');
        $this->assertEquals('Phone number is required.', $errors['phone'][0]);
        $this->assertEquals('Name is required.', $errors['name'][0]);
        $this->assertEquals('Birth date is required.', $errors['birth_date'][0]);
        $this->assertEquals('Terms and conditions must be accepted to register.', $errors['terms_accepted'][0]);

        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $response->getContent());
    }

    /** @test */
    public function x_app_locale_header_is_also_honored_for_english(): void
    {
        $response = $this->withHeader('X-App-Locale', 'en')
            ->postJson('/api/v1/auth/forgot-password', [
                'phone' => '01099999999',
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status_code' => 200,
                'message' => 'If an account exists, a verification code will be sent.',
            ])
            ->assertJsonMissing(['error_code' => 'PHONE_NOT_FOUND']);

        $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', $response->getContent());
    }

    /** @test */
    public function it_ignores_accept_language_en_when_multi_language_disabled(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);

        $response = $this->withHeader('Accept-Language', 'en')
            ->postJson('/api/v1/auth/forgot-password', [
                'phone' => '01099999999',
                'clinic_id' => $this->clinic->id,
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'status_code' => 200,
                'message' => 'إذا كان الرقم مرتبطاً بحساب، فسيتم إرسال كود التحقق.',
            ])
            ->assertJsonMissing(['error_code' => 'PHONE_NOT_FOUND']);
    }

    protected function tearDown(): void
    {
        config(['clinicapps.multi_language_enabled' => false]);
        parent::tearDown();
    }
}
