<?php

namespace Modules\Clinic\Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicAppointmentSettingsApiTest extends TestCase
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
            'name' => 'منسق مواعيد',
            'is_default' => false,
        ]);
        $managerRole->permissions()->attach($manageSchedulePerm->id);

        $nurseRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'تمريض',
            'is_default' => false,
        ]);

        // Doctor
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. سارة أحمد حسن',
            'staff_type' => 'doctor',
            'email' => 'doctor@example.com',
            'phone' => '01234567890',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        // Staff with permission
        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $managerRole->id,
            'name' => 'أحمد المنسق',
            'staff_type' => 'nurse',
            'email' => 'coordinator@example.com',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        // Staff without permission
        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $nurseRole->id,
            'name' => 'سارة التمريض',
            'staff_type' => 'nurse',
            'email' => 'nurse@example.com',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'status' => 'active',
        ]);

        $this->doctorToken = $this->doctor->createToken('doc', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $this->authorizedStaffToken = $this->authorizedStaff->createToken('mgr', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $this->unauthorizedStaffToken = $this->unauthorizedStaff->createToken('nrs', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
    }

    public function test_doctor_can_get_appointment_settings_without_preparation_instructions(): void
    {
        ClinicAppointmentSetting::create([
            'clinic_id'                 => $this->clinic->id,
            'is_time_slot_enabled'      => true,
            'booking_window_days'       => 14,
            'requires_approval'         => true,
            'payment_timeout_hours'     => 12,
            'followup_window_days'      => 21,
            'followup_fee'              => 50.00,
            'deposit_type'              => 'fixed',
            'deposit_amount'            => 100.00,
            'cancellation_refund_days'  => 2,
            'cancellation_refund_hours' => 6,
            'preparation_instructions'  => ['note' => 'Secret Instructions'],
        ]);

        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->doctorToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/clinic/appointment-settings');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic_id'                 => $this->clinic->id,
                    'is_time_slot_enabled'      => true,
                    'booking_window_days'       => 14,
                    'requires_approval'         => true,
                    'payment_timeout_hours'     => 12,
                    'followup_window_days'      => 21,
                    'followup_fee'              => 50.00,
                    'deposit_type'              => 'fixed',
                    'deposit_amount'            => 100.00,
                    'cancellation_refund_days'  => 2,
                    'cancellation_refund_hours' => 6,
                ],
            ]);

        $this->assertArrayNotHasKey('preparation_instructions', $response->json('data'));
    }

    public function test_staff_with_permission_can_view_and_update_settings(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authorizedStaffToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->putJson('/api/v1/clinic/appointment-settings', [
            'is_time_slot_enabled'      => false,
            'booking_window_days'       => 30,
            'auto_confirm_booking'      => true,
            'payment_timeout_hours'     => 24,
            'followup_window_days'      => 10,
            'followup_fee'              => 75.50,
            'deposit_type'              => 'percentage',
            'deposit_amount'            => 20.00,
            'cancellation_refund_days'  => 1,
            'cancellation_refund_hours' => 12,
        ]);

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'clinic_id'                 => $this->clinic->id,
                    'is_time_slot_enabled'      => false,
                    'booking_window_days'       => 30,
                    'requires_approval'         => false,
                    'auto_confirm_booking'      => true,
                    'payment_timeout_hours'     => 24,
                    'deposit_type'              => 'percentage',
                ],
            ]);

        $this->assertArrayNotHasKey('preparation_instructions', $response->json('data'));
    }

    public function test_settings_screen_has_removed_slot_duration_and_binds_appointment_settings_card(): void
    {
        $response = $this->actingAs($this->doctor, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinic->id,
                'active_doctor_id' => $this->doctor->id,
            ])
            ->get('/mobile/doctor-admin/settings');

        $response->assertOk();
        // Check slot duration radio buttons and max_queue_capacity are removed
        $response->assertDontSee('مدة الكشف الافتراضية لكل', false);
        $response->assertDontSee('name="slot_duration"', false);
        $response->assertDontSee('apt-max-queue-capacity', false);
        $response->assertDontSee('name="max_queue_capacity"', false);

        // Check all 10 appointment settings elements are present and bound
        $response->assertSee('apt-is-time-slot-enabled', false);
        $response->assertSee('apt-requires-approval', false);
        $response->assertSee('apt-booking-window-days', false);
        $response->assertSee('apt-payment-timeout-hours', false);
        $response->assertSee('apt-followup-window-days', false);
        $response->assertSee('apt-followup-fee', false);
        $response->assertSee('apt-deposit-type', false);
        $response->assertSee('apt-deposit-amount', false);
        $response->assertSee('apt-cancellation-refund-days', false);
        $response->assertSee('apt-cancellation-refund-hours', false);
        $response->assertSee('/api/v1/clinic/appointment-settings', false);
    }

    public function test_staff_without_permission_is_forbidden_403(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->unauthorizedStaffToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/clinic/appointment-settings');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_unauthorized_401(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->getJson('/api/v1/clinic/appointment-settings');

        $response->assertStatus(401);
    }

    public function test_invalid_deposit_type_fails_validation(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authorizedStaffToken,
            'X-Clinic-ID' => (string) $this->clinic->id,
        ])->putJson('/api/v1/clinic/appointment-settings', [
            'deposit_type' => 'crypto',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['deposit_type']);
    }
}
