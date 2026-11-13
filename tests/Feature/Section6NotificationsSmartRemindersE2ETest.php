<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\PushNotificationTemplate;
use App\Models\Role;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Modules\Clinic\Models\StoreOrder;
use Modules\Clinic\Models\StoreProduct;
use Modules\Notification\Models\DeviceToken;
use Modules\Notification\Models\MobilePatientNotification;
use Modules\Notification\Services\PushNotificationService;
use Tests\TestCase;

class Section6NotificationsSmartRemindersE2ETest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected ClinicStaff $receptionist;
    protected Role $doctorRole;
    protected Role $receptionRole;
    protected Patient $patient;
    protected Patient $otherPatient;
    protected Clinic $otherClinic;
    protected string $patientToken;
    protected string $doctorToken;
    protected string $receptionistToken;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'broadcasting.default'          => 'null',
            'services.fcm.project_id'       => null,
            'services.fcm.credentials_file' => null,
            'services.fcm.credentials_json' => null,
            'services.fcm.client_email'     => null,
            'services.fcm.private_key'      => null,
            'services.fcm.server_key'       => null,
        ]);

        $this->artisan('migrate', [
            '--path' => 'Modules/Clinic/database/migrations/tenant/2026_10_29_000002_create_clinic_store_tables.php',
        ]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال والتغذية',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء الذكية',
            'doctor_name' => 'د. أحمد سامي',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0284c7',
            'slug' => 'al-shifaa-smart',
            'status' => 'active',
        ]);

        $this->otherClinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة أخرى منفصلة',
            'doctor_name' => 'د. طارق خالد',
            'doctor_phone' => '01033334444',
            'primary_color' => '#10b981',
            'slug' => 'other-clinic-isolated',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع النزهة',
            'phone' => '0226330000',
            'address' => 'شارع عثمان بن عفان، النزهة الجديدة',
            'status' => 'active',
        ]);

        $this->doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب استشاري',
            'is_default' => true,
        ]);

        $this->receptionRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتارية واستقبال',
            'is_default' => false,
        ]);

        $permBroadcast = Permission::firstOrCreate(
            ['key' => 'manage_notifications'],
            ['name' => 'إدارة الإشعارات والتعميمات', 'is_active' => true]
        );
        $permStore = Permission::firstOrCreate(
            ['key' => 'manage_store'],
            ['name' => 'إدارة المتجر والطلبات', 'is_active' => true]
        );

        $this->receptionRole->permissions()->sync([$permBroadcast->id, $permStore->id]);
        $this->doctorRole->permissions()->sync([$permBroadcast->id, $permStore->id]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->doctorRole->id,
            'name' => 'د. أحمد سامي',
            'email' => 'doctor.sami@shifaa.test',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->receptionist = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->receptionRole->id,
            'name' => 'مروة كمال',
            'email' => 'reception@shifaa.test',
            'phone' => '01055556666',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'كريم مجدي',
            'phone' => '01099887711',
            'gender' => 'male',
            'blood_type' => 'O+',
        ]);

        $this->otherPatient = Patient::create([
            'clinic_id' => $this->otherClinic->id,
            'name' => 'ياسر المنشاوي',
            'phone' => '01122334455',
            'gender' => 'male',
            'blood_type' => 'A+',
        ]);

        // Enable clinic-store feature
        $storeFeature = Feature::firstOrCreate(['key' => 'clinic-store'], [
            'name' => 'متجر العيادة',
            'price' => 0,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);
        ClinicFeature::firstOrCreate(
            ['clinic_id' => $this->clinic->id, 'feature_id' => $storeFeature->id],
            ['price' => 0.00, 'is_enabled' => true, 'is_active' => true]
        );

        $this->patientToken = $this->patient->createToken('patient-token', [
            'guard:patient',
            'clinic:' . $this->clinic->id,
        ])->plainTextToken;

        $this->doctorToken = $this->doctor->createToken('doctor-token', [
            'guard:staff',
            'clinic:' . $this->clinic->id,
        ])->plainTextToken;

        $this->receptionistToken = $this->receptionist->createToken('staff-token', [
            'guard:staff',
            'clinic:' . $this->clinic->id,
        ])->plainTextToken;
    }

    public function test_patient_can_register_and_remove_device_token(): void
    {
        $token = 'fcm_patient_device_token_xyz_12345';

        // 1. Register Token
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->postJson('/api/v1/notifications/device-token', [
                'device_token' => $token,
                'platform' => 'android',
            ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
            ]);

        $this->assertDatabaseHas('device_tokens', [
            'tokenable_type' => Patient::class,
            'tokenable_id' => $this->patient->id,
            'token' => $token,
            'platform' => 'android',
        ]);

        // 2. Remove Token
        $deleteResponse = $this->withHeader('Authorization', 'Bearer ' . $this->patientToken)
            ->deleteJson('/api/v1/notifications/device-token', [
                'device_token' => $token,
            ]);

        $deleteResponse->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف توكن الجهاز بنجاح.',
            ]);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => $token,
        ]);
    }

    public function test_staff_can_register_and_remove_device_token(): void
    {
        $token = 'fcm_staff_token_abc_98765';

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->postJson('/api/v1/notifications/device-token', [
                'device_token' => $token,
                'platform' => 'ios',
            ]);

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseHas('device_tokens', [
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id' => $this->doctor->id,
            'token' => $token,
            'platform' => 'ios',
        ]);

        $delResponse = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->deleteJson('/api/v1/notifications/device-token', [
                'device_token' => $token,
            ]);

        $delResponse->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('device_tokens', ['token' => $token]);
    }

    public function test_patient_notification_center_index_and_unread_count(): void
    {
        MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'appointment_attendance_reminder',
            'title' => 'تذكير موعد كشف',
            'message' => 'موعدك غداً الساعة 10:00 ص.',
            'icon' => 'alarm',
            'color' => 'primary',
            'read_at' => null,
        ]);

        MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'store_order_status_update',
            'title' => 'تم تأكيد طلبك',
            'message' => 'طلبك رقم #1001 قيد التجهيز.',
            'icon' => 'local_shipping',
            'color' => 'success',
            'read_at' => now(),
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.notifications'));

        $response->assertOk();
        $response->assertViewHas('unreadCount', 1);
        $response->assertSee('تذكير موعد كشف');
        $response->assertSee('تم تأكيد طلبك');
    }

    public function test_patient_can_mark_notification_as_read(): void
    {
        $notif = MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'general_alert',
            'title' => 'تنبيه صحي عام',
            'message' => 'نصائح وقائية هامة.',
            'read_at' => null,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->postJson(route('mobile.notifications.read', ['notificationId' => $notif->id]));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertNotNull($notif->fresh()->read_at);
    }

    public function test_patient_can_mark_all_notifications_as_read(): void
    {
        MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'alert_1',
            'title' => 'تنبيه 1',
            'message' => 'محتوى 1',
            'read_at' => null,
        ]);

        MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'alert_2',
            'title' => 'تنبيه 2',
            'message' => 'محتوى 2',
            'read_at' => null,
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->postJson(route('mobile.notifications.read-all'));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $unreadCount = MobilePatientNotification::where('patient_id', $this->patient->id)
            ->whereNull('read_at')
            ->count();

        $this->assertSame(0, $unreadCount);
    }

    public function test_patient_can_delete_notification(): void
    {
        $notif = MobilePatientNotification::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'alert_del',
            'title' => 'إشعار للحذف',
            'message' => 'محتوى الإشعار المحذوف',
        ]);

        $response = $this->actingAs($this->patient, 'patient')
            ->deleteJson(route('mobile.notifications.destroy', ['notificationId' => $notif->id]));

        $response->assertOk()
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('mobile_patient_notifications', ['id' => $notif->id]);
    }

    public function test_anti_idor_patient_cannot_access_or_modify_other_patients_notifications(): void
    {
        $foreignNotif = MobilePatientNotification::create([
            'clinic_id' => $this->otherClinic->id,
            'patient_id' => $this->otherPatient->id,
            'type' => 'confidential',
            'title' => 'إشعار سري خاص بمريض آخر',
            'message' => 'بيانات خاصة',
            'read_at' => null,
        ]);

        // Attempt mark read
        $readResponse = $this->actingAs($this->patient, 'patient')
            ->postJson(route('mobile.notifications.read', ['notificationId' => $foreignNotif->id]));
        $readResponse->assertStatus(404);

        // Attempt delete
        $delResponse = $this->actingAs($this->patient, 'patient')
            ->deleteJson(route('mobile.notifications.destroy', ['notificationId' => $foreignNotif->id]));
        $delResponse->assertStatus(404);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'id' => $foreignNotif->id,
            'read_at' => null,
        ]);
    }

    public function test_doctor_notification_hub_actions(): void
    {
        $uuid = \Illuminate\Support\Str::uuid()->toString();

        DB::table('notifications')->insert([
            'id' => $uuid,
            'type' => 'App\Notifications\Staff\NewPatientJoinedNotification',
            'notifiable_type' => ClinicStaff::class,
            'notifiable_id' => $this->doctor->id,
            'data' => json_encode([
                'title' => 'انضمام مريض جديد',
                'body' => 'المريض كريم مجدي قام بمسح QR والانضمام للعيادة.',
                'action_url' => '/mobile/doctor-admin/patient-file?patient_id=' . $this->patient->id,
            ]),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // 1. Hub View
        $viewResponse = $this->actingAs($this->doctor, 'staff')
            ->get(route('mobile.doctor-admin.notifications'));
        $viewResponse->assertOk();

        // 2. Mark Single Read
        $readResponse = $this->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.notifications.read', ['id' => $uuid]));
        $readResponse->assertOk()->assertJson(['success' => true]);

        // 3. Mark All Read
        $allReadResponse = $this->actingAs($this->doctor, 'staff')
            ->postJson(route('mobile.doctor-admin.notifications.read-all'));
        $allReadResponse->assertOk()->assertJson(['success' => true]);

        // 4. Delete Notification
        $delResponse = $this->actingAs($this->doctor, 'staff')
            ->deleteJson(route('mobile.doctor-admin.notifications.destroy', ['id' => $uuid]));
        $delResponse->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseMissing('notifications', ['id' => $uuid]);
    }

    public function test_smart_attendance_reminder_command_dispatches_and_creates_in_app_card(): void
    {
        $tomorrowDate = Carbon::today()->addDay()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => $tomorrowDate,
            'start_time' => '11:00:00',
            'end_time' => '11:30:00',
            'booking_code' => 'BK-ATT-24H',
            'status' => 'confirmed',
            'attendance_reminder_24h_sent_at' => null,
        ]);

        // Run attendance reminder command
        $this->artisan('appointments:send-attendance-reminders', ['--clinic' => $this->clinic->id])
            ->assertExitCode(0);

        // Verify timestamp is updated
        $this->assertNotNull($appointment->fresh()->attendance_reminder_24h_sent_at);

        // Verify in-app card was created
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'appointment_attendance_reminder',
        ]);

        // Idempotency check: Running command again does not produce duplicate
        $notifCount = MobilePatientNotification::where('patient_id', $this->patient->id)
            ->where('type', 'appointment_attendance_reminder')
            ->count();

        $this->artisan('appointments:send-attendance-reminders', ['--clinic' => $this->clinic->id])
            ->assertExitCode(0);

        $this->assertSame($notifCount, MobilePatientNotification::where('patient_id', $this->patient->id)
            ->where('type', 'appointment_attendance_reminder')
            ->count());
    }

    public function test_smart_payment_deadline_reminder_command_creates_in_app_notification(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => Carbon::today()->addDays(2)->format('Y-m-d'),
            'start_time' => '12:00:00',
            'end_time' => '12:30:00',
            'booking_code' => 'BK-PAY-REM',
            'status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_status' => 'pending',
            'payment_deadline_at' => Carbon::now()->addMinutes(90),
            'payment_reminder_sent_at' => null,
        ]);

        $this->artisan('appointments:send-payment-reminders', ['--clinic' => $this->clinic->id])
            ->assertExitCode(0);

        $this->assertNotNull($appointment->fresh()->payment_reminder_sent_at);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'payment_deadline_reminder',
        ]);
    }

    public function test_store_order_flow_notifies_doctor_and_patient(): void
    {
        $product = StoreProduct::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فيتامين د3 للأطفال',
            'price' => 180.00,
            'stock' => 15,
            'is_visible' => true,
        ]);

        // 1. Patient places order
        $order = StoreOrder::create([
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'order_number' => 'ORD-TEST-9988',
            'customer_name' => 'كريم مجدي',
            'customer_phone' => '01099887711',
            'delivery_address' => 'القاهرة، النزهة',
            'subtotal' => 180.00,
            'shipping' => 0.00,
            'total' => 180.00,
            'payment_method' => 'cash_on_delivery',
            'payment_status' => 'unpaid',
            'status' => 'pending',
        ]);

        $pushService = app(PushNotificationService::class);
        $pushService->notifyNewStoreOrder($order);

        // Verify doctor received notification
        $this->assertDatabaseHas('notifications', [
            'notifiable_type' => ClinicStaff::class,
            'notifiable_id' => $this->doctor->id,
            'type' => 'App\Notifications\Staff\NewStoreOrderNotification',
        ]);

        // 2. Doctor updates order status to 'confirmed'
        session(['active_clinic_id' => $this->clinic->id]);
        $doctorAdminHubService = app(\App\Services\Mobile\DoctorAdminHubService::class);
        $updateResult = $doctorAdminHubService->updateOrderStatus('ORD-TEST-9988', 'confirmed');

        $this->assertTrue($updateResult['success']);

        // Verify patient received store order in-app notification
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'store_order_status_update',
            'action_label' => 'تتبع الطلب',
        ]);
    }

    public function test_live_queue_turn_progress_notification(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => Carbon::today()->format('Y-m-d'),
            'start_time' => '14:00:00',
            'end_time' => '14:30:00',
            'booking_code' => 'BK-QUEUE-10',
            'status' => 'confirmed',
            'queue_number' => 5,
        ]);

        $pushService = app(PushNotificationService::class);
        $pushService->notifyQueueTurnProgress($appointment, 5, 1);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'queue_turn_progress',
            'action_label' => 'شاشة الانتظار',
        ]);
    }

    public function test_broadcast_overview_and_dispatch_creates_in_app_and_push_alerts(): void
    {
        // 1. Overview
        $overviewResponse = $this->withHeader('Authorization', 'Bearer ' . $this->receptionistToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/notifications/broadcast');

        $overviewResponse->assertOk()
            ->assertJson([
                'success' => true,
                'clinic' => ['id' => $this->clinic->id],
                'audiences' => [
                    'patients' => ['key' => 'patients', 'count' => 1],
                    'secretary' => ['key' => 'secretary', 'count' => 1],
                ],
            ]);

        // 2. Broadcast to all patients
        $broadcastResponse = $this->withHeader('Authorization', 'Bearer ' . $this->receptionistToken)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/notifications/broadcast', [
                'title' => 'تطعيمات الشتاء متوفرة الآن',
                'description' => 'تعلن العيادة عن توفر مصل الإنفلونزا الموسمية لجميع الأطفال.',
                'target_audience' => 'patients',
            ]);

        $broadcastResponse->assertOk()
            ->assertJson([
                'success' => true,
                'message' => 'تم إرسال الإشعار الجماعي بنجاح.',
            ]);

        // Verify patient received in-app notification
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'clinic_broadcast',
            'title' => 'تطعيمات الشتاء متوفرة الآن',
        ]);
    }

    public function test_push_notification_template_dynamic_interpolation(): void
    {
        PushNotificationTemplate::updateOrCreate(
            ['trigger_key' => 'appointment_reminder_24h'],
            [
                'name' => 'قالب تذكير مخصص',
                'title_template' => 'تذكير موعدك لدى {clinic_name}',
                'body_template' => 'مرحباً {patient_name}، كشفك غداً مع {doctor_name} الساعة {time}.',
                'target_audience' => 'patient',
                'is_active' => true,
            ]
        );

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'doctor_id' => $this->doctor->id,
            'patient_id' => $this->patient->id,
            'appointment_date' => Carbon::today()->addDay()->format('Y-m-d'),
            'start_time' => '16:00:00',
            'end_time' => '16:30:00',
            'booking_code' => 'BK-TPL-TEST',
            'status' => 'confirmed',
        ]);

        $pushService = app(PushNotificationService::class);
        $pushService->notifyUpcomingAppointmentReminder($appointment, 24);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'type' => 'appointment_attendance_reminder',
            'title' => 'تذكير موعدك لدى عيادة الشفاء الذكية',
        ]);
    }
}
