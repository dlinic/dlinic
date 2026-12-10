<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\DeviceToken;
use App\Models\Package;
use App\Models\PlatformBroadcast;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Auth\Models\BlockedPhone;
use Modules\Auth\Models\PatientOtp;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Permission;
use Modules\Clinic\Services\ClinicService;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\Story;
use Modules\Notification\Models\InAppBanner;
use Modules\Patient\Models\AccountDeletionRequest;
use Modules\Patient\Models\Patient;
use Modules\Patient\Models\QaQuestion;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Services\BillingService;
use Tests\TestCase;

class SuperAdminQueryOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected Package $package;

    protected Feature $feature;

    protected Clinic $clinic;

    protected Branch $branch;

    protected ClinicApp $clinicApp;

    protected Patient $patient;

    public function test_date_filters_include_both_boundaries_for_clinics_and_billing(): void
    {
        DB::table('clinics')->where('id', $this->clinic->id)->update([
            'starts_at' => '2026-01-11',
            'ends_at' => '2026-01-12',
        ]);
        $billingIds = [];
        foreach (['2026-01-10', '2026-01-11', '2026-01-12'] as $date) {
            $billingIds[$date] = ClinicBilling::create([
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'amount' => 300,
                'net_amount' => 300,
                'gross_amount' => 300,
                'billing_cycle' => 'monthly',
                'starts_at' => $date,
                'ends_at' => '2026-02-12',
                'payment_status' => 'paid',
            ])->id;
        }

        $billing = app(BillingService::class)->getPaginatedSubscriptions(['from_date' => '2026-01-11', 'to_date' => '2026-01-12']);
        $this->assertEqualsCanonicalizing([$billingIds['2026-01-11'], $billingIds['2026-01-12']], $billing->pluck('id')->all());
        foreach (['2026-01-11', '2026-01-12'] as $date) {
            $filtered = app(ClinicService::class)->getPaginated(['contract_date' => $date]);
            $this->assertContains((int) $this->clinic->id, array_map('intval', $filtered->pluck('id')->all()));
        }
        foreach (['2026-01-10', '2026-01-13'] as $date) {
            $this->assertNotContains((int) $this->clinic->id, array_map('intval', app(ClinicService::class)->getPaginated(['contract_date' => $date])->pluck('id')->all()));
        }
        $this->assertSame(
            ClinicBilling::whereDate('starts_at', '<=', 'not-a-date')->count(),
            app(BillingService::class)->getPaginatedSubscriptions(['to_date' => 'not-a-date'])->total()
        );
        $this->assertSame(
            ClinicBilling::whereDate('starts_at', '>=', '2026-01-11 12:00:00')->count(),
            app(BillingService::class)->getPaginatedSubscriptions(['from_date' => '2026-01-11 12:00:00'])->total()
        );
        $this->assertSame(
            Clinic::whereDate('starts_at', '<=', 'not-a-date')->whereDate('ends_at', '>=', 'not-a-date')->count(),
            app(ClinicService::class)->getPaginated(['contract_date' => 'not-a-date'])->total()
        );
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        $this->feature = Feature::firstOrCreate(
            ['key' => 'online-payments'],
            [
                'name' => 'الدفع الإلكتروني',
                'price' => 100.00,
                'price_type' => 'monthly',
                'is_active' => true,
            ]
        );

        $this->package = Package::create([
            'name' => 'الباقة الاحترافية',
            'price' => 300.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->package->features()->attach($this->feature->id);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. عمر حسن',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة النخبة',
            'primary_color' => '#0284c7',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonths(6)->toDateString(),
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'شارع التحرير',
            'phone' => '01012345679',
            'is_active' => true,
        ]);

        ClinicBilling::create([
            'clinic_id' => $this->clinic->id,
            'package_id' => $this->package->id,
            'amount' => 300.00,
            'net_amount' => 300.00,
            'gross_amount' => 300.00,
            'billing_cycle' => 'monthly',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
            'status' => 'paid',
        ]);

        $this->clinicApp = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق النخبة',
            'primary_color' => '#0284c7',
            'android_package_name' => 'com.elite.app',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'published',
            'build_logs' => str_repeat('LOG_LINE ', 200),
            'build_artifacts' => json_encode(['apk' => 'large-payload']),
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم محمود',
            'phone' => '01087654321',
        ]);
    }

    public function test_projected_super_admin_routes_render_successfully_and_exclude_sensitive_or_heavy_columns(): void
    {
        Permission::create([
            'name' => 'إدارة الحجوزات',
            'key' => 'manage-bookings',
            'description' => 'صلاحية الحجز',
            'is_active' => true,
        ]);

        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $this->patient->id,
            'name' => 'patient-app',
            'token' => hash('sha256', 'secret-token-value'),
            'abilities' => json_encode(['guard:patient']),
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $this->patient->id,
            'token' => 'fcm-raw-secret-device-token',
            'platform' => 'android',
        ]);

        PlatformBroadcast::create([
            'admin_id' => $this->admin->id,
            'clinic_id' => $this->clinic->id,
            'title' => 'إشعار عام',
            'message' => 'نص الإشعار',
            'target_audience' => 'all',
            'platform' => 'all',
            'tokens_count' => 1,
            'status' => 'completed',
        ]);

        AccountDeletionRequest::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'patient_name' => $this->patient->name,
            'patient_phone' => $this->patient->phone,
            'status' => 'pending',
        ]);

        InAppBanner::create([
            'clinic_id' => $this->clinic->id,
            'title' => 'عرض خاص',
            'subtitle' => 'خصم الكشف',
            'link_type' => 'none',
            'display_order' => 1,
            'is_active' => true,
        ]);

        ClinicVideo::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'فيديو تعريفي',
            'video_path' => 'videos/intro.mp4',
            'duration_seconds' => 30,
            'moderation_status' => 'approved',
        ]);

        Story::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'title' => 'ستوري العيادة',
            'video_path' => 'stories/story.mp4',
            'duration_seconds' => 15,
            'expires_at' => now()->addHours(12),
            'moderation_status' => 'approved',
        ]);

        QaQuestion::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'question' => 'ما هي مواعيد العمل؟',
            'status' => 'answered',
            'is_published' => true,
        ]);

        // 1. Dashboard & Clinics (unused staff excluded on index; unused user excluded on show)
        $this->actingAs($this->admin, 'web')->get(route('admin.dashboard'))->assertOk();

        $clinicsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.clinics.index'));
        $clinicsIndex->assertOk();
        $firstClinic = $clinicsIndex->viewData('clinics')->first();
        $this->assertNotNull($firstClinic);
        $this->assertFalse($firstClinic->relationLoaded('staff'));
        $this->assertArrayHasKey('slug', $firstClinic->getAttributes());

        $clinicsShow = $this->actingAs($this->admin, 'web')->get(route('admin.clinics.show', $this->clinic));
        $clinicsShow->assertOk();
        $this->assertFalse($clinicsShow->viewData('clinic')->relationLoaded('user'));

        // 2. Branches (unused staff/schedules/scheduleExceptions excluded on show)
        $this->actingAs($this->admin, 'web')->get(route('admin.branches.index'))->assertOk();
        $branchShow = $this->actingAs($this->admin, 'web')->get(route('admin.branches.show', $this->branch));
        $branchShow->assertOk();
        $shownBranch = $branchShow->viewData('branch');
        $this->assertFalse($shownBranch->relationLoaded('staff'));
        $this->assertFalse($shownBranch->relationLoaded('schedules'));
        $this->assertFalse($shownBranch->relationLoaded('scheduleExceptions'));

        // 3. Packages, Features, Specialties, Permissions
        $packagesIndex = $this->actingAs($this->admin, 'web')->get(route('admin.packages.index'));
        $packagesIndex->assertOk();
        $this->assertFalse($packagesIndex->viewData('packages')->first()->relationLoaded('features'));

        $this->actingAs($this->admin, 'web')->get(route('admin.features.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.specialties.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.permissions.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.doctor-kyc.index'))->assertOk();

        // 4. Super Admins listing excludes password and remember_token while preserving uuid
        $adminsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.admins.index'));
        $adminsIndex->assertOk();
        $listedAdmin = $adminsIndex->viewData('admins')->first();
        $this->assertNotNull($listedAdmin);
        $this->assertArrayHasKey('uuid', $listedAdmin->getAttributes());
        $this->assertArrayNotHasKey('password', $listedAdmin->getAttributes());
        $this->assertArrayNotHasKey('remember_token', $listedAdmin->getAttributes());

        // 5. Clinic Apps index & telemetry exclude heavy build_logs / build_artifacts blobs
        $appsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.index'));
        $appsIndex->assertOk();
        $listedApp = $appsIndex->viewData('apps')->first();
        $this->assertNotNull($listedApp);
        $this->assertArrayNotHasKey('build_logs', $listedApp->getAttributes());
        $this->assertArrayNotHasKey('build_artifacts', $listedApp->getAttributes());

        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.telemetry'))->assertOk();
        $modesRes = $this->actingAs($this->admin, 'web')->get(route('admin.platform-monitor.modes'));
        $modesRes->assertOk();
        $this->assertArrayNotHasKey('build_logs', $modesRes->viewData('clinics')->first()->getAttributes());

        // 6. Mobile Sessions index excludes token hash
        $sessionsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.mobile-sessions.index'));
        $sessionsIndex->assertOk();
        $listedSession = $sessionsIndex->viewData('tokens')->first();
        $this->assertNotNull($listedSession);
        $this->assertFalse(property_exists($listedSession, 'token'));

        // 7. Platform Monitor devices excludes raw FCM device token
        $devicesIndex = $this->actingAs($this->admin, 'web')->get(route('admin.platform-monitor.devices'));
        $devicesIndex->assertOk();
        $listedDevice = $devicesIndex->viewData('recentTokens')->first();
        $this->assertNotNull($listedDevice);
        $this->assertArrayNotHasKey('token', $listedDevice->getAttributes());

        // 8. Account deletion requests drops unused patient relation
        $deletionsIndex = $this->actingAs($this->admin, 'web')->get(route('admin.account-deletion-requests.index'));
        $deletionsIndex->assertOk();
        $this->assertFalse($deletionsIndex->viewData('requests')->first()->relationLoaded('patient'));

        // 9. Content moderation tabs
        $this->actingAs($this->admin, 'web')->get(route('admin.moderation.index', ['tab' => 'videos']))->assertOk();

        $storiesRes = $this->actingAs($this->admin, 'web')->get(route('admin.moderation.index', ['tab' => 'stories']));
        $storiesRes->assertOk();
        $this->assertFalse($storiesRes->viewData('items')->first()->relationLoaded('branch'));

        $qaRes = $this->actingAs($this->admin, 'web')->get(route('admin.moderation.index', ['tab' => 'qa']));
        $qaRes->assertOk();
        $this->assertFalse($qaRes->viewData('items')->first()->relationLoaded('patient'));

        // 10. Banners, App Versions, Push Templates, Notifications, Clinic Features, Subscriptions, Invoices
        $this->actingAs($this->admin, 'web')->get(route('admin.banners.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.app-versions.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.push-templates.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.notifications.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-features.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.clinic-features.index', ['clinic_id' => $this->clinic->id]))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.subscriptions.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.patient-payments.index'))->assertOk();
        $billing = ClinicBilling::first();
        $this->actingAs($this->admin, 'web')->get(route('admin.subscriptions.invoice', $billing))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.platform-broadcasts.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.platform-payment.index'))->assertOk();
        $this->actingAs($this->admin, 'web')->get(route('admin.maintenance.index'))->assertOk();
    }

    public function test_clinic_gateways_and_sms_monitor_eliminate_n_plus_one_queries(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $clinic = Clinic::create([
                'user_id' => $this->admin->id,
                'specialty_id' => $this->specialty->id,
                'doctor_name' => "د. طبيب {$i}",
                'doctor_phone' => "0105555000{$i}",
                'name' => "عيادة {$i}",
                'primary_color' => '#1e40af',
                'app_type' => 'white_label',
                'status' => 'active',
            ]);

            ClinicPaymentGateway::create([
                'clinic_id' => $clinic->id,
                'gateway_name' => 'paymob',
                'is_active' => true,
                'currency' => 'EGP',
            ]);

            ClinicFeature::create([
                'clinic_id' => $clinic->id,
                'feature_id' => $this->feature->id,
                'price' => 100.00,
                'is_enabled' => true,
            ]);

            $phone = "0120000100{$i}";
            for ($attempt = 0; $attempt < 3; $attempt++) {
                PatientOtp::create([
                    'phone' => $phone,
                    'code' => '123456',
                    'is_used' => false,
                    'expires_at' => now()->addMinutes(5),
                ]);
            }
        }

        BlockedPhone::create([
            'phone' => '01200001001',
            'reason' => 'spam',
            'blocked_by' => $this->admin->id,
        ]);

        // Clinic Payment Gateways should use withExists instead of per-row hasFeature()
        DB::flushQueryLog();
        DB::enableQueryLog();

        $gatewaysRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-payment-gateways.index'));

        $gatewayQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $gatewaysRes->assertOk();
        $featureQueriesCount = count(array_filter(
            $gatewayQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'clinic_features')
                && ! str_contains($q['query'], 'pragma_')
                && ! str_contains($q['query'], 'information_schema')
        ));
        $this->assertLessThanOrEqual(2, $featureQueriesCount);

        // SMS Monitor should batch blocked phone checks instead of N+1 isBlocked() calls
        DB::flushQueryLog();
        DB::enableQueryLog();

        $smsRes = $this->actingAs($this->admin, 'web')
            ->get(route('admin.sms-monitor.index'));

        $smsQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $smsRes->assertOk();
        $blockedPhoneQueries = count(array_filter(
            $smsQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'blocked_phones')
                && ! str_contains($q['query'], 'sqlite_master')
                && ! str_contains($q['query'], 'pragma_')
                && ! str_contains($q['query'], 'information_schema')
        ));
        // 1 query for suspicious-phone batch check + up to 2 paginated blockedPhones queries (count + rows)
        $this->assertLessThanOrEqual(3, $blockedPhoneQueries);
    }

    public function test_expiring_contracts_and_subscriptions_checks_avoid_n_plus_one_queries(): void
    {
        for ($i = 1; $i <= 5; $i++) {
            $clinic = Clinic::create([
                'user_id' => $this->admin->id,
                'specialty_id' => $this->specialty->id,
                'doctor_name' => "د. منتهي {$i}",
                'doctor_phone' => "0119999000{$i}",
                'name' => "عيادة منتهية {$i}",
                'primary_color' => '#0284c7',
                'app_type' => 'white_label',
                'status' => 'active',
                'starts_at' => now()->subMonth()->toDateString(),
                'ends_at' => now()->addDays(2)->toDateString(),
            ]);

            ClinicBilling::create([
                'clinic_id' => $clinic->id,
                'package_id' => $this->package->id,
                'amount' => 300.00,
                'net_amount' => 300.00,
                'gross_amount' => 300.00,
                'billing_cycle' => 'monthly',
                'starts_at' => now()->subMonth()->toDateString(),
                'ends_at' => now()->addDays(2)->toDateString(),
                'status' => 'paid',
            ]);
        }

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(ClinicService::class)->checkExpiringContracts();

        $contractQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $contractSelectsOnLogs = count(array_filter(
            $contractQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'activity_logs')
        ));
        $this->assertSame(1, $contractSelectsOnLogs);

        $reminders = DB::table('activity_logs')->where('action', 'daily_contract_expiry_reminder')->count();
        $this->assertGreaterThanOrEqual(5, $reminders);
        app(ClinicService::class)->checkExpiringContracts();
        $this->assertSame($reminders, DB::table('activity_logs')->where('action', 'daily_contract_expiry_reminder')->count());

        DB::flushQueryLog();
        DB::enableQueryLog();

        app(BillingService::class)->checkExpiringSubscriptions();

        $billingQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $billingSelectsOnLogs = count(array_filter(
            $billingQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'activity_logs')
        ));
        $this->assertLessThanOrEqual(1, $billingSelectsOnLogs);
    }

    public function test_secondary_admin_routes_project_columns_and_paginate_relations(): void
    {
        $role = \Modules\Clinic\Models\Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'استقبال',
            'is_default' => false,
        ]);

        $permission = Permission::create([
            'name' => 'عرض التقارير',
            'key' => 'view-reports',
            'description' => 'صلاحية التقارير',
            'is_active' => true,
        ]);
        $permission->roles()->attach($role->id);

        $doctor = \Modules\Clinic\Models\ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'د. عمر حسن',
            'staff_type' => 'doctor',
            'phone' => '01012345678',
            'password' => bcrypt('secret'),
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'api_key' => 'secret-live-api-key',
            'hmac_secret' => 'secret-live-hmac',
            'currency' => 'EGP',
        ]);

        // Clinic show should not select secret payment keys into the view payload
        $clinicShow = $this->actingAs($this->admin, 'web')->get(route('admin.clinics.show', $this->clinic));
        $clinicShow->assertOk();
        $gateway = $clinicShow->viewData('paymobGateway');
        $this->assertNotNull($gateway);
        $this->assertArrayNotHasKey('api_key', $gateway->getAttributes());
        $this->assertArrayNotHasKey('hmac_secret', $gateway->getAttributes());

        // Clinic edit preloads projected doctorStaff without falling back to lazy SELECT *
        $clinicEdit = $this->actingAs($this->admin, 'web')->get(route('admin.clinics.edit', $this->clinic));
        $clinicEdit->assertOk();
        $doctorStaff = $clinicEdit->viewData('doctorStaff');
        $this->assertNotNull($doctorStaff);
        $this->assertArrayNotHasKey('password', $doctorStaff->getAttributes());

        // ClinicApp edit loads only id, name, doctor_name for clinic relation
        $appEdit = $this->actingAs($this->admin, 'web')->get(route('admin.clinic-apps.edit', $this->clinicApp));
        $appEdit->assertOk();
        $clinicRel = $appEdit->viewData('app')->clinic;
        $this->assertNotNull($clinicRel);
        $this->assertArrayNotHasKey('workspace_qr_token', $clinicRel->getAttributes());
        $this->assertArrayNotHasKey('description', $clinicRel->getAttributes());

        // Billing edit omits unused $clinics collection
        $billing = ClinicBilling::first();
        $billingEdit = $this->actingAs($this->admin, 'web')->get(route('admin.subscriptions.edit', $billing));
        $billingEdit->assertOk();
        $this->assertArrayNotHasKey('clinics', $billingEdit->getOriginalContent()->getData());

        // Feature, Package, Permission show views paginate relations instead of unbounded load
        $featureShow = $this->actingAs($this->admin, 'web')->get(route('admin.features.show', $this->feature));
        $featureShow->assertOk();
        $this->assertInstanceOf(\Illuminate\Pagination\AbstractPaginator::class, $featureShow->viewData('packages'));
        $this->assertInstanceOf(\Illuminate\Pagination\AbstractPaginator::class, $featureShow->viewData('clinics'));
        $this->assertFalse($featureShow->viewData('feature')->relationLoaded('clinics'));

        $packageShow = $this->actingAs($this->admin, 'web')->get(route('admin.packages.show', $this->package));
        $packageShow->assertOk();
        $this->assertInstanceOf(\Illuminate\Pagination\AbstractPaginator::class, $packageShow->viewData('billings'));
        $this->assertFalse($packageShow->viewData('package')->relationLoaded('billings'));

        $permissionShow = $this->actingAs($this->admin, 'web')->get(route('admin.permissions.show', $permission));
        $permissionShow->assertOk();
        $this->assertInstanceOf(\Illuminate\Pagination\AbstractPaginator::class, $permissionShow->viewData('roles'));
        $this->assertFalse($permissionShow->viewData('permission')->relationLoaded('roles'));

        // Notifications index aggregates stats in a single query
        DB::flushQueryLog();
        DB::enableQueryLog();
        $notifRes = $this->actingAs($this->admin, 'web')->get(route('admin.notifications.index'));
        $notifQueries = DB::getQueryLog();
        DB::disableQueryLog();

        $notifRes->assertOk();
        $notifSelects = count(array_filter(
            $notifQueries,
            static fn (array $q): bool => str_starts_with(strtolower(trim($q['query'])), 'select')
                && str_contains($q['query'], 'notifications')
        ));
        // Paginator count + rows + header unread count + header recent + single stats aggregate = 5 max
        $this->assertLessThanOrEqual(5, $notifSelects);
    }
}
