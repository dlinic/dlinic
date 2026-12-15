<?php

namespace Tests\Feature;

use App\Events\Chat\MessageSent;
use App\Events\Chat\MessagesRead;
use Modules\Appointment\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Services\Booking\AppointmentService;
use App\Services\Chat\ChatService;
use App\Services\PushNotificationService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PushNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected ClinicStaff $doctor;
    protected ClinicStaff $receptionist;
    protected Patient $patient1;
    protected Patient $patient2;
    protected string $patient1Token;
    protected string $doctorToken;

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

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمل التخصصية',
            'doctor_name' => 'د. محمود حسن',
            'doctor_phone' => '01099887766',
            'primary_color' => '#1e3a8a',
            'slug' => 'al-amal',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المعادي',
            'phone' => '0225110000',
            'address' => 'شارع 9 المعادي، القاهرة',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $receptionRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'موظف استقبال',
            'is_default' => false,
        ]);

        $permAppointments = Permission::firstOrCreate(
            ['key' => 'manage_appointments'],
            ['name' => 'إدارة المواعيد', 'is_active' => true]
        );
        $permChat = Permission::firstOrCreate(
            ['key' => 'manage_chat'],
            ['name' => 'إدارة المحادثات', 'is_active' => true]
        );
        $permConfirm = Permission::firstOrCreate(
            ['key' => 'confirm_appointments'],
            ['name' => 'تأكيد وإلغاء المواعيد', 'is_active' => true]
        );

        $receptionRole->permissions()->sync([
            $permAppointments->id,
            $permChat->id,
            $permConfirm->id,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. محمود حسن',
            'phone' => '01099887766',
            'password' => bcrypt('Password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->receptionist = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $receptionRole->id,
            'name' => 'سارة موظفة الاستقبال',
            'phone' => '01011223344',
            'password' => bcrypt('Password123'),
            'staff_type' => 'nurse',
            'is_active' => true,
        ]);

        $this->patient1 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'علي إبراهيم',
            'phone' => '01122334455',
            'password' => bcrypt('Password123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient2 = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مريم خالد',
            'phone' => '01223344556',
            'password' => bcrypt('Password123'),
            'phone_verified_at' => now(),
        ]);

        $this->patient1Token = $this->patient1->createToken('test', [
            'guard:patient',
            'clinic:' . $this->clinic->id,
        ])->plainTextToken;

        $this->doctorToken = $this->doctor->createToken('test', [
            'guard:staff',
            'clinic:' . $this->clinic->id,
        ])->plainTextToken;
    }

    /** @test */
    public function patient_can_register_device_token()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/auth/device-token', [
                'device_token' => 'fcm_token_patient_123',
                'platform'     => 'android',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
            ]);

        $this->assertDatabaseHas('device_tokens', [
            'token'          => 'fcm_token_patient_123',
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'platform'       => 'android',
        ]);
    }

    /** @test */
    public function staff_can_register_device_token()
    {
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->postJson('/api/v1/auth/device-token', [
                'device_token' => 'fcm_token_doctor_456',
                'platform'     => 'ios',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
            ]);

        $this->assertDatabaseHas('device_tokens', [
            'token'          => 'fcm_token_doctor_456',
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id'   => $this->doctor->id,
            'platform'       => 'ios',
        ]);
    }

    /** @test */
    public function user_can_remove_device_token()
    {
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'token_to_remove',
            'platform'       => 'android',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->deleteJson('/api/v1/auth/device-token', [
                'device_token' => 'token_to_remove',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف توكن الجهاز بنجاح.',
            ]);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => 'token_to_remove',
        ]);
    }

    /** @test */
    public function logout_removes_device_token_when_provided()
    {
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'token_logout_test',
            'platform'       => 'android',
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/auth/logout', [
                'device_token' => 'token_logout_test',
            ]);

        $response->assertStatus(200);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => 'token_logout_test',
        ]);
    }

    /** @test */
    public function push_service_logs_payload_gracefully_when_fcm_key_is_not_set()
    {
        config(['services.fcm.server_key' => null]);

        $pushService = app(PushNotificationService::class);

        $sent = $pushService->send(
            ['dummy_token_1', 'dummy_token_2'],
            'عنوان تجريبي',
            'نص الإشعار التجريبي',
            ['key' => 'value']
        );

        $this->assertTrue($sent);
    }

    /** @test */
    public function push_service_dispatches_http_to_firebase_when_key_is_configured()
    {
        config(['services.fcm.server_key' => 'fake_server_key_12345']);

        Http::fake([
            'https://fcm.googleapis.com/fcm/send' => Http::response(['success' => 1, 'failure' => 0, 'results' => [['message_id' => 'provider-message-1']]], 200),
        ]);

        $pushService = app(PushNotificationService::class);

        $sent = $pushService->send(
            ['fcm_token_abc'],
            'عنوان الإشعار',
            'نص الإشعار'
        );

        $this->assertTrue($sent);

        Http::assertSent(function ($request) {
            return $request->url() === 'https://fcm.googleapis.com/fcm/send' &&
                $request->hasHeader('Authorization', 'key=fake_server_key_12345') &&
                $request['registration_ids'] === ['fcm_token_abc'] &&
                $request['notification']['title'] === 'عنوان الإشعار';
        });
    }

    /** @test */
    public function push_service_dispatches_http_v1_and_cleans_up_unregistered_tokens()
    {
        config([
            'services.fcm.project_id' => 'my-test-project',
            'services.fcm.client_email' => 'firebase-test@my-test-project.iam.gserviceaccount.com',
            'services.fcm.server_key' => null,
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'invalid_token_xyz',
            'platform'       => 'android',
        ]);

        Http::fake([
            'https://fcm.googleapis.com/v1/projects/my-test-project/messages:send' => Http::response([
                'error' => [
                    'code'    => 404,
                    'message' => 'Requested entity was not found.',
                    'status'  => 'NOT_FOUND',
                    'details' => [
                        [
                            '@type'     => 'type.googleapis.com/google.firebase.fcm.v1.FcmError',
                            'errorCode' => 'UNREGISTERED',
                        ],
                    ],
                ],
            ], 404),
        ]);

        $pushService = $this->getMockBuilder(PushNotificationService::class)
            ->onlyMethods(['getAccessToken', 'getCredentials'])
            ->getMock();

        $pushService->method('getAccessToken')->willReturn('mock_oauth2_access_token_abc123');
        $pushService->method('getCredentials')->willReturn([
            'project_id'   => 'my-test-project',
            'client_email' => 'firebase-test@my-test-project.iam.gserviceaccount.com',
        ]);

        $sent = $pushService->send(
            ['invalid_token_xyz'],
            'عنوان v1',
            'نص v1',
            ['clinic_id' => 1]
        );

        // Assert request was made to v1 endpoint with Bearer token
        Http::assertSent(function ($request) {
            return $request->url() === 'https://fcm.googleapis.com/v1/projects/my-test-project/messages:send' &&
                $request->hasHeader('Authorization', 'Bearer mock_oauth2_access_token_abc123') &&
                $request['message']['token'] === 'invalid_token_xyz' &&
                $request['message']['notification']['title'] === 'عنوان v1' &&
                $request['message']['data']['clinic_id'] === '1';
        });

        // Assert dead token was removed from DB
        $this->assertDatabaseMissing('device_tokens', [
            'token' => 'invalid_token_xyz',
        ]);
    }

    /** @test */
    public function confirming_appointment_sends_operational_push_notification_with_branch_and_time()
    {
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'patient1_device_token',
            'platform'       => 'android',
        ]);

        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time'       => '14:30:00',
            'end_time'         => '15:00:00',
            'status'           => 'pending',
        ]);

        $pushMock = $this->createMock(PushNotificationService::class);
        $pushMock->expects($this->once())
            ->method('notifyAppointmentConfirmed')
            ->with($this->callback(function (Appointment $appt) use ($appointment) {
                return $appt->id === $appointment->id &&
                    $appt->status === 'confirmed';
            }));

        $service = new AppointmentService($pushMock);
        $result = $service->confirmAppointment($appointment->id, $this->doctor);

        $this->assertTrue($result['success']);
        $this->assertEquals('confirmed', $appointment->fresh()->status);
    }

    /** @test */
    public function canceling_day_sends_push_notification_to_all_affected_patients()
    {
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'p1_token',
            'platform'       => 'android',
        ]);
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient2->id,
            'token'          => 'p2_token',
            'platform'       => 'ios',
        ]);

        $targetDate = Carbon::tomorrow()->format('Y-m-d');

        Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $targetDate,
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'confirmed',
        ]);

        Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient2->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $targetDate,
            'start_time'       => '11:00:00',
            'end_time'         => '11:30:00',
            'status'           => 'pending',
        ]);

        $pushMock = $this->createMock(PushNotificationService::class);
        $pushMock->expects($this->once())
            ->method('notifyDayCancelled')
            ->with(
                $this->callback(fn ($b) => $b->id === $this->branch->id),
                $targetDate,
                $this->callback(fn ($appts) => count($appts) === 2)
            );

        $service = new AppointmentService($pushMock);
        $result = $service->cancelDay($this->branch->id, $targetDate, $this->doctor, true);

        $this->assertTrue($result['success']);
        $this->assertEquals(2, $result['affected_count']);
    }

    /** @test */
    public function rejecting_appointment_sends_push_notification_to_patient()
    {
        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time'       => '10:00:00',
            'end_time'         => '10:30:00',
            'status'           => 'pending',
        ]);

        $pushMock = $this->createMock(PushNotificationService::class);
        $pushMock->expects($this->once())
            ->method('notifyAppointmentRejected')
            ->with(
                $this->callback(fn ($appt) => $appt->id === $appointment->id),
                'عذراً، الطبيب في مؤتمر طبي'
            );

        $service = new AppointmentService($pushMock);
        $result = $service->rejectAppointment($appointment->id, $this->doctor, 'عذراً، الطبيب في مؤتمر طبي');

        $this->assertTrue($result['success']);
        $this->assertEquals('rejected', $appointment->fresh()->status);
    }

    /** @test */
    public function chat_message_triggers_push_notification()
    {
        Event::fake([MessageSent::class, MessagesRead::class]);

        $chatService = app(ChatService::class);
        $conversation = $chatService->getOrCreateConversation($this->patient1->id, $this->clinic->id);

        DeviceToken::create([
            'tokenable_type' => ClinicStaff::class,
            'tokenable_id'   => $this->receptionist->id,
            'token'          => 'receptionist_fcm_token',
            'platform'       => 'android',
        ]);

        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'patient_fcm_token',
            'platform'       => 'ios',
        ]);

        config(['services.fcm.server_key' => 'dummy_fcm_key']);

        Http::fake([
            'https://fcm.googleapis.com/fcm/send' => Http::response(['success' => 1], 200),
        ]);

        // 1. Patient sends message -> staff notified
        $chatService->sendMessage($conversation, $this->patient1, 'السلام عليكم، هل الطبيب متواجد؟');

        Http::assertSent(function ($request) {
            return in_array('receptionist_fcm_token', $request['registration_ids']) &&
                str_contains($request['notification']['title'], 'رسالة جديدة من');
        });

        // 2. Staff sends reply -> patient notified
        $chatService->sendMessage($conversation, $this->receptionist, 'وعليكم السلام، نعم الطبيب متواجد حالياً.');

        Http::assertSent(function ($request) {
            return in_array('patient_fcm_token', $request['registration_ids']) &&
                str_contains($request['notification']['title'], 'رسالة جديدة من');
        });
    }

    /** @test */
    public function push_service_extracts_correct_payload_for_confirmed_appointment()
    {
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'patient_token_confirmed_check',
            'platform'       => 'android',
        ]);

        config(['services.fcm.server_key' => 'test_fcm_key']);

        Http::fake([
            'https://fcm.googleapis.com/fcm/send' => Http::response(['success' => 1], 200),
        ]);

        $tomorrow = Carbon::tomorrow()->format('Y-m-d');

        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => $tomorrow,
            'start_time'       => '16:00:00',
            'end_time'         => '16:30:00',
            'status'           => 'confirmed',
        ]);

        $pushService = app(PushNotificationService::class);
        $pushService->notifyAppointmentConfirmed($appointment->load(['clinic', 'branch', 'patient']));

        Http::assertSent(function ($request) use ($tomorrow, $appointment) {
            $body = $request['notification']['body'];
            $data = $request['data'];

            return in_array('patient_token_confirmed_check', $request['registration_ids']) &&
                str_contains($body, 'تم تأكيد حجز موعدك بنجاح') &&
                str_contains($body, $tomorrow) &&
                str_contains($body, 'فرع المعادي') &&
                str_contains($body, 'شارع 9 المعادي') &&
                $data['type'] === 'appointment_confirmed' &&
                $data['booking_code'] === $appointment->booking_code;
        });
    }

    /** @test */
    public function notifications_module_endpoints_register_and_remove_device_token()
    {
        // 1. Register token via Notification module endpoint
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/notifications/device-token', [
                'device_token' => 'module_notif_token_123',
                'platform'     => 'android',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل توكن الجهاز للإشعارات بنجاح.',
            ]);

        $this->assertDatabaseHas('device_tokens', [
            'token'          => 'module_notif_token_123',
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
        ]);

        // 2. Remove token via Notification module endpoint
        $delResponse = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->deleteJson('/api/v1/notifications/device-token', [
                'device_token' => 'module_notif_token_123',
            ]);

        $delResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف توكن الجهاز بنجاح.',
            ]);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => 'module_notif_token_123',
        ]);
    }

    /** @test */
    public function staff_can_broadcast_notification_to_patients()
    {
        DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id'   => $this->patient1->id,
            'token'          => 'patient_broadcast_token_1',
            'platform'       => 'android',
        ]);

        config(['services.fcm.server_key' => 'broadcast_key']);

        Http::fake([
            'https://fcm.googleapis.com/fcm/send' => Http::response(['success' => 1], 200),
        ]);

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->doctorToken)
            ->postJson('/api/v1/notifications/broadcast', [
                'title' => 'تنبيه صحي هام',
                'body'  => 'يرجى مراجعة العيادة للكشف الدوري.',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم إرسال الإشعار الجماعي بنجاح.',
            ]);

        Http::assertSent(function ($request) {
            return in_array('patient_broadcast_token_1', $request['registration_ids']) &&
                $request['notification']['title'] === 'تنبيه صحي هام';
        });
    }
    /** @test */
    public function patient_cannot_broadcast_notification_to_patients()
    {
        Http::fake();

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->patient1Token)
            ->postJson('/api/v1/notifications/broadcast', [
                'title' => 'Unauthorized attempt',
                'body' => 'This request must be rejected.',
            ]);

        $response->assertStatus(403);
        Http::assertNothingSent();
    }

    public function test_a_push_sent_during_a_web_request_goes_to_the_notifications_queue(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        Http::fake();
        \Modules\Notification\Services\PushNotificationService::$sendInBackground = true;
        try {
            $sent = app(PushNotificationService::class)->send(['token-a', 'token-b', 'token-a'], 'عنوان', 'نص', ['type' => 'test']);
        } finally {
            \Modules\Notification\Services\PushNotificationService::$sendInBackground = null;
        }

        $this->assertTrue($sent);
        Http::assertNothingSent();
        \Illuminate\Support\Facades\Queue::assertPushedOn(\App\Support\Queues::NOTIFICATIONS, \App\Jobs\DeliverPushNotificationJob::class,
            fn ($job) => $job->tokens === ['token-a', 'token-b'] && $job->title === 'عنوان' && $job->data === ['type' => 'test']);
    }

    public function test_the_background_job_sends_the_push_to_firebase_directly(): void
    {
        Http::fake(['*' => Http::response(['name' => 'projects/x/messages/1'], 200)]);
        config(['services.fcm.server_key' => 'legacy-test-key']);
        \Modules\Notification\Services\PushNotificationService::$sendInBackground = true; // ignored inside the job
        try {
            (new \App\Jobs\DeliverPushNotificationJob(['token-a'], 'عنوان', 'نص'))->handle(
                app(\Modules\Notification\Services\PushNotificationService::class),
                app(\App\Services\Tenancy\TenantManager::class)
            );
        } finally {
            \Modules\Notification\Services\PushNotificationService::$sendInBackground = null;
        }

        Http::assertSent(fn ($request) => str_contains($request->url(), 'fcm'));
    }

    public function test_relative_firebase_credentials_path_resolves_from_project_root_in_any_working_directory(): void
    {
        $relative = 'storage/framework/testing/fcm-'.uniqid().'.json';
        $absolute = base_path($relative);
        @mkdir(dirname($absolute), 0755, true);
        file_put_contents($absolute, json_encode([
            'project_id' => 'demo-project',
            'client_email' => 'push@demo-project.iam.gserviceaccount.com',
            'private_key' => "-----BEGIN PRIVATE KEY-----\nfake\n-----END PRIVATE KEY-----\n",
        ]));
        config([
            'services.fcm.credentials_json' => null,
            'services.fcm.credentials_file' => $relative,
            'services.fcm.client_email' => null,
            'services.fcm.private_key' => null,
        ]);

        // PHP-FPM serves from public/, not the project root.
        $originalCwd = getcwd();
        chdir(public_path());
        try {
            $credentials = app(PushNotificationService::class)->getCredentials();
        } finally {
            chdir($originalCwd);
            @unlink($absolute);
        }

        $this->assertSame('demo-project', $credentials['project_id'] ?? null);
    }

    public function test_booking_updates_are_saved_to_patient_notifications_even_without_a_device(): void
    {
        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time'       => '16:00:00',
            'end_time'         => '16:30:00',
            'status'           => 'confirmed',
        ]);
        $appointment->load(['clinic', 'branch', 'patient']);

        $push = app(PushNotificationService::class);
        $push->notifyAppointmentConfirmed($appointment);
        $push->notifyAppointmentRejected($appointment, 'سبب تجريبي');
        $push->notifyAppointmentCancelled($appointment, null, 'سبب تجريبي');
        $push->notifyAppointmentRescheduled($appointment);

        $types = \Modules\Notification\Models\MobilePatientNotification::query()
            ->where('patient_id', $this->patient1->id)
            ->orderBy('id')
            ->pluck('type')
            ->all();

        $this->assertSame(
            ['appointment_confirmed', 'appointment_rejected', 'appointment_cancelled', 'appointment_rescheduled'],
            $types
        );
    }

    public function test_new_booking_is_saved_to_the_staff_notifications_screen(): void
    {
        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time'       => '19:00:00',
            'end_time'         => '19:30:00',
            'status'           => 'confirmed',
        ]);
        $appointment->load(['clinic', 'branch', 'patient']);

        // No device tokens at all: the alert must still land in the notifications screen.
        app(PushNotificationService::class)->notifyNewAppointment($appointment);

        foreach ([$this->doctor, $this->receptionist] as $staff) {
            $saved = $staff->notifications()->get();
            $this->assertCount(1, $saved);
            $this->assertSame('new_appointment', $saved->first()->data['type']);
            $this->assertStringContainsString('علي إبراهيم', $saved->first()->data['message']);
            $this->assertSame(route('mobile.doctor-admin.calendar', [], false), $saved->first()->data['action_url']);
        }
    }

    public function test_paid_booking_tells_staff_and_confirms_to_the_patient(): void
    {
        $appointment = Appointment::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'patient_id'       => $this->patient1->id,
            'clinic_staff_id'  => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time'       => '19:00:00',
            'end_time'         => '19:30:00',
            'status'           => 'confirmed',
        ]);
        $appointment->load(['clinic', 'branch', 'patient']);

        app(PushNotificationService::class)->notifyPaidAppointment($appointment);

        $this->assertCount(1, $this->receptionist->notifications()->get());
        $this->assertSame(
            ['appointment_confirmed'],
            \Modules\Notification\Models\MobilePatientNotification::query()
                ->where('patient_id', $this->patient1->id)->pluck('type')->all()
        );
    }

    public function test_rendered_template_does_not_double_the_doctor_title(): void
    {
        $template = new \Modules\Notification\Models\PushNotificationTemplate([
            'title_template' => 'Dr. {doctor_name}',
            'body_template' => 'د. {doctor_name}، حجز جديد',
        ]);

        $ar = $template->render(['doctor_name' => 'د. هشام']);
        $this->assertSame('د. هشام، حجز جديد', $ar['body']);

        $en = $template->render(['doctor_name' => 'Dr. Hisham']);
        $this->assertSame('Dr. Hisham', $en['title']);
    }

    /** @test */
    public function each_staff_member_gets_the_new_booking_alert_in_their_own_language()
    {
        config(['clinicapps.multi_language_enabled' => true]);
        $this->receptionist->update(['locale' => 'en']);
        $this->doctor->update(['locale' => 'ar']);

        $appointment = Appointment::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch->id,
            'patient_id' => $this->patient1->id,
            'clinic_staff_id' => $this->doctor->id,
            'appointment_date' => Carbon::tomorrow()->format('Y-m-d'),
            'start_time' => '14:30:00',
            'end_time' => '15:00:00',
            'status' => 'confirmed',
        ]);

        app(\Modules\Notification\Services\PushNotificationService::class)->notifyNewAppointment($appointment);

        $receptionTitle = $this->receptionist->notifications()->latest()->first()?->data['title'];
        $doctorTitle = $this->doctor->notifications()->latest()->first()?->data['title'];

        $this->assertMatchesRegularExpression('/\p{Arabic}/u', (string) $doctorTitle);
        $this->assertNotEmpty($receptionTitle);
        $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', (string) $receptionTitle);
        $this->assertSame('ar', app()->getLocale(), 'the request language is restored afterwards');
    }
}
