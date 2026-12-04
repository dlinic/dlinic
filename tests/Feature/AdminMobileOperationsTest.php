<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\BlockedPhone;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicAppCrashLog;
use App\Models\ClinicStaff;
use App\Models\InAppBanner;
use App\Models\Patient;
use App\Models\PlatformSetting;
use App\Models\PushNotificationTemplate;
use App\Models\User;
use App\Services\OtpSenderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Payment\Models\ClinicPaymentGateway;
use Modules\Payment\Models\Payment;
use Tests\TestCase;

class AdminMobileOperationsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected ClinicApp $clinicApp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'name' => 'مستشفى الشروق التخصصي',
            'doctor_name' => 'د. أحمد حسان',
            'doctor_phone' => '01011112222',
            'primary_color' => '#10b981',
            'status' => 'active',
            'app_type' => 'white_label',
        ]);

        $this->clinicApp = ClinicApp::create([
            'clinic_id' => $this->clinic->id,
            'app_name' => 'تطبيق مستشفى الشروق',
            'primary_color' => '#10b981',
            'android_package_name' => 'com.shorouk.app',
            'version' => '1.0.0',
            'build_number' => 1,
            'status' => 'published',
        ]);

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);
    }

    /**
     * Requirement 1: Crash Telemetry API Ingestion & Admin Purge & Rate calculation.
     */
    public function test_crash_telemetry_api_ingestion_and_admin_purge(): void
    {
        // 1. Ingestion via open API POST /api/v1/telemetry/crash
        $response = $this->postJson('/api/v1/telemetry/crash', [
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.2.0',
            'build_id' => '12',
            'platform' => 'android',
            'error_message' => 'Fatal Exception in VideoEngine.kt',
            'stack_trace' => "FatalException: VideoSession is null\n at com.shorouk.app.VideoEngine.init(VideoEngine.kt:15)",
            'device_info' => ['device' => 'Galaxy S23', 'sdk' => 34],
            'user_type' => 'doctor',
            'user_id' => 5,
        ]);

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);
        $crashId = $response->json('crash_id');

        $this->assertDatabaseHas('clinic_app_crash_logs', [
            'id' => $crashId,
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.2.0',
            'error_message' => 'Fatal Exception in VideoEngine.kt',
        ]);

        $this->clinicApp->refresh();
        $this->assertEquals(1, $this->clinicApp->crash_reports_count);

        // 2. Ingestion with message fallback and JSON string device_info from patient
        $patientCrashResponse = $this->postJson('/api/v1/telemetry/crash', [
            'clinic_id' => $this->clinic->id,
            'app_version' => '1.2.0',
            'build_id' => '12',
            'platform' => 'android',
            'message' => 'NullPointerException in BookingScreen.kt',
            'device_info' => json_encode(['model' => 'Pixel 7', 'os' => 'Android 14']),
            'user_type' => 'patient',
            'user_id' => 12,
        ]);
        $patientCrashResponse->assertStatus(200);
        $patientCrashId = $patientCrashResponse->json('crash_id');

        $this->assertDatabaseHas('clinic_app_crash_logs', [
            'id' => $patientCrashId,
            'error_message' => 'NullPointerException in BookingScreen.kt',
        ]);

        // 3. Admin updates crash status (triage: open -> investigating -> resolved)
        $statusResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.telemetry.status', $crashId), [
                'status' => 'investigating',
            ]);
        $statusResponse->assertSessionHasNoErrors();
        $this->assertDatabaseHas('clinic_app_crash_logs', [
            'id' => $crashId,
            'status' => 'investigating',
        ]);

        // 4. Admin Telemetry Overview with Crash Rate
        $overviewResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinic-apps.telemetry'));
        $overviewResponse->assertStatus(200);
        $overviewResponse->assertSee('Fatal Exception in VideoEngine.kt');

        // 5. Admin Purge (requires password confirmation and logs audit entry)
        $purgeResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.clinic-apps.telemetry.purge'), [
                'password' => 'password',
            ]);
        $purgeResponse->assertRedirect(route('admin.clinic-apps.telemetry'));

        $this->assertEquals(0, ClinicAppCrashLog::count());
        $this->clinicApp->refresh();
        $this->assertEquals(0, $this->clinicApp->crash_reports_count);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'telemetry.purged',
            'causer_id' => $this->admin->id,
        ]);
    }

    /**
     * Requirement 2: Push Templates Engine.
     */
    public function test_push_templates_engine_crud_and_status_toggle(): void
    {
        // 1. Visit index seeds defaults
        $indexResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.push-templates.index'));

        $indexResponse->assertStatus(200);
        $this->assertDatabaseHas('push_notification_templates', [
            'trigger_key' => 'appointment_reminder_24h',
        ]);

        $template = PushNotificationTemplate::where('trigger_key', 'appointment_reminder_24h')->first();
        $this->assertNotNull($template);

        // Test render method
        $rendered = $template->render([
            'clinic_name' => 'مستشفى الشروق',
            'patient_name' => 'محمد سعيد',
            'time' => '06:00 م',
            'doctor_name' => 'د. أحمد حسان',
        ]);
        $this->assertStringContainsString('مستشفى الشروق', $rendered['title']);
        $this->assertStringContainsString('محمد سعيد', $rendered['body']);

        // 2. Update Template
        $updateResponse = $this->actingAs($this->admin, 'web')
            ->put(route('admin.push-templates.update', $template->id), [
                'name' => 'تذكير المريض المطور',
                'title_template' => 'تذكير: موعدك غداً في {clinic_name}',
                'body_template' => 'أهلاً {patient_name}، ننتظرك غداً الساعة {time}.',
                'target_audience' => 'patient',
                'is_active' => '1',
            ]);

        $updateResponse->assertRedirect(route('admin.push-templates.index'));
        $template->refresh();
        $this->assertEquals('تذكير المريض المطور', $template->name);

        // 3. Toggle Status
        $this->actingAs($this->admin, 'web')
            ->post(route('admin.push-templates.toggle-status', $template->id));
        $template->refresh();
        $this->assertFalse($template->is_active);
    }

    /**
     * Requirement 3: In-App Hero Banners Management & Mobile API.
     */
    public function test_in_app_hero_banners_management_and_api(): void
    {
        // 1. Create Banner via Admin
        $createResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.store'), [
                'clinic_id' => $this->clinic->id,
                'title' => 'خصم 30% على الكشف المنزلي',
                'subtitle' => 'احجز زيارة طبيب لمنزلك مع فريق استشاري متخصص',
                'badge_text' => 'عرض الصيف',
                'link_type' => 'route',
                'link_action' => 'mobile.booking',
                'background_color' => '#059669',
                'display_order' => 1,
                'is_active' => '1',
            ]);

        $createResponse->assertRedirect(route('admin.banners.index'));
        $this->assertDatabaseHas('in_app_banners', [
            'title' => 'خصم 30% على الكشف المنزلي',
            'clinic_id' => $this->clinic->id,
        ]);
        $banner = InAppBanner::where('title', 'خصم 30% على الكشف المنزلي')->first();

        // 2. Query Active Banners via Mobile API
        $apiResponse = $this->getJson('/api/v1/mobile/banners?clinic_id='.$this->clinic->id);
        $apiResponse->assertStatus(200);
        $apiResponse->assertJson(['success' => true]);
        $this->assertCount(1, $apiResponse->json('data'));
        $this->assertEquals('خصم 30% على الكشف المنزلي', $apiResponse->json('data.0.title'));

        // 3. Toggle Banner Status (deactivate)
        $toggleResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.banners.toggle-status', $banner->id));
        $toggleResponse->assertSessionHasNoErrors();
        $banner->refresh();
        $this->assertFalse($banner->is_active);

        // Deactivated banner must not appear in mobile API
        $apiResponse2 = $this->getJson('/api/v1/mobile/banners?clinic_id='.$this->clinic->id);
        $apiResponse2->assertStatus(200);
        $this->assertCount(0, $apiResponse2->json('data'));

        // 4. Update Banner
        $updateResponse = $this->actingAs($this->admin, 'web')
            ->put(route('admin.banners.update', $banner->id), [
                'clinic_id' => $this->clinic->id,
                'title' => 'خصم 50% على الفحص الطبي الشامل',
                'link_type' => 'url',
                'link_action' => 'https://example.com/promo',
                'background_color' => '#2563eb',
                'is_active' => '1',
            ]);
        $updateResponse->assertRedirect(route('admin.banners.index'));
        $banner->refresh();
        $this->assertEquals('خصم 50% على الفحص الطبي الشامل', $banner->title);
        $this->assertTrue($banner->is_active);

        // 5. Delete Banner
        $deleteResponse = $this->actingAs($this->admin, 'web')
            ->delete(route('admin.banners.destroy', $banner->id));
        $deleteResponse->assertRedirect(route('admin.banners.index'));
        $this->assertDatabaseMissing('in_app_banners', ['id' => $banner->id]);
    }

    /**
     * Requirement 4: Doctor Verification & KYC Queue.
     */
    public function test_doctor_kyc_verification_queue(): void
    {
        $roleId = DB::table('roles')->insertGetId([
            'clinic_id' => $this->clinic->id,
            'name' => 'Doctor Owner',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create an unverified/pending doctor
        $doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $roleId,
            'staff_type' => 'doctor',
            'name' => 'د. طارق جلال',
            'title' => 'أخصائي قلب',
            'specialty' => 'أمراض القلب والأوعية',
            'phone' => '01099887766',
            'password' => bcrypt('password'),
            'medical_syndicate_number' => 'SYN-998811',
            'medical_license_number' => 'LIC-554433',
            'kyc_status' => 'pending',
            'is_active' => false,
        ]);

        // 0. Verify unverified doctor DOES NOT appear to patients in mobile app
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'أحمد محمود',
            'phone' => '01012349999',
        ]);
        \Laravel\Sanctum\Sanctum::actingAs($patient, ['clinic:'.$this->clinic->id]);

        $patientResponse = $this->getJson('/api/v1/patient/doctor?clinic_id='.$this->clinic->id.'&doctor_id='.$doctor->id);
        $patientResponse->assertStatus(404);
        $patientResponse->assertJsonFragment([
            'success' => false,
        ]);

        // 1. Admin views KYC Queue
        $queueResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.doctor-kyc.index'));
        $queueResponse->assertStatus(200);
        $queueResponse->assertSee('د. طارق جلال');
        $queueResponse->assertSee('SYN-998811');

        // 2. Admin views Doctor Dossier
        $showResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.doctor-kyc.show', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('SYN-998811');

        // 3. Admin Approves Doctor KYC
        $approveResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.doctor-kyc.approve', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]));
        $approveResponse->assertRedirect(route('admin.doctor-kyc.index'));

        $doctor->refresh();
        $this->assertEquals('approved', $doctor->kyc_status);
        $this->assertTrue($doctor->is_active);
        $this->assertNotNull($doctor->kyc_verified_at);

        // 3b. Verify approved doctor NOW appears to patients in mobile app
        $patientApprovedResponse = $this->getJson('/api/v1/patient/doctor?clinic_id='.$this->clinic->id.'&doctor_id='.$doctor->id);
        $patientApprovedResponse->assertStatus(200);
        $this->assertEquals('د. طارق جلال', $patientApprovedResponse->json('data.name'));

        // 4. Admin Rejects with Reason
        $rejectResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.doctor-kyc.reject', ['doctor' => $doctor->id, 'clinic_id' => $doctor->clinic_id]), [
                'reason' => 'صورة بطاقة النقابة غير واضحة ويجب إعادة رفعها',
            ]);
        $rejectResponse->assertRedirect(route('admin.doctor-kyc.index'));

        $doctor->refresh();
        $this->assertEquals('rejected', $doctor->kyc_status);
        $this->assertFalse($doctor->is_active);
        $this->assertEquals('صورة بطاقة النقابة غير واضحة ويجب إعادة رفعها', $doctor->kyc_notes);

        // 4b. Rejected doctor no longer appears to patients
        $patientRejectedResponse = $this->getJson('/api/v1/patient/doctor?clinic_id='.$this->clinic->id.'&doctor_id='.$doctor->id);
        $patientRejectedResponse->assertStatus(404);
    }

    /**
     * Requirement 5: SMS Gateway Monitor & OTP Anti-Spam Guard.
     */
    public function test_sms_monitor_and_anti_spam_guard(): void
    {
        // 1. Admin views SMS Monitor
        $monitorResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.sms-monitor.index'));
        $monitorResponse->assertStatus(200);

        // 2. Block Abusive Phone Number
        $targetPhone = '01019999999';
        $blockResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.sms-monitor.block'), [
                'phone' => $targetPhone,
                'reason' => 'OTP Flooding Attack',
            ]);
        $blockResponse->assertRedirect(route('admin.sms-monitor.index'));
        $this->assertTrue(BlockedPhone::isBlocked($targetPhone));

        // 3. Verify OtpSenderService rejects blocked phone
        $otpService = app(OtpSenderService::class);
        $sent = $otpService->send($targetPhone, '123456', 'whatsapp');
        $this->assertFalse($sent);

        // 4. Unblock Phone
        $blockedRecord = BlockedPhone::where('phone', $targetPhone)->first();
        $this->assertNotNull($blockedRecord);
        $this->actingAs($this->admin, 'web')
            ->delete(route('admin.sms-monitor.unblock', $blockedRecord->id));
        $this->assertFalse(BlockedPhone::isBlocked($targetPhone));
    }

    public function test_sms_block_rejects_invalid_phone_without_saving_empty_or_partial_numbers(): void
    {
        foreach (['abc', 'abc01012345678'] as $phone) {
            $this->actingAs($this->admin, 'web')->post(route('admin.sms-monitor.block'), [
                'phone' => $phone, 'reason' => 'Test',
            ])->assertSessionHasErrors('phone');
        }
        $this->assertDatabaseMissing('blocked_phones', ['phone' => '']);
        $this->assertDatabaseMissing('blocked_phones', ['phone' => '01012345678']);
    }

    /**
     * Requirement 6: Mobile Active Sessions Guard.
     */
    public function test_mobile_active_sessions_guard(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'ياسر محمود',
            'phone' => '01022334455',
            'password' => bcrypt('password'),
        ]);

        $tokenId = DB::table('personal_access_tokens')->insertGetId([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'name' => 'patient-app',
            'token' => hash('sha256', 'test-token-123'),
            'abilities' => json_encode(['guard:patient']),
            'last_used_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Admin views Active Sessions
        $sessionsResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.mobile-sessions.index'));
        $sessionsResponse->assertStatus(200);
        $sessionsResponse->assertSee('ياسر محمود');

        // 2. Admin Revokes Single Session
        $revokeResponse = $this->actingAs($this->admin, 'web')
            ->delete(route('admin.mobile-sessions.destroy', ['id' => $tokenId, 'clinic_id' => $this->clinic->id]));
        $revokeResponse->assertRedirect(route('admin.mobile-sessions.index'));
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $tokenId]);
    }

    public function test_mobile_session_filters_and_counts_use_supported_owner_types(): void
    {
        $types = [
            \Modules\Patient\Models\Patient::class,
            \App\Models\Patient::class,
            \Modules\Auth\Models\PatientGlobalProfile::class,
            \App\Models\PatientGlobalProfile::class,
            \Modules\Clinic\Models\ClinicStaff::class,
            \App\Models\ClinicStaff::class,
            \App\Models\User::class,
        ];

        foreach ($types as $number => $type) {
            DB::table('personal_access_tokens')->insert([
                'tokenable_type' => $type,
                'tokenable_id' => 999999,
                'name' => 'test-session',
                'token' => hash('sha256', 'session-type-'.$number),
                'abilities' => '[]',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $service = app(\Modules\Auth\Services\Admin\MobileSessionService::class);
        $patients = $service->paginate(['tokenable_type' => 'patient']);
        $staff = $service->paginate(['tokenable_type' => 'staff']);

        $this->assertSame(7, $patients['totalTokens']);
        $this->assertSame(4, $patients['patientTokensCount']);
        $this->assertSame(2, $patients['staffTokensCount']);
        $this->assertSame(4, $patients['tokens']->total());
        $this->assertSame(2, $staff['tokens']->total());
    }

    /**
     * Requirement 7: Global Mobile Maintenance Mode.
     */
    public function test_global_mobile_maintenance_mode(): void
    {
        // 1. Enable Maintenance Mode via Admin
        $updateResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.maintenance.update'), [
                'mobile_maintenance_mode' => '1',
                'mobile_maintenance_message' => 'عذراً، التطبيق يخضع لتحديثات برمجية مجدولة حالياً.',
                'mobile_maintenance_bypass_ips' => '192.168.10.50, 10.0.0.1',
                'mobile_maintenance_bypass_key' => 'secret-bypass-2026',
                'mobile_maintenance_end_time' => 'الساعة 10 مساءً',
            ]);
        $updateResponse->assertRedirect(route('admin.maintenance.index'));
        $this->assertTrue(PlatformSetting::isMaintenanceMode());

        auth('web')->logout();

        // 2. Version Check API reports maintenance mode to mobile
        $versionResponse = $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0');
        $versionResponse->assertStatus(200);
        $this->assertTrue($versionResponse->json('data.maintenance_mode'));
        $this->assertStringContainsString('تحديثات برمجية', $versionResponse->json('data.maintenance_message'));

        // 3. Whitelisted bypass key bypasses maintenance
        $bypassResponse = $this->getJson('/api/v1/app/version-check?platform=android&version=1.0.0', [
            'HTTP_X_MAINTENANCE_BYPASS' => 'secret-bypass-2026',
        ]);
        $bypassResponse->assertStatus(200);
        $this->assertFalse($bypassResponse->json('data.maintenance_mode'));
    }

    /**
     * Requirement 8: Payment Reconciliation & Disputes Refund.
     */
    public function test_patient_payment_reconciliation_refund_with_transaction_guard(): void
    {
        $branch = \App\Models\Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع النزهة',
            'phone' => '01011112222',
            'address' => 'شارع النزهة، مصر الجديدة',
        ]);

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سارة علي',
            'phone' => '01033445566',
            'password' => bcrypt('password'),
        ]);

        $doctorRole = \App\Models\Role::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'name' => 'طبيب استرداد'],
            ['is_default' => true]
        );
        $doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. أحمد حسان',
            'phone' => '01017776655',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);
        $gateway = ClinicPaymentGateway::create([
            'clinic_id' => $this->clinic->id,
            'clinic_staff_id' => $doctor->id,
            'gateway_name' => 'paymob',
            'is_active' => true,
            'currency' => 'EGP',
            'extra_settings' => [
                'mode' => 'sandbox_test',
                'sandbox_api_key' => 'doctor_refund_sandbox_key',
                'sandbox_secret_key' => 'egy_sk_test_adminmobileops123',
                'sandbox_public_key' => 'egy_pk_test_adminmobileops123',
                'sandbox_integration_id_card' => '778899',
                'sandbox_iframe_id' => '445566',
                'sandbox_hmac_secret' => 'doctor_refund_hmac',
                'verified_methods' => ['card'],
            ],
        ]);
        $gateway->forceFill([
            'test_verified_at' => now(),
            'verified_credential_fingerprint' => $gateway->currentCredentialFingerprint(),
            'verified_merchant_fingerprint' => hash_hmac('sha256', 'paymob-merchant-profile:7001', (string) config('app.key')),
        ])->save();

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $branch->id,
            'patient_id' => $patient->id,
            'clinic_staff_id' => $doctor->id,
            'appointment_date' => now()->toDateString(),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'status' => 'confirmed',
            'payment_status' => 'paid',
        ]);

        $payment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'amount' => 350.00,
            'status' => 'paid',
            'payment_method' => 'card',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-PAYMOB-887766',
            'paid_at' => now(),
        ]);
        $payment->forceFill([
            'doctor_gateway_id' => $gateway->id,
            'credential_generation' => $gateway->currentCredentialFingerprint(),
            'attempt_integration_id' => '778899',
            'gateway_response' => ['integration_id' => '778899'],
        ])->save();
        $verifiedGateway = $gateway->fresh();
        $this->assertTrue($verifiedGateway->isSandboxConfigured());
        $this->assertNotNull($verifiedGateway->test_verified_at);
        $this->assertSame($verifiedGateway->currentCredentialFingerprint(), $verifiedGateway->verified_credential_fingerprint);
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', $verifiedGateway->verified_merchant_fingerprint);
        $this->assertTrue($verifiedGateway->isSandboxVerified());
        $this->assertSame((int) $gateway->id, (int) $payment->fresh()->doctor_gateway_id);
        $this->assertSame($gateway->currentCredentialFingerprint(), $payment->fresh()->credential_generation);

        $disputeId = DB::table('patient_disputes')->insertGetId([
            'patient_id' => $patient->id,
            'clinic_id' => $this->clinic->id,
            'appointment_id' => $appointment->id,
            'dispute_type' => 'refund',
            'subject' => 'طلب استرداد',
            'description' => 'طلب إلغاء واسترداد المبلغ لظروف طارئة',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Admin views Payments Table and sees the new Refund button
        $tableResponse = $this->actingAs($this->admin, 'web')
            ->get(route('admin.patient-payments.index'));
        $tableResponse->assertStatus(200);
        $tableResponse->assertSee('TXN-PAYMOB-887766');
        $tableResponse->assertSee(__('subscriptions.refund_btn'));

        // A provider rejection must leave all local financial and dispute state unchanged.
        Http::preventStrayRequests();
        $refundCalls = 0;
        Http::fake(function ($request) use (&$refundCalls) {
            if (str_ends_with($request->url(), '/auth/tokens')) {
                return Http::response(['token' => 'doctor_refund_auth'], 200);
            }
            if (str_ends_with($request->url(), '/acceptance/void_refund/refund')) {
                $refundCalls++;

                return $refundCalls === 1
                    ? Http::response(['success' => false], 422)
                    : Http::response(\Tests\Support\PaymobRefundFixture::succeeded($request->data(), 'REFUND-887766'), 200);
            }

            return Http::response([], 404);
        });
        $rejected = $this->actingAs($this->admin, 'web')
            ->post(route('admin.patient-payments.refund', ['payment' => $payment->id, 'clinic_id' => $payment->clinic_id]), [
                'refund_reason' => 'تم قبول طلب الإلغاء لظرف طارئ وإرجاع المبلغ للبطاقة',
                'refund_amount' => 350.00,
            ]);
        $rejected->assertRedirect();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $appointment->fresh()->payment_status);
        $this->assertSame('open', DB::table('patient_disputes')->where('id', $disputeId)->value('status'));

        $overLimit = $this->actingAs($this->admin, 'web')
            ->post(route('admin.patient-payments.refund', ['payment' => $payment->id, 'clinic_id' => $payment->clinic_id]), [
                'refund_reason' => 'مبلغ أعلى من المتبقي',
                'refund_amount' => 351.00,
            ]);
        $overLimit->assertRedirect();
        $this->assertSame(1, $refundCalls, 'An invalid amount must not issue a provider refund request.');

        // 2. Admin triggers Refund using the doctor-owned provider account.
        $refundResponse = $this->actingAs($this->admin, 'web')
            ->post(route('admin.patient-payments.refund', ['payment' => $payment->id, 'clinic_id' => $payment->clinic_id]), [
                'refund_reason' => 'تم قبول طلب الإلغاء لظرف طارئ وإرجاع المبلغ للبطاقة',
                'refund_amount' => 350.00,
            ]);

        $refundResponse->assertRedirect(route('admin.patient-payments.index'));
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/auth/tokens')
            && $request['api_key'] === 'doctor_refund_sandbox_key');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/acceptance/void_refund/refund')
            && $request['transaction_id'] === 'TXN-PAYMOB-887766'
            && $request['amount_cents'] === 35000);

        // 3. Verify Payment Status is Refunded
        $payment->refresh();
        $this->assertEquals('refunded', $payment->status);
        $this->assertEquals(350.00, (float) $payment->refunded_amount);
        $this->assertNotNull($payment->refunded_at);

        // 4. Verify Linked Appointment Status is Refunded
        $appointment->refresh();
        $this->assertEquals('refunded', $appointment->payment_status);
        $this->assertEquals('cancelled', $appointment->status);

        // 5. Verify Linked Dispute is Resolved
        $updatedDispute = DB::table('patient_disputes')->where('id', $disputeId)->first();
        $this->assertEquals('resolved', $updatedDispute->status);

        $cashPayment = Payment::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $patient->id,
            'appointment_id' => $appointment->id,
            'amount' => 350.00,
            'status' => 'paid',
            'payment_method' => 'paymob_cash',
            'gateway_name' => 'paymob',
            'transaction_id' => 'TXN-PAYMOB-KIOSK-887766',
            'paid_at' => now(),
        ]);
        $cashRefund = $this->actingAs($this->admin, 'web')
            ->post(route('admin.patient-payments.refund', ['payment' => $cashPayment->id, 'clinic_id' => $cashPayment->clinic_id]), [
                'refund_reason' => 'Kiosk يحتاج استرداداً يدوياً',
                'refund_amount' => 350.00,
            ]);
        $cashRefund->assertRedirect();
        $this->assertSame('paid', $cashPayment->fresh()->status);
        $this->assertSame(2, $refundCalls, 'Paymob Cash/Kiosk must not call the online refund endpoint.');
    }
}
