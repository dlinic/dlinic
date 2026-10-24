<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DlinicHomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_dlinic_gateway_redirects_to_home(): void
    {
        $response = $this->get('/dlinic');
        $response->assertRedirect('/dlinic/home');
    }

    public function test_dlinic_home_screen_renders_successfully(): void
    {
        $response = $this->get('/dlinic/home');

        $response->assertStatus(200);
        $response->assertSee('Dlinic');

        // 1. Greeting & Patient Data
        $response->assertSee('صباح الخير');
        $response->assertSee('محمد عبد الله');
        $response->assertSee('ملف طبي نشط');
        $response->assertSee('#8472');
        $response->assertSee('خطة علاجك مستقرة وممتازة');
        $response->assertSee('ضغط الدم');
        $response->assertSee('120/80');
        $response->assertSee('معدل النبض');
        $response->assertSee('74 bpm');
        $response->assertSee('الأدوية النشطة');
        $response->assertSee('2 علاج نشط');
        $response->assertSee('الروشتات والتحاليل الطبية');
        $response->assertSee('متابعة مجانية سارية');

        // 2. Search
        $response->assertSee('ابحث عن كشف، موعد، أو روشتة');

        // 3. Quick Clinical Services Row
        $response->assertSee('كشف عيادة');
        $response->assertSee('استشارة فيديو');
        $response->assertSee('روشتاتي');
        $response->assertSee('الفحوصات');
        $response->assertSee('المزيد');

        // 4. Clinical Services Grid & Features
        $response->assertSee('خدمات عيادة د. سارة أحمد حسن');
        $response->assertSee('حجز كشف عيادة');
        $response->assertSee('استشارة فيديو أونلاين');
        $response->assertSee('روشتاتي الطبية');
        $response->assertSee('إرسال الفحوصات');
        $response->assertSee('متجر مستلزمات العيادة');
        $response->assertSee('قائمة الانتظار الذكية');

        // 5. Online Consultation Banner
        $response->assertSee('استشارة أونلاين');
        $response->assertSee('في أي وقت، ومن أي مكان');

        // 6. Upcoming Appointment Spotlight
        $response->assertSee('موعدك القادم مع د. سارة أحمد حسن');
        $response->assertSee('أكتوبر');
        $response->assertSee('19');
        $response->assertSee('الفرع الرئيسي - المعادي');
        $response->assertSee('عرض تذكرة الكشف');

        // 7. Daily Tip
        $response->assertSee('نصيحة د. سارة أحمد حسن لليوم');
        $response->assertSee('أهمية قياس الضغط في أوقات الراحة');

        // 8. Clinic Branches
        $response->assertSee('فروع ومواعيد عيادة د. سارة أحمد حسن');
        $response->assertSee('فرع التجمع الخامس');

        // 9. 4 Bottom Navigation Tabs
        $response->assertSee('الرئيسية');
        $response->assertSee('المواعيد');
        $response->assertSee('الرسائل');
        $response->assertSee('حسابي');
    }

    public function test_legacy_mobile_home_remains_intact(): void
    {
        $specialty = \App\Models\Specialty::firstOrCreate(['name' => 'قلب'], ['is_active' => true]);
        $clinic = \App\Models\Clinic::firstOrCreate(['name' => 'عيادة د. أحمد خليل التخصصية'], [
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. أحمد خليل',
            'doctor_phone' => '01000000000',
            'primary_color' => '#2563eb',
            'status' => 'active',
        ]);
        $response = $this->withSession(['active_clinic_id' => $clinic->id])->get('/mobile/home');
        $response->assertStatus(200);
    }
}
