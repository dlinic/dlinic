<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\LabReport;
use App\Models\MediaStorageEntry;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\ClinicVideo\Services\ContentModerationService;
use Tests\TestCase;

class StorageAndChatSecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected ClinicStaff $doctorA;

    protected ClinicStaff $doctorB;

    protected ClinicStaff $secretaryChatOnly;

    protected Patient $patient;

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

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'email' => 'security-audit-admin@platform.com',
            'is_super_admin' => true,
        ]);

        app(StorageConfigService::class)->updateSettings([
            'media_r2_enabled' => '1',
            'media_r2_account_id' => 'acc_audit_1234',
            'media_r2_access_key_id' => 'key_audit_1234',
            'media_r2_secret_access_key' => 'super-sensitive-r2-secret-999',
            'media_r2_public_bucket' => 'myclinic-public-bucket',
            'media_r2_public_url' => 'https://cdn.myclinic.test',
            'media_r2_private_bucket' => 'myclinic-private-bucket',
            'media_chat_ephemeral_enabled' => '1',
        ]);

        $specialty = Specialty::firstOrCreate(['name' => 'باطنة'], ['slug' => 'internal']);
        $this->clinic = Clinic::create([
            'name' => 'عيادة الأمان',
            'doctor_name' => 'د. أحمد',
            'doctor_phone' => '01010000001',
            'primary_color' => '#0284c7',
            'specialty_id' => $specialty->id,
            'status' => 'active',
        ]);
        $this->enableClinicFeatureKeys((int) $this->clinic->id, ['medical-chat']);

        $chatPerm = Permission::firstOrCreate(['key' => 'manage_chat'], ['name' => 'المحادثات', 'is_active' => true]);
        $doctorRole = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'طبيب']);
        $doctorRole->permissions()->attach($chatPerm->id);

        $secRole = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'سكرتيرة شات فقط']);
        $secRole->permissions()->attach($chatPerm->id);

        $this->doctorA = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. أحمد',
            'phone' => '01010000001',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->doctorB = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. محمود',
            'phone' => '01010000002',
            'password' => bcrypt('secret123'),
            'staff_type' => 'doctor',
            'kyc_status' => 'approved',
            'is_active' => true,
        ]);

        $this->secretaryChatOnly = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $secRole->id,
            'name' => 'سارة سكرتيرة',
            'phone' => '01010000003',
            'password' => bcrypt('secret123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'علي حسن',
            'phone' => '01090000001',
        ]);

        $this->conversation = ChatConversation::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'clinic_staff_id' => $this->doctorA->id,
        ]);
    }

    public function test_ssrf_account_id_and_javascript_public_url_and_same_bucket_are_rejected(): void
    {
        $base = [
            'media_r2_enabled' => '1',
            'media_r2_account_id' => 'acc_valid_1234',
            'media_r2_access_key_id' => 'key_valid_1234',
            'media_r2_public_bucket' => 'myclinic-pub',
            'media_r2_public_url' => 'https://media.example.com',
            'media_r2_private_bucket' => 'myclinic-priv',
            'media_quota_limit_gb' => '10',
            'media_quota_alert_percent' => '75',
            'media_chat_retention_days' => '7',
            'media_signed_url_ttl_minutes' => '15',
            'media_standard_image_quality' => '80',
            'media_standard_image_max_px' => '1600',
            'media_avatar_image_max_px' => '512',
            'media_medical_image_quality' => '88',
            'media_medical_image_max_px' => '2200',
            'media_video_max_mb' => '20',
            'media_pdf_max_mb' => '10',
            'media_story_expiration_hours' => '24',
            'media_video_expiration_days' => '7',
        ];

        // 1. SSRF attempt in account ID
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.update'), array_merge($base, [
                'media_r2_account_id' => '127.0.0.1:8080/internal#',
            ]))
            ->assertSessionHasErrors(['media_r2_account_id']);

        // 2. Non-HTTP scheme in public URL
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.update'), array_merge($base, [
                'media_r2_public_url' => 'javascript:alert(1)',
            ]))
            ->assertSessionHasErrors(['media_r2_public_url']);

        // 3. Same bucket name for public & private must be blocked
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.update'), array_merge($base, [
                'media_r2_public_bucket' => 'shared-bucket',
                'media_r2_private_bucket' => 'shared-bucket',
            ]))
            ->assertSessionHasErrors(['media_r2_private_bucket']);

        // 4. Invalid cleanup scope rejected
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.cleanup'), ['scope' => 'drop_all'])
            ->assertSessionHasErrors(['scope']);
    }

    public function test_r2_secret_key_is_never_cached_in_plaintext_or_leaked_to_view(): void
    {
        $service = app(StorageConfigService::class);
        $service->forgetCache();
        $settings = $service->getSettings();

        $this->assertSame('super-sensitive-r2-secret-999', $settings['media_r2_secret_access_key']);

        $rawCached = Cache::get(StorageConfigService::CACHE_KEY);
        $this->assertIsArray($rawCached);
        $this->assertNotSame('super-sensitive-r2-secret-999', $rawCached['media_r2_secret_access_key']);

        $response = $this->actingAs($this->admin, 'web')->get(route('admin.storage.index'));
        $response->assertOk();
        $this->assertStringNotContainsString('super-sensitive-r2-secret-999', (string) $response->getContent());
    }

    public function test_spoofed_html_inside_base64_jpg_chat_upload_is_rejected(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);
        $htmlPayload = '<html><body><script>alert("xss")</script></body></html>';

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment_data' => 'data:image/jpeg;base64,'.base64_encode($htmlPayload),
                'attachment_name' => 'innocent.jpg',
            ]);

        $response->assertStatus(422);
        $this->assertDatabaseCount('chat_messages', 0);
    }

    public function test_chat_attachment_download_sets_nosniff_and_no_store_headers(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);
        $file = UploadedFile::fake()->createWithContent('lab.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\n%%EOF");

        $send = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment' => $file,
            ])->assertCreated();

        $msgId = (int) $send->json('data.id');

        $download = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$msgId}/attachment");

        $download->assertOk();
        $this->assertSame('nosniff', $download->headers->get('X-Content-Type-Options'));
        $this->assertStringContainsString('no-store', (string) $download->headers->get('Cache-Control'));
    }

    public function test_chat_only_secretary_cannot_archive_attachment_to_medical_records(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);
        $file = UploadedFile::fake()->createWithContent('rx.pdf', "%PDF-1.4\n%%EOF");

        $send = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment' => $file,
            ])->assertCreated();

        $msgId = (int) $send->json('data.id');

        Sanctum::actingAs($this->secretaryChatOnly, ['clinic:'.$this->clinic->id]);

        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$msgId}/save-medical", [
                'record_type' => 'prescription',
            ])
            ->assertStatus(403);
    }

    public function test_other_doctor_in_same_clinic_cannot_download_purge_or_archive_doctor_a_conversation(): void
    {
        $path = "chat/temp/{$this->clinic->id}/{$this->conversation->id}/attachments/private_lab.pdf";
        Storage::disk('r2_private')->put($path, "%PDF-1.4\n%%EOF");

        $message = ChatMessage::create([
            'chat_conversation_id' => $this->conversation->id,
            'sender_type' => 'patient',
            'sender_id' => $this->patient->id,
            'type' => 'attachment',
            'attachment_path' => $path,
            'storage_disk' => 'r2_private',
            'file_name' => 'private_lab.pdf',
            'file_size' => '1 KB',
            'file_size_bytes' => 15,
            'attachment_expires_at' => now()->addDays(7),
        ]);

        $this->actingAs($this->doctorB, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id]);

        $this->get(route('mobile.doctor-admin.chat.attachment', [$this->conversation->id, $message->id]))
            ->assertStatus(403);

        $this->postJson(route('mobile.doctor-admin.chat.confirm-download', [$this->conversation->id, $message->id]))
            ->assertStatus(403);

        $this->postJson(route('mobile.doctor-admin.chat.save-medical', [$this->conversation->id, $message->id]), [
            'record_type' => 'lab_report',
        ])->assertStatus(403);

        // Attachment must remain completely untouched on R2!
        Storage::disk('r2_private')->assertExists($path);
        $this->assertNull($message->fresh()->attachment_purged_at);
    }

    public function test_archiving_compressed_webp_chat_image_preserves_webp_extension_and_links_ledger_entity(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP support is required.');
        }

        // Create a real JPEG image so chat upload compresses it to .webp while keeping display name .jpg
        $img = imagecreatetruecolor(600, 400);
        for ($y = 0; $y < 400; $y += 4) {
            $color = imagecolorallocate($img, ($y * 3) % 255, ($y * 5) % 255, 120);
            imagefilledrectangle($img, 0, $y, 599, $y + 3, $color);
        }
        ob_start();
        imagejpeg($img, null, 95);
        $jpegBytes = ob_get_clean();
        unset($img);

        Sanctum::actingAs($this->patient, ['clinic:'.$this->clinic->id]);
        $file = UploadedFile::fake()->createWithContent('xray_scan.jpg', $jpegBytes);

        $send = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages", [
                'type' => 'attachment',
                'attachment' => $file,
            ])->assertCreated();

        $msgId = (int) $send->json('data.id');
        $chatMsg = ChatMessage::findOrFail($msgId);
        $this->assertStringEndsWith('.webp', (string) $chatMsg->attachment_path);

        Sanctum::actingAs($this->doctorA, ['clinic:'.$this->clinic->id]);
        $save = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/chat/conversations/{$this->conversation->id}/messages/{$msgId}/save-medical", [
                'record_type' => 'lab_report',
                'title' => 'أشعة صدر',
            ])->assertCreated();

        $lab = LabReport::findOrFail($save->json('record_id'));
        $this->assertSame('webp', $lab->file_type);
        $this->assertStringEndsWith('.webp', $lab->file_path);
        Storage::disk('r2_private')->assertExists($lab->file_path);

        $ledgerEntry = MediaStorageEntry::where('path_hash', MediaStorageEntry::hashPath('r2_private', $lab->file_path))->first();
        $this->assertNotNull($ledgerEntry);
        $this->assertSame($lab->id, $ledgerEntry->entity_id);
    }

    public function test_content_moderation_delete_purges_r2_files_and_ledger_entries(): void
    {
        $storyPath = "stories/{$this->clinic->id}/violating_story.mp4";
        $videoPath = "clinic_videos/{$this->clinic->id}/violating_video.mp4";

        Storage::disk('r2_public')->put($storyPath, 'story-bytes');
        Storage::disk('r2_public')->put($videoPath, 'video-bytes');

        $story = Story::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'Bad Story',
            'video_path' => $storyPath,
            'duration_seconds' => 10,
            'uploaded_at' => now(),
            'expires_at' => now()->addHours(24),
        ]);

        $video = ClinicVideo::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'Bad Video',
            'video_path' => $videoPath,
            'duration_seconds' => 20,
            'uploaded_at' => now(),
            'expires_at' => now()->addDays(7),
        ]);

        MediaStorageEntry::create([
            'clinic_id' => $this->clinic->id,
            'category' => 'story',
            'disk' => 'r2_public',
            'path' => $storyPath,
            'path_hash' => MediaStorageEntry::hashPath('r2_public', $storyPath),
            'original_size_bytes' => 11,
            'stored_size_bytes' => 11,
        ]);
        MediaStorageEntry::create([
            'clinic_id' => $this->clinic->id,
            'category' => 'clinic_video',
            'disk' => 'r2_public',
            'path' => $videoPath,
            'path_hash' => MediaStorageEntry::hashPath('r2_public', $videoPath),
            'original_size_bytes' => 11,
            'stored_size_bytes' => 11,
        ]);

        $moderation = app(ContentModerationService::class);
        $moderation->moderate('story', $story->id, 'delete', 'violation', $this->clinic->id);
        $moderation->moderate('video', $video->id, 'delete', 'violation', $this->clinic->id);

        Storage::disk('r2_public')->assertMissing($storyPath);
        Storage::disk('r2_public')->assertMissing($videoPath);

        $this->assertNotNull(
            MediaStorageEntry::where('path_hash', MediaStorageEntry::hashPath('r2_public', $storyPath))->first()?->purged_at
        );
        $this->assertNotNull(
            MediaStorageEntry::where('path_hash', MediaStorageEntry::hashPath('r2_public', $videoPath))->first()?->purged_at
        );
    }

    public function test_extension_sanitization_neutralizes_dangerous_extensions(): void
    {
        $compression = app(MediaCompressionService::class);

        $this->assertSame('bin', $compression->sanitizeExtension('php'));
        $this->assertSame('bin', $compression->sanitizeExtension('phtml'));
        $this->assertSame('bin', $compression->sanitizeExtension('html'));
        $this->assertSame('bin', $compression->sanitizeExtension('svg'));
        $this->assertSame('bin', $compression->sanitizeExtension('js'));
        // Less common web-active formats must also be neutralized (B5).
        $this->assertSame('bin', $compression->sanitizeExtension('shtm'));
        $this->assertSame('bin', $compression->sanitizeExtension('xht'));
        $this->assertSame('bin', $compression->sanitizeExtension('xml'));
        $this->assertSame('bin', $compression->sanitizeExtension('xsl'));
        $this->assertSame('bin', $compression->sanitizeExtension('mht'));
        $this->assertSame('webp', $compression->sanitizeExtension('.WEBP'));
        $this->assertSame('pdf', $compression->sanitizeExtension('pdf'));
    }
}
