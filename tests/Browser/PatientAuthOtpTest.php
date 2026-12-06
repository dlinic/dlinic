<?php

declare(strict_types=1);

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\Browser\Concerns\SeedsDemoClinics;
use Tests\DuskTestCase;

class PatientAuthOtpTest extends DuskTestCase
{
    use SeedsDemoClinics;

    protected function setUp(): void
    {
        parent::setUp();
        $this->ensureDuskFixtures();
    }

    public function test_patient_logs_in_and_enters_the_clinic_workspace(): void
    {
        $this->browse(function (Browser $browser): void {
            $this->loginAsPatient($browser, 1);

            $browser->assertPathIs('/mobile/home')
                ->assertPresent('#mobile-drawer-container');

            $token = $this->browserAuthToken($browser);
            $this->assertNotNull($token, 'A Sanctum token must be stored after a successful login.');
            $this->assertGreaterThan(20, strlen((string) $token));
        });
    }

    public function test_wrong_password_keeps_the_visitor_unauthenticated(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/mobile/login?role=patient&clinic_id=1')
                ->waitFor('#login-form');
            $this->dismissAppUpdateModal($browser);
            $browser->type('#login-phone-input', '01011223344')
                ->type('#login-password-input', 'definitely-wrong')
                ->click('#login-submit-btn')
                ->pause(2500)
                ->assertPathIs('/mobile/login');

            $token = $this->browserAuthToken($browser);
            $this->assertNull($token, 'A rejected login must not store an auth token.');
        });
    }

    public function test_otp_screen_renders_six_digit_inputs(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->visit('/mobile/login-otp?phone=01011223344&flow=register&clinic_id=1')
                ->waitFor('.otp-digit-input')
                ->assertPathIs('/mobile/login-otp');

            $digits = $browser->script("return document.querySelectorAll('.otp-digit-input').length;")[0] ?? 0;
            $this->assertSame(6, (int) $digits, 'The OTP screen must expose six digit inputs.');
        });
    }
}
