<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Jobs\RefreshAdminDashboardTenantMetricsJob;
use App\Models\ActivityLog;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Package;
use App\Models\Patient;
use App\Models\PlatformBroadcast;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\DashboardService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Pagination\AbstractPaginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Modules\Appointment\Models\Appointment;
use Modules\Auth\Jobs\RevokeBlockedPhoneTokensJob;
use Modules\Auth\Models\PatientGlobalProfile;
use Modules\Auth\Services\Admin\SmsMonitorService;
use Modules\Clinic\Models\Branch;
use Modules\Notification\Jobs\SendPlatformBroadcastChunkJob;
use Modules\Notification\Jobs\SendPlatformBroadcastJob;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Notification\Services\PushNotificationService;
use Modules\Payment\Models\ClinicBilling;
use Tests\TestCase;

class ScaleAndMemorySafetyTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Specialty $specialty;

    protected Package $package;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $this->specialty = Specialty::create([
            'name' => 'طب الباطنة',
            'is_active' => true,
        ]);

        $this->package = Package::create([
            'name' => 'الباقة الذهبية',
            'price' => 500.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01011112222',
            'name' => 'عيادة الشفاء الكبرى',
            'primary_color' => '#0f766e',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addYear()->toDateString(),
        ]);
    }

    public function test_clinic_show_paginates_heavy_relations_and_does_not_eager_load_full_collections(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        for ($i = 1; $i <= 20; $i++) {
            $branch = Branch::create([
                'clinic_id' => $this->clinic->id,
                'name' => "فرع رقم {$i}",
                'phone' => sprintf('0102000%04d', $i),
                'address' => "عنوان {$i}",
                'status' => 'active',
            ]);

            ClinicStaff::create([
                'clinic_id' => $this->clinic->id,
                'role_id' => $role->id,
                'name' => "موظف {$i}",
                'staff_type' => $i === 1 ? 'doctor' : 'nurse',
                'phone' => sprintf('0103000%04d', $i),
                'password' => bcrypt('secret'),
                'is_active' => true,
            ]);

            $patient = Patient::create([
                'clinic_id' => $this->clinic->id,
                'name' => "مريض {$i}",
                'phone' => sprintf('0104000%04d', $i),
                'gender' => 'male',
            ]);

            Appointment::create([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $branch->id,
                'patient_id' => $patient->id,
                'appointment_date' => now()->addDays($i)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '10:30:00',
                'type' => 'clinic',
                'status' => 'confirmed',
            ]);

            ClinicBilling::create([
                'clinic_id' => $this->clinic->id,
                'package_id' => $this->package->id,
                'amount' => 500.00,
                'net_amount' => 500.00,
                'gross_amount' => 500.00,
                'billing_cycle' => 'monthly',
                'starts_at' => now()->toDateString(),
                'ends_at' => now()->addMonth()->toDateString(),
                'payment_status' => 'paid',
            ]);
        }

        for ($i = 1; $i <= 25; $i++) {
            ActivityLog::create([
                'clinic_id' => $this->clinic->id,
                'causer_type' => User::class,
                'causer_id' => $this->admin->id,
                'action' => 'test_action',
                'description' => "نشاط رقم {$i}",
            ]);
        }

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.show', $this->clinic));

        $response->assertOk();

        /** @var Clinic $clinicView */
        $clinicView = $response->viewData('clinic');
        $this->assertFalse($clinicView->relationLoaded('branches'));
        $this->assertFalse($clinicView->relationLoaded('staff'));
        $this->assertFalse($clinicView->relationLoaded('patients'));
        $this->assertFalse($clinicView->relationLoaded('appointments'));
        $this->assertFalse($clinicView->relationLoaded('billings'));
        $this->assertFalse($clinicView->relationLoaded('activityLogs'));

        $this->assertSame(20, $response->viewData('branchesCount'));
        $this->assertSame(20, $response->viewData('staffCount'));
        $this->assertSame(20, $response->viewData('patientsCount'));
        $this->assertSame(20, $response->viewData('appointmentsCount'));

        foreach (['branches', 'staffMembers', 'patients', 'appointments', 'billings'] as $key) {
            $paginator = $response->viewData($key);
            $this->assertInstanceOf(AbstractPaginator::class, $paginator);
            $this->assertCount(15, $paginator->items());
        }

        $activityPaginator = $response->viewData('activityLogs');
        $this->assertInstanceOf(AbstractPaginator::class, $activityPaginator);
        $this->assertCount(20, $activityPaginator->items());

        $page2 = $this->actingAs($this->admin, 'web')
            ->get(route('admin.clinics.show', ['clinic' => $this->clinic, 'patients_page' => 2]));
        $page2->assertOk();
        $this->assertCount(5, $page2->viewData('patients')->items());
    }

    public function test_tenant_manager_run_in_database_preserves_state_and_dashboard_does_not_corrupt_bypass(): void
    {
        $tenantManager = app(TenantManager::class);
        $tenantManager->forget();
        $this->assertFalse($tenantManager->isCentralBypass());

        $tenantManager->runInDatabase('clinic_test_db', function () use ($tenantManager): void {
            $this->assertNull($tenantManager->getTenant());
        });
        $this->assertFalse($tenantManager->isCentralBypass());
        $this->assertNull($tenantManager->getTenant());

        $tenantManager->setTenant($this->clinic);
        $tenantManager->enableCentralBypass();
        try {
            $tenantManager->runInDatabase('clinic_test_db', function (): void {
                throw new \RuntimeException('Simulated tenant query failure');
            });
            $this->fail('Expected exception was not rethrown.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated tenant query failure', $e->getMessage());
        }
        $this->assertTrue($tenantManager->isCentralBypass());
        $this->assertSame($this->clinic->id, $tenantManager->getTenantId());

        $tenantManager->forget();
        $stats = app(DashboardService::class)->getStats(true);
        $this->assertArrayHasKey('users_and_staff', $stats);
        $this->assertFalse($tenantManager->isCentralBypass());

        $exitCode = Artisan::call('admin:refresh-dashboard-metrics');
        $this->assertSame(0, $exitCode);
    }

    public function test_dashboard_service_dispatches_background_refresh_when_multi_db_enabled_without_blocking(): void
    {
        Queue::fake();
        Cache::forget('admin_dashboard_stats_v5');
        Cache::forget('admin_dashboard_tenant_metrics_v1');

        $service = new class extends DashboardService
        {
            protected function usesMultiDatabaseTenancy(): bool
            {
                return true;
            }
        };

        $stats = $service->getStats(true);

        Queue::assertPushed(RefreshAdminDashboardTenantMetricsJob::class);
        $this->assertSame(0, $stats['users_and_staff']['patients']);
    }

    public function test_sms_monitor_block_phone_revokes_all_tokens_without_affecting_other_users(): void
    {
        $blockedPhone = '01099887766';
        $safePhone = '01011223344';

        $globalBlocked = PatientGlobalProfile::create([
            'phone' => $blockedPhone,
            'name' => 'محظور مركزي',
            'password' => bcrypt('secret'),
        ]);
        $globalSafe = PatientGlobalProfile::create([
            'phone' => $safePhone,
            'name' => 'سليم مركزي',
            'password' => bcrypt('secret'),
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طاقم',
            'is_default' => false,
        ]);

        $staffBlocked = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $role->id,
            'name' => 'موظف محظور',
            'staff_type' => 'nurse',
            'phone' => $blockedPhone,
            'password' => bcrypt('secret'),
            'is_active' => true,
        ]);

        $patientBlocked = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض محظور',
            'phone' => $blockedPhone,
        ]);

        $patientSafe = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض سليم',
            'phone' => $safePhone,
        ]);

        $globalBlocked->createToken('global-blocked');
        $globalSafe->createToken('global-safe');
        $staffBlocked->createToken('staff-blocked');
        $patientBlocked->createToken('patient-blocked');
        $patientSafe->createToken('patient-safe');

        $this->assertSame(5, DB::table('personal_access_tokens')->count());

        app(SmsMonitorService::class)->blockPhone([
            'phone' => $blockedPhone,
            'reason' => 'Spam test',
        ], $this->admin->id);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => PatientGlobalProfile::class,
            'tokenable_id' => $globalSafe->id,
        ]);
        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patientSafe->id,
        ]);
        $this->assertSame(2, DB::table('personal_access_tokens')->count());

        // Job execution remains safe and idempotent when invoked directly
        app()->call([new RevokeBlockedPhoneTokensJob($blockedPhone), 'handle']);
        $this->assertSame(2, DB::table('personal_access_tokens')->count());
    }

    public function test_platform_broadcast_store_queues_job_instead_of_sending_synchronously(): void
    {
        Queue::fake();

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض',
            'phone' => '01077778888',
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'queued_token_1',
            'platform' => 'android',
        ]);
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $patient->id,
            'token' => 'queued_token_2',
            'platform' => 'android',
        ]);

        $count = app(PlatformBroadcastService::class)->store([
            'title' => 'إشعار مجدول',
            'message' => 'رسالة مجدولة في الخلفية',
            'target_audience' => 'all',
            'platform' => 'all',
        ], $this->admin->id, '127.0.0.1', 'PHPUnit');

        $this->assertSame(2, $count);
        $this->assertDatabaseHas('platform_broadcasts', [
            'title' => 'إشعار مجدول',
            'tokens_count' => 2,
            'status' => 'queued',
        ]);

        Queue::assertPushed(SendPlatformBroadcastJob::class);
        Queue::assertNotPushed(SendPlatformBroadcastChunkJob::class);
    }

    public function test_platform_broadcast_job_chunks_deduplicates_and_pools_fcm_v1_requests(): void
    {
        config([
            'services.fcm.project_id' => 'test-project-scale',
            'services.fcm.client_email' => 'firebase@test-project-scale.iam.gserviceaccount.com',
            'services.fcm.server_key' => null,
        ]);

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/test-project-scale/messages:send' => Http::response(['name' => 'ok'], 200),
        ]);

        $pushMock = $this->getMockBuilder(PushNotificationService::class)
            ->onlyMethods(['getAccessToken', 'getCredentials'])
            ->getMock();
        $pushMock->method('getAccessToken')->willReturn('mock_token_xyz');
        $pushMock->method('getCredentials')->willReturn([
            'project_id' => 'test-project-scale',
            'client_email' => 'firebase@test-project-scale.iam.gserviceaccount.com',
        ]);
        $this->app->instance(PushNotificationService::class, $pushMock);

        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريض البث',
            'phone' => '01066665555',
        ]);

        // Create 230 unique tokens across five bounded delivery chunks.
        for ($i = 1; $i <= 230; $i++) {
            DeviceToken::create([
                'tokenable_type' => Patient::class,
                'tokenable_id' => $patient->id,
                'token' => "fcm_token_{$i}",
                'platform' => 'android',
            ]);
        }

        $broadcast = PlatformBroadcast::create([
            'user_id' => $this->admin->id,
            'title' => 'بث واسع',
            'message' => 'رسالة لعدد كبير من الأجهزة',
            'target_audience' => 'all',
            'platform' => 'all',
            'tokens_count' => 230,
            'status' => 'queued',
        ]);

        app()->call([new SendPlatformBroadcastJob($broadcast->id), 'handle']);

        $broadcast->refresh();
        $this->assertSame('completed', $broadcast->status);
        $this->assertSame(230, $broadcast->tokens_count);
        $this->assertSame(5, $broadcast->metadata['total_batches'] ?? null);
        $this->assertSame(5, $broadcast->metadata['completed_batches'] ?? null);
        $this->assertSame(0, $broadcast->metadata['failed_batches'] ?? null);

        Http::assertSentCount(230);

        // Removing a token changes subsequent chunk boundaries. Retrying the
        // coordinator must still use the persisted recipient outbox and never resend.
        DeviceToken::where('token', 'fcm_token_1')->delete();
        $broadcast->update(['status' => 'processing']);
        app()->call([new SendPlatformBroadcastJob($broadcast->id), 'handle']);
        Http::assertSentCount(230);
        $this->assertSame(5, $broadcast->fresh()->metadata['total_batches']);
    }

    public function test_platform_broadcast_chunk_job_tracks_partial_and_full_failures(): void
    {
        $broadcast = PlatformBroadcast::create([
            'user_id' => $this->admin->id,
            'title' => 'اختبار الفشل الجزئي',
            'message' => 'تجربة',
            'target_audience' => 'all',
            'platform' => 'all',
            'tokens_count' => 2,
            'status' => 'processing',
            'metadata' => ['total_batches' => 2],
        ]);

        $service = app(PlatformBroadcastService::class);
        $service->recordBatchOutcome($broadcast->id, true);
        $this->assertSame('processing', $broadcast->fresh()->status);

        $service->recordBatchOutcome($broadcast->id, false);
        $this->assertSame('partially_failed', $broadcast->fresh()->status);

        // Also test failed() callback marking failure when all batches fail
        $failedBroadcast = PlatformBroadcast::create([
            'user_id' => $this->admin->id,
            'title' => 'اختبار الفشل الكامل',
            'message' => 'تجربة',
            'target_audience' => 'all',
            'platform' => 'all',
            'tokens_count' => 1,
            'status' => 'processing',
            'metadata' => ['total_batches' => 1],
        ]);

        $chunkJob = new SendPlatformBroadcastChunkJob($failedBroadcast->id, ['tok_1'], now()->toIso8601String());
        $chunkJob->failed(new \RuntimeException('FCM unreachable'));

        $this->assertSame('failed', $failedBroadcast->fresh()->status);
    }
}
