<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveChatScreenTest extends TestCase
{
    use RefreshDatabase;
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

    /**
     * Test patient sends chat message and it persists to database.
     */
    public function test_patient_sends_chat_message_and_persists_to_database(): void
    {
        $clinic = \App\Models\Clinic::first() ?? \App\Models\Clinic::factory()->create();
        $patient = \App\Models\Patient::first() ?? \App\Models\Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => 'مرحباً دكتور، أود الاستفسار عن جرعة الدواء.',
            ]);

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'message' => [
                'sender' => 'patient',
                'text' => 'مرحباً دكتور، أود الاستفسار عن جرعة الدواء.',
            ],
        ]);

        $this->assertDatabaseHas('chat_messages', [
            'sender_type' => 'patient',
            'message' => 'مرحباً دكتور، أود الاستفسار عن جرعة الدواء.',
        ]);
    }
}
