<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Baseline security headers (L1) must be present on every response,
 * including the public Paymob-facing pages.
 */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_carry_baseline_security_headers(): void
    {
        $response = $this->get('/mobile/onboarding');

        $response->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(self), microphone=(self), geolocation=(self), payment=(self), usb=(), browsing-topics=()');
    }

    public function test_api_health_carries_baseline_security_headers(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk();

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }
}
