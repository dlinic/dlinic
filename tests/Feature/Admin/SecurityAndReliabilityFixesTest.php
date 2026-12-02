<?php

namespace Tests\Feature\Admin;

use App\Models\AdminRole;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use App\Services\Admin\AdminPermissionSetupService;
use App\Services\Admin\DashboardService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Modules\Clinic\Jobs\BuildClinicAppJob;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Services\ClinicAppService;
use Modules\Clinic\Services\ClinicService;
use Modules\Notification\Jobs\SendPlatformBroadcastChunkJob;
use Modules\Notification\Jobs\SendPlatformBroadcastJob;
use Modules\Notification\Models\PlatformBroadcast;
use Modules\Notification\Services\PlatformBroadcastService;
use Modules\Notification\Services\PushNotificationService;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SecurityAndReliabilityFixesTest extends TestCase
{
    use RefreshDatabase;

    protected User $rootAdmin;

    protected Specialty $specialty;

    protected function setUp(): void
    {
        parent::setUp();

        app(AdminPermissionSetupService::class)->syncCatalog();

        $this->rootAdmin = User::factory()->rootAdmin()->create([
            'email' => 'root-security@example.com',
            'is_super_admin' => true,
        ]);

        $this->specialty = Specialty::create([
            'name' => 'باطنة',
            'is_active' => true,
        ]);
    }

    private function createClinic(string $slug, string $phone): Clinic
    {
        return Clinic::create([
            'specialty_id' => $this->specialty->id,
            'name' => "Clinic {$slug}",
            'doctor_name' => 'د. اختبار',
            'doctor_phone' => $phone,
            'primary_color' => '#0875D1',
            'slug' => $slug,
            'status' => 'active',
        ]);
    }

    // -------------------------------------------------------------------------
    // Issue 1: Clinic deletion blockers (soft-deleted patients, billings, orders, tickets) & archiving
    // -------------------------------------------------------------------------

    public function test_clinic_deletion_is_blocked_by_soft_deleted_patients_billings_store_orders_and_tickets(): void
    {
        $clinicService = app(ClinicService::class);

        // 1. Soft-deleted patient must still block deletion
        $clinic1 = $this->createClinic('soft-patient-clinic', '01090000001');
        $patient = Patient::create([
            'clinic_id' => $clinic1->id,
            'name' => 'مريض محذوف',
            'phone' => '01090000011',
        ]);
        $patient->delete();

        $res1 = $clinicService->deleteWithBlockers($clinic1);
        $this->assertFalse($res1['deleted']);
        $this->assertArrayHasKey('patients', $res1['blockers']);
        $this->assertFalse($clinic1->fresh()->isWriteFrozen(), 'Blocked deletion must unfreeze clinic writes.');

        // 2. Billing invoice must block deletion
        $clinic2 = $this->createClinic('billing-clinic', '01090000002');
        ClinicBilling::create([
            'clinic_id' => $clinic2->id,
            'amount' => 500,
            'payment_status' => 'paid',
            'starts_at' => now()->toDateString(),
            'ends_at' => now()->addMonth()->toDateString(),
        ]);

        $res2 = $clinicService->deleteWithBlockers($clinic2);
        $this->assertFalse($res2['deleted']);
        $this->assertArrayHasKey('billings', $res2['blockers']);

        // 3. Store order must block deletion
        $clinic3 = $this->createClinic('store-clinic', '01090000003');
        StoreOrder::create([
            'clinic_id' => $clinic3->id,
            'order_number' => 'ORD-1001',
            'customer_name' => 'عميل',
            'customer_phone' => '01090000033',
            'delivery_address' => 'القاهرة - مدينة نصر',
            'subtotal' => 250,
            'total' => 250,
            'status' => 'pending',
        ]);

        $res3 = $clinicService->deleteWithBlockers($clinic3);
        $this->assertFalse($res3['deleted']);
        $this->assertArrayHasKey('store_orders', $res3['blockers']);

        // 4. Support ticket / complaint must block deletion
        $clinic4 = $this->createClinic('ticket-clinic', '01090000004');
        SupportTicket::create([
            'clinic_id' => $clinic4->id,
            'subject' => 'شكوى مالية',
            'description' => 'تفاصيل الشكوى',
            'status' => 'open',
            'priority' => 'high',
        ]);

        $res4 = $clinicService->deleteWithBlockers($clinic4);
        $this->assertFalse($res4['deleted']);
        $this->assertArrayHasKey('support_tickets', $res4['blockers']);

        // 5. Archiving suspends and marks archived_at as primary safe path
        $archived = $clinicService->archive($clinic4);
        $this->assertSame('suspended', $archived->status);
        $this->assertTrue($archived->isArchived());

        // 6. Clean clinic with zero records can be deleted
        $cleanClinic = $this->createClinic('clean-clinic', '01090000005');
        $res5 = $clinicService->deleteWithBlockers($cleanClinic);
        $this->assertTrue($res5['deleted']);
        $this->assertDatabaseMissing('clinics', ['id' => $cleanClinic->id]);
    }

    // -------------------------------------------------------------------------
    // Issue 2: App build lock scoping by clinic, rescheduling on conflict, and build queue connection
    // -------------------------------------------------------------------------

    public function test_build_lock_keys_are_scoped_by_clinic_and_conflicts_reschedule(): void
    {
        Queue::fake();

        $appService = app(ClinicAppService::class);
        $this->assertNotSame(
            $appService->buildSessionLockKey(1, 1),
            $appService->buildSessionLockKey(2, 1)
        );

        $clinic = $this->createClinic('lock-conflict-clinic', '01090000010');
        $app = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق الاختبار',
            'primary_color' => '#0875D1',
            'status' => 'building',
            'build_number' => 5,
        ]);

        $lock = Cache::lock($appService->buildSessionLockKey($clinic->id, $app->id), 60);
        $this->assertTrue($lock->get());

        try {
            $appService->processQueuedRealBuild($app->id, 5, 'android', [], $clinic->id, null, null, 0);

            Queue::assertPushed(BuildClinicAppJob::class, function (BuildClinicAppJob $job) use ($app, $clinic): bool {
                return $job->clinicAppId === $app->id
                    && $job->clinicId === $clinic->id
                    && $job->buildNumber === 5
                    && $job->rescheduleAttempt === 1;
            });
        } finally {
            $lock->release();
        }
    }

    public function test_database_builds_retry_after_exceeds_max_build_timeout(): void
    {
        $retryAfter = (int) config('queue.connections.database_builds.retry_after');
        $maxJobTimeout = (max(60, (int) config('clinicapps.platform_build_timeout', 1800)) * 2) + 300;

        $this->assertGreaterThan($maxJobTimeout, $retryAfter);
    }

    // -------------------------------------------------------------------------
    // Issue 3: Broadcast idempotency, partial recipient retry, and partial DB coverage
    // -------------------------------------------------------------------------

    public function test_broadcast_chunk_retry_only_sends_to_failed_tokens_and_counts_batch_once(): void
    {
        config([
            'services.fcm.project_id' => 'test-project-idemp',
            'services.fcm.client_email' => 'firebase@test-project-idemp.iam.gserviceaccount.com',
            'services.fcm.server_key' => null,
        ]);

        $sentAttempts = [];
        Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$sentAttempts) {
            $token = $request->data()['message']['token'] ?? '';
            $sentAttempts[$token] = ($sentAttempts[$token] ?? 0) + 1;

            // Fail tok_fail on first attempt, succeed on retry
            if ($token === 'tok_fail' && $sentAttempts[$token] === 1) {
                return Http::response(['error' => ['status' => 'UNAVAILABLE']], 503);
            }

            return Http::response(['name' => 'ok'], 200);
        });

        $pushMock = $this->getMockBuilder(PushNotificationService::class)
            ->onlyMethods(['getAccessToken', 'getCredentials'])
            ->getMock();
        $pushMock->method('getAccessToken')->willReturn('mock_token');
        $pushMock->method('getCredentials')->willReturn([
            'project_id' => 'test-project-idemp',
            'client_email' => 'firebase@test-project-idemp.iam.gserviceaccount.com',
        ]);
        $this->app->instance(PushNotificationService::class, $pushMock);

        $broadcast = PlatformBroadcast::create([
            'user_id' => $this->rootAdmin->id,
            'title' => 'بث آمن',
            'message' => 'اختبار عدم التكرار',
            'target_audience' => 'all',
            'platform' => 'all',
            'tokens_count' => 2,
            'status' => 'processing',
            'metadata' => ['total_batches' => 1],
        ]);

        $batchId = 'stable_batch_1';
        $job = new SendPlatformBroadcastChunkJob($broadcast->id, ['tok_ok', 'tok_fail'], now()->toIso8601String(), $batchId);
        app()->call([$job, 'handle']);

        // Second execution (simulating retry) must NOT re-send tok_ok!
        app()->call([$job, 'handle']);

        $this->assertSame(1, $sentAttempts['tok_ok'] ?? 0);
        $this->assertSame(2, $sentAttempts['tok_fail'] ?? 0);

        $broadcast->refresh();
        $this->assertSame('completed', $broadcast->status);
        $this->assertSame(1, $broadcast->metadata['completed_batches'] ?? null);
        $this->assertSame(0, $broadcast->metadata['failed_batches'] ?? null);
        $this->assertSame(2, $broadcast->metadata['succeeded_tokens_count'] ?? null);
        $this->assertSame(0, $broadcast->metadata['failed_tokens_count'] ?? null);

        // Recording the same batchId again must be idempotent
        app(PlatformBroadcastService::class)->recordBatchOutcome($broadcast->id, true, $batchId);
        $this->assertSame(1, $broadcast->fresh()->metadata['completed_batches'] ?? null);
    }

    // -------------------------------------------------------------------------
    // Issue 4: Stats snapshot status/availability and bounded cross-DB pagination
    // -------------------------------------------------------------------------

    public function test_dashboard_stats_includes_snapshot_metadata_and_unavailable_state_when_missing(): void
    {
        Cache::flush();

        $dashboardService = app(DashboardService::class);
        $stats = $dashboardService->getStats(false);

        $this->assertArrayHasKey('snapshot_meta', $stats);
        $this->assertArrayHasKey('status', $stats['snapshot_meta']);
        $this->assertArrayHasKey('is_available', $stats['snapshot_meta']);
        $this->assertArrayHasKey('databases_succeeded', $stats['snapshot_meta']);
        $this->assertArrayHasKey('databases_failed', $stats['snapshot_meta']);

        $snapshot = $dashboardService->refreshTenantMetricsSnapshot();
        $this->assertSame('complete', $snapshot['snapshot_status']);
        $this->assertTrue($snapshot['is_available']);
        $this->assertNotNull($snapshot['snapshot_updated_at']);
    }

    public function test_paginate_across_databases_caps_deep_pages_and_returns_empty_beyond_max_page(): void
    {
        $clinic = $this->createClinic('pagination-clinic', '01090000020');
        Patient::create([
            'clinic_id' => $clinic->id,
            'name' => 'مريض 1',
            'phone' => '01090000021',
        ]);

        LengthAwarePaginator::currentPageResolver(fn () => 500);

        $paginator = app(TenantManager::class)->paginateAcrossDatabases(
            fn () => Patient::withoutGlobalScopes()->where('clinic_id', $clinic->id),
            15
        );

        $this->assertCount(0, $paginator->items());
        $this->assertLessThanOrEqual(TenantManager::MAX_CROSS_DB_PAGE * 15, $paginator->total());

        LengthAwarePaginator::currentPageResolver(fn () => 1);
    }

    // -------------------------------------------------------------------------
    // Issue 5: Admin notifications filtered by Spatie permissions on dispatch & read
    // -------------------------------------------------------------------------

    public function test_admin_notifications_respect_spatie_permissions_on_dispatch_and_revocation(): void
    {
        $clinicViewerRole = AdminRole::findOrCreate('clinic_viewer', 'web');
        $clinicViewerRole->syncPermissions([
            Permission::findByName('admin.clinics.view', 'web'),
        ]);

        $limitedAdmin = User::factory()->create([
            'email' => 'limited-admin@example.com',
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);
        $limitedAdmin->assignRole($clinicViewerRole);

        $noRoleAdmin = User::factory()->create([
            'email' => 'norole-admin@example.com',
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $clinic = $this->createClinic('notif-perm-clinic', '01090000030');
        $app = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق الصلاحيات',
            'primary_color' => '#0875D1',
            'status' => 'ready',
        ]);

        $notifService = app(AdminNotificationService::class);
        $notifService->notifyClinicCreated($clinic, except: $this->rootAdmin->id);
        $notifService->notifyAppStatusChanged($app, 'ready', null, except: $this->rootAdmin->id);
        $notifService->notifySubscriptionExpiring($clinic, 3);

        // Roleless admin receives NOTHING
        $this->assertSame(0, $noRoleAdmin->notifications()->count());
        $this->assertSame(0, $notifService->getUnreadCount($noRoleAdmin));

        // clinic_viewer receives ONLY clinic_created (not clinic_app_build or subscription_alert)
        $this->assertSame(1, $limitedAdmin->notifications()->count());
        $this->assertSame('clinic_created', $limitedAdmin->notifications()->first()->data['type']);
        $this->assertSame(1, $notifService->getUnreadCount($limitedAdmin));

        // When permission is revoked, previously received notification is immediately hidden
        $limitedAdmin->syncRoles([]);
        $limitedAdmin->unsetRelation('roles');

        $this->assertSame(0, $notifService->getUnreadCount($limitedAdmin));
        $this->assertCount(0, $notifService->getRecent($limitedAdmin));
        $this->assertSame(0, $notifService->getPaginated($limitedAdmin)->total());
        $this->assertSame(0, $notifService->getStats($limitedAdmin)['total']);
    }
}
