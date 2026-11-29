<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\ClinicPaymentGateway;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\InAppBanner;
use App\Models\Package;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\PlatformMonitorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicService;
use Modules\VideoCall\Models\VideoCall;
use Tests\TestCase;

class AdminBugFixesVerificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Specialty $specialty;

    private Package $package;

    private Feature $onlinePaymentFeature;

    private Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
            'password' => Hash::make('AdminPass123!'),
        ]);

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->onlinePaymentFeature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            [
                'name' => 'الدفع الإلكتروني',
                'price' => 100.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        $this->package = Package::create([
            'name' => 'الباقة الأساسية',
            'price' => 250.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01012345670',
            'name' => 'عيادة الشفاء',
            'slug' => 'al-shifa-clinic',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => now()->subMonth()->toDateString(),
            'ends_at' => now()->addDays(3)->toDateString(),
        ]);
    }

    public function test_bug_1_super_admin_logout_uses_post_form_and_logs_out_cleanly(): void
    {
        $dashboard = $this->actingAs($this->admin, 'web')
            ->get(route('admin.dashboard'));

        $dashboard->assertOk();
        $dashboard->assertSee('<form id="logout-form" action="'.route('admin.logout').'" method="POST"', false);
        $dashboard->assertDontSee('<form id="logout-form" action="'.route('admin.logout').'" method="get"', false);

        $this->actingAs($this->admin, 'web')
            ->get('/admin/logout')
            ->assertMethodNotAllowed();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.logout'))
            ->assertRedirect(route('admin.login'));

        $this->assertGuest('web');
    }

    public function test_bug_2_super_admin_can_reset_another_admins_password_without_old_password_while_self_still_requires_it(): void
    {
        $otherAdmin = User::factory()->rootAdmin()->create([
            'is_super_admin' => true,
            'is_suspended' => false,
            'password' => Hash::make('OldOtherPass123!'),
        ]);

        // Edit page for another admin hides old_password
        $this->actingAs($this->admin, 'web')
            ->get(route('admin.admins.edit', $otherAdmin))
            ->assertOk()
            ->assertDontSee('name="old_password"', false);

        // Super admin resets another admin's password without providing old_password, and suspends via legacy "suspend" field
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.admins.update', $otherAdmin), [
                'name' => $otherAdmin->name,
                'email' => $otherAdmin->email,
                'phone' => $otherAdmin->phone,
                'password' => 'ResetPass456!',
                'suspend' => '1',
            ])
            ->assertRedirect(route('admin.admins.index'));

        $otherAdmin->refresh();
        $this->assertTrue($otherAdmin->is_suspended);
        $this->assertTrue(Hash::check('ResetPass456!', $otherAdmin->password));

        // Self-edit still enforces old_password when changing own password
        $this->actingAs($this->admin, 'web')
            ->from(route('admin.admins.edit', $this->admin))
            ->put(route('admin.admins.update', $this->admin), [
                'name' => $this->admin->name,
                'email' => $this->admin->email,
                'phone' => $this->admin->phone,
                'password' => 'NewSelfPass789!',
            ])
            ->assertRedirect(route('admin.admins.edit', $this->admin))
            ->assertSessionHasErrors('old_password');

        $this->assertTrue(Hash::check('AdminPass123!', $this->admin->fresh()->password));
    }

    public function test_bug_3_admin_clinic_show_links_use_slug_instead_of_numeric_id(): void
    {
        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي',
            'address' => 'شارع 9 المعادي',
            'phone' => '01099990001',
            'status' => 'active',
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 250.00,
            'net_amount' => 250.00,
            'gross_amount' => 250.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'payment_status' => 'paid',
        ]);

        $expectedUrl = route('admin.clinics.show', $this->clinic);
        $wrongUrl = url('/admin/clinics/'.$this->clinic->id);

        // Branch store with redirect_to_clinic redirects using slug (200 instead of 404)
        $storeRes = $this->actingAs($this->admin, 'web')
            ->post(route('admin.branches.store'), [
                'clinic_id' => $this->clinic->id,
                'name' => 'فرع المهندسين',
                'address' => 'شارع جامعة الدول',
                'phone' => '01099990002',
                'status' => 'active',
                'redirect_to_clinic' => '1',
            ]);
        $storeRes->assertRedirect($expectedUrl);

        $branchesIndex = $this->actingAs($this->admin, 'web')->get(route('admin.branches.index'));
        $branchesIndex->assertOk()
            ->assertSee($expectedUrl, false)
            ->assertDontSee('href="'.$wrongUrl.'"', false);

        $branchShow = $this->actingAs($this->admin, 'web')->get(route('admin.branches.show', $branch));
        $branchShow->assertOk()
            ->assertSee($expectedUrl, false)
            ->assertDontSee('href="'.$wrongUrl.'"', false);

        $subsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.subscriptions.index'));
        $subsIndex->assertOk()
            ->assertSee($expectedUrl, false)
            ->assertDontSee('href="'.$wrongUrl.'"', false);

        $this->actingAs($this->admin, 'web')->get($expectedUrl)->assertOk();
    }

    public function test_bug_4_gateway_overview_counts_doctor_scoped_gateways_accurately(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
        ]);

        $doc1 = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. طبيب أول',
            'phone' => '01033330001',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        $doc2 = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. طبيب ثانٍ',
            'phone' => '01033330002',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        $unconfiguredClinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. عيادة غير مربوطة',
            'doctor_phone' => '01033330009',
            'name' => 'عيادة بدون بوابة',
            'primary_color' => '#16a34a',
            'app_type' => 'white_label',
            'status' => 'active',
        ]);

        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $doc1->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'key1',
                'sandbox_secret_key' => 'egy_sk_test_doc1key',
                'sandbox_public_key' => 'egy_pk_test_doc1key',
                'sandbox_integration_id_card' => '111111',
                'sandbox_hmac_secret' => 'hmac1',
            ],
        ]);

        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $doc2->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'key2',
                'sandbox_secret_key' => 'egy_sk_test_doc2key',
                'sandbox_public_key' => 'egy_pk_test_doc2key',
                'sandbox_integration_id_card' => '222222',
                'sandbox_hmac_secret' => 'hmac2',
            ],
        ]);

        $res = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-payment-gateways.index'));

        $res->assertOk();
        $res->assertViewHas('totalClinics', 2);
        $res->assertViewHas('activeGateways', 2);
        $res->assertViewHas('paymobSubAccounts', 2);
        $res->assertViewHas('unconfiguredCount', 1);

        $activeFiltered = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-payment-gateways.index', ['status' => 'active']));
        $activeFiltered->assertOk()
            ->assertSee($this->clinic->name)
            ->assertDontSee($unconfiguredClinic->name);
    }

    public function test_bug_5_production_live_mode_works_in_production_and_blocks_non_production(): void
    {
        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $this->onlinePaymentFeature->id,
            'is_enabled' => true,
            'price' => 100.00,
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
        ]);

        $doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. إنتاج',
            'phone' => '01044440001',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        // Non-production blocks production_live
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $doctor->id,
                'mode' => 'production_live',
                'is_active' => 0,
            ])
            ->assertSessionHasErrors('mode');

        // Production allows saving, testing, and activating production_live
        $this->app['env'] = 'production';
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $doctor->id,
                'mode' => 'production_live',
                'is_active' => 0,
                'api_key' => 'live_api_key_secret',
                'hmac_secret' => 'live_hmac_secret',
                'integration_id_card' => '900001',
                'iframe_id' => '800001',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $gateway = ClinicPaymentGateway::where('clinic_id', $this->clinic->id)
            ->where('clinic_staff_id', $doctor->id)
            ->firstOrFail();
        $this->assertSame('production_live', $gateway->extra_settings['mode'] ?? null);
        $this->assertSame('live_api_key_secret', $gateway->api_key);
        $this->assertSame('900001', $gateway->integration_id_card);

        Http::fake([
            '*/auth/tokens' => Http::response([
                'token' => 'live-auth-token',
                'profile' => ['id' => 9911, 'profile_type' => 'Merchant'],
            ], 200),
            '*/ecommerce/orders' => Http::response(['id' => 555001], 201),
            '*/acceptance/payment_keys' => Http::response(['token' => 'live-payment-key'], 201),
        ]);

        $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.clinics.payment-gateway.test', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $doctor->id,
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('integration_verified', true);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinics.payment-gateway.update', $this->clinic), [
                'gateway_name' => 'paymob',
                'clinic_staff_id' => $doctor->id,
                'mode' => 'production_live',
                'is_active' => 1,
                'integration_id_card' => '900001',
                'iframe_id' => '800001',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertTrue($gateway->fresh()->is_active);
    }

    public function test_bug_6_cache_invalidation_clears_suffixed_app_config_and_v5_stats_including_package_change(): void
    {
        $feature2 = Feature::firstOrCreate(
            ['key' => 'medical-chat'],
            [
                'name' => 'محادثة طبية',
                'price' => 50.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feature2->id,
            'is_enabled' => true,
            'price' => 50.00,
        ]);

        $newPackage = Package::create([
            'name' => 'باقة جديدة',
            'price' => 400.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $newPackage->features()->attach($this->onlinePaymentFeature->id);

        $seedCaches = function (): void {
            Cache::put("api_clinic_app_config_{$this->clinic->id}", ['stale' => true], 600);
            Cache::put("api_clinic_app_config_{$this->clinic->id}_0", ['stale' => true], 600);
            Cache::put("api_clinic_app_config_{$this->clinic->id}_1", ['stale' => true], 600);
            Cache::put("api_clinic_app_config_slug_{$this->clinic->slug}", ['stale' => true], 600);
            Cache::put("clinic_{$this->clinic->id}_features_matrix", ['stale' => true], 600);
            Cache::put("clinic_{$this->clinic->id}_active_features", ['stale' => true], 600);
            Cache::put('admin_dashboard_stats_v5', ['stale' => true], 600);
        };

        $assertCachesCleared = function (): void {
            $this->assertFalse(Cache::has("api_clinic_app_config_{$this->clinic->id}"));
            $this->assertFalse(Cache::has("api_clinic_app_config_{$this->clinic->id}_0"));
            $this->assertFalse(Cache::has("api_clinic_app_config_{$this->clinic->id}_1"));
            $this->assertFalse(Cache::has("api_clinic_app_config_slug_{$this->clinic->slug}"));
            $this->assertFalse(Cache::has("clinic_{$this->clinic->id}_features_matrix"));
            $this->assertFalse(Cache::has("clinic_{$this->clinic->id}_active_features"));
            $this->assertFalse(Cache::has('admin_dashboard_stats_v5'));
        };

        // 1. ClinicAppService::storeOrUpdate
        $seedCaches();
        app(ClinicAppService::class)->storeOrUpdate([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق الشفاء',
            'primary_color' => '#0284c7',
            'secondary_color' => '#0369a1',
        ]);
        $assertCachesCleared();

        // 2. ClinicAppObserver on ClinicApp update
        $seedCaches();
        ClinicApp::where('clinic_id', $this->clinic->id)->firstOrFail()->update(['app_name' => 'تطبيق محدث']);
        $assertCachesCleared();

        // 3. ClinicService::confirmPackageChange disabling candidate features
        $seedCaches();
        app(ClinicService::class)->confirmPackageChange($this->clinic, $newPackage, [$feature2->id]);
        $assertCachesCleared();

        // Verify the cached payload reflects the newly enabled/disabled features immediately
        $payload = app(ClinicFeatureService::class)->getClinicAppConfigPayload($this->clinic->id);
        $this->assertArrayHasKey('online-payments', $payload['features']);
        $this->assertArrayNotHasKey('medical-chat', $payload['features']);
    }

    public function test_bug_7_duplicate_channel_removed_and_in_app_banner_checkbox_and_scheme_validation_fixed(): void
    {
        // Duplicate channel removed
        $channelsSource = file_get_contents(base_path('routes/channels.php'));
        $this->assertSame(1, substr_count((string) $channelsSource, "Broadcast::channel('video-call.{roomId}'"));

        // Explicit is_active = '0' or omitted checkbox creates inactive banner
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'clinic_id' => $this->clinic->id,
                'title' => 'بنر معطل صراحة',
                'link_type' => 'none',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.banners.index'));

        $banner = InAppBanner::where('title', 'بنر معطل صراحة')->firstOrFail();
        $this->assertFalse($banner->is_active);

        // Dangerous URI schemes and path traversal are rejected
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'clinic_id' => $this->clinic->id,
                'title' => 'بنر خبيث',
                'link_type' => 'url',
                'link_action' => 'javascript:alert(1)',
                'image_path' => 'javascript:alert(2)',
            ])
            ->assertSessionHasErrors(['link_action', 'image_path']);

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'clinic_id' => $this->clinic->id,
                'title' => 'مسار خبيث',
                'link_type' => 'route',
                'link_action' => 'javascript:void(0)',
                'image_path' => '../etc/passwd',
            ])
            ->assertSessionHasErrors(['link_action', 'image_path']);

        // Valid route and relative image path on update succeed
        $this->actingAs($this->admin, 'web')
            ->put(route('admin.banners.update', $banner), [
                'clinic_id' => $this->clinic->id,
                'title' => 'بنر محدث آمن',
                'link_type' => 'route',
                'link_action' => 'mobile.booking',
                'image_path' => 'banners/promo-1.png',
                'is_active' => '0',
            ])
            ->assertRedirect(route('admin.banners.index'))
            ->assertSessionHasNoErrors();

        $banner->refresh();
        $this->assertSame('بنر محدث آمن', $banner->title);
        $this->assertFalse($banner->is_active);
    }

    public function test_bug_8_platform_monitor_telehealth_executes_cleanly_on_sqlite(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
        ]);
        $doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'staff_type' => 'doctor',
            'name' => 'د. فيديو',
            'phone' => '01077771111',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);

        VideoCall::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $doctor->id,
            'patient_name' => 'مريض فيديو',
            'patient_phone' => '01088881111',
            'call_date' => now()->toDateString(),
            'start_time' => '10:00:00',
            'end_time' => '10:25:00',
            'room_id' => 'room-sqlite-1',
            'status' => 'ended',
            'started_at' => now()->subMinutes(25),
            'ended_at' => now(),
        ]);

        $data = app(PlatformMonitorService::class)->telehealth();
        $this->assertSame(25, (int) $data['minutes']);
        $this->assertSame(25, (int) $data['monthlyByClinic']->get($this->clinic->id)->minutes);

        $this->actingAs($this->admin, 'web')
            ->get(route('admin.platform-monitor.telehealth'))
            ->assertOk()
            ->assertSee('25');
    }

    public function test_bug_9_clinics_and_subscriptions_index_get_requests_do_not_write_logs_or_notifications(): void
    {
        // Clinic has ends_at in 3 days (expiring contract) and no billing (expiring subscription)
        $this->assertSame(0, ActivityLog::count());
        $this->assertSame(0, DB::table('notifications')->count());

        $clinicsRes = $this->actingAs($this->admin, 'web')->get(route('admin.clinics.index'));
        $clinicsRes->assertOk()->assertSee($this->clinic->name);

        $subsRes = $this->actingAs($this->admin, 'web')->get(route('admin.subscriptions.index'));
        $subsRes->assertOk()->assertSee($this->clinic->name);

        // Zero DB writes occurred on GET
        $this->assertSame(0, ActivityLog::count());
        $this->assertSame(0, DB::table('notifications')->count());

        // Scheduled commands still create logs & notifications when explicitly executed
        $this->artisan('contracts:check-expiring')->assertSuccessful();
        $this->artisan('subscriptions:check-expiring')->assertSuccessful();

        $this->assertGreaterThan(0, ActivityLog::where('action', 'daily_contract_expiry_reminder')->count());
        $this->assertGreaterThan(0, ActivityLog::where('action', 'daily_subscription_expiry_reminder')->count());
        $this->assertGreaterThan(0, DB::table('notifications')->count());
    }
}
