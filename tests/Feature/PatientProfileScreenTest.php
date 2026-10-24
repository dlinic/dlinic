<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PatientProfileScreenTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test Patient Profile Screen Renders Successfully with complete data.
     */
    public function test_patient_profile_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/profile');

        $response->assertOk();

        // 1. Header assertions
        $response->assertSee('حسابي والملف الطبي');
        $response->assertSee('الملف الموحد • رقم #8472');

        // 2. Patient Identity & Medical Badges
        $response->assertSee('محمد عبد الله');
        $response->assertSee('01012345678');
        $response->assertSee('#8472');
        $response->assertSee('O+');
        $response->assertSee('45 سنة');
        $response->assertSee('82 كجم');

        // 3. Active Clinic
        $response->assertSee('العيادة النشطة: د. أحمد خليل');
        $response->assertSee('تغيير');

        // 4. Quick Stats Cards
        $response->assertSee('الكشوفات');
        $response->assertSee('زيارات مسجلة');
        $response->assertSee('الروشتات');
        $response->assertSee('أدوية نشطة');
        $response->assertSee('التقارير');
        $response->assertSee('ملفات وأشعة');

        // 5. Medical Records Group
        $response->assertSee('البيانات والسجلات الطبية');
        $response->assertSee('الملف السريري');
        $response->assertSee('سجلي الطبي والتاريخ العلاجي');
        $response->assertSee('التشخيص، العمليات، والأمراض المزمنة');
        $response->assertSee('الروشتات وصرف الأدوية');
        $response->assertSee('الجرعات، المواعيد، وتكرار الروشتة');
        $response->assertSee('التحاليل والأشعة المرفوعة');
        $response->assertSee('مختبرات التحاليل وتقارير الأشعة');
        $response->assertSee('التعليمات والإرشادات الطبية');
        $response->assertSee('توصيات الطبيب وخطة المتابعة الشخصية');

        // 6. App Settings Group
        $response->assertSee('إعدادات الحساب والتطبيق');
        $response->assertSee('الحساب والخدمات');
        $response->assertSee('قائمة الأطباء وعياداتي');
        $response->assertSee('أفراد العائلة والتابعين');
        $response->assertSee('طرق الدفع والمحافظ');
        $response->assertSee('التأمين الطبي والشركاء');
        $response->assertSee('دعوة أصدقاء ونقاط مكافأة');

        // 7. Clinic & Support
        $response->assertSee('عن العيادة والدعم الطبي');
        $response->assertSee('عن عيادة د. أحمد وفروع العمل');
        $response->assertSee('مركز المساعدة والأسئلة الشائعة');

        // 8. Logout
        $response->assertSee('تسجيل الخروج من الحساب');
    }

    /**
     * Test Sub-screen Routes Are Reachable.
     */
    public function test_profile_sub_screens_are_reachable(): void
    {
        // Section 3: Medical Records & Clinical Screens (All 9 Screens)
        $this->get('/mobile/profile')->assertOk();
        $this->get('/mobile/profile/prescriptions')->assertOk();
        $this->get('/mobile/profile/lab-reports')->assertOk();
        $this->get('/mobile/profile/blood-pressure')->assertOk();
        $this->get('/mobile/profile/diet-instructions')->assertOk();
        $this->get('/mobile/profile/medical-history')->assertOk();
        $this->get('/mobile/profile/family-members')->assertOk();
        $this->get('/mobile/profile/refill-request')->assertOk();
        $this->get('/mobile/profile/emergency-sos')->assertOk();

        // Additional profile sub-screens
        $this->get('/mobile/profile/payment-methods')->assertOk();
        $this->get('/mobile/profile/insurance')->assertOk();
        $this->get('/mobile/profile/referral')->assertOk();
    }
}
