<?php

namespace Tests\Feature;

use App\Models\ChatConversation;
use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter;
use Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected AdminNotificationService $notificationService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            LocaleSessionRedirect::class,
            LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create([
            'email' => 'superadmin@example.com',
            'is_super_admin' => true,
        ]);

        $this->notificationService = app(AdminNotificationService::class);
    }

    /** @test */
    public function notify_clinic_created_dispatches_notification_to_all_admins()
    {
        $specialty = Specialty::create(['name' => 'أسنان', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النور',
            'doctor_name' => 'د. أحمد',
            'doctor_phone' => '01011223344',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-noor',
            'status' => 'active',
        ]);

        $this->notificationService->notifyClinicCreated($clinic);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id' => $this->admin->id,
        ]);

        $notification = $this->admin->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertEquals('clinic_created', $notification->data['type']);
        $this->assertEquals('تمت إضافة عيادة جديدة', $notification->data['title']);
        $this->assertEquals(1, $this->notificationService->getUnreadCount($this->admin));
    }

    /** @test */
    public function notify_app_status_changed_records_correct_status_info()
    {
        $specialty = Specialty::create(['name' => 'جلدية', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. سمير',
            'doctor_phone' => '01055667788',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-shifaa',
            'status' => 'active',
        ]);

        $app = ClinicApp::create([
            'clinic_id' => $clinic->id,
            'app_name' => 'تطبيق الشفاء',
            'primary_color' => '#1e3a8a',
            'status' => 'ready',
        ]);

        $this->notificationService->notifyAppStatusChanged($app, 'ready');

        $notification = $this->admin->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertEquals('clinic_app_build', $notification->data['type']);
        $this->assertEquals('check_circle', $notification->data['icon']);
        $this->assertEquals('success', $notification->data['color']);
        $this->assertEquals(
            route('admin.clinic-apps.show', ['clinic_app' => $app, 'clinic_id' => $clinic->id]),
            $notification->data['url']
        );
        $this->assertStringContainsString("clinic_id={$clinic->id}", $notification->data['url']);
    }

    /** @test */
    public function notify_subscription_expiring_and_expired_creates_alerts()
    {
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الحكمة',
            'doctor_name' => 'د. طارق',
            'doctor_phone' => '01099881122',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-hikma',
            'status' => 'active',
        ]);

        $this->notificationService->notifySubscriptionExpiring($clinic, 3);
        $this->notificationService->notifySubscriptionExpired($clinic);

        $this->assertEquals(2, $this->admin->unreadNotifications()->count());

        $notifications = $this->admin->notifications()->get();
        $types = $notifications->pluck('data.type')->unique()->toArray();
        $this->assertEquals(['subscription_alert'], $types);
    }

    /** @test */
    public function admin_can_view_notifications_index_page()
    {
        $this->notificationService->sendToAdmins('تنبيه تجريبي', 'محتوى تجريبي للإشعار');

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.notifications.index'));

        $response->assertStatus(200);
        $response->assertSee(__('notifications.notifications'));
        $response->assertSee('تنبيه تجريبي');
    }

    /** @test */
    public function admin_can_fetch_unread_count_via_json()
    {
        $this->notificationService->sendToAdmins('إشعار 1', 'نص 1');
        $this->notificationService->sendToAdmins('إشعار 2', 'نص 2');

        $response = $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.notifications.unread-count'));

        $response->assertStatus(200);
        $response->assertJson([
            'unread_count' => 2,
        ]);
    }

    /** @test */
    public function admin_can_mark_notification_as_read()
    {
        $this->notificationService->sendToAdmins('إشعار للقراءة', 'سيتم تحويله لمقروء');
        $notification = $this->admin->unreadNotifications()->first();

        $response = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.notifications.mark-read', $notification->id));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertEquals(0, $this->admin->unreadNotifications()->count());
    }

    /** @test */
    public function admin_can_mark_all_notifications_as_read()
    {
        $this->notificationService->sendToAdmins('إشعار أ', 'نص');
        $this->notificationService->sendToAdmins('إشعار ب', 'نص');

        $this->assertEquals(2, $this->admin->unreadNotifications()->count());

        $response = $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.notifications.mark-all-read'));

        $response->assertStatus(200);
        $response->assertJson(['success' => true, 'count' => 2]);

        $this->assertEquals(0, $this->admin->unreadNotifications()->count());
    }

    /** @test */
    public function admin_can_delete_notification()
    {
        $this->notificationService->sendToAdmins('إشعار للحذف', 'نص');
        $notification = $this->admin->notifications()->first();

        $response = $this->actingAs($this->admin, 'web')
            ->deleteJson(route('admin.notifications.destroy', $notification->id));

        $response->assertStatus(200);
        $response->assertJson(['success' => true]);

        $this->assertEquals(0, $this->admin->notifications()->count());
    }

    /** @test */
    public function reading_notification_by_one_admin_does_not_affect_other_admins()
    {
        $admin2 = User::factory()->rootAdmin()->create(['email' => 'admin2@example.com', 'is_super_admin' => true]);

        $this->notificationService->sendToAdmins('إشعار مشترك للأدمنز', 'نص');

        // Both admins received the notification as unread
        $this->assertEquals(1, $this->admin->unreadNotifications()->count());
        $this->assertEquals(1, $admin2->unreadNotifications()->count());

        // Admin 1 reads the notification
        $notifAdmin1 = $this->admin->unreadNotifications()->first();
        $this->notificationService->markAsRead($this->admin, $notifAdmin1->id);

        // Assert Admin 1 has 0 unread, while Admin 2 STILL has 1 unread!
        $this->assertEquals(0, $this->admin->unreadNotifications()->count());
        $this->assertEquals(1, $admin2->unreadNotifications()->count());
    }

    private function enableReverbBroadcasterForAuthTests(): void
    {
        config([
            'broadcasting.default' => 'reverb',
            'broadcasting.connections.reverb.key' => 'test-reverb-key',
            'broadcasting.connections.reverb.secret' => 'test-reverb-secret',
            'broadcasting.connections.reverb.app_id' => 'test-reverb-app',
        ]);

        Broadcast::forgetDrivers();
        require base_path('routes/channels.php');
    }

    /** @test */
    public function admin_can_authenticate_private_broadcast_channel()
    {
        $this->enableReverbBroadcasterForAuthTests();

        $response = $this->actingAs($this->admin, 'web')
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$this->admin->id,
                'socket_id' => '1234.5678',
            ]);

        $response->assertStatus(200);
        $response->assertJsonStructure(['auth']);
    }

    /** @test */
    public function notify_clinic_created_excludes_acting_admin_who_created_it()
    {
        $admin2 = User::factory()->rootAdmin()->create(['email' => 'otheradmin@example.com', 'is_super_admin' => true]);

        // Acting as admin 1
        $this->actingAs($this->admin, 'web');

        $specialty = Specialty::create(['name' => 'عيون', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل',
            'doctor_name' => 'د. سامي',
            'doctor_phone' => '01012345678',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-amal',
            'status' => 'active',
        ]);

        $this->notificationService->notifyClinicCreated($clinic);

        // Admin 1 (the creator) should NOT receive the notification
        $this->assertEquals(0, $this->admin->notifications()->count());

        // Admin 2 (other admin) SHOULD receive the notification
        $this->assertEquals(1, $admin2->notifications()->count());
        $notification = $admin2->notifications()->first();
        $this->assertEquals('clinic_created', $notification->data['type']);
    }

    public function test_send_to_admins_excludes_non_super_admins_and_suspended_super_admins(): void
    {
        $regularUser = User::factory()->create([
            'email' => 'regular@example.com',
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'email' => 'suspended.admin@example.com',
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        $this->notificationService->sendToAdmins('تنبيه إداري سري', 'تفاصيل مالية وإدارية');

        $this->assertEquals(1, $this->admin->notifications()->count());
        $this->assertEquals(0, $regularUser->notifications()->count());
        $this->assertEquals(0, $suspendedAdmin->notifications()->count());
    }

    public function test_non_super_admin_and_suspended_admin_cannot_authenticate_admin_broadcast_channel(): void
    {
        $this->enableReverbBroadcasterForAuthTests();

        $otherAdmin = User::factory()->rootAdmin()->create([
            'email' => 'other.super@example.com',
            'is_super_admin' => true,
            'is_suspended' => false,
        ]);

        $regularUser = User::factory()->create([
            'email' => 'regular.channel@example.com',
            'is_super_admin' => false,
            'is_suspended' => false,
        ]);

        $suspendedAdmin = User::factory()->rootAdmin()->create([
            'email' => 'suspended.channel@example.com',
            'is_super_admin' => true,
            'is_suspended' => true,
        ]);

        // Active super admin cannot subscribe to another super admin's channel
        $this->app['auth']->forgetGuards();
        $this->actingAs($this->admin, 'web')
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$otherAdmin->id,
                'socket_id' => '1234.5678',
            ])
            ->assertStatus(403);

        // Non-super-admin User cannot subscribe to their own or an admin's User channel
        $this->app['auth']->forgetGuards();
        $this->actingAs($regularUser, 'web')
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$regularUser->id,
                'socket_id' => '1234.5678',
            ])
            ->assertStatus(403);

        $this->app['auth']->forgetGuards();
        $this->actingAs($regularUser, 'web')
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$this->admin->id,
                'socket_id' => '1234.5678',
            ])
            ->assertStatus(403);

        // Suspended super admin cannot subscribe to their own User channel
        $this->app['auth']->forgetGuards();
        $this->actingAs($suspendedAdmin, 'web')
            ->postJson('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$suspendedAdmin->id,
                'socket_id' => '1234.5678',
            ])
            ->assertStatus(403);
    }

    public function test_patient_and_clinic_staff_with_matching_id_cannot_subscribe_to_admin_channel(): void
    {
        $this->enableReverbBroadcasterForAuthTests();

        $this->artisan('migrate', [
            '--path' => 'database/migrations/tenant',
            '--force' => true,
        ]);

        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الرحمة',
            'doctor_name' => 'د. كريم',
            'doctor_phone' => '01044445555',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-rahma',
            'status' => 'active',
        ]);

        // Force matching primary IDs with $this->admin->id (typically 1) to simulate ID collision attack
        $patient = Patient::create([
            'id' => $this->admin->id,
            'clinic_id' => $clinic->id,
            'name' => 'مريض مهاجم',
            'phone' => '01099990001',
            'status' => 'active',
        ]);

        $role = Role::create([
            'clinic_id' => $clinic->id,
            'name' => 'Doctor',
            'key' => 'doctor',
            'is_system' => true,
        ]);

        $staff = ClinicStaff::create([
            'id' => $this->admin->id,
            'clinic_id' => $clinic->id,
            'role_id' => $role->id,
            'name' => 'موظف مهاجم',
            'email' => 'staff.attacker@example.com',
            'phone' => '01099990002',
            'password' => Hash::make('secret123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $patientToken = $patient->createToken('patient-token', ['clinic:'.$clinic->id])->plainTextToken;
        $staffToken = $staff->createToken('staff-token', ['guard:clinic_staff', 'clinic:'.$clinic->id])->plainTextToken;

        // Patient with matching ID cannot authenticate on App.Models.User.{admin_id}
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$patientToken)
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$this->admin->id,
                'socket_id' => '1234.5678',
            ])
            ->assertStatus(403);

        // ClinicStaff with matching ID cannot authenticate on App.Models.User.{admin_id}
        $this->app['auth']->forgetGuards();
        $this->withHeader('Authorization', 'Bearer '.$staffToken)
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.'.$this->admin->id,
                'socket_id' => '1234.5678',
            ])
            ->assertStatus(403);

        // Legitimate patient chat channel authentication via Sanctum still succeeds
        $conversation = ChatConversation::create([
            'clinic_id' => $clinic->id,
            'patient_id' => $patient->id,
        ]);

        $this->app['auth']->forgetGuards();
        Sanctum::actingAs($patient, ['clinic:'.$clinic->id]);
        $this->post('/broadcasting/auth', [
            'channel_name' => 'private-clinic.'.$clinic->id.'.chat.'.$conversation->id,
            'socket_id' => '1234.5678',
        ])
            ->assertStatus(200);
    }

    public function test_get_request_to_notification_read_endpoint_does_not_change_read_state(): void
    {
        $this->notificationService->sendToAdmins('تنبيه GET', 'لا يجب تغييره عبر GET', route('admin.dashboard'));
        $notification = $this->admin->unreadNotifications()->first();

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.notifications.mark-read', $notification->id));

        $response->assertStatus(405);
        $this->assertNull($notification->fresh()->read_at);
    }

    public function test_notifications_views_use_post_forms_instead_of_get_links_for_marking_read(): void
    {
        $this->notificationService->sendToAdmins('تنبيه بالواجهة', 'اختبار أزرار الإشعار', route('admin.dashboard'));
        $notification = $this->admin->unreadNotifications()->first();
        $markReadUrl = route('admin.notifications.mark-read', $notification->id);

        $response = $this->actingAs($this->admin, 'web')
            ->get(route('admin.notifications.index'));

        $response->assertStatus(200);
        $response->assertSee('action="'.$markReadUrl.'" method="POST"', false);
        $response->assertDontSee('<a href="'.$markReadUrl.'"', false);

        $unreadResponse = $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.notifications.unread-count'));

        $unreadResponse->assertStatus(200);
        $unreadResponse->assertJsonPath('recent.0.url', $markReadUrl);
        $unreadResponse->assertJsonPath('recent.0.target_url', route('admin.dashboard'));
    }

    public function test_mark_read_allows_valid_internal_urls_and_local_paths(): void
    {
        $this->notificationService->sendToAdmins('رابط داخلي كامل', 'نص', route('admin.dashboard'));
        $fullInternal = $this->admin->unreadNotifications()->where('data->title', 'رابط داخلي كامل')->first();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.notifications.mark-read', $fullInternal->id))
            ->assertRedirect(route('admin.dashboard'));

        $this->assertNotNull($fullInternal->fresh()->read_at);

        $this->notificationService->sendToAdmins('مسار محلي', 'نص', '/admin/clinics?status=active#list');
        $relativePath = $this->admin->unreadNotifications()->where('data->title', 'مسار محلي')->first();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.notifications.mark-read', $relativePath->id))
            ->assertRedirect('/admin/clinics?status=active#list');

        $this->assertNotNull($relativePath->fresh()->read_at);
    }

    public function test_mark_read_blocks_open_redirect_vectors_and_falls_back_safely(): void
    {
        $maliciousUrls = [
            'https://evil.example.com/phishing',
            'http://attacker.test/login',
            '//evil.example.com/steal',
            '///evil.example.com/steal',
            '/\evil.example.com',
            '\\\\evil.example.com',
            'https://localhost@evil.example.com/admin',
            'javascript:alert(1)',
            'data:text/html,<script>alert(1)</script>',
            "https://localhost/admin\r\nLocation: https://evil.example.com",
            'http://localhost:9999/admin/clinics',
            '',
            '   ',
        ];

        $fallbackUrl = route('admin.notifications.index');

        foreach ($maliciousUrls as $index => $badUrl) {
            $title = "تنبيه خبيث {$index}";
            $this->notificationService->sendToAdmins($title, 'اختبار تحويل', $badUrl);
            $notification = $this->admin->unreadNotifications()->where('data->title', $title)->first();

            $this->actingAs($this->admin, 'web')
                ->post(route('admin.notifications.mark-read', $notification->id))
                ->assertRedirect($fallbackUrl);

            $this->assertNotNull($notification->fresh()->read_at);
        }

        // Verify JSON endpoint also exposes only sanitized redirect_url
        $this->notificationService->sendToAdmins('تنبيه JSON خبيث', 'اختبار', 'https://evil.example.com/phish');
        $jsonNotification = $this->admin->unreadNotifications()->where('data->title', 'تنبيه JSON خبيث')->first();

        $this->actingAs($this->admin, 'web')
            ->postJson(route('admin.notifications.mark-read', $jsonNotification->id))
            ->assertStatus(200)
            ->assertJson([
                'success' => true,
                'redirect_url' => $fallbackUrl,
            ]);

        // Verify unreadCount sanitizes target_url as well
        $this->notificationService->sendToAdmins('تنبيه غير مقروء خبيث', 'اختبار', '//evil.example.com');
        $this->actingAs($this->admin, 'web')
            ->getJson(route('admin.notifications.unread-count'))
            ->assertStatus(200)
            ->assertJsonPath('recent.0.target_url', $fallbackUrl);
    }

    public function test_admin_cannot_mark_another_admins_notification_as_read_via_post_route(): void
    {
        $admin2 = User::factory()->rootAdmin()->create([
            'email' => 'second.admin@example.com',
            'is_super_admin' => true,
        ]);

        $this->notificationService->sendToAdmins('إشعار خاص', 'نص');
        $admin2Notification = $admin2->unreadNotifications()->first();

        $this->actingAs($this->admin, 'web')
            ->post(route('admin.notifications.mark-read', $admin2Notification->id))
            ->assertRedirect(route('admin.notifications.index'));

        $this->assertNull($admin2Notification->fresh()->read_at);
    }

    public function test_check_expiring_subscriptions_dispatches_daily_sms_and_notifications_to_doctor_and_admins(): void
    {
        $clinic = Clinic::factory()->create([
            'name' => 'عيادة الاشتراك التجريبي',
            'slug' => 'sub-expiry-test-clinic',
            'doctor_name' => 'د. أحمد',
            'doctor_phone' => '01099887766',
            'status' => 'active',
            'app_type' => 'workspace',
        ]);

        $doctor = \Modules\Clinic\Models\ClinicStaff::factory()->create([
            'clinic_id' => $clinic->id,
            'name' => 'د. أحمد',
            'phone' => '01099887766',
            'password' => bcrypt('Secret1234!'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        \App\Models\ClinicBilling::create([
            'clinic_id' => $clinic->id,
            'type' => 'subscription',
            'amount' => 1000,
            'status' => 'paid',
            'starts_at' => now()->subMonth(),
            'ends_at' => now()->addDays(2),
        ]);

        $this->mock(\Modules\Auth\Services\OtpSenderService::class, function ($mock) {
            $mock->shouldReceive('sendMessage')
                ->once()
                ->withArgs(function (string $phone, string $message, string $channel): bool {
                    return $phone === '01099887766' && $channel === 'sms' && str_contains($message, 'عيادة الاشتراك التجريبي');
                })
                ->andReturn(true);
        });

        $this->mock(\Modules\Notification\Services\PushNotificationService::class, function ($mock) use ($doctor) {
            $mock->shouldReceive('sendToUser')
                ->twice()
                ->withArgs(function ($user, string $title, string $body, array $data) use ($doctor): bool {
                    return (int) $user->id === (int) $doctor->id && ($data['type'] ?? null) === 'subscription_alert';
                })
                ->andReturn(true);
        });

        // Day 1: sends 1 SMS + Admin & Doctor notifications
        app(\Modules\Payment\Services\BillingService::class)->checkExpiringSubscriptions();

        $this->assertEquals(1, $doctor->fresh()->unreadNotifications()->count());

        // Day 2: does NOT resend SMS, but continues sending daily notifications
        \Carbon\Carbon::setTestNow(now()->addDay());
        try {
            app(\Modules\Payment\Services\BillingService::class)->checkExpiringSubscriptions();
        } finally {
            \Carbon\Carbon::setTestNow();
        }

        $this->assertGreaterThanOrEqual(2, $this->admin->fresh()->unreadNotifications()->count());
        $this->assertEquals(2, $doctor->fresh()->unreadNotifications()->count());
    }
}
