<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MedicalHistoryScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test medical history & allergies screen renders successfully with all components.
     */
    public function test_medical_history_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/medical-history');

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('السجل المرضي والتاريخ العلاجي');
        $response->assertSee('التاريخ الصحي وملف المريض الموحد');

        // Patient Summary & Blood Group assertions
        $response->assertSee('محمد عبد الله');
        $response->assertSee('#8472');
        $response->assertSee('فصيلة');
        $response->assertSee('A+');
        $response->assertSee('حساسية حرجة');

        // Category Tabs assertions
        $response->assertSee('الكل (6)');
        $response->assertSee('الحساسية (2)');
        $response->assertSee('الأمراض المزمنة (2)');
        $response->assertSee('العمليات (2)');

        // Allergies assertions
        $response->assertSee('حساسية البنسلين (Penicillin Allergy)');
        $response->assertSee('شديدة الخطورة (حرجة)');
        $response->assertSee('أدوية السلفا (Sulfonamides)');

        // Chronic Diseases & Shortcuts assertions
        $response->assertSee('ارتفاع ضغط الدم المزمن (Hypertension)');
        $response->assertSee('عرض سجل القياسات');
        $response->assertSee('ارتفاع نسبة الدهون الثلاثية (Hyperlipidemia)');
        $response->assertSee('عرض تحليل الدهون');

        // Surgeries assertions
        $response->assertSee('استئصال الزائدة الدودية بالمنظار');
        $response->assertSee('قسطرة تشخيصية لشرايين القلب');

        // Modal assertions
        $response->assertSee('add-record-modal');
    }

    /**
     * Test client-side filter attributes for dynamic category filtering.
     */
    public function test_medical_history_filter_attributes(): void
    {
        $response = $this->get('/mobile/profile/medical-history');

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="allergies"', false);
        $response->assertSee('data-filter="chronic"', false);
        $response->assertSee('data-filter="surgeries"', false);
        $response->assertSee('data-section="allergies"', false);
        $response->assertSee('data-section="chronic"', false);
        $response->assertSee('data-section="surgeries"', false);
    }
}
