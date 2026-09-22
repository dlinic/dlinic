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
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('رقم التذكرة الإلكترونية');
        $response->assertSee('APT-2026-908');
        $response->assertSee('مؤكد ومعتمد');
        $response->assertSee('محمد صابر إبراهيم');
        $response->assertSee('01012345678');
        $response->assertSee('الخميس 19 أكتوبر 2026');
        $response->assertSee('04:30 م');
        $response->assertSee('450 ج.م');
        $response->assertSee('مدفوع إلكترونياً');
        $response->assertSee('فرع المعادي الرئيسي');
        $response->assertSee('إرشادات التحضير للكشف');
        $response->assertSee('متابعة طابور العيادة اللحظي');
        $response->assertSee('إعادة جدولة');
        $response->assertSee('إلغاء الموعد');
    }

    /**
     * Test Appointment Details Screen with Custom Booking Code.
     */
    public function test_appointment_details_screen_with_custom_code(): void
    {
        $response = $this->get('/mobile/booking/appointment-details?booking_code=APT-CUSTOM-777');

        $response->assertStatus(200);
        $response->assertSee('APT-CUSTOM-777');
    }
}
