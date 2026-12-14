<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * A staff member cannot take over another clinic's account or hand out more than they hold.
 */
class StaffTakeoverGuardsTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinicA;

    private Clinic $clinicB;

    private ClinicStaff $secretaryA;

    private ClinicStaff $nurseA;

    private ClinicStaff $doctorB;

    private Role $doctorRoleA;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = \App\Models\Specialty::create(['name' => 'جلدية', 'is_active' => true]);
        $this->clinicA = Clinic::create(['specialty_id' => $specialty->id, 'name' => 'عيادة أ', 'doctor_name' => 'د. أ', 'doctor_phone' => '01000000001', 'primary_color' => '#2563eb', 'slug' => 'clinic-a', 'status' => 'active']);
        $this->clinicB = Clinic::create(['specialty_id' => $specialty->id, 'name' => 'عيادة ب', 'doctor_name' => 'د. ب', 'doctor_phone' => '01000000002', 'primary_color' => '#2563eb', 'slug' => 'clinic-b', 'status' => 'active']);
        Branch::create(['clinic_id' => $this->clinicA->id, 'name' => 'فرع أ', 'address' => 'القاهرة', 'is_active' => true]);

        $manageStaff = Permission::create(['key' => 'manage_staff', 'name' => 'إدارة الموظفين', 'is_active' => true]);
        Permission::create(['key' => 'view_payments', 'name' => 'عرض المدفوعات', 'is_active' => true]);

        $this->doctorRoleA = Role::create(['clinic_id' => $this->clinicA->id, 'name' => 'طبيب', 'is_default' => true]);
        $secretaryRole = Role::create(['clinic_id' => $this->clinicA->id, 'name' => 'سكرتارية', 'is_default' => false]);
        $secretaryRole->permissions()->attach($manageStaff->id);
        $nurseRole = Role::create(['clinic_id' => $this->clinicA->id, 'name' => 'تمريض', 'is_default' => false]);
        $doctorRoleB = Role::create(['clinic_id' => $this->clinicB->id, 'name' => 'طبيب', 'is_default' => true]);

        $this->secretaryA = ClinicStaff::create(['clinic_id' => $this->clinicA->id, 'role_id' => $secretaryRole->id, 'staff_type' => 'secretary', 'name' => 'سكرتيرة', 'phone' => '01011110000', 'password' => Hash::make('secret-a'), 'kyc_status' => 'approved', 'is_active' => true]);
        $this->nurseA = ClinicStaff::create(['clinic_id' => $this->clinicA->id, 'role_id' => $nurseRole->id, 'staff_type' => 'nurse', 'name' => 'ممرضة', 'phone' => '01022220000', 'password' => Hash::make('secret-n'), 'kyc_status' => 'approved', 'is_active' => true]);
        $this->doctorB = ClinicStaff::create(['clinic_id' => $this->clinicB->id, 'role_id' => $doctorRoleB->id, 'staff_type' => 'doctor', 'name' => 'د. ب', 'phone' => '01033330000', 'password' => Hash::make('doctor-b-secret'), 'kyc_status' => 'approved', 'is_active' => true]);
    }

    public function test_a_staff_member_cannot_grant_a_permission_they_do_not_hold(): void
    {
        $token = $this->secretaryA->createToken('t', ['guard:staff', 'clinic:'.$this->clinicA->id])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/doctor/staff/'.$this->nurseA->id.'/permissions', ['permissions' => ['view_payments']])
            ->assertStatus(403);
        $this->assertFalse($this->nurseA->fresh()->role->permissions()->where('key', 'view_payments')->exists());

        // What she holds herself she may pass on.
        $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/doctor/staff/'.$this->nurseA->id.'/permissions', ['permissions' => ['manage_staff']])
            ->assertSuccessful();
    }

    public function test_a_staff_member_cannot_switch_into_another_clinics_account_with_the_phone_alone(): void
    {
        // Clinic A adds a "staff member" with clinic B's doctor's phone and its own password.
        $impostor = ClinicStaff::create(['clinic_id' => $this->clinicA->id, 'role_id' => $this->nurseA->role_id, 'staff_type' => 'nurse', 'name' => 'منتحل', 'phone' => $this->doctorB->phone, 'password' => Hash::make('mine'), 'kyc_status' => 'approved', 'is_active' => true]);
        $token = $impostor->createToken('t', ['guard:staff', 'clinic:'.$this->clinicA->id]);

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/workspace/switch', ['clinic_id' => $this->clinicB->id])
            ->assertStatus(422);
        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/workspace/switch', ['clinic_id' => $this->clinicB->id, 'password' => 'mine'])
            ->assertStatus(422);

        $stored = $token->accessToken->fresh();
        $this->assertSame((int) $impostor->id, (int) $stored->tokenable_id);
        $this->assertNotContains('clinic:'.$this->clinicB->id, (array) $stored->abilities);
    }

    public function test_the_real_owner_switches_with_the_other_accounts_password_and_keeps_one_clinic(): void
    {
        $sameDoctorInA = ClinicStaff::create(['clinic_id' => $this->clinicA->id, 'role_id' => $this->nurseA->role_id, 'staff_type' => 'nurse', 'name' => 'د. ب في أ', 'phone' => $this->doctorB->phone, 'password' => Hash::make('mine'), 'kyc_status' => 'approved', 'is_active' => true]);
        $token = $sameDoctorInA->createToken('t', ['guard:staff', 'clinic:'.$this->clinicA->id]);

        $this->withHeader('Authorization', 'Bearer '.$token->plainTextToken)
            ->postJson('/api/v1/workspace/switch', ['clinic_id' => $this->clinicB->id, 'password' => 'doctor-b-secret'])
            ->assertOk();

        $stored = $token->accessToken->fresh();
        $this->assertSame((int) $this->doctorB->id, (int) $stored->tokenable_id);
        $this->assertContains('clinic:'.$this->clinicB->id, (array) $stored->abilities);
        $this->assertNotContains('clinic:'.$this->clinicA->id, (array) $stored->abilities);
    }

    public function test_the_mobile_add_staff_form_refuses_the_doctors_role(): void
    {
        $this->actingAs($this->secretaryA, 'staff')
            ->postJson('/mobile/doctor-admin/staff', [
                'role_id' => $this->doctorRoleA->id,
                'staff_type' => 'secretary',
                'name' => 'موظف جديد',
                'phone' => '01044440000',
                'password' => 'secret12',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('role_id');
        $this->assertFalse(ClinicStaff::withoutGlobalScopes()->where('phone', '01044440000')->exists());
    }
}
