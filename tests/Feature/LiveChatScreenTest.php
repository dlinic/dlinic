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
        $response->assertDontSee('حجز استشارة فيديو');
        $response->assertSee('بنك الأسئلة (FAQ)');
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

    /**
     * Test patient sends voice recording with Android 3gp/amr audio codec and Bearer token.
     */
    public function test_patient_can_send_chat_with_bearer_token_and_android_audio_codecs(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $token = $patient->createToken('mobile-test')->plainTextToken;

        $audioFile = \Illuminate\Http\UploadedFile::fake()->create('recording.3gp', 150, 'audio/3gpp');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/telehealth/chat/send', [
                'attachment' => $audioFile,
                'type' => 'voice',
                'duration' => 12,
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.sender', 'patient')
            ->assertJsonPath('message.type', 'voice')
            ->assertJsonPath('message.duration', 12);
    }

    /**
     * Test patient can download attachment with query token.
     */
    public function test_patient_can_download_attachment_with_query_token(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $token = $patient->createToken('mobile-test')->plainTextToken;

        $chatService = app(\Modules\Chat\Services\ChatService::class);
        $conversation = $chatService->getOrCreateConversation($patient->id, $clinic->id);

        \Illuminate\Support\Facades\Storage::disk('local')->put('chat/attachments/test-doc.pdf', 'PDF-CONTENT');

        $message = \App\Models\ChatMessage::create([
            'chat_conversation_id' => $conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $patient->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/attachments/test-doc.pdf',
            'file_name' => 'test-doc.pdf',
            'file_size' => '10 KB',
            'is_read' => true,
        ]);

        $response = $this->get("/mobile/telehealth/chat/attachments/{$message->id}?token={$token}&clinic_id={$clinic->id}");

        $response->assertOk();
    }

    /**
     * Test patient can send Base64 image and voice note via JSON (NativePHP bridge compatibility).
     */
    public function test_patient_can_send_base64_image_and_voice_note_via_json(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $token = $patient->createToken('mobile-test')->plainTextToken;

        $fakeBase64Image = 'data:image/png;base64,'.base64_encode('FAKE-PNG-BINARY-DATA');

        $imgResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => '',
                'type' => 'attachment',
                'attachment_data' => $fakeBase64Image,
                'attachment_name' => 'scan.png',
                'attachment_size' => '25 KB',
            ]);

        $imgResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.sender', 'patient')
            ->assertJsonPath('message.type', 'attachment')
            ->assertJsonPath('message.filename', 'scan.png')
            ->assertJsonPath('message.filesize', '25 KB');

        $fakeBase64Voice = 'data:audio/webm;codecs=opus;base64,'.base64_encode('FAKE-AUDIO-DATA');

        $voiceResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/telehealth/chat/send', [
                'type' => 'voice',
                'attachment_data' => $fakeBase64Voice,
                'attachment_name' => 'voice-note-1.webm',
                'duration' => 8,
            ]);

        $voiceResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.sender', 'patient')
            ->assertJsonPath('message.type', 'voice')
            ->assertJsonPath('message.duration', 8);
    }

    /**
     * Test patient can send video message via JSON.
     */
    public function test_patient_can_send_video_message_via_json(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $token = $patient->createToken('mobile-test')->plainTextToken;

        $fakeBase64Video = 'data:video/mp4;base64,'.base64_encode('FAKE-MP4-VIDEO-DATA');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/telehealth/chat/send', [
                'type' => 'video',
                'attachment_data' => $fakeBase64Video,
                'attachment_name' => 'sample_scan.mp4',
                'attachment_size' => '1.5 MB',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message.sender', 'patient')
            ->assertJsonPath('message.type', 'video')
            ->assertJsonPath('message.filename', 'sample_scan.mp4')
            ->assertJsonPath('message.filesize', '1.5 MB');
    }

    /**
     * Test patient can send multiple images and multiline text.
     */
    public function test_patient_can_send_multiple_images_and_multiline_message(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $token = $patient->createToken('mobile-test')->plainTextToken;

        $fakeBase64_1 = 'data:image/jpeg;base64,'.base64_encode('FAKE-IMG-1');
        $fakeBase64_2 = 'data:image/jpeg;base64,'.base64_encode('FAKE-IMG-2');

        $multilineText = "السطر الأول من الملاحظة الطبية\nالسطر الثاني للتوضيح\nالسطر الثالث";

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => $multilineText,
                'type' => 'attachment',
                'attachments' => [
                    ['data' => $fakeBase64_1, 'name' => 'photo1.jpg', 'size' => '100 KB'],
                    ['data' => $fakeBase64_2, 'name' => 'photo2.jpg', 'size' => '120 KB'],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.filename', 'photo1.jpg')
            ->assertJsonPath('messages.0.text', $multilineText)
            ->assertJsonPath('messages.1.filename', 'photo2.jpg');
    }

    /**
     * Test patient can send mixed multiple attachments (images, PDF documents, and videos).
     */
    public function test_patient_can_send_mixed_multiple_attachments(): void
    {
        \Illuminate\Support\Facades\Storage::fake('local');
        $clinic = Clinic::factory()->create();
        $patient = Patient::factory()->create(['clinic_id' => $clinic->id]);
        $token = $patient->createToken('mobile-test')->plainTextToken;

        $fakeImage = 'data:image/png;base64,'.base64_encode('FAKE-PNG');
        $fakePdf = 'data:application/pdf;base64,'.base64_encode('%PDF-1.4 FAKE-PDF');
        $fakeVideo = 'data:video/mp4;base64,'.base64_encode('FAKE-MP4');

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/telehealth/chat/send', [
                'message' => 'مرفقات متعددة للتقرير الطبي',
                'type' => 'attachment',
                'attachments' => [
                    ['data' => $fakeImage, 'name' => 'xray.png', 'size' => '200 KB'],
                    ['data' => $fakePdf, 'name' => 'medical_report.pdf', 'size' => '150 KB'],
                    ['data' => $fakeVideo, 'name' => 'scan_recording.mp4', 'size' => '2.5 MB'],
                ],
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(3, 'messages')
            ->assertJsonPath('messages.0.type', 'attachment')
            ->assertJsonPath('messages.0.filename', 'xray.png')
            ->assertJsonPath('messages.0.text', 'مرفقات متعددة للتقرير الطبي')
            ->assertJsonPath('messages.1.type', 'attachment')
            ->assertJsonPath('messages.1.filename', 'medical_report.pdf')
            ->assertJsonPath('messages.2.type', 'video')
            ->assertJsonPath('messages.2.filename', 'scan_recording.mp4');
    }
}
