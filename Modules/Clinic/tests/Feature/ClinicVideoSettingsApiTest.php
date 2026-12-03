<?php

namespace Modules\Clinic\Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\ClinicVideoSetting;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicVideoSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected string $doctorToken;
    protected string $authorizedStaffToken;
    protected string $unauthorizedStaffToken;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال والمبتسرين',
            'slug' => 'pediatrics',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'مجمع الأمل الطبي للأطفال',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_phone' => '01234567890',
            'primary_color' => '#0284c7',
            'slug' => 'elamal-pediatrics',
            'status' => 'active',
        ]);

        // Permissions
        $manageSchedulePerm = Permission::create([
            'key' => 'manage_branch_schedule',
            'name' => 'إدارة مواعيد الفروع',
            'is_active' => true,
        ]);

        // Roles
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $managerRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مدير عيادة',
            'is_default' => false,
        ]);
        $managerRole->permissions()->attach($manageSchedulePerm);

        $receptionRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'استقبال عادي',
            'is_default' => false,
        ]);

        // 1. Doctor (owner)
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. سارة أحمد حسن',
            'staff_type' => 'doctor',
            'email' => 'doctor@elamal.com',
            'phone' => '01234567890',
            'password' => bcrypt('password123'),
            'is_owner' => true,
            'status' => 'active',
        ]);
        $this->doctorToken = $this->doctor->createToken('doctor-token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        // 2. Staff with permission
        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $managerRole->id,
            'name' => 'أحمد فتحي - مدير',
            'staff_type' => 'nurse',
            'email' => 'manager@elamal.com',
            'phone' => '01111111111',
            'password' => bcrypt('password123'),
            'is_owner' => false,
            'status' => 'active',
        ]);
        $this->authorizedStaffToken = $this->authorizedStaff->createToken('staff-token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        // 3. Staff without permission
        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $receptionRole->id,
            'name' => 'محمود علي - استقبال',
            'staff_type' => 'nurse',
            'email' => 'reception@elamal.com',
            'phone' => '01222222222',
            'password' => bcrypt('password123'),
            'is_owner' => false,
            'status' => 'active',
        ]);
        $this->unauthorizedStaffToken = $this->unauthorizedStaff->createToken('unauth-token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
    }

    /**
     * 1. فحص جلب إعدادات الفيديو لأول مرة وتوليد القيم الافتراضية
     */
    public function test_can_get_video_settings_with_defaults(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->doctorToken,
            'X-Clinic-ID'   => (string) $this->clinic->id,
            'Accept'        => 'application/json',
        ])->getJson('/api/v1/clinic/video-settings');

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'clinic_id'            => $this->clinic->id,
                'is_enabled'           => true,
                'booking_mode'         => 'require_approval',
                'booking_mode_label'   => 'تتطلب موافقة العيادة أولاً',
                'consultation_fee'     => 300.00,
                'duration_minutes'     => 30,
                'payment_window_hours' => 3,
            ],
        ]);

        $this->assertDatabaseHas('clinic_video_settings', [
            'clinic_id'    => $this->clinic->id,
            'booking_mode' => 'require_approval',
        ]);
    }

    /**
     * 2. فحص تعديل إعدادات الفيديو بواسطة الطبيب
     */
    public function test_doctor_can_update_video_settings(): void
    {
        $payload = [
            'is_enabled'           => false,
            'booking_mode'         => 'auto_confirm',
            'consultation_fee'     => 450.00,
            'duration_minutes'     => 45,
            'payment_window_hours' => 6,
        ];

        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->doctorToken,
            'X-Clinic-ID'   => (string) $this->clinic->id,
            'Accept'        => 'application/json',
        ])->putJson('/api/v1/clinic/video-settings', $payload);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data' => [
                'clinic_id'            => $this->clinic->id,
                'is_enabled'           => false,
                'booking_mode'         => 'auto_confirm',
                'booking_mode_label'   => 'تأكيد فوري بعد الدفع',
                'consultation_fee'     => 450.00,
                'duration_minutes'     => 45,
                'payment_window_hours' => 6,
            ],
        ]);

        $this->assertDatabaseHas('clinic_video_settings', [
            'clinic_id'            => $this->clinic->id,
            'is_enabled'           => false,
            'booking_mode'         => 'auto_confirm',
            'consultation_fee'     => 450.00,
            'duration_minutes'     => 45,
            'payment_window_hours' => 6,
        ]);
    }

    /**
     * 3. فحص صلاحية موظف مصرح له (Staff with permission)
     */
    public function test_staff_with_permission_can_view_and_update(): void
    {
        // 1. View
        $viewRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->authorizedStaffToken,
            'X-Clinic-ID'   => (string) $this->clinic->id,
            'Accept'        => 'application/json',
        ])->getJson('/api/v1/clinic/video-settings');

        $viewRes->assertStatus(200);

        // 2. Update
        $updateRes = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->authorizedStaffToken,
            'X-Clinic-ID'   => (string) $this->clinic->id,
            'Accept'        => 'application/json',
        ])->putJson('/api/v1/clinic/video-settings', [
            'consultation_fee' => 500.00,
            'duration_minutes' => 60,
        ]);

        $updateRes->assertStatus(200);
        $updateRes->assertJsonPath('data.consultation_fee', 500);
        $updateRes->assertJsonPath('data.duration_minutes', 60);
    }

    /**
     * 4. فحص رفض موظف غير مصرح له بـ 403 Forbidden
     */
    public function test_staff_without_permission_is_forbidden_403(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->unauthorizedStaffToken,
            'X-Clinic-ID'   => (string) $this->clinic->id,
            'Accept'        => 'application/json',
        ])->putJson('/api/v1/clinic/video-settings', [
            'consultation_fee' => 500.00,
        ]);

        $response->assertStatus(403);
    }

    /**
     * 5. فحص أخطاء التحقق (Validation error: Invalid booking mode & negative fee)
     */
    public function test_invalid_input_fails_validation(): void
    {
        $response = $this->withHeaders([
            'Authorization' => 'Bearer ' . $this->doctorToken,
            'X-Clinic-ID'   => (string) $this->clinic->id,
            'Accept'        => 'application/json',
        ])->putJson('/api/v1/clinic/video-settings', [
            'booking_mode'         => 'invalid_mode_xyz',
            'consultation_fee'     => -50,
            'duration_minutes'     => 2, // min 5
            'payment_window_hours' => 100, // max 72
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'booking_mode',
            'consultation_fee',
            'duration_minutes',
            'payment_window_hours',
        ]);
    }
}
