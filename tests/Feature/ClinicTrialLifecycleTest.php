<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\User;
use App\Services\LandingPageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Auth\Models\BlockedPhone;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Services\UnifiedAuthService;
use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Specialty;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicService;
use Modules\Clinic\Services\DoctorKycService;
use Modules\Clinic\Services\WorkspaceService;
use Modules\Patient\Models\Patient;
use Modules\Payment\Models\ClinicBilling;
use Modules\Payment\Models\PlatformPaymentGateway;
use Modules\Payment\Services\DoctorSubscriptionService;
use Modules\Payment\Services\SubscriptionLifecycleService;
use Modules\Payment\Services\TrialLifecycleService;
use Tests\TestCase;

class ClinicTrialLifecycleTest extends TestCase
{
    use RefreshDatabase;

    private const HMAC_SECRET = 'platform-trial-sandbox-hmac';

    private const INTEGRATION_ID = '731099';

    private array $providerTransactions = [];

    private Specialty $specialty;

    private Package $basicPackage;

    private Feature $includedFeature;

    private Feature $monthlyAddonFeature;

    private Feature $oneTimeAddonFeature;

    private Feature $unpurchasedFeature;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Cache::flush();

        $this->specialty = Specialty::create([
            'name' => 'باطنة',
            'name_en' => 'Internal Medicine',
            'slug' => 'internal-medicine-trial-test',
            'is_active' => true,
        ]);

        // The migrations seed the platform features; replace these four with known prices.
        Feature::query()->whereIn('key', ['online-booking', 'smart-queue', 'video-consultations', 'clinic-stories-video'])->delete();

        $this->includedFeature = Feature::create([
            'name' => 'الحجز الإلكتروني',
            'name_en' => 'Online Booking',
            'key' => 'online-booking',
            'price' => 100.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->monthlyAddonFeature = Feature::create([
            'name' => 'الطابور الذكي',
            'name_en' => 'Smart Queue',
            'key' => 'smart-queue',
            'price' => 150.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->oneTimeAddonFeature = Feature::create([
            'name' => 'مكالمات الفيديو',
            'name_en' => 'Video Consultations',
            'key' => 'video-consultations',
            'price' => 200.00,
            'price_type' => 'one_time',
            'is_active' => true,
        ]);

        $this->unpurchasedFeature = Feature::create([
            'name' => 'الفيديوهات القصيرة',
            'name_en' => 'Short Videos',
            'key' => 'clinic-stories-video',
            'price' => 120.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        $this->basicPackage = Package::create([
            'name' => 'الباقة الأساسية',
            'name_en' => 'Basic Plan',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
        $this->basicPackage->features()->sync([$this->includedFeature->id]);

        PlatformPaymentGateway::create([
            'gateway_name' => 'paymob',
            'is_active' => true,
            'mode' => 'sandbox_test',
            'api_key' => 'platform-trial-key',
            'integration_id_card' => self::INTEGRATION_ID,
            'iframe_id' => '813099',
            'hmac_secret' => self::HMAC_SECRET,
            'currency' => 'EGP',
            'extra_settings' => [
                'sandbox_api_key' => 'platform-trial-key',
                'sandbox_integration_id_card' => self::INTEGRATION_ID,
                'sandbox_iframe_id' => '813099',
                'sandbox_hmac_secret' => self::HMAC_SECRET,
            ],
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_1_super_admin_creates_7_day_trial_without_billing_or_clinic_features_rows_and_previews_all_features(): void
    {
        $admin = User::factory()->create(['is_super_admin' => true]);
        $perm = \Spatie\Permission\Models\Permission::firstOrCreate(['name' => 'admin.clinics.create', 'guard_name' => 'web']);
        $role = \Spatie\Permission\Models\Role::firstOrCreate(['name' => \App\Support\AdminAccess::ROOT_ROLE, 'guard_name' => 'web']);
        $role->givePermissionTo($perm);
        $admin->assignRole($role);
        $this->actingAs($admin, 'web');

        $clinic = app(ClinicService::class)->store([
            'account_type' => 'trial',
            'doctor_name' => 'د. سارة التجريبية',
            'doctor_phone' => '01011112222',
            'doctor_email' => 'sara.trial@example.com',
            'name' => 'عيادة سارة التجريبية',
            'specialty_id' => $this->specialty->id,
            'primary_color' => '#0875D1',
            'app_type' => 'workspace',
            'starts_at' => now()->toDateString(),
            'status' => 'active',
        ]);

        $this->assertTrue($clinic->isTrial());
        $this->assertFalse($clinic->isAwaitingKycActivation());
        $this->assertSame(now()->startOfDay()->addDays(7)->toDateString(), $clinic->trial_ends_at->toDateString());
        $this->assertSame(now()->startOfDay()->addDays(7)->toDateString(), $clinic->ends_at->toDateString());

        // Zero billing rows and zero clinic_features rows (Item 6)
        $this->assertSame(0, ClinicBilling::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
        $this->assertSame(0, ClinicFeature::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());

        // Yet all active platform features are visible for preview!
        $this->assertTrue($clinic->hasFeature('online-booking'));
        $this->assertTrue($clinic->hasFeature('smart-queue'));
        $this->assertTrue($clinic->hasFeature('video-consultations'));
        $this->assertTrue($clinic->hasFeature('clinic-stories-video'));
        $this->assertFalse($clinic->hasFeature('clinic-store'));
    }

    public function test_2_landing_join_requires_otp_blocks_blacklisted_phones_and_enforces_rate_limits(): void
    {
        // A. Submitting without OTP creates nothing
        $this->postJson('/join', [
            'doctor_name' => 'د. بدون كود',
            'doctor_phone' => '01022223333',
            'doctor_email' => 'nootp@example.com',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'name' => 'عيادة بدون كود',
            'specialty_id' => $this->specialty->id,
        ])->assertStatus(422);
        $this->assertSame(0, Clinic::where('doctor_phone', '01022223333')->count());

        // B. Blocked phone is refused with PHONE_BLOCKED
        BlockedPhone::create(['phone' => '01099998888', 'reason' => 'abuse']);
        $this->postJson('/join/send-otp', ['doctor_phone' => '01099998888'])
            ->assertStatus(403)
            ->assertJsonPath('code', 'PHONE_BLOCKED');

        $this->postJson('/join', [
            'doctor_name' => 'د. محظور',
            'doctor_phone' => '01099998888',
            'doctor_email' => 'blocked@example.com',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'name' => 'عيادة محظورة',
            'specialty_id' => $this->specialty->id,
            'otp_code' => '000000',
        ])->assertStatus(403)->assertJsonPath('code', 'PHONE_BLOCKED');

        // C. Honeypot silently creates nothing
        $this->postJson('/join', [
            'website' => 'https://spam-bot.invalid',
            'doctor_name' => 'Bot',
            'doctor_phone' => '01044445555',
            'doctor_email' => 'bot@example.com',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'name' => 'Bot Clinic',
            'specialty_id' => $this->specialty->id,
            'otp_code' => '000000',
        ])->assertOk();
        $this->assertSame(0, Clinic::where('doctor_phone', '01044445555')->count());

        // D. Send OTP then submit with wrong OTP -> creates nothing
        $this->postJson('/join/send-otp', ['doctor_phone' => '01033334444'])->assertOk()->assertJsonPath('success', true);
        $this->postJson('/join', [
            'doctor_name' => 'د. عمر هبوط',
            'doctor_phone' => '01033334444',
            'doctor_email' => 'omar.join@example.com',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'name' => 'عيادة عمر التجريبية',
            'specialty_id' => $this->specialty->id,
            'otp_code' => '999999',
        ])->assertStatus(422)->assertJsonPath('code', 'OTP_INVALID');
        $this->assertSame(0, Clinic::where('doctor_phone', '01033334444')->count());

        // E. Submit with valid test OTP (000000) -> creates 7-day workspace trial clinic
        $this->postJson('/join', [
            'doctor_name' => 'د. عمر هبوط',
            'doctor_phone' => '01033334444',
            'doctor_email' => 'omar.join@example.com',
            'password' => 'Secret1234!',
            'password_confirmation' => 'Secret1234!',
            'name' => 'عيادة عمر التجريبية',
            'specialty_id' => $this->specialty->id,
            'otp_code' => '000000',
        ])->assertCreated()->assertJsonPath('success', true);

        $clinic = Clinic::where('doctor_phone', '01033334444')->first();
        $this->assertNotNull($clinic);
        $this->assertTrue($clinic->isTrial());
        $this->assertSame('workspace', $clinic->app_type);
        $this->assertSame('landing', $clinic->trial_source);
        $this->assertSame(0, ClinicFeature::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
        $this->assertSame('pending', $clinic->doctorOwner()->kyc_status);
        $this->assertTrue((bool) $clinic->doctorOwner()->is_active);

        // F. Rate limit on send-otp after 5 attempts for a single phone
        Cache::flush();
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/join/send-otp', ['doctor_phone' => '01055556666'])->assertOk();
        }
        $this->postJson('/join/send-otp', ['doctor_phone' => '01055556666'])
            ->assertStatus(429)
            ->assertJsonPath('code', 'TOO_MANY_ATTEMPTS');
    }

    public function test_3_trial_and_awaiting_kyc_clinics_are_completely_hidden_from_patients(): void
    {
        $created = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. مخفي',
            'doctor_phone' => '01066667777',
            'doctor_email' => 'hidden@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة مخفية تجريبية',
            'specialty_id' => $this->specialty->id,
        ]);
        /** @var Clinic $trialClinic */
        $trialClinic = $created['clinic'];

        $this->assertTrue($trialClinic->isHiddenFromPatients());

        // 1. Landing Page public clinics list excludes trial clinic
        Cache::flush();
        $landingPayload = app(LandingPageService::class)->getPublicPayload();
        $publicNames = collect($landingPayload['clinicsPublic'])->pluck('name')->all();
        $this->assertNotContains($trialClinic->name, $publicNames);

        // 2. Public clinic app config endpoint does not expose trial clinic
        $this->assertNull(app(ClinicFeatureService::class)->findActiveClinic($trialClinic->id));
        $this->getJson('/api/v1/clinic-app/config?clinic_id='.$trialClinic->id)->assertStatus(404);

        // 3. QR token & workspace short code resolution refuse trial clinic
        $workspaceService = app(WorkspaceService::class);
        try {
            $workspaceService->resolveQrToken((string) $trialClinic->workspace_short_code);
            $this->fail('Expected ValidationException when resolving trial clinic short code.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }

        // 4. Global patient attempting to join via code is refused
        $globalProfile = PatientGlobalProfile::create([
            'phone' => '01200001111',
            'name' => 'مريض اختبار',
            'password' => bcrypt('Password123!'),
        ]);
        $joinRes = app(UnifiedAuthService::class)->joinWorkspaceClinic($globalProfile, null, (string) $trialClinic->workspace_short_code);
        $this->assertFalse($joinRes['success'] ?? true);

        // 5. Patient access middleware blocks direct patient access to trial clinic
        $patient = Patient::create([
            'clinic_id' => $trialClinic->id,
            'name' => 'مريض مباشر',
            'phone' => '01200002222',
            'password' => bcrypt('Password123!'),
        ]);
        $this->actingAs($patient, 'patient')
            ->withSession(['active_clinic_id' => $trialClinic->id])
            ->getJson('/mobile/appointments?clinic_id='.$trialClinic->id)
            ->assertStatus(403)
            ->assertJsonPath('code', 'CLINIC_SUSPENDED');
    }

    public function test_4_trial_restrictions_allow_allowlisted_and_setup_actions_while_blocking_bookings_staff_and_broadcast(): void
    {
        $created = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. قيود',
            'doctor_phone' => '01077778888',
            'doctor_email' => 'restrict@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة قيود التجربة',
            'specialty_id' => $this->specialty->id,
        ]);
        /** @var Clinic $clinic */
        $clinic = $created['clinic'];
        /** @var ClinicStaff $doctor */
        $doctor = $created['doctor'];

        $session = ['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id];

        // A. Read access to dashboard & subscription works even with pending KYC
        $this->actingAs($doctor, 'staff')->withSession($session)
            ->get('/mobile/doctor-admin/subscription')
            ->assertOk();

        // B. Allowlisted: Device token registration (not blocked by trial middleware)
        $this->actingAs($doctor, 'staff')->withSession($session)
            ->postJson('/mobile/device-token', [
                'device_token' => 'test-fcm-device-token-1234567890',
                'platform' => 'android',
            ])->assertSuccessful();

        // C. Allowlisted: Mark notifications read
        $this->actingAs($doctor, 'staff')->withSession($session)
            ->postJson('/mobile/doctor-admin/notifications/read-all')
            ->assertSuccessful();

        // D. Allowlisted setup (Item 7): Clinic profile, branch & service creation are NOT blocked with TRIAL_RESTRICTED
        $profileResponse = $this->actingAs($doctor, 'staff')->withSession($session)
            ->post('/mobile/doctor-admin/clinic-profile', [
                'name' => 'عيادة قيود المحدثة',
                'doctor_name' => 'د. قيود',
            ]);
        $this->assertNull(session('trial_blocked'));
        $this->assertNotEquals(403, $profileResponse->getStatusCode());

        $doctorToken = $doctor->createToken('setup-test', ['clinic:'.$clinic->id, 'role:doctor'])->plainTextToken;
        $branchResponse = $this->withHeader('Authorization', 'Bearer '.$doctorToken)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/api/v1/branches', [
                'name' => 'الفرع الرئيسي',
                'address' => 'شارع التحرير - القاهرة',
                'phone' => '01077770001',
            ]);
        $this->assertNotEquals('TRIAL_RESTRICTED', $branchResponse->json('code'));
        $this->assertTrue(in_array($branchResponse->getStatusCode(), [200, 201], true), 'Expected branch setup to succeed in trial, got '.$branchResponse->getStatusCode().': '.$branchResponse->getContent());

        $serviceResponse = $this->actingAs($doctor, 'staff')->withSession($session)
            ->post('/mobile/doctor-admin/services', [
                'name' => 'كشف باطنة',
                'price' => 300,
                'duration_minutes' => 30,
            ]);
        $this->assertNull(session('trial_blocked'));
        $this->assertNotEquals(403, $serviceResponse->getStatusCode());

        // E. BLOCKED: Adding staff during trial
        $this->actingAs($doctor, 'staff')->withSession($session)
            ->postJson('/mobile/doctor-admin/staff', [
                'name' => 'سكرتيرة تجريبية',
                'phone' => '01112341234',
                'staff_type' => 'receptionist',
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'TRIAL_RESTRICTED')
            ->assertJsonPath('subscription_url', route('mobile.doctor-admin.subscription'));

        // F. BLOCKED: Walk-in booking during trial
        $this->actingAs($doctor, 'staff')->withSession($session)
            ->postJson('/mobile/doctor-admin/appointments/walk-in', [
                'patient_name' => 'مريض محظور',
                'patient_phone' => '01199990000',
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'TRIAL_RESTRICTED');

        // G. BLOCKED: Broadcast notification via API during trial
        $token = $doctor->createToken('test', ['clinic:'.$clinic->id, 'role:doctor'])->plainTextToken;
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/api/v1/notifications/broadcast', [
                'title' => 'إعلان',
                'body' => 'محتوى',
            ])
            ->assertStatus(403)
            ->assertJsonPath('code', 'TRIAL_RESTRICTED');
    }

    public function test_5_6_7_and_10_trial_checkout_blocks_standalone_addon_holds_live_until_kyc_approval_shifts_clinic_dates_without_mutating_invoice_and_refund_stops_clinic(): void
    {
        Storage::fake('local');
        Storage::fake('private');

        $paymentDay = Carbon::parse('2026-12-16 10:00:00');
        Carbon::setTestNow($paymentDay);

        $created = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. كامل الدورة',
            'doctor_phone' => '01088889999',
            'doctor_email' => 'fullcycle@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة الدورة الكاملة',
            'specialty_id' => $this->specialty->id,
        ]);
        /** @var Clinic $clinic */
        $clinic = $created['clinic'];
        /** @var ClinicStaff $doctor */
        $doctor = $created['doctor'];

        $subService = app(DoctorSubscriptionService::class);

        // Step 5A: Standalone add-on feature purchase is FORBIDDEN during trial
        try {
            $subService->initiateFeatureCheckout($clinic, [
                'feature_id' => $this->monthlyAddonFeature->id,
                'months_count' => 1,
                'payment_method' => 'card',
            ], $doctor);
            $this->fail('Expected ValidationException when buying standalone add-on feature in trial.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('feature_id', $e->errors());
        }

        // Step 5B: Package + optional monthly & one-time add-on features in ONE checkout (2 months)
        // Expected total = ((500 package + 150 monthly addon) * 2) + 200 one-time addon = 1500.00 EGP
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob-auth-token']),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => 987654]),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob-pay-key']),
        ]);

        $checkout = $subService->initiatePackageSwitchCheckout($clinic, [
            'package_id' => $this->basicPackage->id,
            'months_count' => 2,
            'addon_feature_ids' => [$this->monthlyAddonFeature->id, $this->oneTimeAddonFeature->id],
            'payment_method' => 'card',
        ], $doctor);

        $this->assertTrue($checkout['success']);
        /** @var ClinicBilling $billing */
        $billing = $checkout['billing'];
        $this->assertEquals(1500.00, (float) $billing->net_amount);
        $this->assertSame('2026-12-16', $billing->starts_at->toDateString());
        $this->assertSame('2027-02-16', $billing->ends_at->toDateString());
        $this->assertTrue((bool) ($billing->activation_metadata['trial_conversion'] ?? false));

        // Step 6: Paymob webhook settles payment -> clinic stays SUSPENDED with awaiting_kyc_activation = true
        $webhookPayload = $this->buildWebhookPayload($billing, 150000);
        $this->sendPlatformWebhook($webhookPayload)
            ->assertOk()
            ->assertJsonPath('status', 'success');

        $clinic->refresh();
        $billing->refresh();
        $this->assertSame('paid', $billing->payment_status);
        $this->assertSame('suspended', $clinic->status);
        $this->assertNotNull($clinic->subscription_suspended_at);
        $this->assertTrue($clinic->isAwaitingKycActivation());
        $this->assertSame($billing->id, $clinic->awaiting_kyc_billing_id);
        $this->assertTrue($clinic->isTrial());

        // Verify NEITHER SubscriptionLifecycleService path activates it prematurely (Item 1)
        $lifecycle = app(SubscriptionLifecycleService::class);
        $this->assertFalse($lifecycle->reactivateIfRenewed($clinic->id));
        $this->assertSame(0, $lifecycle->reactivateRenewed());
        $this->assertSame('suspended', $clinic->fresh()->status);

        // Doctor uploads KYC documents from /mobile/doctor-admin/subscription/kyc (allowed while awaiting KYC)
        $this->actingAs($doctor, 'staff')
            ->withSession(['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id])
            ->post('/mobile/doctor-admin/subscription/kyc', [
                'medical_syndicate_number' => 'SYN-554433',
                'medical_license_number' => 'LIC-998877',
                'syndicate_card' => UploadedFile::fake()->image('syndicate.jpg'),
                'medical_license' => UploadedFile::fake()->image('license.jpg'),
            ])
            ->assertRedirect(route('mobile.doctor-admin.subscription'));

        // Step 7: 4 days later, Super Admin approves KYC!
        $approvalDay = Carbon::parse('2026-12-20 12:00:00');
        Carbon::setTestNow($approvalDay);

        $admin = User::factory()->create(['is_super_admin' => true]);
        app(DoctorKycService::class)->approve($doctor->id, $admin->id, $clinic->id);

        $clinic->refresh();
        $billing->refresh();

        // Clinic becomes Live starting from APPROVAL DAY (2026-12-20 -> 2027-02-20)
        $this->assertFalse($clinic->isTrial());
        $this->assertFalse($clinic->isAwaitingKycActivation());
        $this->assertNull($clinic->awaiting_kyc_billing_id);
        $this->assertSame('active', $clinic->status);
        $this->assertNull($clinic->subscription_suspended_at);
        $this->assertSame('2026-12-20', $clinic->starts_at->toDateString());
        $this->assertSame('2027-02-20', $clinic->ends_at->toDateString());

        // Item 3: Billing starts_at and ends_at were NOT mutated; effective dates live in activation_metadata!
        $this->assertSame('2026-12-16', $billing->starts_at->toDateString());
        $this->assertSame('2027-02-16', $billing->ends_at->toDateString());
        $this->assertSame('2026-12-20', $billing->activation_metadata['activated_on']);
        $this->assertSame('2027-02-20', $billing->activation_metadata['effective_ends_at']);
        $this->assertSame('2027-02-20', $billing->effectiveEndsAt()->toDateString());

        // Features now reflect ONLY paid package + paid bundled add-ons (unpurchased preview feature is OFF!)
        $this->assertTrue($clinic->hasFeature('online-booking'));
        $this->assertTrue($clinic->hasFeature('smart-queue'));
        $this->assertTrue($clinic->hasFeature('video-consultations'));
        $this->assertFalse($clinic->hasFeature('clinic-stories-video'));

        // Daily expiry check on original invoice end date (2027-02-16) does NOT suspend because effective_ends_at is 2027-02-20!
        Carbon::setTestNow(Carbon::parse('2027-02-16 09:00:00'));
        $this->assertSame(0, $lifecycle->suspendExpired());
        $this->assertSame('active', $clinic->fresh()->status);

        // Step 10: Full refund of the post-KYC-activated billing stops the clinic!
        $billing->update(['payment_status' => 'refunded', 'refunded_amount' => 1500.00, 'refunded_at' => now()]);
        $clinic->refresh();
        $this->assertSame('suspended', $clinic->status);
        $this->assertNotNull($clinic->subscription_suspended_at);
    }

    public function test_8_and_9_daily_trial_reminders_start_day_3_and_trial_auto_suspends_after_day_7(): void
    {
        $startDay = Carbon::parse('2026-12-01 09:00:00');
        Carbon::setTestNow($startDay);

        $created = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. تذكير',
            'doctor_phone' => '01012121212',
            'doctor_email' => 'remind@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة التذكير التجريبية',
            'specialty_id' => $this->specialty->id,
        ]);
        /** @var Clinic $clinic */
        $clinic = $created['clinic'];
        /** @var ClinicStaff $doctor */
        $doctor = $created['doctor'];
        $trialLifecycle = app(TrialLifecycleService::class);

        // Day 1 (Dec 1): No reminder
        $this->assertSame(0, $trialLifecycle->sendDailyReminders());

        // Day 2 (Dec 2): No reminder
        Carbon::setTestNow(Carbon::parse('2026-12-02 09:00:00'));
        $this->assertSame(0, $trialLifecycle->sendDailyReminders());

        // Day 3 (Dec 3): 1 reminder sent with action_url pointing to /mobile/doctor-admin/subscription; idempotent on 2nd run
        Carbon::setTestNow(Carbon::parse('2026-12-03 09:00:00'));
        $this->assertSame(1, $trialLifecycle->sendDailyReminders());
        $this->assertSame(0, $trialLifecycle->sendDailyReminders());

        $reminderNotif = $doctor->notifications()
            ->where('data->type', 'trial_daily_reminder')
            ->latest('created_at')
            ->first();
        $this->assertNotNull($reminderNotif);
        $this->assertSame('/mobile/doctor-admin/subscription', $reminderNotif->data['action_url']);

        // Day 7 (Dec 7): 1 reminder sent, clinic still active
        Carbon::setTestNow(Carbon::parse('2026-12-07 09:00:00'));
        $this->assertSame(1, $trialLifecycle->sendDailyReminders());
        $this->assertSame(0, $trialLifecycle->suspendEndedTrials());
        $this->assertSame('active', $clinic->fresh()->status);

        // Day 8 (Dec 8, trial_ends_at == Dec 8 <= today): Trial auto-suspends!
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00'));
        $this->assertSame(1, $trialLifecycle->suspendEndedTrials());

        $clinic->refresh();
        $this->assertSame('suspended', $clinic->status);
        $this->assertNotNull($clinic->subscription_suspended_at);
        $this->assertNotNull($clinic->trial_expired_at);
        $this->assertFalse(\App\Support\ClinicSuspension::isStoppedByAdmin($clinic));

        // Subscription screen remains accessible after trial expiry so doctor can pay
        $this->actingAs($doctor, 'staff')
            ->withSession(['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id])
            ->get('/mobile/doctor-admin/subscription')
            ->assertOk();
    }

    public function test_paid_trial_clinic_after_kyc_keeps_session_real_end_date_and_bundled_addons(): void
    {
        Storage::fake('local');
        Storage::fake('private');
        Carbon::setTestNow(Carbon::parse('2026-12-16 10:00:00'));

        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. مراجعة',
            'doctor_phone' => '01077776666',
            'doctor_email' => 'review.fixes@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة المراجعة',
            'specialty_id' => $this->specialty->id,
        ]);
        $subService = app(DoctorSubscriptionService::class);

        $this->fakePaymobCheckout(555001);
        $billing = $subService->initiatePackageSwitchCheckout($clinic, [
            'package_id' => $this->basicPackage->id,
            'months_count' => 1,
            'addon_feature_ids' => [$this->monthlyAddonFeature->id],
            'payment_method' => 'card',
        ], $doctor)['billing'];
        $this->sendPlatformWebhook($this->buildWebhookPayload($billing, 65000))->assertOk();
        $this->assertTrue($clinic->fresh()->isAwaitingKycActivation());

        // 1. Paid and waiting for the papers: registering the push token keeps the session.
        $token = $doctor->createToken('review_fix', ['clinic:'.$clinic->id, 'role:doctor'], now()->addDay());
        $this->withHeaders(['Authorization' => 'Bearer '.$token->plainTextToken, 'X-Clinic-ID' => (string) $clinic->id])
            ->postJson('/api/v1/auth/device-token', ['token' => str_repeat('a', 64), 'platform' => 'android']);
        $this->assertNotNull(\App\Models\PersonalAccessToken::find($token->accessToken->getKey()));

        // Approved four days later: the paid month runs 2026-12-20 -> 2027-01-20.
        Carbon::setTestNow(Carbon::parse('2026-12-20 12:00:00'));
        app(DoctorKycService::class)->approve($doctor->id, User::factory()->create(['is_super_admin' => true])->id, $clinic->id);
        $clinic->refresh();
        $this->assertSame('2027-01-20', $clinic->ends_at->toDateString());

        // 5. Approved papers cannot be swapped from the subscription screen.
        $syndicatePath = $doctor->fresh()->syndicate_card_path;
        $this->actingAs($doctor->fresh(), 'staff')
            ->withSession(['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id])
            ->post('/mobile/doctor-admin/subscription/kyc', [
                'medical_syndicate_number' => 'SYN-OTHER',
                'medical_license_number' => 'LIC-OTHER',
                'syndicate_card' => UploadedFile::fake()->image('other.jpg'),
            ])
            ->assertSessionHasErrors('kyc');
        $this->assertSame('approved', $doctor->fresh()->kyc_status);
        $this->assertSame($syndicatePath, $doctor->fresh()->syndicate_card_path);

        // 2. Renewal starts from the real end (not the invoice's 2027-01-16), and no
        //    "subscription ending" reminder goes out a week before the invoice date.
        $this->assertSame('2027-01-20', $subService->getOverviewData($clinic)['suggested_renewal_start']);
        Carbon::setTestNow(Carbon::parse('2027-01-10 09:00:00'));
        $expiring = collect(app(\Modules\Payment\Services\BillingService::class)->checkExpiringSubscriptions())
            ->pluck('clinic.id')->all();
        $this->assertNotContains($clinic->id, $expiring);

        // 3. A later package switch charges the add-on bought with the trial package and keeps it on;
        //    a live clinic cannot add new add-ons inside the package invoice.
        $biggerPackage = Package::create(['name' => 'الباقة الأكبر', 'name_en' => 'Bigger Plan', 'price' => 800.00, 'billing_cycle' => 'monthly', 'is_active' => true]);
        $biggerPackage->features()->sync([$this->includedFeature->id]);
        $this->fakePaymobCheckout(555002);
        $switch = $subService->initiatePackageSwitchCheckout($clinic->fresh(), [
            'package_id' => $biggerPackage->id,
            'months_count' => 1,
            'activation_mode' => 'immediate',
            'acknowledge_no_refund' => true,
            'addon_feature_ids' => [$this->unpurchasedFeature->id],
            'payment_method' => 'card',
        ], $doctor->fresh())['billing'];
        $this->assertEquals(950.00, (float) $switch->net_amount);
        $this->assertSame([$this->monthlyAddonFeature->id], $switch->activation_metadata['addon_feature_ids']);

        $this->sendPlatformWebhook($this->buildWebhookPayload($switch, 95000))->assertOk();
        $clinic = $clinic->fresh();
        $this->assertTrue($clinic->hasFeature('smart-queue'));
        $this->assertFalse($clinic->hasFeature('clinic-stories-video'));
    }

    public function test_only_the_doctor_signs_in_to_a_clinic_stopped_for_its_subscription(): void
    {
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. موقوف',
            'doctor_phone' => '01055554444',
            'doctor_email' => 'stopped.clinic@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة موقوفة',
            'specialty_id' => $this->specialty->id,
        ]);
        $doctor->update(['kyc_status' => 'approved']);
        $secretary = ClinicStaff::create([
            'clinic_id' => $clinic->id,
            'role_id' => $doctor->role_id,
            'staff_type' => 'secretary',
            'name' => 'سكرتيرة',
            'phone' => '01055553333',
            'password' => \Illuminate\Support\Facades\Hash::make('Secret1234!'),
            'is_active' => true,
        ]);
        // A live clinic stopped because its subscription ended (not by the admin).
        $clinic->update(['is_trial' => false, 'status' => 'suspended', 'subscription_suspended_at' => now()]);

        $auth = app(UnifiedAuthService::class);
        $this->assertTrue($auth->staffLogin($doctor->phone, 'Secret1234!', $clinic->id)['success']);

        $secretaryLogin = $auth->staffLogin($secretary->phone, 'Secret1234!', $clinic->id);
        $this->assertFalse($secretaryLogin['success']);
        $this->assertSame('CLINIC_INACTIVE', $secretaryLogin['code'] ?? $secretaryLogin['error_code'] ?? null);
        $this->assertFalse($auth->forgotPassword($secretary->phone, $clinic->id)['success']);
    }

    public function test_trial_doctor_resets_password_from_a_phone_that_remembers_another_clinic(): void
    {
        config(['auth.otp_test_code' => '123456']);
        ['clinic' => $otherClinic] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. عيادة تانية',
            'doctor_phone' => '01033332222',
            'doctor_email' => 'other.clinic@example.com',
            'password' => 'Secret1234!',
            'name' => 'العيادة التانية',
            'specialty_id' => $this->specialty->id,
        ]);
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. نسي الباسورد',
            'doctor_phone' => '01033331111',
            'doctor_email' => 'forgot.pw@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة نسيان الباسورد',
            'specialty_id' => $this->specialty->id,
        ]);

        // The device sends the last clinic it opened, not the doctor's own clinic.
        $auth = app(UnifiedAuthService::class);
        $this->assertTrue($auth->forgotPassword($doctor->phone, $otherClinic->id)['success']);
        $verified = $auth->verifyResetOtp($doctor->phone, '123456', $otherClinic->id);
        $this->assertTrue($verified['success'], json_encode($verified, JSON_UNESCAPED_UNICODE));
        $reset = $auth->resetPassword($doctor->phone, null, 'NewSecret5678!', $otherClinic->id, $verified['reset_token'] ?? null);
        $this->assertTrue($reset['success'], json_encode($reset, JSON_UNESCAPED_UNICODE));

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewSecret5678!', $doctor->fresh()->password));
        $this->assertTrue($auth->staffLogin($doctor->phone, 'NewSecret5678!', $otherClinic->id)['success']);
        $this->assertSame($clinic->id, (int) $doctor->fresh()->clinic_id);
    }

    public function test_trial_doctor_signs_in_to_the_app_from_a_phone_that_remembers_another_clinic(): void
    {
        ['clinic' => $otherClinic] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. عيادة سابقة',
            'doctor_phone' => '01044443333',
            'doctor_email' => 'previous.clinic@example.com',
            'password' => 'Secret1234!',
            'name' => 'العيادة السابقة',
            'specialty_id' => $this->specialty->id,
        ]);
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. دخول التطبيق',
            'doctor_phone' => '01044442222',
            'doctor_email' => 'app.signin@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة دخول التطبيق',
            'specialty_id' => $this->specialty->id,
        ]);

        $login = $this->withHeader('X-Clinic-ID', (string) $otherClinic->id)
            ->postJson('/api/v1/auth/staff-login', [
                'phone' => $doctor->phone,
                'password' => 'Secret1234!',
                'clinic_id' => $otherClinic->id,
            ])
            ->assertOk();
        $token = $login->json('data.token') ?? $login->json('token');
        $this->assertNotEmpty($token);

        $this->flushSession();
        $this->app['auth']->forgetGuards();

        // The app then opens its own session for the clinic the sign-in answered with.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $clinic->id)
            ->postJson('/mobile/auth/session', [
                'clinic_id' => $clinic->id,
                'user_type' => 'staff',
            ])
            ->assertOk();
    }

    public function test_patients_cannot_sign_up_or_sign_in_to_a_trial_clinic_even_by_direct_request(): void
    {
        config(['auth.otp_test_code' => '123456']);
        ['clinic' => $clinic] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. تسجيل مريض',
            'doctor_phone' => '01055554444',
            'doctor_email' => 'probe.patient@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة تسجيل مريض',
            'specialty_id' => $this->specialty->id,
        ]);
        Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض موجود قبل كده',
            'phone' => '01277770002',
            'password' => bcrypt('Pass123456!'),
        ]);
        $auth = app(UnifiedAuthService::class);

        $signUp = $auth->patientRegisterStep1(['phone' => '01277770001', 'name' => 'مريض تجربة التسجيل كامل', 'password' => 'Pass123456!', 'birth_date' => '1995-01-01'], $clinic->id);
        $this->assertFalse($signUp['success']);
        $this->assertSame('CLINIC_INACTIVE', $signUp['error_code']);

        $signIn = $auth->patientLogin('01277770002', 'Pass123456!', $clinic->id);
        $this->assertFalse($signIn['success']);
        $this->assertSame('CLINIC_INACTIVE', $signIn['error_code']);

        $this->assertSame(1, Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
    }

    public function test_trial_doctor_cannot_add_or_change_staff_through_the_api_either(): void
    {
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. بدون موظفين',
            'doctor_phone' => '01066665555',
            'doctor_email' => 'no.staff@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة بدون موظفين',
            'specialty_id' => $this->specialty->id,
        ]);
        $token = $doctor->createToken('test', ['clinic:'.$clinic->id])->plainTextToken;
        $api = fn () => $this->withHeader('Authorization', 'Bearer '.$token)->withHeader('X-Clinic-ID', (string) $clinic->id);

        $api()->postJson('/api/v1/doctor/staff', ['name' => 'سكرتيرة', 'phone' => '01112341235', 'staff_type' => 'receptionist', 'password' => 'Secret1234!'])
            ->assertStatus(403)->assertJsonPath('code', 'TRIAL_RESTRICTED');
        $api()->postJson('/api/v1/workspace/staff/check-phone', ['phone' => '01112341235'])
            ->assertStatus(403)->assertJsonPath('code', 'TRIAL_RESTRICTED');
        $api()->putJson('/api/v1/doctor/staff/'.$doctor->id.'/permissions', ['permissions' => []])
            ->assertStatus(403)->assertJsonPath('code', 'TRIAL_RESTRICTED');
        $api()->patchJson('/api/v1/doctor/staff/'.$doctor->id.'/toggle-status')
            ->assertStatus(403)->assertJsonPath('code', 'TRIAL_RESTRICTED');

        $this->assertSame(1, \Modules\Clinic\Models\ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
    }

    public function test_an_ended_trial_is_warned_archived_warned_and_deleted_and_its_number_gets_no_second_trial(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. منتهي',
            'doctor_phone' => '01031313131',
            'doctor_email' => 'ended.trial@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة تجربة منتهية',
            'specialty_id' => $this->specialty->id,
        ]);
        $cleanup = app(\Modules\Payment\Services\TrialCleanupService::class);

        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00'));
        $this->assertSame(1, app(TrialLifecycleService::class)->suspendEndedTrials());

        // Day 82 after the end: nothing yet. Day 83: one warning, sent once.
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(82));
        $this->assertSame(['archive_warned' => 0, 'archived' => 0, 'purge_warned' => 0, 'purged' => 0], $cleanup->run());
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(83));
        $this->assertSame(1, $cleanup->warnBeforeArchive());
        $this->assertSame(0, $cleanup->warnBeforeArchive());
        $this->assertNotNull($doctor->notifications()->where('data->type', 'trial_archive_warning')->first());

        // Day 90: archived, and the doctor can still sign in and reach the subscription screen.
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(90));
        $this->assertSame(1, $cleanup->archiveEndedTrials());
        $clinic->refresh();
        $this->assertNotNull($clinic->archived_at);
        $this->assertSame('trial_expired', $clinic->archive_reason);
        $this->assertFalse($clinic->isArchivedByAdmin());
        $this->assertFalse(\App\Support\ClinicSuspension::isStoppedByAdmin($clinic));
        $this->assertTrue(app(UnifiedAuthService::class)->staffLogin($doctor->phone, 'Secret1234!', $clinic->id)['success']);
        $this->actingAs($doctor->fresh(), 'staff')
            ->withSession(['active_clinic_id' => $clinic->id, 'active_doctor_id' => $doctor->id])
            ->get('/mobile/doctor-admin/subscription')
            ->assertOk();

        // Day 173: the last warning. Day 180: deleted with its staff, and only the phone's hash is kept.
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(173));
        $this->assertSame(1, $cleanup->warnBeforePurge());
        $this->assertNotNull($doctor->notifications()->where('data->type', 'trial_purge_warning')->first());
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(180));
        $this->assertSame(1, $cleanup->purgeArchivedTrials());
        $this->assertNull(Clinic::find($clinic->id));
        $this->assertSame(0, ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
        $this->assertSame(0, ClinicFeature::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());
        $this->assertTrue(\App\Models\TrialPhoneBlock::isBlocked('01031313131'));
        $this->assertSame(0, \App\Models\TrialPhoneBlock::where('phone_hash', 'like', '%01031313131%')->count());

        $this->postJson('/join/send-otp', ['doctor_phone' => '01031313131'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'TRIAL_ALREADY_USED');
        $this->postJson('/join/send-otp', ['doctor_phone' => '01031313132'])
            ->assertJsonMissing(['code' => 'TRIAL_ALREADY_USED']);
    }

    public function test_paying_brings_back_an_archived_trial_with_its_setup(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        ['clinic' => $clinic, 'doctor' => $doctor] = app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. راجع',
            'doctor_phone' => '01032323232',
            'doctor_email' => 'came.back@example.com',
            'password' => 'Secret1234!',
            'name' => 'عيادة رجعت',
            'specialty_id' => $this->specialty->id,
        ]);
        $doctor->update(['kyc_status' => 'approved']);
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00'));
        app(TrialLifecycleService::class)->suspendEndedTrials();
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(95));
        app(\Modules\Payment\Services\TrialCleanupService::class)->run();
        $this->assertSame('trial_expired', $clinic->fresh()->archive_reason);

        $this->fakePaymobCheckout(556001);
        $billing = app(DoctorSubscriptionService::class)->initiatePackageSwitchCheckout($clinic->fresh(), [
            'package_id' => $this->basicPackage->id,
            'months_count' => 1,
            'payment_method' => 'card',
        ], $doctor->fresh())['billing'];
        $this->sendPlatformWebhook($this->buildWebhookPayload($billing, 50000))->assertOk();

        $clinic->refresh();
        $this->assertNull($clinic->archived_at);
        $this->assertNull($clinic->archive_reason);
        $this->assertFalse($clinic->isTrial());
        $this->assertSame('active', $clinic->status);
        $this->assertSame(1, ClinicStaff::withoutGlobalScopes()->where('clinic_id', $clinic->id)->count());

        // A paid clinic is never touched again, however long ago its trial ended.
        Carbon::setTestNow(now()->addDays(400));
        app(\Modules\Payment\Services\TrialCleanupService::class)->run();
        $this->assertNotNull(Clinic::find($clinic->id));
    }

    public function test_trials_with_patients_or_archived_by_an_admin_are_not_deleted(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-01 09:00:00'));
        $make = fn (string $phone, string $email) => app(ClinicService::class)->createSelfServiceTrialClinic([
            'doctor_name' => 'د. محفوظ',
            'doctor_phone' => $phone,
            'doctor_email' => $email,
            'password' => 'Secret1234!',
            'name' => 'عيادة محفوظة '.$phone,
            'specialty_id' => $this->specialty->id,
        ])['clinic'];
        $withPatient = $make('01033333331', 'kept.one@example.com');
        $adminArchived = $make('01033333332', 'kept.two@example.com');
        Patient::withoutGlobalScopes()->create([
            'clinic_id' => $withPatient->id,
            'name' => 'مريض',
            'phone' => '01033333339',
        ]);

        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00'));
        app(TrialLifecycleService::class)->suspendEndedTrials();
        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(30));
        app(ClinicService::class)->archive($adminArchived->fresh());

        Carbon::setTestNow(Carbon::parse('2026-12-08 09:00:00')->addDays(200));
        app(\Modules\Payment\Services\TrialCleanupService::class)->run();
        app(\Modules\Payment\Services\TrialCleanupService::class)->run();

        $this->assertNotNull(Clinic::find($withPatient->id));
        $this->assertSame('trial_expired', $withPatient->fresh()->archive_reason);
        $this->assertNotNull(Clinic::find($adminArchived->id));
        $this->assertSame('admin', $adminArchived->fresh()->archive_reason);
        $this->assertTrue($adminArchived->fresh()->isArchivedByAdmin());
        $this->assertFalse(\App\Models\TrialPhoneBlock::isBlocked('01033333331'));
    }

    private function fakePaymobCheckout(int $orderId): void
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'paymob-auth-token']),
            'https://accept.paymob.com/api/ecommerce/orders' => Http::response(['id' => $orderId]),
            'https://accept.paymob.com/api/acceptance/payment_keys' => Http::response(['token' => 'paymob-pay-key']),
        ]);
    }

    private function buildWebhookPayload(ClinicBilling $billing, int $amountCents): array
    {
        $object = [
            'amount_cents' => $amountCents,
            'created_at' => now()->toIso8601String(),
            'currency' => 'EGP',
            'error_occured' => 'false',
            'has_parent_transaction' => 'false',
            'id' => 'TRIAL-PLATFORM-TXN-'.$billing->id,
            'integration_id' => self::INTEGRATION_ID,
            'is_3d_secure' => 'true',
            'is_auth' => 'false',
            'is_capture' => 'false',
            'is_refunded' => 'false',
            'is_standalone_payment' => 'true',
            'is_voided' => 'false',
            'order' => [
                'id' => (string) (910000 + $billing->id),
                'merchant_order_id' => "billing:{$billing->clinic_id}:{$billing->id}",
            ],
            'owner' => 1,
            'pending' => 'false',
            'source_data_pan' => '1111',
            'source_data_sub_type' => 'Visa',
            'source_data_type' => 'card',
            'success' => 'true',
        ];

        $this->providerTransactions[$object['id']] = $object;

        return ['obj' => $object, 'hmac' => $this->computeHmac($object)];
    }

    private function sendPlatformWebhook(array $payload)
    {
        Http::swap(new \Illuminate\Http\Client\Factory);
        Http::fake([
            'https://accept.paymob.com/api/auth/tokens' => Http::response(['token' => 'inquiry-auth']),
            'https://accept.paymob.com/api/acceptance/transactions/*' => fn () => Http::response($this->providerTransactions[$payload['obj']['id']]),
        ]);

        $signature = $payload['hmac'];
        unset($payload['hmac']);

        return $this->postJson('/api/v1/billing/paymob/webhook', $payload + ['hmac' => $signature]);
    }

    private function computeHmac(array $data): string
    {
        $fields = [
            'amount_cents', 'created_at', 'currency', 'error_occured', 'has_parent_transaction',
            'id', 'integration_id', 'is_3d_secure', 'is_auth', 'is_capture', 'is_refunded',
            'is_standalone_payment', 'is_voided',
        ];
        $canonical = '';
        foreach ($fields as $field) {
            $canonical .= (string) ($data[$field] ?? '');
        }
        $canonical .= (string) ($data['order']['id'] ?? '');
        foreach (['owner', 'pending', 'source_data_pan', 'source_data_sub_type', 'source_data_type', 'success'] as $field) {
            $canonical .= (string) ($data[$field] ?? '');
        }

        return hash_hmac('sha512', $canonical, self::HMAC_SECRET);
    }
}
