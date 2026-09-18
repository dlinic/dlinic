<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class DlinicUiKitTest extends TestCase
{
    public function test_dlinic_ui_kit_screen_renders_successfully(): void
    {
        $response = $this->get('/dlinic/ui-kit');

        $response->assertStatus(200);
        $response->assertSee('مكتبة المكونات الموحدة');
        $response->assertSee('Dlinic Design System v1.0');

        // 1. Tokens
        $response->assertSee('رموز التصميم وباليتة الألوان');
        $response->assertSee('أزرق ديلينيك الأساسي');
        $response->assertSee('الأخضر المزرق الثانوي');

        // 2. Buttons
        $response->assertSee('أزرار الإجراءات (Buttons)');
        $response->assertSee('حجز موعد جديد');
        $response->assertSee('استشارة فيديو فورية');

        // 3. Badges
        $response->assertSee('الشارات وحبوب الحالات (Badges)');
        $response->assertSee('ملف طبي نشط');
        $response->assertSee('طبيب معتمد');

        // 4. Inputs
        $response->assertSee('حقول البحث والإدخال (Inputs)');
        $response->assertSee('شريط البحث الطبي');

        // 5. Cards
        $response->assertSee('الكروت والأسطح (Cards)');
        $response->assertSee('كرت قياسي');
        $response->assertSee('كرت التدرج اللوني');

        // 6. Clinical Components
        $response->assertSee('المكونات السريرية الجاهزة (Clinical Components)');
    }

    public function test_desktop_sidebar_includes_ui_kit_link(): void
    {
        $response = $this->get('/dlinic/home');

        $response->assertStatus(200);
        $response->assertSee('/dlinic/ui-kit');
        $response->assertSee('03. مكتبة المكونات (UI Kit)');
    }
}
