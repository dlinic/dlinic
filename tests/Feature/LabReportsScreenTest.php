<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LabReportsScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test lab & radiology reports screen renders successfully with all components.
     */
    public function test_lab_reports_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/lab-reports');

        $response->assertStatus(200);

        // Header & stats assertions
        $response->assertSee('التحاليل والأشعة الطبية');
        $response->assertSee('أرشيف المختبرات والتقارير والفحوصات');
        $response->assertSee('ملفات التحاليل والفحوصات');
        $response->assertSee('رفع تقرير / تحليل');
        $response->assertSee('طلبات الطبيب للتحاليل');

        // Filter tabs assertions
        $response->assertSee('الكل (5)');
        $response->assertSee('تحاليل دم (3)');
        $response->assertSee('أشعة وموجات (1)');
        $response->assertSee('رسم قلب (1)');

        // Reports assertions
        $response->assertSee('تحليل دهون الدم الشامل (Lipid Profile)');
        $response->assertSee('معامل البرج - فرع التجمع');
        $response->assertSee('موجات صوتية على القلب (Echocardiogram - إيكو)');
        $response->assertSee('مركز كايرو سكان للأشعة');
        $response->assertSee('تخطيط كهربية القلب (Resting 12-Lead ECG)');
        $response->assertSee('وظائف كبد وكلى كاملة (Liver & Kidney Function)');

        // Actions assertions
        $response->assertSee('معاينة التقرير');
        $response->assertSee('تحميل PDF');

        // Modals assertions
        $response->assertSee('lab-upload-modal');
        $response->assertSee('lab-preview-modal');
        $response->assertSee('doctor-lab-requests-modal');
    }

    /**
     * Test filter data attributes are present for dynamic client-side filtering.
     */
    public function test_lab_reports_contain_filter_data_attributes(): void
    {
        $response = $this->get('/mobile/profile/lab-reports');

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="blood"', false);
        $response->assertSee('data-filter="radiology"', false);
        $response->assertSee('data-filter="ecg"', false);
        $response->assertSee('data-type="blood"', false);
        $response->assertSee('data-type="radiology"', false);
        $response->assertSee('data-type="ecg"', false);
    }
}
