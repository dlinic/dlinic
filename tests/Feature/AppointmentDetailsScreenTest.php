<?php

namespace Tests\Feature;

use Tests\TestCase;

class AppointmentDetailsScreenTest extends TestCase
{
    /**
     * Test Appointment Details Screen Renders Successfully.
     */
    public function test_appointment_details_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/appointment-details');

        $response->assertStatus(200);
        $response->assertSee('تذكرة الكشف والباركود');
        $response->assertSee('بيانات الحجز ورمز تسجيل الحضور');
        $response->assertSee('لا يوجد موعد محدد');
        $response->assertSee('لا يمكن عرض تذكرة أو بيانات دفع قبل فتح موعد مرتبط بحسابك');
        $response->assertDontSee('APT-2026-908');
        $response->assertDontSee('محمد صابر إبراهيم');
    }

    /**
     * Test Appointment Details Screen with Custom Booking Code.
     */
    public function test_appointment_details_screen_with_custom_code(): void
    {
        $response = $this->get('/mobile/booking/appointment-details?booking_code=APT-CUSTOM-777');

        $response->assertStatus(200);
        $response->assertSee('لا يوجد موعد محدد');
        $response->assertDontSee('APT-CUSTOM-777');
    }
}
