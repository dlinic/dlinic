<?php

namespace Tests\Unit;

use Modules\Auth\Services\UnifiedAuthService;
use Tests\TestCase;

class TestOtpCodeTest extends TestCase
{
    public function test_fixed_otp_is_used_only_outside_production(): void
    {
        $service = app(UnifiedAuthService::class);
        $method = new \ReflectionMethod($service, 'generateOtpCode');
        $method->setAccessible(true);

        config(['auth.otp_test_code' => '000000']);

        $this->assertSame('000000', $method->invoke($service));

        $originalEnvironment = app()->environment();
        app()->detectEnvironment(static fn () => 'production');

        try {
            $this->assertNotSame('000000', $method->invoke($service));
        } finally {
            app()->detectEnvironment(static fn () => $originalEnvironment);
        }
    }

    public function test_fixed_otp_on_the_live_server_only_when_switched_on_for_the_trial(): void
    {
        $service = app(UnifiedAuthService::class);
        $method = new \ReflectionMethod($service, 'generateOtpCode');
        $method->setAccessible(true);
        config(['auth.otp_test_code' => '000000', 'auth.otp_test_code_on_live' => true]);

        $originalEnvironment = app()->environment();
        app()->detectEnvironment(static fn () => 'production');

        try {
            $this->assertSame('000000', $method->invoke($service));
            $this->assertTrue(app(\Modules\Auth\Services\OtpSenderService::class)->sendMessage('01012345678', 'x', 'sms'));
        } finally {
            app()->detectEnvironment(static fn () => $originalEnvironment);
        }
    }

    public function test_random_otp_is_used_when_no_test_code_is_configured(): void
    {
        $service = app(UnifiedAuthService::class);
        $method = new \ReflectionMethod($service, 'generateOtpCode');
        $method->setAccessible(true);

        config(['auth.otp_test_code' => '']);

        $code = $method->invoke($service);

        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', (string) $code);
        $this->assertNotSame('000000', (string) $code);
    }
}
