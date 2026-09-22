<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class HomeVisitScreenTest extends TestCase
{
    public function test_home_visit_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/home-visit');

        $response->assertOk();
        $response->assertSee('طلب الكشف المنزلي');
        $response->assertSee('استشارة وزيارة منزلية خاصة');
        $response->assertSee('الفحوصات المشمولة في الزيارة');
        $response->assertSee('الموعد المفضل للزيارة');
        $response->assertSee('بيانات المريض والعنوان');
        $response->assertSee('submit-home-visit-btn');
    }
}
