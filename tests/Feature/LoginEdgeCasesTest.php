<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Services\Auth\UnifiedAuthService;
use App\Support\PhoneNormalizer;
use Database\Seeders\MoSaberE2ESeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->seed(MoSaberE2ESeeder::class);
    }

    /**
     * Test phone normalizer converts Eastern Arabic numerals to Western digits.
     */
    public function test_phone_normalizer_handles_eastern_arabic_digits(): void
    {
        $arabicPhone = '٠١٠٩٩٢٤٨٧٦٤';
        $normalized = PhoneNormalizer::normalize($arabicPhone);
        $this->assertEquals('01099248764', $normalized);
        $this->assertTrue(PhoneNormalizer::isValid($arabicPhone));
    }

    /**
     * Test phone normalizer handles 10-digit input omitting leading zero due to +20 UI badge.
     */
    public function test_phone_normalizer_handles_ten_digits_without_leading_zero(): void
    {
        $tenDigits = '1099248764';
        $normalized = PhoneNormalizer::normalize($tenDigits);
        $this->assertEquals('01099248764', $normalized);
        $this->assertTrue(PhoneNormalizer::isValid($tenDigits));
    }

    /**
     * Test patient login succeeds with Eastern Arabic numerals.
     */
    public function test_patient_login_with_arabic_numerals(): void
    {
        $authService = app(UnifiedAuthService::class);
        $result = $authService->patientLogin('٠١٠٩٩٢٤٨٧٦٤', 'mosaber305');

        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['token']);
        $this->assertEquals('01099248764', $result['user']->phone);
    }

    /**
     * Test patient login succeeds with 10 digits (omitted leading 0).
     */
    public function test_patient_login_with_ten_digits(): void
    {
        $authService = app(UnifiedAuthService::class);
        $result = $authService->patientLogin('1099248764', 'mosaber305');

        $this->assertTrue($result['success']);
        $this->assertNotEmpty($result['token']);
        $this->assertEquals('01099248764', $result['user']->phone);
    }

    /**
     * Check-phone remains neutral even for a registered patient.
     */
    public function test_check_phone_with_ten_digits_recognizes_registered_user(): void
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '1099248764',
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        $this->assertSame('unknown', $response->json('user_type'));
        $this->assertTrue($response->json('requires_authentication'));
        $this->assertFalse($response->json('requires_password'));
        $this->assertFalse($response->json('requires_register'));
        $this->assertEquals('01099248764', $response->json('phone'));
    }

    /**
     * Check-phone remains neutral for Arabic-digit input as well.
     */
    public function test_check_phone_with_arabic_digits_recognizes_registered_user(): void
    {
        $response = $this->postJson('/api/v1/auth/check-phone', [
            'phone' => '٠١٠٩٩٢٤٨٧٦٤',
        ]);

        $response->assertStatus(200);
        $this->assertTrue($response->json('success'));
        $this->assertSame('unknown', $response->json('user_type'));
        $this->assertTrue($response->json('requires_authentication'));
        $this->assertFalse($response->json('requires_password'));
        $this->assertFalse($response->json('requires_register'));
        $this->assertEquals('01099248764', $response->json('phone'));
    }

    /**
     * Test wrong password returns 401 and does NOT redirect.
     */
    public function test_login_with_invalid_password_returns_401(): void
    {
        $response = $this->postJson('/api/v1/auth/patient-login', [
            'phone' => '01099248764',
            'password' => 'wrong_password_xyz',
        ]);

        $response->assertStatus(401);
        $this->assertFalse($response->json('success'));
    }
}
