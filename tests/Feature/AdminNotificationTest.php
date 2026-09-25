<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\Specialty;
use App\Models\User;
use App\Services\Admin\AdminNotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

        $this->admin = User::factory()->create([
            'email' => 'superadmin@example.com',
        ]);

        $this->notificationService = app(AdminNotificationService::class);
    }

    /** @test */
    public function notify_clinic_created_dispatches_notification_to_all_admins()
    {
        $specialty = Specialty::create(['name' => 'أسنان', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة النور',
            'doctor_name'   => 'د. أحمد',
            'doctor_phone'  => '01011223344',
            'primary_color' => '#1e3a8a',
            'slug'          => 'al-noor',
            'status'        => 'active',
        ]);

        $this->notificationService->notifyClinicCreated($clinic);

        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => User::class,
            'notifiable_id'   => $this->admin->id,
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
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الشفاء',
            'doctor_name'   => 'د. سمير',
            'doctor_phone'  => '01055667788',
            'primary_color' => '#1e3a8a',
            'slug'          => 'al-shifaa',
            'status'        => 'active',
        ]);

        $app = ClinicApp::create([
            'clinic_id'     => $clinic->id,
            'app_name'      => 'تطبيق الشفاء',
            'primary_color' => '#1e3a8a',
            'status'        => 'ready',
        ]);

        $this->notificationService->notifyAppStatusChanged($app, 'ready');

        $notification = $this->admin->notifications()->first();
        $this->assertNotNull($notification);
        $this->assertEquals('clinic_app_build', $notification->data['type']);
        $this->assertEquals('check_circle', $notification->data['icon']);
        $this->assertEquals('success', $notification->data['color']);
    }

    /** @test */
    public function notify_subscription_expiring_and_expired_creates_alerts()
    {
        $specialty = Specialty::create(['name' => 'باطنة', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الحكمة',
            'doctor_name'   => 'د. طارق',
            'doctor_phone'  => '01099881122',
            'primary_color' => '#1e3a8a',
            'slug'          => 'al-hikma',
            'status'        => 'active',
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
        $admin2 = User::factory()->create(['email' => 'admin2@example.com']);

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

    /** @test */
    public function admin_can_authenticate_private_broadcast_channel()
    {
        $response = $this->actingAs($this->admin, 'web')
            ->post('/broadcasting/auth', [
                'channel_name' => 'private-App.Models.User.' . $this->admin->id,
                'socket_id' => '1234.5678',
            ]);

        $response->assertStatus(200);
    }

    /** @test */
    public function notify_clinic_created_excludes_acting_admin_who_created_it()
    {
        $admin2 = User::factory()->create(['email' => 'otheradmin@example.com']);

        // Acting as admin 1
        $this->actingAs($this->admin, 'web');

        $specialty = Specialty::create(['name' => 'عيون', 'is_active' => true]);
        $clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل',
            'doctor_name'   => 'د. سامي',
            'doctor_phone'  => '01012345678',
            'primary_color' => '#1e3a8a',
            'slug'          => 'al-amal',
            'status'        => 'active',
        ]);

        $this->notificationService->notifyClinicCreated($clinic);

        // Admin 1 (the creator) should NOT receive the notification
        $this->assertEquals(0, $this->admin->notifications()->count());

        // Admin 2 (other admin) SHOULD receive the notification
        $this->assertEquals(1, $admin2->notifications()->count());
        $notification = $admin2->notifications()->first();
        $this->assertEquals('clinic_created', $notification->data['type']);
    }
}
