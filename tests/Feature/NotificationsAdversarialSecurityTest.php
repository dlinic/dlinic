<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\DeviceToken;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Notification\Models\MobilePatientNotification;
use Tests\TestCase;

class NotificationsAdversarialSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicA;
    protected Clinic $clinicB;
    protected Branch $branchA;
    protected ClinicStaff $doctorStaffA;
    protected ClinicStaff $doctorStaffB;
    protected Patient $patientA;
    protected Patient $patientB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', ['--path' => 'database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Appointment/database/migrations/tenant']);
        $this->artisan('migrate', ['--path' => 'Modules/Notification/database/migrations']);

        $specialty = Specialty::firstOrCreate(['name' => 'طب عام'], ['slug' => 'general-medicine', 'is_active' => true]);

        // Clinic A
        $this->clinicA = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشروق (أ)',
            'doctor_name' => 'د. حسام الشروق',
            'doctor_phone' => '01011112222',
            'primary_color' => '#0d9488',
            'slug' => 'shorouk-clinic-a',
            'status' => 'active',
        ]);

        $this->branchA = Branch::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'الفرع الرئيسي',
            'address' => 'مدينة نصر - القاهرة',
            'phone' => '01011112222',
            'is_active' => true,
        ]);

        $roleA = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'طبيب',
            'slug' => 'doctor-a',
            'is_default' => true,
        ]);

        $this->doctorStaffA = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $roleA->id,
            'name' => 'د. حسام الشروق',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patientA = Patient::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'المريض أ - أحمد',
            'phone' => '01011111111',
            'is_active' => true,
        ]);

        // Clinic B
        $this->clinicB = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة النيل (ب)',
            'doctor_name' => 'د. كمال النيل',
            'doctor_phone' => '01033334444',
            'primary_color' => '#1e3a8a',
            'slug' => 'nile-clinic-b',
            'status' => 'active',
        ]);

        $roleB = Role::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'طبيب',
            'slug' => 'doctor-b',
            'is_default' => true,
        ]);

        $this->doctorStaffB = ClinicStaff::create([
            'clinic_id' => $this->clinicB->id,
            'role_id' => $roleB->id,
            'name' => 'د. كمال النيل',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active' => true,
        ]);

        $this->patientB = Patient::create([
            'clinic_id' => $this->clinicB->id,
            'name' => 'المريض ب - كريم',
            'phone' => '01022222222',
            'is_active' => true,
        ]);
    }

    /**
     * 1. منع IDOR: المريض أ لا يمكنه تعليم إشعار المريض ب كمقروء
     */
    public function test_patient_a_cannot_mark_as_read_patient_b_notification(): void
    {
        $notifB = MobilePatientNotification::create([
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB->id,
            'type' => 'appointment_confirmed',
            'title' => 'تم تأكيد موعدك السري',
            'message' => 'تفاصيل الحجز للمريض ب',
            'icon' => 'calendar',
            'color' => 'success',
            'read_at' => null,
        ]);

        // المريض أ يحاول تعليم إشعار المريض ب
        $response = $this->actingAs($this->patientA, 'patient')
            ->postJson("/mobile/notifications/{$notifB->id}/read");

        $response->assertStatus(404);

        $notifB->refresh();
        $this->assertNull($notifB->read_at);
    }

    /**
     * 2. منع IDOR: المريض أ لا يمكنه حذف إشعار المريض ب
     */
    public function test_patient_a_cannot_delete_patient_b_notification(): void
    {
        $notifB = MobilePatientNotification::create([
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB->id,
            'type' => 'appointment_confirmed',
            'title' => 'إشعار المريض ب',
            'message' => 'بيانات خاصة',
            'icon' => 'calendar',
            'color' => 'success',
        ]);

        // المريض أ يحاول حذف إشعار المريض ب
        $response = $this->actingAs($this->patientA, 'patient')
            ->deleteJson("/mobile/notifications/{$notifB->id}");

        $response->assertStatus(404);

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'id' => $notifB->id,
            'patient_id' => $this->patientB->id,
        ]);
    }

    /**
     * 3. عزل قراءة جميع الإشعارات بين المرضى والعيادات
     */
    public function test_patient_cannot_mark_all_read_for_another_clinic(): void
    {
        $notifA = MobilePatientNotification::create([
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'type' => 'appointment_reminder',
            'title' => 'تذكير موعد أ',
            'message' => 'يرجى الحضور في الموعد',
            'read_at' => null,
        ]);

        // المريض ب يقوم بتحديد قراءة الكل
        $response = $this->actingAs($this->patientB, 'patient')
            ->postJson('/mobile/notifications/read-all');

        $response->assertOk();

        // إشعار المريض أ يجب أن يظل غير مقروء
        $notifA->refresh();
        $this->assertNull($notifA->read_at);
    }

    /**
     * 4. حظر الموظف الذي لا يمتلك صلاحية manage_notifications من الوصول للبث العام
     */
    public function test_staff_without_manage_notifications_permission_cannot_access_or_send_broadcast(): void
    {
        $nurseRole = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'تمريض',
            'slug' => 'nurse-role',
            'is_default' => false,
        ]);

        $nurse = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $nurseRole->id,
            'name' => 'ممرضة العيادة',
            'phone' => '01088889999',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'is_active' => true,
        ]);

        // محاولة فتح شاشة البث
        $responseGet = $this->actingAs($nurse, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->get('/mobile/doctor-admin/broadcast');
        $responseGet->assertStatus(403);

        // محاولة إرسال بث
        $responsePost = $this->actingAs($nurse, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/mobile/doctor-admin/broadcast', [
                'title' => 'رسالة غير مصرح بها',
                'description' => 'نص تجريبي',
                'target_audience' => 'patients',
            ]);
        $responsePost->assertStatus(403);
    }

    /**
     * 5. السماح للموظف الحاصل على الصلاحية بالبث العام مع العزل التام للعيادة
     */
    public function test_authorized_staff_with_permission_can_broadcast_isolated_to_clinic(): void
    {
        $role = Role::create([
            'clinic_id' => $this->clinicA->id,
            'name' => 'مسؤول إعلامي',
            'slug' => 'media-officer',
            'is_default' => false,
        ]);

        $permBroadcast = Permission::firstOrCreate([
            'key' => 'manage_notifications',
            'name' => 'إدارة الإشعارات والبث',
            'is_active' => true,
        ]);
        $role->permissions()->attach($permBroadcast->id);

        $staff = ClinicStaff::create([
            'clinic_id' => $this->clinicA->id,
            'role_id' => $role->id,
            'name' => 'مسؤول الإشعارات',
            'phone' => '01077776666',
            'password' => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active' => true,
        ]);

        $response = $this->actingAs($staff, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/mobile/doctor-admin/broadcast', [
                'title' => 'تنبيه: تحديث مواعيد العمل',
                'description' => 'تم تعديل مواعيد العمل بالعيادة أ',
                'target_audience' => 'patients',
            ]);

        $response->assertOk();

        // التأكد من إنشاء إشعار للمريض التابع للعيادة أ فقط
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'title' => 'تنبيه: تحديث مواعيد العمل',
        ]);

        // التأكد من عدم إنشاء أي إشعار لمريض العيادة ب
        $this->assertDatabaseMissing('mobile_patient_notifications', [
            'clinic_id' => $this->clinicB->id,
            'patient_id' => $this->patientB->id,
            'title' => 'تنبيه: تحديث مواعيد العمل',
        ]);
    }

    /**
     * 6. مكافحة الفبركة: عند خلو سجل البث يرجع مصفوفة فارغة بدون بيانات وهمية
     */
    public function test_zero_data_fabrication_broadcast_overview_returns_empty_when_no_history(): void
    {
        $token = $this->doctorStaffA->createToken('test-token', ['guard:clinic_staff', 'clinic:'.$this->clinicA->id])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->getJson('/api/v1/notifications/broadcast');

        $response->assertOk();
        $response->assertJson([
            'success' => true,
            'recent_broadcasts' => [],
        ]);

        $response->assertDontSee('28 أغسطس 2026');
        $response->assertDontSee('إجازة العيادة يوم الأحد القادم');
    }

    /**
     * 7. رفض حذف توكن الجهاز بدون مصادقة
     */
    public function test_unauthenticated_device_token_deletion_rejected(): void
    {
        $response = $this->deleteJson('/mobile/device-token', [
            'device_token' => 'fcm_token_123456',
        ]);

        $response->assertStatus(401);
    }

    /**
     * 8. عزل توكنات الأجهزة: المستخدم أ لا يمكنه حذف توكن المستخدم ب
     */
    public function test_user_cannot_delete_another_users_device_token(): void
    {
        $tokenB = DeviceToken::create([
            'tokenable_type' => Patient::class,
            'tokenable_id' => $this->patientB->id,
            'token' => 'fcm_patient_b_unique_token',
            'platform' => 'android',
        ]);

        // المستخدم أ يحاول حذف توكن المستخدم ب
        $response = $this->actingAs($this->patientA, 'patient')
            ->deleteJson('/mobile/device-token', [
                'device_token' => $tokenB->token,
            ]);

        $response->assertOk();

        // التأكد من بقاء التوكن الخاص بالمستخدم ب دون حذف
        $this->assertDatabaseHas('device_tokens', [
            'id' => $tokenB->id,
            'tokenable_id' => $this->patientB->id,
            'token' => 'fcm_patient_b_unique_token',
        ]);
    }

    /**
     * 9. تذكيرات مهلة السداد: توليد إشعار فوري داخل التطبيق للمريض
     */
    public function test_payment_deadline_reminder_creates_in_app_notification_for_patient(): void
    {
        $appointment = Appointment::create([
            'clinic_id' => $this->clinicA->id,
            'branch_id' => $this->branchA->id,
            'doctor_id' => $this->doctorStaffA->id,
            'patient_id' => $this->patientA->id,
            'booking_code' => 'APT-REMIND-999',
            'appointment_date' => now()->toDateString(),
            'start_time' => '14:00',
            'end_time' => '14:30',
            'status' => 'pending',
            'payment_status' => 'pending',
            'payment_method' => 'online_paymob',
            'payment_deadline_at' => now()->addMinutes(90), // خلال 90 دقيقة (أقل من ساعتين)
            'payment_reminder_sent_at' => null,
            'type' => 'consultation',
        ]);

        $this->artisan('appointments:send-payment-reminders', ['--clinic' => $this->clinicA->id])
            ->assertExitCode(0);

        // التحقق من تحديث الحجز
        $appointment->refresh();
        $this->assertNotNull($appointment->payment_reminder_sent_at);

        // التحقق من إنشاء إشعار داخل التطبيق للمريض
        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinicA->id,
            'patient_id' => $this->patientA->id,
            'type' => 'payment_deadline_reminder',
            'title' => 'تنبيه قرب انتهاء مهلة السداد - '.$this->clinicA->name,
        ]);
        // One reminder, not two copies of the same card.
        $this->assertSame(1, \Modules\Notification\Models\MobilePatientNotification::query()
            ->where('patient_id', $this->patientA->id)
            ->where('type', 'payment_deadline_reminder')
            ->count());
    }

    /**
     * 10. حظر تعليم أو حذف إشعار غير موجود للطاقم الطبي وإرجاع 404
     */
    public function test_staff_cannot_mark_read_or_delete_non_existent_staff_notification(): void
    {
        // محاولة تعليم إشعار وهمي كمقروء
        $readResponse = $this->actingAs($this->doctorStaffA, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->postJson('/mobile/doctor-admin/notifications/invalid-uuid-or-id/read');

        $readResponse->assertStatus(404);

        // محاولة حذف إشعار وهمي
        $deleteResponse = $this->actingAs($this->doctorStaffA, 'staff')
            ->withHeader('X-Clinic-ID', (string) $this->clinicA->id)
            ->deleteJson('/mobile/doctor-admin/notifications/invalid-uuid-or-id');

        $deleteResponse->assertStatus(404);
    }
}
