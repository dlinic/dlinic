<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChatMessageApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Patient $patient;

    protected ChatConversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        Event::fake([\App\Events\Chat\MessageSent::class]);
        Storage::fake('public');
        Storage::fake('local');

        $specialty = Specialty::firstOrCreate(
            ['name' => 'طب عام'],
            ['slug' => 'general-medicine']
        );

        $this->clinic = Clinic::create([
            'name' => 'عيادة الاختبار',
            'doctor_name' => 'د. أحمد خليل',
            'doctor_phone' => '01019998888',
            'primary_color' => '#1e3a8a',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);
        $this->enableClinicFeatureKeys((int) $this->clinic->id, ['medical-chat']);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'محمد أحمد',
            'phone' => '0102'.rand(1000000, 9999999),
        ]);

        $this->conversation = ChatConversation::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
        ]);
    }

    /**
     * اختبار: إرسال رسالة نصية عادية من المريض.
     */
    public function test_patient_can_send_text_message(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'text',
                'message' => 'مساء الخير، هل يمكن استشارة الطبيب؟',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'patient')
            ->assertJsonPath('data.type', 'text')
            ->assertJsonPath('data.message', 'مساء الخير، هل يمكن استشارة الطبيب؟');

        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'type' => 'text'
        ], 'message', 'مساء الخير، هل يمكن استشارة الطبيب؟', true);
    }

    public function test_clinic_staff_can_send_text_reply(): void
    {
        Bus::fake([\Modules\Notification\Jobs\SendChatMessagePushNotification::class]);

        $role = \App\Models\Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
        ]);
        $doctor = \App\Models\ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. أحمد خليل',
            'phone' => '0101'.rand(1000000, 9999999),
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        Sanctum::actingAs($doctor, ['clinic:'.$this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'text',
                'message' => 'تمت مراجعة رسالتك وسأتابع معك.',
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'staff')
            ->assertJsonPath('data.type', 'text')
            ->assertJsonPath('data.message', 'تمت مراجعة رسالتك وسأتابع معك.');

        $this->assertEncryptedRow(\Modules\Chat\Models\ChatMessage::class, [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'staff',
            'type' => 'text'
        ], 'message', 'تمت مراجعة رسالتك وسأتابع معك.', true);

        Bus::assertDispatched(\Modules\Notification\Jobs\SendChatMessagePushNotification::class, fn ($job) => $job->conversationId === $this->conversation->id
            && $job->messageId === $response->json('data.id')
        );
    }

    /**
     * اختبار: إرسال تسجيل صوتي (فويس) من المريض وتخزينه بنجاح.
     */
    public function test_patient_can_send_voice_note(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $fakeVoice = UploadedFile::fake()->create('voice_sample.m4a', 350, 'audio/m4a');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'voice',
                'attachment' => $fakeVoice,
                'duration' => 14,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'patient')
            ->assertJsonPath('data.type', 'voice')
            ->assertJsonPath('data.duration', 14);

        $savedAttachmentUrl = $response->json('data.attachment_url');
        $this->assertNotNull($savedAttachmentUrl);
        $this->assertStringContainsString('voice_sample.m4a', $response->json('data.file_name'));

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'type' => 'voice',
            'duration' => 14,
        ]);
    }

    /**
     * اختبار: إرسال ملف مرفق طبي (تقرير أو تحليل PDF) من المريض.
     */
    public function test_patient_can_send_attachment(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $fakePdf = UploadedFile::fake()->create('Lab_Lipid_Profile.pdf', 1200, 'application/pdf');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'message' => 'مرفق آخر تقرير تحاليل',
                'attachment' => $fakePdf,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.sender_type', 'patient')
            ->assertJsonPath('data.type', 'attachment')
            ->assertJsonPath('data.file_name', 'Lab_Lipid_Profile.pdf');

        $this->assertDatabaseHas('chat_messages', [
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'type' => 'attachment',
            'file_name' => 'Lab_Lipid_Profile.pdf',
        ]);
    }

    /** A file over 2 MB is not sent as JSON: the app is told to download it raw from the same address. */
    public function test_large_attachment_is_downloaded_raw_instead_of_json(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $bigPdf = UploadedFile::fake()->createWithContent('Big_Scan.pdf', "%PDF-1.4\n".str_repeat('A', 3 * 1024 * 1024));
        $messageId = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment' => $bigPdf,
            ])->assertStatus(201)->json('data.id');

        $url = "/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/attachment";
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson($url.'?format=json')
            ->assertStatus(413)
            ->assertJsonPath('raw', true);
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get($url)
            ->assertOk();
    }

    public function test_patient_can_send_multiple_json_attachments_and_preview_safely(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $firstImage = 'data:image/png;base64,'.base64_encode("\x89PNG\r\n\x1a\nfirst-image");
        $secondImage = 'data:image/png;base64,'.base64_encode("\x89PNG\r\n\x1a\nsecond-image");

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachments' => [
                    ['data' => $firstImage, 'name' => 'first.png'],
                    ['data' => $secondImage, 'name' => 'second.png'],
                ],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'messages')
            ->assertJsonPath('messages.0.file_name', 'first.png')
            ->assertJsonPath('messages.1.file_name', 'second.png');

        $firstMessageId = $response->json('messages.0.id');
        $preview = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$firstMessageId}/attachment?format=json");

        $preview->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('filename', 'first.png');
        $this->assertStringStartsWith('data:image/png;base64,', $preview->json('data_url'));

        $this->assertDatabaseCount('chat_messages', 2);
    }

    public function test_patient_can_preview_video_attachment_safely(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $video = 'data:video/mp4;base64,'.base64_encode("\x00\x00\x00\x18ftypmp42\x00\x00\x00\x00isom\x00\x00\x00\x00");
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachments' => [
                    ['data' => $video, 'name' => 'consultation.mp4'],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'video')
            ->assertJsonPath('data.file_name', 'consultation.mp4');

        $messageId = $response->json('data.id');
        $preview = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/attachment?format=json");

        $preview->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('filename', 'consultation.mp4')
            ->assertJsonPath('mime_type', 'video/mp4');
        $this->assertStringStartsWith('data:video/mp4;base64,', $preview->json('data_url'));
    }

    public function test_patient_can_send_and_preview_native_webm_voice_note(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);

        $voice = 'data:audio/webm;codecs=opus;base64,'.base64_encode("\x1a\x45\xdf\xa3\x93\x42\x82\x84webm");
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'voice',
                'duration' => 2,
                'attachments' => [
                    ['data' => $voice, 'name' => 'voice-note-native.webm'],
                ],
            ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.type', 'voice')
            ->assertJsonPath('data.file_name', 'voice-note-native.webm')
            ->assertJsonPath('data.duration', 2);

        $messageId = $response->json('data.id');
        $preview = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/attachment?format=json");

        $preview->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('filename', 'voice-note-native.webm')
            ->assertJsonPath('mime_type', 'audio/webm');
        $this->assertStringStartsWith('data:audio/webm;base64,', $preview->json('data_url'));
    }

    /**
     * اختبار: بدء أو فتح المحادثة يسند تلقائياً clinic_staff_id لطبيب العيادة.
     */
    public function test_start_conversation_automatically_assigns_doctor_staff_id(): void
    {
        $role = \App\Models\Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
        ]);

        // إنشاء طبيب العيادة
        $doctor = \App\Models\ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. أحمد خليل',
            'phone' => '01015554433',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        // مريض جديد ليس لديه محادثة سابقة
        $newPatient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'علي عثمان',
            'phone' => '0109'.rand(1000000, 9999999),
        ]);

        Sanctum::actingAs($newPatient, ['clinic:'.$this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/chat/conversations');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.clinic_id', $this->clinic->id)
            ->assertJsonPath('data.patient_id', $newPatient->id)
            ->assertJsonPath('data.clinic_staff_id', $doctor->id)
            ->assertJsonPath('data.staff_name', 'د. أحمد خليل');

        $this->assertDatabaseHas('chat_conversations', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $newPatient->id,
            'clinic_staff_id' => $doctor->id,
        ]);
    }
}
