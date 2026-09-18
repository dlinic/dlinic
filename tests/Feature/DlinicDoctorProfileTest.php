<?php

namespace Tests\Feature;

use Tests\TestCase;

class DlinicDoctorProfileTest extends TestCase
{
    /**
     * Test that the Dlinic Doctor Profile screen loads successfully with 200 OK.
     */
    public function test_dlinic_doctor_profile_screen_loads_successfully(): void
    {
        $response = $this->get(route('dlinic.doctor-profile'));

        $response->assertStatus(200);
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('استشاري أمراض القلب والأوعية الدموية');
        $response->assertSee('#8472');
    }

    /**
     * Test that all doctor profile sections and clinical tabs are present.
     */
    public function test_dlinic_doctor_profile_contains_all_tabs_and_services(): void
    {
        $response = $this->get(route('dlinic.doctor-profile'));

        $response->assertStatus(200);
        // Clinical Tabs
        $response->assertSee('نبذة وتخصصات');
        $response->assertSee('الخدمات والأسعار');
        $response->assertSee('الفروع والمواعيد');

        // Verify that doctor ratings and reviews are NOT present (single doctor private clinic)
        $response->assertDontSee('التقييمات');
        $response->assertDontSee('(320 تقييم)');

        // Services & Pricing
        $response->assertSee('كشف عيادة وفحص سريري شامل');
        $response->assertSee('500');
        $response->assertSee('رسم قلب كهربائي رقمي');
        $response->assertSee('250');
        $response->assertSee('إيكو وتخطيط صدى صمامات القلب');
        $response->assertSee('800');

        // Branches
        $response->assertSee('فرع المعادي');
        $response->assertSee('فرع التجمع الخامس');

        // Sticky CTA button
        $response->assertSee('حجز موعد كشف أو استشارة');
        $response->assertSee('/dlinic/booking');
    }
}
