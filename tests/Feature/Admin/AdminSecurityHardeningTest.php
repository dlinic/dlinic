<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\InAppBanner;
use App\Models\Patient;
use App\Models\PlatformPaymentGateway;
use App\Models\User;
use App\Notifications\Admin\AdminSecurityAlertNotification;
use App\Services\Admin\TwoFactorAuthenticationService;
use App\Support\AdminAccess;
use App\Models\AdminRole;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Specialty;
use Modules\Clinic\Services\DoctorKycService;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Patient\Models\Patient as ModulePatient;
use Tests\TestCase;

class AdminSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected User $systemAdmin;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->systemAdmin = User::factory()->create([
            'email' => 'root-admin@dlinic.test',
            'password' => Hash::make('RootPass123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);
        $this->systemAdmin->assignRole(app(\App\Services\Admin\AdminPermissionSetupService::class)->syncCatalog());

        $specialty = Specialty::create([
            'name' => 'باطنة',
            'is_active' => true,
        ]);

        Package::create([
            'name' => 'باقة قياسية',
            'price' => 300,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->systemAdmin->id,
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء المتكاملة',
            'doctor_name' => 'د. أحمد فؤاد',
            'doctor_phone' => '01012340000',
            'primary_color' => '#10b981',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);
    }

    public function test_activity_logs_are_recorded_for_kyc_crash_triage_payment_keys_and_admin_lifecycle(): void
    {
        Notification::fake();

        $roleId = DB::table('roles')->insertGetId([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleId,
            'staff_type' => 'doctor',
            'name' => 'د. حسن كامل',
            'phone' => '01033334444',
            'password' => bcrypt('password'),
            'kyc_status' => 'pending',
            'is_active' => false,
        ]);

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.doctor-kyc.approve', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]))
            ->assertRedirect(route('admin.doctor-kyc.index'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'doctor_kyc.approved',
            'subject_id' => $doctor->id,
            'causer_id' => $this->systemAdmin->id,
            'clinic_id' => $this->clinic->id,
        ]);

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.doctor-kyc.reject', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]), [
                'reason' => 'يرجى إعادة رفع الترخيص بوضوح أكبر.',
            ])
            ->assertRedirect(route('admin.doctor-kyc.index'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'doctor_kyc.rejected',
            'subject_id' => $doctor->id,
            'causer_id' => $this->systemAdmin->id,
        ]);

        // Crash status update logging
        $clinicApp = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق الشفاء',
            'primary_color' => '#10b981',
            'android_package_name' => 'com.shifa.clinic',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'published',
        ]);
        $crash = ClinicAppCrashLog::create([
            'clinic_app_id' => $clinicApp->id,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.0.0',
            'build_id' => '1',
            'platform' => 'android',
            'error_message' => 'Crash on checkout',
            'status' => 'open',
        ]);

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.clinic-apps.telemetry.status', $crash->id), ['status' => 'resolved'])
            ->assertRedirect();

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'telemetry.crash_status_updated',
            'subject_id' => $crash->id,
            'causer_id' => $this->systemAdmin->id,
        ]);

        // Platform payment gateway update logging (never stores raw secrets)
        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active' => '1',
                'mode' => 'test',
                'api_key' => 'secret_live_api_key_xyz',
                'hmac_secret' => 'secret_live_hmac_xyz',
                'integration_id_card' => '112233',
                'currency' => 'EGP',
            ])
            ->assertRedirect();

        $paymentLog = ActivityLog::where('action', 'platform_payment.updated')->first();
        $this->assertNotNull($paymentLog);
        $this->assertSame($this->systemAdmin->id, (int) $paymentLog->causer_id);
        $serializedLog = json_encode($paymentLog->toArray(), JSON_THROW_ON_ERROR);
        $this->assertStringNotContainsString('secret_live_api_key_xyz', $serializedLog);
        $this->assertStringNotContainsString('secret_live_hmac_xyz', $serializedLog);

        // Super admin create / update / delete logging
        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.admins.store'), [
                'name' => 'محاسب المنصة',
                'email' => 'acc.new@dlinic.test',
                'phone' => '01088887777',
                'password' => 'AccPass123!',
                'roles' => [AdminRole::findOrCreate('accountant', 'web')->id],
            ])
            ->assertRedirect(route('admin.admins.index'));

        $createdAdmin = User::where('email', 'acc.new@dlinic.test')->firstOrFail();
        $this->assertTrue($createdAdmin->hasRole('accountant', 'web'));
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.created',
            'subject_id' => $createdAdmin->id,
            'causer_id' => $this->systemAdmin->id,
        ]);

        $this->actingAs($this->systemAdmin, 'web')
            ->put(route('admin.admins.update', $createdAdmin), [
                'name' => 'محاسب أول',
                'email' => 'acc.new@dlinic.test',
                'phone' => '01088887777',
                'roles' => [AdminRole::findOrCreate('operations', 'web')->id],
            ])
            ->assertRedirect(route('admin.admins.index'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.updated',
            'subject_id' => $createdAdmin->id,
            'causer_id' => $this->systemAdmin->id,
        ]);

        $this->actingAs($this->systemAdmin, 'web')
            ->delete(route('admin.admins.destroy', $createdAdmin))
            ->assertRedirect(route('admin.admins.index'));

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.deleted',
            'causer_id' => $this->systemAdmin->id,
        ]);
    }

    public function test_doctor_kyc_service_and_routes_reject_non_doctor_staff_records(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'clinic_id' => $this->clinic->id,
            'name' => 'Support Staff',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleId,
            'staff_type' => 'secretary',
            'name' => 'سارة سكرتيرة',
            'phone' => '01044445555',
            'password' => bcrypt('password'),
            'kyc_status' => 'pending',
            'is_active' => true,
        ]);

        $nurse = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleId,
            'staff_type' => 'nurse',
            'name' => 'مريم تمريض',
            'phone' => '01044446666',
            'password' => bcrypt('password'),
            'kyc_status' => 'pending',
            'is_active' => true,
        ]);

        $kycService = app(DoctorKycService::class);

        foreach ([$secretary, $nurse] as $staff) {
            try {
                $kycService->find($staff->id, $staff->clinic_id);
                $this->fail('Expected ModelNotFoundException for non-doctor find.');
            } catch (ModelNotFoundException) {
            }

            try {
                $kycService->approve($staff->id, $this->systemAdmin->id, $staff->clinic_id);
                $this->fail('Expected ModelNotFoundException for non-doctor approve.');
            } catch (ModelNotFoundException) {
            }

            try {
                $kycService->reject($staff->id, 'invalid', $this->systemAdmin->id, $staff->clinic_id);
                $this->fail('Expected ModelNotFoundException for non-doctor reject.');
            } catch (ModelNotFoundException) {
            }
        }

        $this->actingAs($this->systemAdmin, 'web')
            ->get(route('admin.doctor-kyc.show', ['doctor' => $secretary->id, 'clinic_id' => $secretary->clinic_id]))
            ->assertNotFound();

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.doctor-kyc.approve', ['doctor' => $secretary->id, 'clinic_id' => $secretary->clinic_id]))
            ->assertNotFound();

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.doctor-kyc.reject', ['doctor' => $nurse->id, 'clinic_id' => $nurse->clinic_id]), ['reason' => 'رفض غير صالح لطاقم غير طبيب'])
            ->assertNotFound();

        $this->assertSame('pending', $secretary->fresh()->kyc_status);
        $this->assertSame('pending', $nurse->fresh()->kyc_status);
    }

    public function test_mobile_sessions_whitelist_in_app_banner_sanitization_and_broadcast_token_consistency(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض الجلسات',
            'phone' => '01055551111',
        ]);

        DB::table('personal_access_tokens')->insert([
            [
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'name' => 'patient-app',
                'token' => hash('sha256', 'pat-token-app'),
                'abilities' => json_encode(['guard:patient']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'tokenable_type' => ModulePatient::class,
                'tokenable_id' => $patient->id,
                'name' => 'patient-app',
                'token' => hash('sha256', 'pat-token-mod'),
                'abilities' => json_encode(['guard:patient']),
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        // Arbitrary tokenable_type must fail validation
        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.mobile-sessions.revoke-all'), [
                'tokenable_type' => User::class,
                'tokenable_id' => $this->systemAdmin->id,
            ])
            ->assertSessionHasErrors('tokenable_type');

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.mobile-sessions.revoke-all'), [
                'tokenable_type' => 'Arbitrary\\Model\\Injected',
                'tokenable_id' => 1,
            ])
            ->assertSessionHasErrors('tokenable_type');

        // Whitelisted tokenable_type succeeds and revokes both App\Models\Patient and Modules\Patient\Models\Patient tokens
        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.mobile-sessions.revoke-all'), [
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'clinic_id' => $this->clinic->id,
            ])
            ->assertRedirect(route('admin.mobile-sessions.index'));

        $this->assertSame(0, DB::table('personal_access_tokens')->where('tokenable_id', $patient->id)->count());
        $this->assertDatabaseHas('activity_logs', ['action' => 'mobile_sessions.revoked_all']);

        // InAppBannerRequest rejects dangerous schemes, obfuscated schemes, and quote XSS payloads
        $maliciousPayloads = [
            ['image_path' => 'javascript:alert(1)', 'link_type' => 'url', 'link_action' => 'https://example.com'],
            ['image_path' => 'java' . "\t" . 'script:alert(1)', 'link_type' => 'none', 'link_action' => null],
            ['image_path' => 'javascript%3Aalert(1)', 'link_type' => 'none', 'link_action' => null],
            ['image_path' => '&#106;avascript:alert(1)', 'link_type' => 'none', 'link_action' => null],
            ['image_path' => '//evil.test/xss.png', 'link_type' => 'none', 'link_action' => null],
            ['image_path' => 'banners/valid.png', 'link_type' => 'url', 'link_action' => 'javascript:alert(1)'],
            ['image_path' => 'banners/valid.png', 'link_type' => 'url', 'link_action' => "https://example.com/'onerror=alert(1)"],
            ['image_path' => 'banners/valid.png', 'link_type' => 'route', 'link_action' => 'javascript:alert(1)'],
        ];

        foreach ($maliciousPayloads as $payload) {
            $res = $this->actingAs($this->systemAdmin, 'web')
                ->post(route('admin.banners.store'), array_merge([
                    'title' => 'Unsafe Banner',
                    'is_active' => '1',
                ], $payload));
            $res->assertSessionHasErrors();
        }

        $this->assertDatabaseMissing('in_app_banners', ['title' => 'Unsafe Banner']);

        // Legacy unsafe banner row must never emit javascript: via safe_link_url
        $legacyUnsafe = InAppBanner::create([
            'title' => 'Legacy',
            'link_type' => 'url',
            'link_action' => 'javascript:alert(1)',
            'is_active' => true,
        ]);
        $this->assertNull($legacyUnsafe->safe_link_url);

        // PlatformBroadcastService consistency for both App\Models\Patient and Modules\Patient\Models\Patient
        Http::fake();
        config([
            'services.fcm.project_id' => null,
            'services.fcm.credentials_file' => null,
            'services.fcm.credentials_json' => null,
            'services.fcm.client_email' => null,
            'services.fcm.private_key' => null,
            'services.fcm.server_key' => null,
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm_app_patient_token',
            'platform' => 'android',
        ]);
        DeviceToken::create([
            'tokenable_type' => ModulePatient::class,
            'tokenable_id' => $patient->id,
            'token' => 'fcm_module_patient_token',
            'platform' => 'ios',
        ]);

        $broadcastService = app(PlatformBroadcastService::class);
        $createData = $broadcastService->createData();
        $this->assertSame(2, $createData['counts']['patients']);
        $this->assertSame(2, $createData['counts']['all']);

        $targetedCount = $broadcastService->buildTargetTokensQuery('patients', 'all')->count();
        $this->assertSame(2, $targetedCount);

        $storedCount = $broadcastService->store([
            'title' => 'اختبار التطابق',
            'message' => 'رسالة موحدة',
            'target_audience' => 'patients',
            'platform' => 'all',
        ], $this->systemAdmin->id, '127.0.0.1', 'PHPUnit');
        $this->assertSame(2, $storedCount);
    }

    public function test_two_factor_authentication_lifecycle_login_enforcement_and_security_email_alerts(): void
    {
        Notification::fake();

        $support = $this->createAdminWithRole('support', 'support-no-alert@dlinic.test');
        $totpService = app(TwoFactorAuthenticationService::class);

        // 1. Setup & confirm 2FA from admin profile
        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.profile.two-factor.prepare'))
            ->assertRedirect(route('admin.profile.edit'));

        $secret = (string) session('admin_2fa_setup_secret');
        $this->assertNotEmpty($secret);

        $this->actingAs($this->systemAdmin, 'web')
            ->get(route('admin.profile.edit'))
            ->assertOk()
            ->assertSee($secret);

        $validCode = $totpService->currentCode($secret);

        $confirmResponse = $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.profile.two-factor.confirm'), [
                'current_password' => 'RootPass123!',
                'two_factor_code' => $validCode,
            ]);

        $confirmResponse->assertRedirect(route('admin.profile.edit'));
        $confirmResponse->assertSessionHas('two_factor_recovery_codes');
        $recoveryCodes = session('two_factor_recovery_codes');
        $this->assertCount(8, $recoveryCodes);

        $this->systemAdmin->refresh();
        $this->assertTrue($this->systemAdmin->hasTwoFactorEnabled());
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'admin.two_factor_enabled',
            'causer_id' => $this->systemAdmin->id,
        ]);

        Notification::assertSentTo($this->systemAdmin, AdminSecurityAlertNotification::class, function ($notification) {
            return $notification->eventType === 'two_factor_enabled'
                && in_array('mail', $notification->via($this->systemAdmin), true);
        });

        // 2. Logout and verify login requires 2FA challenge before authenticating session
        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest('web');

        // Direct actingAs without 2FA session marker must be blocked by EnsureSuperAdmin
        $this->actingAs($this->systemAdmin, 'web')
            ->get(route('admin.dashboard'))
            ->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');

        // Login with password puts user into pending 2FA state, still guest
        $this->post(route('admin.post.login'), [
            'login' => $this->systemAdmin->email,
            'password' => 'RootPass123!',
        ])->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest('web');

        // Wrong 2FA code fails
        $this->from(route('admin.two-factor.challenge'))
            ->post(route('admin.two-factor.verify'), ['code' => '000000'])
            ->assertRedirect(route('admin.two-factor.challenge'))
            ->assertSessionHasErrors('code');
        $this->assertGuest('web');

        // Consume one single-use recovery code to complete login
        $firstRecovery = $recoveryCodes[0];
        $this->post(route('admin.two-factor.verify'), ['code' => $firstRecovery])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->systemAdmin, 'web');
        $this->actingAs($this->systemAdmin, 'web')->get(route('admin.dashboard'))->assertOk();

        // Consumed recovery code cannot be reused
        $this->post(route('admin.logout'));
        $this->post(route('admin.post.login'), [
            'login' => $this->systemAdmin->email,
            'password' => 'RootPass123!',
        ])->assertRedirect(route('admin.two-factor.challenge'));
        $this->post(route('admin.two-factor.verify'), ['code' => $firstRecovery])
            ->assertSessionHasErrors('code');
        $this->assertGuest('web');

        // Valid TOTP code completes login (advance time slice cache by clearing replay key for test determinism)
        Cache::flush();
        $freshTotp = $totpService->currentCode($secret);
        $this->post(route('admin.two-factor.verify'), ['code' => $freshTotp])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->systemAdmin, 'web');

        // 3. Security email alerts for platform payment gateway update & new super admin creation
        Notification::fake();

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.platform-payment.update'), [
                'is_active' => '1',
                'mode' => 'live',
                'api_key' => 'paymob_live_secret_key_never_in_mail',
                'hmac_secret' => 'paymob_live_hmac_never_in_mail',
                'integration_id_card' => '998877',
                'currency' => 'EGP',
            ])
            ->assertRedirect();

        Notification::assertSentTo($this->systemAdmin, AdminSecurityAlertNotification::class, function ($notification) {
            $mail = $notification->toMail($this->systemAdmin);
            $rendered = implode("\n", array_merge([$mail->subject], $mail->introLines, $mail->outroLines));

            return $notification->eventType === 'platform_payment_gateway_updated'
                && in_array('mail', $notification->via($this->systemAdmin), true)
                && ! str_contains($rendered, 'paymob_live_secret_key_never_in_mail')
                && ! str_contains($rendered, 'paymob_live_hmac_never_in_mail');
        });
        Notification::assertNotSentTo($support, AdminSecurityAlertNotification::class);

        $this->actingAs($this->systemAdmin, 'web')
            ->post(route('admin.admins.store'), [
                'name' => 'مدير جديد',
                'email' => 'new-sysadmin@dlinic.test',
                'phone' => '01066665555',
                'password' => 'StrongNew123!',
                'roles' => [AdminRole::findByName(AdminAccess::ROOT_ROLE, 'web')->id],
            ])
            ->assertRedirect(route('admin.admins.index'));

        Notification::assertSentTo($this->systemAdmin, AdminSecurityAlertNotification::class, function ($notification) {
            return $notification->eventType === 'super_admin_created'
                && in_array('mail', $notification->via($this->systemAdmin), true);
        });
    }

    private function createAdminWithRole(string $role, string $email): User
    {
        $user = User::factory()->create([
            'email' => $email,
            'password' => Hash::make('Pass123!'),
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);
        $spatieRole = AdminRole::findOrCreate($role, 'web');
        $spatieRole->syncPermissions(['admin.dashboard.view']);
        $user->assignRole($spatieRole);

        return $user;
    }
}
