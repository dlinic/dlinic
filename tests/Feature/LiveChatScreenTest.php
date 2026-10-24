<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class LiveChatScreenTest extends TestCase
{
    /**
     * Test Live Chat Screen renders successfully with complete data.
     */
    public function test_live_chat_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/telehealth/chat');

        $response->assertOk();

        // 1. Header assertions
        $response->assertSee('المحادثة الطبية الفورية');
        $response->assertSee('طبيب العيادة');
        $response->assertSee('لا توجد عيادة محددة');
        $response->assertSee(route('mobile.telehealth.audio-call'));
        $response->assertSee(route('mobile.telehealth.video-call'));

        // 2. Guest state is neutral and must not expose a fabricated conversation.
        $response->assertSee('اختر مساحة عمل لبدء المحادثة.');
        $response->assertDontSee('أهلاً بك يا أستاذ محمد');

        // 4. Input bar & attachments modal
        $response->assertSee('اكتب استفسارك الطبي هنا...');
        $response->assertSee('إرفاق مستند أو تقرير طبي');
        $response->assertSee('تقرير تحليل');
        $response->assertSee('صورة أشعة');
    }
}
