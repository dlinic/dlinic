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

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->create();
    }

    public function test_guest_cannot_access_app_versions(): void
    {
        $response = $this->get('/admin/app-versions');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_app_versions_index(): void
    {
        AppVersion::create([
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version'        => '1.2.0',
            'is_force_update'       => false,
            'is_active'             => true,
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
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '1.1.0',
            'latest_version'        => '1.5.0',
            'is_force_update'       => '1',
            'google_play_url'       => 'https://play.google.com/store/apps/details?id=com.myclinic.patient',
            'update_title'          => 'ترقية هامة',
            'update_message'        => 'يرجى التحديث الآن لإصلاح المشكلات الأمنية.',
            'is_active'             => '1',
        ];

        $response = $this->actingAs($this->admin, 'web')
            ->post('/admin/app-versions', $payload);

        $response->assertRedirect('/admin/app-versions');

        $this->assertDatabaseHas('app_versions', [
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '1.1.0',
            'latest_version'        => '1.5.0',
            'is_force_update'       => true,
            'is_active'             => true,
        ]);
    }

    public function test_admin_can_toggle_force_update(): void
    {
        $version = AppVersion::create([
            'platform'              => 'ios',
            'app_type'              => 'doctor',
            'min_supported_version' => '1.0.0',
            'latest_version'        => '1.1.0',
            'is_force_update'       => false,
            'is_active'             => true,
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
            'platform'              => 'android',
            'app_type'              => 'unified',
            'min_supported_version' => '1.0.0',
            'latest_version'        => '1.1.0',
            'is_active'             => true,
        ]);

        $this->actingAs($this->admin, 'web')
            ->post("/admin/app-versions/{$version->id}/toggle-active");

        $this->assertFalse($version->fresh()->is_active);
    }

    public function test_admin_can_delete_app_version_rule(): void
    {
        $version = AppVersion::create([
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version'        => '1.0.0',
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->delete("/admin/app-versions/{$version->id}");

        $response->assertRedirect('/admin/app-versions');
        $this->assertDatabaseMissing('app_versions', ['id' => $version->id]);
    }

    public function test_client_api_detects_force_update_when_version_is_below_min(): void
    {
        AppVersion::create([
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '2.0.0',
            'latest_version'        => '2.2.0',
            'is_force_update'       => false,
            'google_play_url'       => 'https://play.google.com/store/apps/details?id=com.myclinic',
            'is_active'             => true,
        ]);

        // Client running 1.5.0 (below min 2.0.0) -> force_update must be true
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=1.5.0');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'force_update'          => true,
                'update_available'      => true,
                'min_supported_version' => '2.0.0',
                'latest_version'        => '2.2.0',
                'store_url'             => 'https://play.google.com/store/apps/details?id=com.myclinic',
            ],
        ]);
    }

    public function test_client_api_detects_optional_update_when_between_min_and_latest(): void
    {
        AppVersion::create([
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version'        => '2.0.0',
            'is_force_update'       => false,
            'is_active'             => true,
        ]);

        // Client running 1.5.0 (above min 1.0.0, below latest 2.0.0) -> optional update
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=1.5.0');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'force_update'     => false,
                'update_available' => true,
            ],
        ]);
    }

    public function test_client_api_returns_up_to_date_when_client_version_is_latest(): void
    {
        AppVersion::create([
            'platform'              => 'android',
            'app_type'              => 'patient',
            'min_supported_version' => '1.0.0',
            'latest_version'        => '2.0.0',
            'is_force_update'       => false,
            'is_active'             => true,
        ]);

        // Client running 2.0.0 (equal to latest) -> up to date
        $response = $this->getJson('/api/v1/app/version-check?platform=android&app_type=patient&version=2.0.0');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'force_update'     => false,
                'update_available' => false,
            ],
        ]);
    }
}
