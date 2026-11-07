<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveChatScreenTest extends TestCase
{
    use RefreshDatabase;
    /**
     * Test Live Chat Screen renders successfully without direct call buttons and with booking CTA.
     */
    public function test_authenticated_patient_can_open_live_chat(): void
    {
        $clinic = Clinic::factory()->create(['name' => 'عيادة اختبار المحادثة']);
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $response = $this->actingAs($patient, 'patient')->get('/mobile/telehealth/chat');

        $response->assertOk();
        $response->assertSee('المحادثة الطبية الفورية');
        $response->assertSee('عيادة اختبار المحادثة');
        $response->assertDontSee(route('mobile.telehealth.audio-call'));
        $response->assertDontSee(route('mobile.telehealth.video-call'));
        $response->assertSee(route('mobile.booking', ['type' => 'online']));
        $response->assertSee('حجز استشارة فيديو');
        $response->assertSee('اكتب استفسارك الطبي هنا...');
        $response->assertSee('chat-recording-bar');
        $response->assertDontSee('أهلاً بك يا أستاذ محمد');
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

    /**
     * Test patient sends voice note and attachment.
     */
    public function test_patient_can_send_voice_note_and_attachment(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $voiceFile = \Illuminate\Http\UploadedFile::fake()->create('voice.webm', 200, 'audio/webm');
        $voiceResponse = $this->actingAs($patient, 'patient')
            ->postJson('/mobile/telehealth/chat/send', [
                'attachment' => $voiceFile,
                'type' => 'voice',
                'duration' => 6,
            ]);

        $voiceResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.sender', 'patient')
            ->assertJsonPath('message.type', 'voice')
            ->assertJsonPath('message.duration', 6);

        $docFile = \Illuminate\Http\UploadedFile::fake()->create('analysis.pdf', 300, 'application/pdf');
        $docResponse = $this->actingAs($patient, 'patient')
            ->postJson('/mobile/telehealth/chat/send', [
                'attachment' => $docFile,
                'type' => 'attachment',
                'message' => 'تقرير التحاليل مرفق',
            ]);

        $docResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.sender', 'patient')
            ->assertJsonPath('message.type', 'attachment')
            ->assertJsonPath('message.text', 'تقرير التحاليل مرفق');
    }

    /**
     * Test incremental polling messages endpoint.
     */
    public function test_patient_can_fetch_incremental_messages(): void
    {
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);

        $msg1 = \App\Models\ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $patient->id,
            'type' => 'text',
            'message' => 'رسالة أولى',
            'is_read' => true,
        ]);

        $msg2 = \App\Models\ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => 'staff',
            'sender_id' => 1,
            'type' => 'text',
            'message' => 'رد الطبيب اللحظي',
            'is_read' => false,
        ]);

        $response = $this->actingAs($patient, 'patient')
            ->getJson("/mobile/telehealth/chat/messages?conversation_id={$conversation->id}&after_id={$msg1->id}");

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $msg2->id)
            ->assertJsonPath('messages.0.sender', 'clinic')
            ->assertJsonPath('messages.0.text', 'رد الطبيب اللحظي');
    }
}
