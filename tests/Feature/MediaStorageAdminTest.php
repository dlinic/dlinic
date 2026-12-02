<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MediaStorageEntry;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaStorageAdminTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create([
            'email' => 'storage-admin@platform.com',
            'is_super_admin' => true,
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_guest_cannot_access_storage_settings(): void
    {
        $this->get(route('admin.storage.index'))->assertRedirect();
        $this->post(route('admin.storage.update'))->assertRedirect();
    }

    public function test_super_admin_can_view_storage_dashboard_and_quota_summary(): void
    {
        MediaStorageEntry::create([
            'clinic_id' => 1,
            'category' => 'medical',
            'disk' => 'r2_private',
            'path' => 'lab_reports/1/1/sample.webp',
            'path_hash' => MediaStorageEntry::hashPath('r2_private', 'lab_reports/1/1/sample.webp'),
            'original_size_bytes' => 2_000_000,
            'stored_size_bytes' => 500_000,
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.storage.index'));

        $response->assertOk()
            ->assertSee('Cloudflare R2')
            ->assertSee('10')
            ->assertSee('السجلات الطبية');
    }

    public function test_super_admin_can_save_r2_settings_with_encrypted_secret_and_preserve_when_blank(): void
    {
        $payload = [
            'media_r2_enabled' => '1',
            'media_r2_account_id' => 'acc_123456',
            'media_r2_access_key_id' => 'key_abcdef',
            'media_r2_secret_access_key' => 'super-secret-r2-token',
            'media_r2_public_bucket' => 'myclinic-pub',
            'media_r2_public_url' => 'https://media.example.com',
            'media_r2_private_bucket' => 'myclinic-priv',
            'media_quota_limit_gb' => '10',
            'media_quota_alert_percent' => '75',
            'media_chat_ephemeral_enabled' => '1',
            'media_chat_retention_days' => '7',
            'media_signed_url_ttl_minutes' => '15',
            'media_compress_images' => '1',
            'media_standard_image_quality' => '80',
            'media_standard_image_max_px' => '1600',
            'media_avatar_image_max_px' => '512',
            'media_medical_image_quality' => '88',
            'media_medical_image_max_px' => '2200',
            'media_video_max_mb' => '20',
            'media_pdf_max_mb' => '10',
            'media_ffmpeg_enabled' => '0',
            'media_story_expiration_hours' => '24',
            'media_video_expiration_days' => '7',
        ];

        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.update'), $payload);

        $response->assertRedirect(route('admin.storage.index'));

        $storedSecret = PlatformSetting::get('media_r2_secret_access_key');
        $this->assertNotEquals('super-secret-r2-token', $storedSecret);
        $this->assertSame('super-secret-r2-token', Crypt::decryptString($storedSecret));

        // Update retention days while leaving secret blank -> secret must remain preserved.
        $payload['media_r2_secret_access_key'] = '';
        $payload['media_chat_retention_days'] = '10';

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.update'), $payload)
            ->assertRedirect(route('admin.storage.index'));

        $config = app(StorageConfigService::class);
        $config->forgetCache();
        $settings = $config->getSettings();
        $this->assertSame('super-secret-r2-token', $settings['media_r2_secret_access_key']);
        $this->assertSame('10', $settings['media_chat_retention_days']);
    }

    public function test_enabling_r2_without_credentials_fails_validation(): void
    {
        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.update'), [
                'media_r2_enabled' => '1',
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
            ]);

        $response->assertSessionHasErrors(['media_r2_enabled']);
    }

    public function test_ledger_computes_quota_alert_accurately(): void
    {
        $config = app(StorageConfigService::class);
        $config->updateSettings([
            'media_quota_limit_gb' => '1',
            'media_quota_alert_percent' => '75',
        ]);

        MediaStorageEntry::create([
            'clinic_id' => 1,
            'category' => 'clinic_video',
            'disk' => 'r2_public',
            'path' => 'clinic_videos/1/demo.mp4',
            'path_hash' => MediaStorageEntry::hashPath('r2_public', 'clinic_videos/1/demo.mp4'),
            'original_size_bytes' => 850 * 1024 * 1024,
            'stored_size_bytes' => 800 * 1024 * 1024,
        ]);

        $summary = app(MediaStorageLedgerService::class)->getQuotaSummary();
        $this->assertTrue($summary['is_alert']);
        $this->assertGreaterThan(75, $summary['usage_percent']);
    }

    public function test_super_admin_can_trigger_manual_cleanup(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        $response = $this->actingAs($this->admin, 'web')
            ->post(route('admin.storage.cleanup'), ['scope' => 'all']);

        $response->assertRedirect(route('admin.storage.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'platform_media_storage_cleanup',
        ]);
    }
}
