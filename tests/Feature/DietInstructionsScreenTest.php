<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DietInstructionsScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test diet and care instructions screen renders successfully with all components.
     */
    public function test_diet_instructions_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/diet-instructions');

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('التعليمات والإرشادات الطبية');
        $response->assertSee('خطة الرعاية والتوصيات الغذائية المخصصة');

        // Doctor Card assertions
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('استشاري أمراض القلب والأوعية الدموية');
        $response->assertSee('خطة رعاية معتمدة');
        $response->assertSee('استشارة');

        // Category Tabs assertions
        $response->assertSee('الكل (3)');
        $response->assertSee('الحمية والتغذية');
        $response->assertSee('النشاط البدني');
        $response->assertSee('الأدوية');

        // Instructions Cards assertions
        $response->assertSee('نظام DASH الغذائي لصحة القلب والشرايين');
        $response->assertSee('برنامج النشاط البدني والمشي اليومي');
        $response->assertSee('مواعيد تناول الأدوية والانتظام اليومي');

        // Adherence Checklist assertions
        $response->assertSee('توصيات وإرشادات هامة');
        $response->assertSee('الامتناع التام عن الأطعمة المصنعة');

        // Quick Actions & Modals assertions
        $response->assertSee('تحميل الخطة (PDF)');
        $response->assertSee('مشاركة مع المرافق');
        $response->assertSee('ask-doctor-modal');
    }

    /**
     * Test client-side filter attributes for category filtering.
     */
    public function test_diet_instructions_filter_attributes(): void
    {
        $response = $this->get('/mobile/profile/diet-instructions');

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="الحمية والتغذية"', false);
        $response->assertSee('data-filter="النشاط البدني"', false);
        $response->assertSee('data-filter="الأدوية"', false);
        $response->assertSee('data-category="الحمية والتغذية"', false);
        $response->assertSee('data-category="النشاط البدني"', false);
        $response->assertSee('data-category="الأدوية"', false);
    }
}
