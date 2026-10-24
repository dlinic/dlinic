<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BloodPressureScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test blood pressure tracker screen renders successfully with all components.
     */
    public function test_blood_pressure_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/blood-pressure');

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('متابعة ضغط الدم');
        $response->assertSee('سجل القياسات الحيوية والنبض');

        // Latest Reading & Action Buttons assertions
        $response->assertSee('آخر قياس مسجل');
        $response->assertSee('طبيعي ومثالي');
        $response->assertSee('120/80');
        $response->assertSee('معدل نبضات القلب');
        $response->assertSee('74');
        $response->assertSee('تسجيل قياس جديد');
        $response->assertSee('إرشادات القياس');

        // Weekly 7-day Chart assertions
        $response->assertSee('معدل الضغط خلال الأسبوع');
        $response->assertSee('السبت');
        $response->assertSee('الأحد');
        $response->assertSee('الإثنين');
        $response->assertSee('الثلاثاء');
        $response->assertSee('الأربعاء');
        $response->assertSee('الخميس');
        $response->assertSee('الجمعة');

        // History Log assertions
        $response->assertSee('سجل القياسات المسجلة');

        // Modals assertions
        $response->assertSee('bp-log-modal');
        $response->assertSee('doctor-advice-modal');
    }

    /**
     * Test client-side filter attributes for dynamic history filtering.
     */
    public function test_blood_pressure_history_filter_attributes(): void
    {
        $response = $this->get('/mobile/profile/blood-pressure');

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="normal"', false);
        $response->assertSee('data-filter="elevated"', false);
        $response->assertSee('data-category="normal"', false);
        $response->assertSee('data-category="elevated"', false);
    }
}
