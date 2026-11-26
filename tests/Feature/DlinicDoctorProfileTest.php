<?php

namespace Tests\Feature;

use Tests\TestCase;

class DlinicDoctorProfileTest extends TestCase
{
    /** Legacy prototype URLs must enter the real mobile app instead of exposing seeded profile data. */
    public function test_dlinic_doctor_profile_redirects_to_mobile_onboarding(): void
    {
        $response = $this->get(route('dlinic.doctor-profile'));

        $response->assertRedirect(route('mobile.onboarding'));
    }

    /** Legacy prototype URLs must not return fabricated doctor, service, or branch details. */
    public function test_dlinic_doctor_profile_does_not_expose_mock_clinical_data(): void
    {
        $response = $this->get(route('dlinic.doctor-profile'));

        $response->assertRedirect(route('mobile.onboarding'));
        $response->assertDontSee('د. سارة أحمد حسن');
        $response->assertDontSee('فرع المعادي');
    }
}
