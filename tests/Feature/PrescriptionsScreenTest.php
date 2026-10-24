<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PrescriptionsScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test prescriptions archive screen renders successfully with all components.
     */
    public function test_prescriptions_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/prescriptions');

        $response->assertStatus(200);

        // Header & stats assertions
        $response->assertSee('الروشتات وصرف الأدوية');
        $response->assertSee('أرشيف الروشتات الطبية والجرعات النشطة');
        $response->assertSee('3 روشتات نشطة');
        $response->assertSee('تصوير ورفع روشتة');

        // Filter tabs assertions
        $response->assertSee('الكل (8)');
        $response->assertSee('النشطة حالياً (3)');
        $response->assertSee('روشتات إلكترونية (5)');
        $response->assertSee('روشتات ورقية مصورة (3)');

        // Doctor names & specialties
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('استشاري أمراض القلب والأوعية الدموية');
        $response->assertSee('د. سامح عبد العزيز');
        $response->assertSee('استشاري جراحة العظام والمفاصل (خارجي)');

        // Medication names
        $response->assertSee('كونكور 5 مجم');
        $response->assertSee('أسبوسيد 75 مجم');
        $response->assertSee('أتور 20 مجم');

        // Actions
        $response->assertSee('تحميل PDF');
        $response->assertSee('طلب تجديد الروشتة');
        $response->assertSee('معاينة الصورة');

        // Modals present
        $response->assertSee('prescription-upload-modal');
        $response->assertSee('prescription-image-modal');
    }

    /**
     * Test active filter attributes are present in DOM for dynamic JS filtering.
     */
    public function test_prescriptions_contain_filter_data_attributes(): void
    {
        $response = $this->get('/mobile/profile/prescriptions');

        $response->assertStatus(200);
        $response->assertSee('data-filter="all"', false);
        $response->assertSee('data-filter="active"', false);
        $response->assertSee('data-filter="digital"', false);
        $response->assertSee('data-filter="scanned"', false);
        $response->assertSee('data-type="digital"', false);
        $response->assertSee('data-status="active"', false);
    }

    /**
     * Test refill request screen renders successfully with all custom components.
     */
    public function test_refill_request_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/refill-request');

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('طلب تكرار وصرف الروشتة');
        $response->assertSee('إعادة صرف أدويتك الدورية من صيدلية العيادة');

        // Prescription card assertions
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('فرع العيادة الرئيسي');
        $response->assertSee('RX-2026-894');
        $response->assertSee('مرات التكرار المتاحة:');

        // Medications assertions
        $response->assertSee('اختر الأدوية المطلوبة:');
        $response->assertSee('تحديد الكل');
        $response->assertSee('كونكور 5 مجم (Concor 5mg)');
        $response->assertSee('أسبوسيد 75 مجم (Aspocid 75mg)');
        $response->assertSee('أتور 20 مجم (Ator 20mg)');

        // Delivery options assertions
        $response->assertSee('طريقة الاستلام:');
        $response->assertSee('استلام من صيدلية العيادة');
        $response->assertSee('توصيل للمنزل عبر الصيدلية الشريكة');

        // Button action assertions
        $response->assertSee('تأكيد وإرسال طلب صرف الروشتة');
    }

    /**
     * Test emergency SOS & cardiac triage screen renders successfully with all components.
     */
    public function test_emergency_sos_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile/emergency-sos');

        $response->assertStatus(200);

        // Header assertions
        $response->assertSee('طوارئ القلب والدعم العاجل');
        $response->assertSee('بروتوكول التعامل مع الحالات الطارئة');

        // Hero card assertions
        $response->assertSee('إذا كنت تعاني من ألم شديد بالصدر');
        $response->assertSee('الإسعاف (123)');
        $response->assertSee('طوارئ العيادة');

        // Guidelines card assertions
        $response->assertSee('تعليمات عاجلة لحين وصول الرعاية الطبية');
        $response->assertSee('التزام الهدوء والجلوس في وضع مائل بزاوية 45 درجة');

        // Doctor direct hotline assertions
        $response->assertSee('الخط المباشر للطبيب المعالج');
        $response->assertSee('د. أحمد خليل');

        // Nearest hospitals assertions
        $response->assertSee('أقرب مراكز طوارئ مجهزة للقسطرة');
        $response->assertSee('مستشفى دار الفؤاد - مصر الجديدة');
        $response->assertSee('مستشفى السلام الدولي - المعادي');
    }
}
