<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileUiKitTest extends TestCase
{
    use RefreshDatabase;

    public function test_mobile_ui_kit_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/ui-kit');

        $response->assertStatus(200);
        $response->assertSee('مكتبة المكونات الموحدة');
        $response->assertSee('نظام تصميم واجهات الموبايل الأصلية');

        // 1. Tokens
        $response->assertSee('بالتة الألوان وتوكنز الثيم');
        $response->assertSee('clinic-primary');
        $response->assertSee('clinic-accent');

        // 2. Buttons
        $response->assertSee('أزرار العمليات (Action Buttons)');
        $response->assertSee('حجز كشف عيادة');
        $response->assertSee('استشارة فيديو فورية');

        // 3. Badges
        $response->assertSee('الشارات وحبوب الحالات (Badges & Pills)');
        $response->assertSee('ملف طبي نشط');
        $response->assertSee('طبيب معتمد');

        // 4. Inputs
        $response->assertSee('حقول البحث والإدخال (Inputs)');
        $response->assertSee('شريط البحث في العيادة');

        // 5. Cards
        $response->assertSee('الكروت وتأثيرات الإضاءة (Cards & Glow)');
        $response->assertSee('كرت قياسي');
        $response->assertSee('كرت تدرج المريض');

        // 6. Clinical Components
        $response->assertSee('المكونات السريرية الجاهزة (Clinical Components)');
    }

    public function test_mobile_patient_home_does_not_expose_internal_ui_kit_link(): void
    {
        $specialty = \App\Models\Specialty::create(['name' => 'عام', 'is_active' => true]);
        $clinic = \App\Models\Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. فحص',
            'doctor_phone' => '01000000000',
            'primary_color' => '#2563eb',
            'status' => 'active',
        ]);

        $response = $this->withSession(['active_clinic_id' => $clinic->id])->get('/mobile/home');

        $response->assertStatus(200);
        $response->assertDontSee('/mobile/ui-kit');
        $response->assertDontSee('مكتبة المكونات الموحدة (UI Kit)');
    }
}
