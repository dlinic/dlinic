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
        $response->assertSee('د. أحمد خليل');
        $response->assertSee('متصل الآن');
        $response->assertSee(route('mobile.telehealth.audio-call'));
        $response->assertSee(route('mobile.telehealth.video-call'));

        // 2. Context bar
        $response->assertSee('محادثة خاصة بموعدك القادم');
        $response->assertSee('التفاصيل');

        // 3. Message bubbles
        $response->assertSee('أهلاً بك يا أستاذ محمد');
        $response->assertSee('مساء الخير، شكراً جداً');
        $response->assertSee('Lab_Lipid_Profile_2026.pdf');
        $response->assertSee('2.4 MB');
        $response->assertSee('تم استلام الملف بنجاح');

        // 4. Input bar & attachments modal
        $response->assertSee('اكتب استفسارك الطبي هنا...');
        $response->assertSee('إرفاق مستند أو تقرير طبي');
        $response->assertSee('تقرير تحليل');
        $response->assertSee('صورة أشعة');
    }
}
