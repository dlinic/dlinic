<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class TelehealthPreCallCheckScreenTest extends TestCase
{
    public function test_pre_call_check_screen_loads_successfully_with_data(): void
    {
        $response = $this->get('/mobile/telehealth/pre-call-check');

        $response->assertStatus(200);
        $response->assertSee('فحص تجهيزات الاتصال');
        $response->assertSee('التحقق من الكاميرا والمايك قبل المكالمة');
        $response->assertSee('طبيب العيادة');
        $response->assertSee('الكاميرا وجودة الصورة');
        $response->assertSee('الميكروفون ونقاء الصوت');
        $response->assertSee('سرعة واستقرار الإنترنت');
        $response->assertSee('إضاءة الغرفة وهدوء المكان');
    }

    public function test_pre_call_check_screen_contains_modular_components_and_controls(): void
    {
        $response = $this->get('/mobile/telehealth/pre-call-check');

        $response->assertStatus(200);
        $response->assertSee('camera-feed-img');
        $response->assertSee('camera-off-overlay');
        $response->assertSee('btn-toggle-cam-preview');
        $response->assertSee('btn-toggle-mic-preview');
        $response->assertSee('btn-flip-cam-preview');
        $response->assertSee('btn-recheck-equipment');
        $response->assertSee('btn-enter-video-call');
    }
}
