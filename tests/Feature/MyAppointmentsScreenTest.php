<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class MyAppointmentsScreenTest extends TestCase
{
    /**
     * Test My Appointments Screen Renders Successfully.
     */
    public function test_my_appointments_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/appointments');

        $response->assertOk();
        $response->assertSee('مواعيدي وكشوفاتي');
        $response->assertSee('سجل الزيارات والمواعيد الطبية');
        $response->assertSee('القادمة');
        $response->assertSee('السابقة');
        $response->assertSee('الملغاة');
    }

    /**
     * Test My Appointments Tabs and Elements.
     */
    public function test_my_appointments_elements_exist(): void
    {
        $response = $this->get('/mobile/appointments');

        $response->assertOk();
        $response->assertSee('tab-btn-upcoming');
        $response->assertSee('tab-btn-past');
        $response->assertSee('tab-btn-cancelled');
        $response->assertSee('appointments-main-container');
    }
}
