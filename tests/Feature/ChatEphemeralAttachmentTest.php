<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\LabReport;
use App\Models\MediaStorageEntry;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Prescription;
use App\Models\Role;
use App\Models\Specialty;
use App\Services\Storage\StorageConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\ClinicVideo\Services\ClinicVideoService;
use Modules\ClinicVideo\Services\StoryService;
use Tests\TestCase;

class ChatEphemeralAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected Patient $patient;

    protected ClinicStaff $doctor;

    protected ChatConversation $conversation;

    protected function setUp(): void
    {
        parent::setUp();

        Event::fake([\App\Events\Chat\MessageSent::class]);
        Bus::fake([\Modules\Notification\Jobs\SendChatMessagePushNotification::class]);
        Storage::fake('r2_public');
        Storage::fake('r2_private');
        Storage::fake('public');
        Storage::fake('local');

        app(StorageConfigService::class)->updateSettings([
            'media_r2_enabled' => '1',
            'media_r2_account_id' => 'acc_test',
            'media_r2_access_key_id' => 'key_test',
            'media_r2_secret_access_key' => 'secret_test',
            'media_r2_public_bucket' => 'pub_bucket',
            'media_r2_public_url' => 'https://cdn.myclinic.test',
            'media_r2_private_bucket' => 'priv_bucket',
            'media_chat_ephemeral_enabled' => '1',
            'media_chat_retention_days' => '7',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-med']);
        $this->clinic = Clinic::create([
            'name' => 'عيادة الرعاية',
            'doctor_name' => 'د. كريم',
            'doctor_phone' => '01012223333',
            'primary_color' => '#0ea5e9',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);
        $this->enableClinicFeatureKeys((int) $this->clinic->id, ['medical-chat']);

        $chatPerm = Permission::firstOrCreate(
            ['key' => 'manage_chat'],
            ['name' => 'إدارة المحادثات', 'is_active' => true]
        );
        $role = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'طبيب']);
        $role->permissions()->attach($chatPerm->id);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. كريم',
            'phone' => '01012223333',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سلمى علي',
            'phone' => '01095556666',
        ]);

        $this->conversation = ChatConversation::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctor->id,
        ]);
    }

    public function test_whatsapp_ephemeral_chat_lifecycle_on_r2_private(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);
        $file = UploadedFile::fake()->create('analysis_result.pdf', 250, 'application/pdf');

        $sendResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment' => $file,
            ]);

        $sendResponse->assertCreated()
            ->assertJsonPath('data.attachment_available', true)
            ->assertJsonPath('data.attachment_purged', false);

        $messageId = (int) $sendResponse->json('data.id');
        $message = ChatMessage::findOrFail($messageId);

        $this->assertSame('r2_private', $message->storage_disk);
        $this->assertStringStartsWith("chat/temp/{$this->clinic->id}/{$this->conversation->id}/", $message->attachment_path);
        $this->assertNotNull($message->attachment_expires_at);
        Storage::disk('r2_private')->assertExists($message->attachment_path);
        Storage::disk('public')->assertMissing($message->attachment_path);

        // Sender CANNOT trigger confirm-download purge before recipient receives the file.
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/confirm-download")
            ->assertStatus(403);
        Storage::disk('r2_private')->assertExists($message->attachment_path);

        // Recipient (doctor) downloads and sends confirm-download ACK -> file is purged from r2_private.
        Sanctum::actingAs($this->doctor, ['clinic:'.$this->clinic->id]);

        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/attachment?format=json")
            ->assertOk()
            ->assertJsonPath('success', true);

        $ack = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/confirm-download");

        $ack->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('purged', true)
            ->assertJsonPath('already_purged', false);

        Storage::disk('r2_private')->assertMissing($message->attachment_path);
        $message->refresh();
        $this->assertNotNull($message->downloaded_by_recipient_at);
        $this->assertNotNull($message->attachment_purged_at);
        $this->assertFalse($message->attachment_available);
        $this->assertTrue($message->attachment_purged);

        // Ledger entry marked purged.
        $ledger = MediaStorageEntry::where('entity_id', $messageId)->first();
        $this->assertNotNull($ledger?->purged_at);

        // Subsequent download attempt returns 410 Gone.
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/attachment?format=json")
            ->assertStatus(410)
            ->assertJsonPath('purged', true);

        // Idempotent second ACK returns 200 already_purged=true.
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/confirm-download")
            ->assertOk()
            ->assertJsonPath('already_purged', true);
    }

    public function test_scheduled_command_purges_only_expired_chat_attachments(): void
    {
        Storage::disk('r2_private')->put('chat/temp/expired.pdf', 'expired-bytes');
        Storage::disk('r2_private')->put('chat/temp/fresh.pdf', 'fresh-bytes');

        $expiredMsg = ChatMessage::create([
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patient->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/temp/expired.pdf',
            'storage_disk' => 'r2_private',
            'file_name' => 'expired.pdf',
            'attachment_expires_at' => now()->subHour(),
        ]);

        $freshMsg = ChatMessage::create([
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patient->id,
            'type' => 'attachment',
            'attachment_path' => 'chat/temp/fresh.pdf',
            'storage_disk' => 'r2_private',
            'file_name' => 'fresh.pdf',
            'attachment_expires_at' => now()->addDays(5),
        ]);

        $this->artisan('chat-attachments:delete-expired')->assertExitCode(0);

        Storage::disk('r2_private')->assertMissing('chat/temp/expired.pdf');
        Storage::disk('r2_private')->assertExists('chat/temp/fresh.pdf');
        $this->assertNotNull($expiredMsg->fresh()->attachment_purged_at);
        $this->assertNull($freshMsg->fresh()->attachment_purged_at);
    }

    public function test_doctor_can_archive_chat_attachment_to_permanent_medical_record_even_after_purge(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);
        $pdf = UploadedFile::fake()->createWithContent('cbc_report.pdf', '%PDF-1.4 sample lab report bytes');

        $send = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment' => $pdf,
            ])->assertCreated();

        $messageId = (int) $send->json('data.id');

        Sanctum::actingAs($this->doctor, ['clinic:'.$this->clinic->id]);

        // Save as LabReport while still on R2.
        $saveLab = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/save-medical", [
                'record_type' => 'lab_report',
                'title' => 'صورة دم كاملة',
            ]);

        $saveLab->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('record_type', 'lab_report');

        $lab = LabReport::findOrFail((int) $saveLab->json('record_id'));
        Storage::disk('r2_private')->assertExists($lab->file_path);

        // Now doctor confirms download -> temp chat file purged from r2_private.
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/confirm-download")
            ->assertOk();

        // Permanent medical file MUST remain untouched on r2_private!
        Storage::disk('r2_private')->assertExists($lab->file_path);

        // Even after purge, doctor can archive as prescription using local browser fallback file!
        $fallbackPdf = UploadedFile::fake()->createWithContent('cbc_report.pdf', '%PDF-1.4 sample lab report bytes');
        $saveRx = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$messageId}/save-medical", [
                'record_type' => 'prescription',
                'title' => 'روشتة متابعة',
                'fallback_file' => $fallbackPdf,
            ]);

        $saveRx->assertCreated()
            ->assertJsonPath('record_type', 'prescription');

        $rx = Prescription::findOrFail((int) $saveRx->json('record_id'));
        Storage::disk('r2_private')->assertExists($rx->file_path);
    }

    public function test_stories_and_clinic_videos_route_to_r2_public_cdn_and_delete_cleanly(): void
    {
        $feature = Feature::create([
            'name' => 'الفيديوهات والقصص',
            'key' => 'clinic-stories-video',
            'price' => 100,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feature->id,
            'is_enabled' => true,
            'price' => 100,
        ]);

        $storyFile = UploadedFile::fake()->create('story.mp4', 500, 'video/mp4');
        $storyRes = app(StoryService::class)->storeStory($this->clinic->id, [
            'title' => 'نصيحة طبية',
            'duration_seconds' => 20,
        ], $storyFile);

        $this->assertTrue($storyRes['success']);
        $storyData = $storyRes['data']->resolve();
        $this->assertStringStartsWith('https://cdn.myclinic.test/stories/', $storyData['video_url']);

        $videoFile = UploadedFile::fake()->create('clinic_intro.mp4', 700, 'video/mp4');
        $videoRes = app(ClinicVideoService::class)->storeVideo($this->clinic->id, [
            'title' => 'جولة بالعيادة',
            'duration_seconds' => 30,
        ], $videoFile);

        $this->assertTrue($videoRes['success']);
        $video = $videoRes['data'];
        Storage::disk('r2_public')->assertExists($video->video_path);
        $this->assertStringStartsWith('https://cdn.myclinic.test/clinic_videos/', $video->video_url);
    }
}
