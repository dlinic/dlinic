<?php

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regression tests for intra-clinic privilege escalation (H4):
 * a non-doctor staff with only manage_staff must not be able to grant
 * itself (or its own role) permissions it does not hold.
 */
class RoleEscalationPreventionTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;

    protected ClinicStaff $doctor;

    protected ClinicStaff $secretary;

    protected Role $secretaryRole;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create(['name' => 'طب الأطفال', 'is_active' => true]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الأمانة',
            'doctor_name' => 'د. هدى سامي',
            'doctor_phone' => '01000000001',
            'slug' => 'role-escalation-clinic',
            'primary_color' => '#0284c7',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'استقبال',
            'is_default' => false,
        ]);

        $manageStaff = Permission::firstOrCreate(
            ['key' => 'manage_staff'],
            ['name' => 'إدارة الطاقم', 'is_active' => true]
        );
        Permission::firstOrCreate(
            ['key' => 'manage_billing'],
            ['name' => 'إدارة المدفوعات', 'is_active' => true]
        );
        Permission::firstOrCreate(
            ['key' => 'manage_subscriptions'],
            ['name' => 'إدارة الاشتراكات', 'is_active' => true]
        );

        $this->secretaryRole->permissions()->sync([$manageStaff->id]);

        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'هدى سامي',
            'phone' => '01000000001',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
            'kyc_status' => 'approved',
        ]);

        $this->secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->secretaryRole->id,
            'staff_type' => 'secretary',
            'name' => 'منى عادل',
            'phone' => '01000000002',
            'password' => bcrypt('Secret123!'),
            'is_active' => true,
        ]);
    }

    public function test_secretary_cannot_grant_permissions_beyond_own_role(): void
    {
        $targetRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'دور تجريبي',
            'is_default' => false,
        ]);

        $token = $this->secretary->createToken('test_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/doctor/roles/{$targetRole->id}", [
                'name' => 'دور تجريبي',
                'permissions' => ['manage_staff', 'manage_billing', 'manage_subscriptions'],
            ]);

        $response->assertStatus(403);

        $this->assertFalse(
            $targetRole->permissions()->whereIn('key', ['manage_billing', 'manage_subscriptions'])->exists(),
            'Elevated permissions must not be attached to the role.'
        );
    }

    public function test_secretary_cannot_edit_own_role(): void
    {
        $token = $this->secretary->createToken('test_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/doctor/roles/{$this->secretaryRole->id}", [
                'name' => 'استقبال',
                'permissions' => ['manage_staff'],
            ]);

        $response->assertStatus(403);
    }

    public function test_secretary_cannot_assign_elevated_role_to_self(): void
    {
        $elevatedRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'مدير مالي',
            'is_default' => false,
        ]);
        $elevatedRole->permissions()->sync(
            Permission::whereIn('key', ['manage_billing', 'manage_subscriptions'])->pluck('id')->all()
        );

        $token = $this->secretary->createToken('test_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson('/api/v1/doctor/staff/'.$this->secretary->id, [
                'name' => 'منى عادل',
                'phone' => '01000000002',
                'staff_type' => 'secretary',
                'role_id' => $elevatedRole->id,
            ]);

        $response->assertStatus(403);

        $this->secretary->refresh();
        $this->assertSame((int) $this->secretaryRole->id, (int) $this->secretary->role_id);
    }

    public function test_doctor_can_still_manage_roles_freely(): void
    {
        $targetRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'دور مالي',
            'is_default' => false,
        ]);

        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/doctor/roles/{$targetRole->id}", [
                'name' => 'دور مالي',
                'permissions' => ['manage_staff', 'manage_billing'],
            ]);

        $response->assertStatus(200);

        $this->assertTrue(
            $targetRole->permissions()->where('key', 'manage_billing')->exists()
        );
    }

    public function test_secretary_can_manage_roles_within_own_permissions(): void
    {
        $token = $this->secretary->createToken('test_token', ['guard:staff'])->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'استقبال جديد',
                'permissions' => ['manage_staff'],
            ]);

        $response->assertStatus(201);
    }
}
