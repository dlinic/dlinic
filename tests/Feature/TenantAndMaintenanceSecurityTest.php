<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Middleware\IdentifyTenant;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\PlatformSetting;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\MaintenanceModeService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class TenantAndMaintenanceSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicOne;

    protected Clinic $clinicTwo;

    protected Branch $branchOne;

    protected Branch $branchTwo;

    protected function setUp(): void
    {
        parent::setUp();

        $owner = User::factory()->create(['is_super_admin' => false]);
        $specialty = Specialty::create(['name' => 'طب باطنة', 'is_active' => true]);

        $this->clinicOne = Clinic::create([
            'user_id' => $owner->id,
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل',
            'doctor_name' => 'د. أحمد علي',
            'doctor_phone' => '01011110001',
            'primary_color' => '#0ea5e9',
            'status' => 'active',
        ]);

        $this->clinicTwo = Clinic::create([
            'user_id' => $owner->id,
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور',
            'doctor_name' => 'د. سارة محمود',
            'doctor_phone' => '01011110002',
            'primary_color' => '#10b981',
            'status' => 'active',
        ]);

        $this->branchOne = Branch::create([
            'clinic_id' => $this->clinicOne->id,
            'name' => 'فرع العيادة الأولى',
            'phone' => '01022220001',
            'address' => 'القاهرة',
            'status' => 'active',
        ]);

        $this->branchTwo = Branch::create([
            'clinic_id' => $this->clinicTwo->id,
            'name' => 'فرع العيادة الثانية',
            'phone' => '01022220002',
            'address' => 'الجيزة',
            'status' => 'active',
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    public function test_non_super_admin_web_user_cannot_enable_central_bypass_and_remains_tenant_scoped(): void
    {
        $regularUser = User::factory()->create([
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $this->actingAs($regularUser, 'web');

        $request = Request::create('/api/v1/branches', 'GET', [], [], [], [
            'HTTP_X_CLINIC_ID' => (string) $this->clinicOne->id,
        ]);

        $middleware = app(IdentifyTenant::class);
        $middleware->handle($request, fn () => new Response('ok'));

        $tenantManager = app(TenantManager::class);

        $this->assertFalse($tenantManager->isCentralBypass());
        $this->assertSame($this->clinicOne->id, $tenantManager->getTenantId());

        $visibleBranchIds = Branch::pluck('id')->all();
        $this->assertSame([$this->branchOne->id], $visibleBranchIds);
    }

    public function test_suspended_super_admin_web_user_cannot_enable_central_bypass(): void
    {
        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        $this->actingAs($suspendedAdmin, 'web');

        $request = Request::create('/api/v1/branches', 'GET', [], [], [], [
            'HTTP_X_CLINIC_ID' => (string) $this->clinicTwo->id,
        ]);

        $middleware = app(IdentifyTenant::class);
        $middleware->handle($request, fn () => new Response('ok'));

        $tenantManager = app(TenantManager::class);

        $this->assertFalse($tenantManager->isCentralBypass());
        $this->assertSame($this->clinicTwo->id, $tenantManager->getTenantId());

        $visibleBranchIds = Branch::pluck('id')->all();
        $this->assertSame([$this->branchTwo->id], $visibleBranchIds);
    }

    public function test_active_super_admin_gets_central_bypass_and_state_does_not_bleed_to_regular_user(): void
    {
        $superAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);
        $regularUser = User::factory()->create([
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $middleware = app(IdentifyTenant::class);
        $tenantManager = app(TenantManager::class);

        // First request as active Super Admin enables central bypass
        $this->actingAs($superAdmin, 'web');
        $middleware->handle(Request::create('/admin/dashboard', 'GET'), fn () => new Response('ok'));

        $this->assertTrue($tenantManager->isCentralBypass());
        $this->assertCount(2, Branch::all());

        // Second request in same process as regular web user must reset bypass and stay isolated
        Auth::guard('web')->logout();
        $this->actingAs($regularUser, 'web');

        $secondRequest = Request::create('/api/v1/branches', 'GET', [], [], [], [
            'HTTP_X_CLINIC_ID' => (string) $this->clinicOne->id,
        ]);
        $middleware->handle($secondRequest, fn () => new Response('ok'));

        $this->assertFalse($tenantManager->isCentralBypass());
        $this->assertSame($this->clinicOne->id, $tenantManager->getTenantId());
        $this->assertSame([$this->branchOne->id], Branch::pluck('id')->all());
    }

    public function test_non_super_admin_and_suspended_admin_cannot_bypass_maintenance_mode(): void
    {
        PlatformSetting::set('mobile_maintenance_mode', true);
        PlatformSetting::set('mobile_maintenance_message', 'الموقع تحت الصيانة حالياً.');

        $regularUser = User::factory()->create([
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);
        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);
        $activeAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        // Regular web user is blocked during maintenance
        $this->actingAs($regularUser, 'web');
        $this->assertFalse(PlatformSetting::isBypassed(Request::create('/mobile/home', 'GET')));

        $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0')
            ->assertOk()
            ->assertJsonPath('data.maintenance_mode', true);

        $this->withSession(['active_clinic_id' => $this->clinicOne->id])
            ->get("/mobile/home?clinic_id={$this->clinicOne->id}")
            ->assertStatus(503);

        // Suspended Super Admin is also blocked during maintenance
        Auth::guard('web')->logout();
        $this->actingAs($suspendedAdmin, 'web');
        $this->assertFalse(PlatformSetting::isBypassed(Request::create('/mobile/home', 'GET')));

        $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0')
            ->assertOk()
            ->assertJsonPath('data.maintenance_mode', true);

        $this->withSession(['active_clinic_id' => $this->clinicOne->id])
            ->get("/mobile/home?clinic_id={$this->clinicOne->id}")
            ->assertStatus(503);

        // Active Super Admin is allowed to bypass maintenance
        Auth::guard('web')->logout();
        $this->actingAs($activeAdmin, 'web');
        $this->assertTrue(PlatformSetting::isBypassed(Request::create('/mobile/home', 'GET')));

        $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0')
            ->assertOk()
            ->assertJsonPath('data.maintenance_mode', false);
    }

    public function test_maintenance_bypass_rejects_query_string_and_weak_default_key(): void
    {
        $strongKey = 'ops-strong-secret-key-2026-9988';
        PlatformSetting::set('mobile_maintenance_mode', true);
        PlatformSetting::set('mobile_maintenance_bypass_key', $strongKey);

        // Query parameter must NOT bypass maintenance
        $this->getJson("/api/v1/app/version-check?platform=android&version=1.0.0&bypass_key={$strongKey}")
            ->assertOk()
            ->assertJsonPath('data.maintenance_mode', true);

        $this->withSession(['active_clinic_id' => $this->clinicOne->id])
            ->get("/mobile/home?clinic_id={$this->clinicOne->id}&bypass_key={$strongKey}")
            ->assertStatus(503);

        // Header X-Maintenance-Bypass DOES bypass maintenance
        $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0', [
            'X-Maintenance-Bypass' => $strongKey,
        ])
            ->assertOk()
            ->assertJsonPath('data.maintenance_mode', false);

        // Legacy weak default key 'clinic-ops-team' must never work even if present in DB
        PlatformSetting::set('mobile_maintenance_bypass_key', 'clinic-ops-team');
        $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0', [
            'X-Maintenance-Bypass' => 'clinic-ops-team',
        ])
            ->assertOk()
            ->assertJsonPath('data.maintenance_mode', true);

        $config = app(MaintenanceModeService::class)->configuration();
        $this->assertSame('', $config['bypassKey']);
    }

    public function test_maintenance_settings_reject_weak_or_default_bypass_keys_and_allow_empty_or_strong_keys(): void
    {
        $superAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        // Reject default weak key
        $this->actingAs($superAdmin, 'web')
            ->post(route('admin.maintenance.update'), [
                'mobile_maintenance_mode' => '1',
                'mobile_maintenance_message' => 'صيانة مجدولة',
                'mobile_maintenance_bypass_key' => 'clinic-ops-team',
            ])
            ->assertSessionHasErrors('mobile_maintenance_bypass_key');

        // Reject short key (< 16 chars)
        $this->actingAs($superAdmin, 'web')
            ->post(route('admin.maintenance.update'), [
                'mobile_maintenance_mode' => '1',
                'mobile_maintenance_message' => 'صيانة مجدولة',
                'mobile_maintenance_bypass_key' => 'short-key',
            ])
            ->assertSessionHasErrors('mobile_maintenance_bypass_key');

        // Allow empty key (disables header bypass)
        $this->actingAs($superAdmin, 'web')
            ->post(route('admin.maintenance.update'), [
                'mobile_maintenance_mode' => '1',
                'mobile_maintenance_message' => 'صيانة مجدولة',
                'mobile_maintenance_bypass_key' => '',
            ])
            ->assertRedirect(route('admin.maintenance.index'));

        $this->assertSame('', PlatformSetting::get('mobile_maintenance_bypass_key'));
    }
}
