<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\AccountDeletionRequest;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\PlatformSetting;
use App\Models\User;
use App\Services\FileUploadService;
use App\Services\Tenancy\TenantManager;
use App\Support\RequestPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Modules\Auth\Models\BlockedPhone;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Clinic\Models\Branch;
use Modules\Notification\Models\InAppBanner;
use Modules\Patient\Models\Patient as ModulePatient;
use Tests\TestCase;

/**
 * Regression tests for the Super Admin security audit findings S1–S9.
 */
class SuperAdminSecurityFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected Clinic $otherClinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'password' => Hash::make('SecretPass123!'),
        ]);

        $this->clinic = $this->makeClinic('عيادة أ', '01000001111');
        $this->otherClinic = $this->makeClinic('عيادة ب', '01000002222');
    }

    private function makeClinic(string $name, string $phone): Clinic
    {
        return Clinic::create([
            'user_id' => $this->admin->id,
            'name' => $name,
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => $phone,
            'primary_color' => '#10b981',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);
    }

    // ── S1 ────────────────────────────────────────────────────────────────

    public function test_s1_account_deletion_update_requires_clinic_id(): void
    {
        $request = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_name' => 'مريض',
            'patient_phone' => '01011112222',
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', ['id' => $request->id]), ['action' => 'hold'])
            ->assertSessionHasErrors('clinic_id');

        $this->assertSame('pending', $request->fresh()->status);
    }

    public function test_s1_account_deletion_update_cannot_act_on_another_clinics_record(): void
    {
        $request = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_name' => 'مريض',
            'patient_phone' => '01011112222',
            'status' => 'pending',
        ]);

        // Even with a forged tenant-hint cookie, the record is resolved strictly by clinic_id + id.
        $this->actingAs($this->admin, 'web')
            ->withUnencryptedCookie('active_clinic_id', (string) $this->otherClinic->id)
            ->post(route('admin.account-deletion-requests.update', ['id' => $request->id]), [
                'clinic_id' => $this->otherClinic->id,
                'action' => 'reject',
            ])
            ->assertNotFound();

        $this->assertSame('pending', $request->fresh()->status);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', ['id' => $request->id]), [
                'clinic_id' => $this->clinic->id,
                'action' => 'reject',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $request->fresh()->status);
    }

    public function test_s1_account_deletion_route_uses_numeric_id_parameter(): void
    {
        $route = Route::getRoutes()->getByName('admin.account-deletion-requests.update');
        $this->assertSame(['id'], $route->parameterNames());
        $this->assertSame('[0-9]+', $route->wheres['id'] ?? null);
    }

    public function test_s8_account_deletion_store_accepts_module_patient_tokenable(): void
    {
        $patient = ModulePatient::factory()->create(['clinic_id' => $this->clinic->id]);
        Sanctum::actingAs($patient, ['*'], 'sanctum');

        $this->postJson(route('api.v1.auth.account-deletion-request'))
            ->assertStatus(202);

        $this->assertDatabaseHas('account_deletion_requests', [
            'patient_id' => $patient->id,
            'status' => 'pending',
        ]);
    }

    public function test_s8_completing_deletion_revokes_orphaned_global_profile_tokens(): void
    {
        $profile = PatientGlobalProfile::create([
            'phone' => '01055556666',
            'name' => 'Global',
            'password' => 'Secret123!',
        ]);
        $profile->createToken('patient_global_token_'.$profile->id);
        $patient = ModulePatient::factory()->create([
            'clinic_id' => $this->clinic->id,
            'global_profile_id' => $profile->id,
        ]);
        $request = AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'patient_name' => $patient->name,
            'patient_phone' => $patient->phone,
            'status' => 'pending',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.account-deletion-requests.update', ['id' => $request->id]), [
                'clinic_id' => $this->clinic->id,
                'action' => 'complete',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(0, $profile->tokens()->count());
    }

    // ── S2 ────────────────────────────────────────────────────────────────

    public function test_s2_branch_update_cannot_move_branch_to_another_clinic(): void
    {
        $branch = Branch::factory()->create(['clinic_id' => $this->clinic->id]);

        $this->actingAs($this->admin, 'web')
            ->put(route('admin.branches.update', $branch), [
                'clinic_id' => $this->otherClinic->id,
                'name' => 'فرع محدث',
                'address' => 'عنوان',
                'status' => 'active',
            ])
            ->assertRedirect(route('admin.branches.index'));

        $branch->refresh();
        $this->assertSame((int) $this->clinic->id, (int) $branch->clinic_id);
        $this->assertSame('فرع محدث', $branch->name);
    }

    // ── S3 ────────────────────────────────────────────────────────────────

    public function test_s3_request_path_matches_localized_admin_urls(): void
    {
        $this->assertTrue(RequestPath::isAdmin(Request::create('/admin/clinics')));
        $this->assertTrue(RequestPath::isAdmin(Request::create('/ar/admin/clinics')));
        $this->assertTrue(RequestPath::isAdmin(Request::create('/en/admin')));
        $this->assertFalse(RequestPath::isAdmin(Request::create('/mobile/home')));
        $this->assertTrue(RequestPath::is(Request::create('/ar/admin/maintenance/update'), 'admin/maintenance*'));
        $this->assertFalse(RequestPath::is(Request::create('/fr/admin/maintenance'), 'admin/maintenance*'));
    }

    public function test_s3_tenant_middleware_runs_after_session_so_session_admin_gets_central_bypass(): void
    {
        // Authenticate through the session only (not actingAs), exactly like a real browser.
        $sessionKey = 'login_web_'.sha1(\Illuminate\Auth\SessionGuard::class);

        $this->withSession([$sessionKey => $this->admin->id])
            ->withUnencryptedCookie('active_clinic_id', (string) $this->clinic->id)
            ->get(route('admin.account-deletion-requests.index'));

        $tenantManager = app(TenantManager::class);
        $this->assertTrue($tenantManager->isCentralBypass());
        $this->assertFalse($tenantManager->hasTenant());
    }

    public function test_s3_tenant_stack_runs_after_session_and_before_auth_and_bindings(): void
    {
        $router = app('router');
        $kernelGlobal = app(\Illuminate\Contracts\Http\Kernel::class)->getGlobalMiddleware();
        $this->assertNotContains(\App\Http\Middleware\IdentifyTenant::class, $kernelGlobal);
        $this->assertNotContains(\App\Http\Middleware\EnforceMobilePlatformPolicies::class, $kernelGlobal);

        $web = $router->gatherRouteMiddleware(Route::getRoutes()->getByName('admin.account-deletion-requests.update'));
        $pos = fn (array $stack, string $needle): int => (int) collect($stack)->search(fn ($m) => str_starts_with($m, $needle));

        $this->assertLessThan($pos($web, \App\Http\Middleware\IdentifyTenant::class), $pos($web, \Illuminate\Session\Middleware\StartSession::class));
        $this->assertLessThan($pos($web, \App\Http\Middleware\EnforceMobilePlatformPolicies::class), $pos($web, \App\Http\Middleware\IdentifyTenant::class));
        $this->assertLessThan($pos($web, \Illuminate\Auth\Middleware\Authenticate::class), $pos($web, \App\Http\Middleware\IdentifyTenant::class));
        $this->assertLessThan($pos($web, \Illuminate\Routing\Middleware\SubstituteBindings::class), $pos($web, \App\Http\Middleware\IdentifyTenant::class));

        $api = $router->gatherRouteMiddleware(Route::getRoutes()->getByName('api.v1.auth.account-deletion-request'));
        $this->assertContains(\App\Http\Middleware\IdentifyTenant::class, $api);
        $this->assertLessThan($pos($api, \Illuminate\Auth\Middleware\Authenticate::class), $pos($api, \App\Http\Middleware\IdentifyTenant::class));
    }

    public function test_s3_write_lock_allows_localized_admin_maintenance_routes(): void
    {
        $middleware = new \App\Http\Middleware\RejectWritesDuringMigration();
        PlatformSetting::set('platform_write_lock', '1');
        $this->assertTrue(PlatformSetting::isWriteLocked());

        $request = Request::create('/ar/admin/maintenance', 'POST');
        $response = $middleware->handle($request, fn () => response('passed'));
        $this->assertSame('passed', $response->getContent());
    }

    // ── S4 ────────────────────────────────────────────────────────────────

    public function test_s4_publishing_status_cannot_be_set_to_building_or_published_without_build(): void
    {
        $app = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'App',
            'primary_color' => '#10b981',
            'android_package_name' => 'com.sec.app',
            'version' => '1.0.0',
            'build_number' => 0,
            'status' => 'draft',
        ]);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.update-publishing-status', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]), [
                'status' => 'building',
            ])
            ->assertSessionHasErrors('status');

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.update-publishing-status', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]), [
                'status' => 'published',
            ])
            ->assertSessionHasErrors('status');

        $this->assertSame('draft', $app->fresh()->status);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.update-publishing-status', ['clinic_app' => $app, 'clinic_id' => $app->clinic_id]), [
                'status' => 'submitted',
                'google_play_url' => 'javascript:alert(1)',
            ])
            ->assertSessionHasErrors('google_play_url');
    }

    public function test_s4_config_form_request_no_longer_accepts_status_or_store_links(): void
    {
        $rules = (new \Modules\Clinic\Http\Requests\ClinicAppRequest())->rules();

        foreach (['status', 'google_play_url', 'app_store_url', 'rejection_reason'] as $field) {
            $this->assertArrayNotHasKey($field, $rules);
        }
    }

    // ── S5 ────────────────────────────────────────────────────────────────

    public function test_s5_sensitive_routes_are_throttled(): void
    {
        $routes = [
            'admin.profile.update',
            'admin.profile.two-factor.recovery-codes',
            'admin.profile.two-factor.disable',
            'admin.clinics.reset-doctor-password',
            'admin.subscriptions.refund',
            'admin.patient-payments.refund',
            'admin.platform-payment.test',
            'admin.clinics.payment-gateway.test',
            'admin.storage.test',
            'admin.clinics.change-app-type',
            'password.store',
            'password.update',
        ];

        foreach ($routes as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route, $name);
            $this->assertContains('throttle:sensitive-action', $route->gatherMiddleware(), $name);
        }

        $confirm = collect(Route::getRoutes()->getRoutes())
            ->first(fn ($r) => $r->uri() === 'confirm-password' && in_array('POST', $r->methods(), true));
        $this->assertContains('throttle:sensitive-action', $confirm->gatherMiddleware());
    }

    // ── S6 ────────────────────────────────────────────────────────────────

    public function test_s6_platform_gateway_test_does_not_echo_upstream_body(): void
    {
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response('<html>internal upstream secret-detail</html>', 403),
        ]);

        $response = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.platform-payment.test'), ['api_key' => 'some-key']);

        $response->assertStatus(400)->assertJsonPath('success', false);
        $this->assertStringNotContainsString('secret-detail', (string) $response->getContent());
    }

    // ── S7 ────────────────────────────────────────────────────────────────

    public function test_s7_banner_background_color_must_be_hex_and_legacy_values_are_sanitized(): void
    {
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'clinic_id' => $this->clinic->id,
                'title' => 'بانر',
                'link_type' => 'route',
                'link_action' => 'mobile.booking',
                'background_color' => 'red;background:url(https://evil.test/x)',
                'display_order' => 1,
                'is_active' => '1',
            ])
            ->assertSessionHasErrors('background_color');

        $banner = new InAppBanner();
        $banner->setRawAttributes(['background_color' => 'red;background:url(x)']);
        $this->assertSame(InAppBanner::DEFAULT_BACKGROUND_COLOR, $banner->background_color);
        $banner->setRawAttributes(['background_color' => '#0284C7']);
        $this->assertSame('#0284C7', $banner->background_color);
    }

    public function test_s7_upload_rejects_html_content_disguised_as_image(): void
    {
        Storage::fake('public');
        $file = UploadedFile::fake()->createWithContent(
            'avatar.png',
            '<!DOCTYPE html><html><body><script>alert(document.cookie)</script></body></html>'
        );

        $this->expectException(ValidationException::class);
        app(FileUploadService::class)->upload($file, 'tests', 'public', 'standard', null);
    }

    // ── S8 ────────────────────────────────────────────────────────────────

    public function test_s8_blocked_phone_lookup_normalizes_international_formats(): void
    {
        BlockedPhone::create(['phone' => '01012345678', 'reason' => 'spam']);

        $this->assertTrue(BlockedPhone::isBlocked('+201012345678'));
        $this->assertTrue(BlockedPhone::isBlocked('00201012345678'));
        $this->assertTrue(BlockedPhone::isBlocked('01012345678'));
        $this->assertFalse(BlockedPhone::isBlocked('01099999999'));
    }

    // ── S9 ────────────────────────────────────────────────────────────────

    public function test_s9_security_headers_are_sent(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotNull($response->headers->get('Permissions-Policy'));
        // HSTS is only sent for HTTPS requests in production.
        $this->assertFalse($response->headers->has('Strict-Transport-Security'));
    }

    public function test_s9_maintenance_page_never_renders_raw_bypass_key_and_blank_keeps_it(): void
    {
        $key = 'super-secret-bypass-key-abcdef123456';
        PlatformSetting::set('mobile_maintenance_bypass_key', $key);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.maintenance.index'))
            ->assertOk()
            ->assertDontSee($key, false)
            ->assertSee('3456', false);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.maintenance.update'), [
                'mobile_maintenance_message' => 'صيانة',
                'mobile_maintenance_bypass_key' => '',
                'keep_existing_bypass_key' => '1',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame($key, PlatformSetting::get('mobile_maintenance_bypass_key'));

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.maintenance.update'), [
                'mobile_maintenance_message' => 'صيانة',
                'mobile_maintenance_bypass_key' => '',
                'keep_existing_bypass_key' => '1',
                'clear_bypass_key' => '1',
            ])
            ->assertSessionHasNoErrors();
        $this->assertSame('', PlatformSetting::get('mobile_maintenance_bypass_key'));
    }

    public function test_s9_changing_admin_phone_requires_current_password(): void
    {
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.profile.update'), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'phone' => '01099990000',
            ])
            ->assertSessionHasErrors('old_password');
    }

    public function test_s9_security_config_defaults(): void
    {
        $this->assertTrue((bool) config('hashing.bcrypt.verify'));
        $this->assertFalse((bool) config('app.allow_otp_debug'));
        $this->assertSame([], config('admin_permissions.initial_root_emails'));
        $this->assertStringNotContainsString('@gmail.com', (string) file_get_contents(config_path('admin_permissions.php')));
    }
}
