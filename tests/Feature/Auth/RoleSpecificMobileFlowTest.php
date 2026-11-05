<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

class RoleSpecificMobileFlowTest extends TestCase
{
    public function test_welcome_exposes_separate_patient_and_doctor_entries(): void
    {
        $response = $this->get('/mobile/auth-welcome');
        $response->assertOk();
        $response->assertSee('data-testid="patient-login-link"', false);
        $response->assertSee('data-testid="doctor-login-link"', false);
    }
}
