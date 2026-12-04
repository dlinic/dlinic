<?php

namespace Tests\Feature\Admin;

use App\Models\AppVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppVersionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    public function test_force_update_does_not_block_current_or_newer_clients(): void
    {
        $version = new AppVersion([
            'platform' => 'android', 'min_supported_version' => '1.0.0',
            'latest_version' => '2.0.0', 'is_force_update' => true,
        ]);

        $this->assertTrue($version->evaluateUpdate('1.9.0')['force_update']);
        $this->assertFalse($version->evaluateUpdate('2.0.0')['force_update']);
        $this->assertFalse($version->evaluateUpdate('2.1.0')['force_update']);
    }

    public function test_form_can_disable_a_rule_and_rejects_inconsistent_versions(): void
    {
        $version = AppVersion::create([
            'platform' => 'android', 'app_type' => 'patient',
            'min_supported_version' => '1.0.0', 'latest_version' => '2.0.0', 'is_active' => true,
        ]);
        $payload = [
            'platform' => 'android', 'app_type' => 'patient',
            'min_supported_version' => '1.0.0', 'latest_version' => '2.0.0',
        ];
        $this->actingAs($this->admin)->put('/admin/app-versions/'.$version->id, $payload)->assertSessionHasNoErrors();
        $this->assertFalse($version->fresh()->is_active);

        $payload['latest_version'] = '0.9.0';
        $this->actingAs($this->admin)->put('/admin/app-versions/'.$version->id, $payload)->assertSessionHasErrors('latest_version');
    }

    public function test_seeding_push_defaults_preserves_admin_edits(): void
    {
        \Modules\Notification\Models\PushNotificationTemplate::seedDefaultTemplates();
        $template = \Modules\Notification\Models\PushNotificationTemplate::where('trigger_key', 'appointment_reminder_24h')->firstOrFail();
        $template->update(['name' => 'Edited template', 'is_active' => false]);

        \Modules\Notification\Models\PushNotificationTemplate::seedDefaultTemplates();

        $this->assertSame('Edited template', $template->fresh()->name);
        $this->assertFalse($template->fresh()->is_active);
    }

    public function test_duplicate_active_rules_are_rejected_on_create_update_and_activation(): void
    {
        $data = ['platform' => 'android', 'app_type' => 'patient', 'min_supported_version' => '1.0.0', 'latest_version' => '2.0.0'];
        AppVersion::create($data + ['is_active' => true]);
        $inactive = AppVersion::create($data + ['is_active' => false]);

        $this->actingAs($this->admin)->post('/admin/app-versions', $data + ['is_active' => '1'])->assertSessionHasErrors('platform');
        $this->actingAs($this->admin)->put('/admin/app-versions/'.$inactive->id, $data + ['is_active' => '1'])->assertSessionHasErrors('platform');
        $this->actingAs($this->admin)->post('/admin/app-versions/'.$inactive->id.'/toggle-active')->assertSessionHasErrors('platform');
        $this->assertFalse($inactive->fresh()->is_active);
        $this->assertSame(1, AppVersion::where('platform', 'android')->where('app_type', 'patient')->where('is_active', true)->count());
    }

    public function test_admin_toast_assets_match_flasher_dependencies(): void
    {
        $this->actingAs($this->admin)->get('/admin/app-versions')
            ->assertOk()
            ->assertSee(asset('admin/js/jquery-3.7.1.min.js'), false)
            ->assertSee(asset('vendor/flasher/toastr.min.js'), false);
        $this->assertSame([
            asset('admin/js/jquery-3.7.1.min.js'),
            asset('vendor/flasher/toastr.min.js'),
            asset('vendor/flasher/flasher-toastr.min.js'),
        ], config('flasher.plugins.toastr.scripts'));
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);
    }

    public function test_guest_cannot_access_app_versions(): void
    {
        $response = $this->get('/admin/app-versions');
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_app_versions_index(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '1.2.0',
            'is_force_update' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'web')->get('/admin/app-versions');

        $response->assertStatus(200);
        $response->assertViewIs('admin.app_versions.index');
        $response->assertSee('1.0.0');
        $response->assertSee('1.2.0');
    }

    public function test_admin_can_create_app_version_rule(): void
    {
        $payload = [
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.1.0',
            'latest_version' => '1.5.0',
            'is_force_update' => '1',
            'google_play_url' => 'https://play.google.com/store/apps/details?id=com.myclinic.patient',
            'update_title' => 'ترقية هامة',
            'update_message' => 'يرجى التحديث الآن لإصلاح المشكلات الأمنية.',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->admin, 'web')
            ->post('/admin/app-versions', $payload);

        $response->assertRedirect('/admin/app-versions');

        $this->assertDatabaseHas('app_versions', [
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.1.0',
            'latest_version' => '1.5.0',
            'is_force_update' => true,
            'is_active' => true,
        ]);
    }

    public function test_admin_can_toggle_force_update(): void
    {
        $version = AppVersion::create([
            'platform' => 'ios',
            'app_type' => 'doctor',
            'min_supported_version' => '1.0.0',
            'latest_version' => '1.1.0',
            'is_force_update' => false,
            'is_active' => true,
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->post("/admin/app-versions/{$version->id}/toggle-force");

        $response->assertStatus(302);
        $this->assertTrue($version->fresh()->is_force_update);

        // Toggle back
        $this->actingAs($this->admin, 'web')
            ->post("/admin/app-versions/{$version->id}/toggle-force");
        $this->assertFalse($version->fresh()->is_force_update);
    }

    public function test_admin_can_toggle_active_status(): void
    {
        $version = AppVersion::create([
            'platform' => 'android',
            'app_type' => 'unified',
            'min_supported_version' => '1.0.0',
            'latest_version' => '1.1.0',
            'is_active' => true,
        ]);

        $this->actingAs($this->admin, 'web')
            ->post("/admin/app-versions/{$version->id}/toggle-active");

        $this->assertFalse($version->fresh()->is_active);
    }

    public function test_admin_can_delete_app_version_rule(): void
    {
        $version = AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '1.0.0',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->delete("/admin/app-versions/{$version->id}");

        $response->assertRedirect('/admin/app-versions');
        $this->assertDatabaseMissing('app_versions', ['id' => $version->id]);
    }

    public function test_client_api_detects_force_update_when_version_is_below_min(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '2.0.0',
            'latest_version' => '2.2.0',
            'is_force_update' => false,
            'google_play_url' => 'https://play.google.com/store/apps/details?id=com.myclinic',
            'is_active' => true,
        ]);

        // Client running 1.5.0 (below min 2.0.0) -> force_update must be true
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=1.5.0');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'force_update' => true,
                'update_available' => true,
                'min_supported_version' => '2.0.0',
                'latest_version' => '2.2.0',
                'store_url' => 'https://play.google.com/store/apps/details?id=com.myclinic',
            ],
        ]);
    }

    public function test_client_api_detects_optional_update_when_between_min_and_latest(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '2.0.0',
            'is_force_update' => false,
            'is_active' => true,
        ]);

        // Client running 1.5.0 (above min 1.0.0, below latest 2.0.0) -> optional update
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=1.5.0');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'force_update' => false,
                'update_available' => true,
            ],
        ]);
    }

    public function test_client_api_returns_up_to_date_when_client_version_is_latest(): void
    {
        AppVersion::create([
            'platform' => 'android',
            'app_type' => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version' => '2.0.0',
            'is_force_update' => false,
            'is_active' => true,
        ]);

        // Client running 2.0.0 (equal to latest) -> up to date
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=2.0.0');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'force_update' => false,
                'update_available' => false,
            ],
        ]);
    }
}
