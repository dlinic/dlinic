<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DoctorStaffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretary;
    protected Role $secretaryRole;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        // Create Specialty
        $specialty = \App\Models\Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        // Create Clinic
        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء',
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '0500000000',
            'primary_color' => '#2563eb',
            'slug' => 'al-shifa',
            'status' => 'active',
        ]);

        // Create Branch
        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع الرياض',
            'address' => 'شارع التخصصي، الرياض',
            'is_active' => true,
        ]);

        // Create Roles
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'دكتور مالك',
            'is_default' => true,
        ]);

        $this->secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة',
            'is_default' => false,
        ]);

        // Create Doctor Owner Staff
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. محمد علي',
            'phone' => '0500000000',
            'email' => 'doctor@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        // Create Secretary Staff
        $this->secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->secretaryRole->id,
            'staff_type' => 'secretary',
            'name' => 'سارة أحمد',
            'phone' => '0501112223',
            'email' => 'sara@clinic.com',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        // Create active permissions in catalog
        Permission::create([
            'key' => 'appointments.read',
            'name' => 'عرض المواعيد',
            'is_active' => true,
        ]);

        Permission::create([
            'key' => 'financial.read',
            'name' => 'التقارير المالية',
            'is_active' => true,
        ]);
    }

    /** @test */
    public function non_doctor_staff_cannot_access_staff_and_role_management()
    {
        $token = $this->secretary->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Try listing roles
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/doctor/roles');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'غير مصرح بهذا الإجراء. هذا الإجراء مخصص للطبيب مالك العيادة فقط.'
            ]);

        // Try creating a role
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'تمريض جديد',
                'permissions' => ['appointments.read']
            ]);

        $response2->assertStatus(403);
    }

    /** @test */
    public function doctor_can_list_permissions_roles_and_staff()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // List Permissions
        $response1 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/doctor/permissions');
        $response1->assertStatus(200)->assertJsonCount(2, 'data');

        // List Roles
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/doctor/roles');
        $response2->assertStatus(200)->assertJsonCount(2, 'data');

        // List Staff
        $response3 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/doctor/staff');
        $response3->assertStatus(200)->assertJsonCount(2, 'data');
    }

    /** @test */
    public function doctor_can_create_role_with_uniqueness_validation()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Create new role (Success)
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'مساعد طبي',
                'permissions' => ['appointments.read']
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('roles', [
            'clinic_id' => $this->clinic->id,
            'name' => 'مساعد طبي',
        ]);

        // Create same role again (Should fail with clean 422, not 500)
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'مساعد طبي',
                'permissions' => ['appointments.read']
            ]);

        $response2->assertStatus(422)
            ->assertJsonValidationErrors('name');
    }

    /** @test */
    public function doctor_cannot_create_staff_with_duplicate_phone_or_email_in_patients()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Create a patient with unique phone and email
        Patient::create([
            'clinic_id' => $this->clinic->id,
            'phone' => '0555555555',
            'email' => 'patient@example.com',
            'name' => 'مريض قديم',
        ]);

        // 1. Try to create staff with the patient's phone
        $response1 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/staff', [
                'name' => 'ممرضة جديدة',
                'phone' => '0555555555',
                'email' => 'nurse1@clinic.com',
                'password' => 'password123',
                'staff_type' => 'nurse',
                'role_id' => $this->secretaryRole->id,
                'branch_ids' => [$this->branch->id],
            ]);

        $response1->assertStatus(422)
            ->assertJsonValidationErrors('phone');

        // 2. Try to create staff with the patient's email
        $response2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/staff', [
                'name' => 'ممرضة جديدة',
                'phone' => '0503334445',
                'email' => 'patient@example.com',
                'password' => 'password123',
                'staff_type' => 'nurse',
                'role_id' => $this->secretaryRole->id,
                'branch_ids' => [$this->branch->id],
            ]);

        $response2->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    /** @test */
    public function doctor_can_toggle_staff_status_and_revoke_tokens()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Verify tokens exist for secretary
        $secretaryToken = $this->secretary->createToken('sec_token', ['guard:staff'])->plainTextToken;
        $this->assertCount(1, $this->secretary->tokens);

        // Deactivate secretary
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson("/api/v1/doctor/staff/{$this->secretary->id}/toggle-status", [
                'is_active' => false,
            ]);

        $response->assertStatus(200);
        $this->secretary->refresh();
        $this->assertFalse($this->secretary->is_active);

        // Ensure tokens are deleted
        $this->assertCount(0, $this->secretary->tokens);
    }

    /** @test */
    public function has_permission_respects_clinic_feature_flags()
    {
        // 1. Create a Feature
        $feature = \App\Models\Feature::create([
            'name' => 'الاستشارات المرئية',
            'key' => 'video_consultation',
            'price' => 0.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        // 2. Associate a permission with this feature
        $permission = Permission::create([
            'key' => 'consultation.video',
            'name' => 'حضور مكالمة الفيديو',
            'is_active' => true,
            'feature_id' => $feature->id,
        ]);

        // 3. Link permission to secretary role
        $this->secretaryRole->permissions()->attach($permission->id);

        // 4. Since the feature is NOT enabled for the clinic yet, hasPermission should return false
        $this->secretary->refresh();
        $this->assertFalse($this->secretary->hasPermission('consultation.video'));

        // 5. Enable the feature for the clinic
        \App\Models\ClinicFeature::create([
            'clinic_id' => $this->clinic->id,
            'feature_id' => $feature->id,
            'is_enabled' => true,
            'price' => 0.00,
            'enabled_at' => now(),
        ]);

        // 6. Now that the feature is enabled, hasPermission should return true
        $this->secretary->refresh();
        $this->assertTrue($this->secretary->hasPermission('consultation.video'));
    }
}
