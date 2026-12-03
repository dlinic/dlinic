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
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/doctor/roles');

        $response->assertStatus(403)
            ->assertJsonPath('success', false);

        // Try creating a role
        $response2 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'تمريض جديد',
                'permissions' => ['appointments.read'],
            ]);

        $response2->assertStatus(403);
    }

    /** @test */
    public function doctor_can_list_permissions_roles_and_staff()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // List Permissions
        $response1 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/doctor/permissions');
        $response1->assertStatus(200)
            ->assertJsonFragment(['key' => 'appointments.read'])
            ->assertJsonFragment(['key' => 'financial.read']);

        // List Roles
        $response2 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/doctor/roles');
        $response2->assertStatus(200)->assertJsonCount(2, 'data');

        // List Staff (Only secretary, doctor owner is excluded)
        $response3 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/doctor/staff');
        $response3->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.staff_type', 'secretary')
            ->assertJsonPath('data.0.staff_type_label', 'سكرتيرة');
    }

    /** @test */
    public function doctor_can_create_role_with_uniqueness_validation()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Create new role (Success)
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'مساعد طبي',
                'permissions' => ['appointments.read'],
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('roles', [
            'clinic_id' => $this->clinic->id,
            'name' => 'مساعد طبي',
        ]);

        // Create same role again (Should fail with clean 422, not 500)
        $response2 = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'مساعد طبي',
                'permissions' => ['appointments.read'],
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
        $response1 = $this->withHeader('Authorization', 'Bearer '.$token)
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
        $response2 = $this->withHeader('Authorization', 'Bearer '.$token)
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
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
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

    /** @test */
    public function created_staff_can_login_without_double_hashing_and_resource_has_required_columns()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Create nurse staff with alias 'nursing'
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/staff', [
                'name' => 'نورا خالد',
                'phone' => '01099988770',
                'email' => 'nora@clinic.com',
                'password' => 'secret12345',
                'staff_type' => 'nursing',
                'role_id' => $this->secretaryRole->id,
                'branch_ids' => [$this->branch->id],
            ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'success',
                'data' => [
                    'id',
                    'name',
                    'phone',
                    'staff_type',
                    'role_id',
                    'role_name',
                    'permissions',
                    'is_active',
                    'branches',
                    'created_at',
                ],
            ])
            ->assertJson([
                'success' => true,
                'data' => [
                    'name' => 'نورا خالد',
                    'staff_type' => 'nurse',
                    'is_active' => true,
                    'branches' => [
                        [
                            'id' => $this->branch->id,
                            'name' => $this->branch->name,
                        ],
                    ],
                ],
            ]);

        // Attempt login via staff login endpoint to prove password is NOT double-hashed
        $loginResponse = $this->postJson('/api/v1/auth/staff-login', [
            'clinic_id' => $this->clinic->id,
            'phone' => '01099988770',
            'password' => 'secret12345',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        // Test showStaff endpoint
        $staffId = $response->json('data.id');
        $showResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/doctor/staff/{$staffId}");

        $showResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $staffId,
                    'name' => 'نورا خالد',
                    'staff_type' => 'nurse',
                ],
            ]);
    }

    /** @test */
    public function doctor_cannot_create_role_with_permissions_of_disabled_features()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Create feature that is not enabled for clinic
        $feature = \App\Models\Feature::create([
            'name' => 'الدفع الإلكتروني',
            'key' => 'online_payment',
            'price' => 100.00,
            'price_type' => 'monthly',
            'is_active' => true,
        ]);

        Permission::create([
            'key' => 'payments.manage',
            'name' => 'إدارة المدفوعات',
            'is_active' => true,
            'feature_id' => $feature->id,
        ]);

        // Attempt to create role with payments.manage (feature not enabled)
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/roles', [
                'name' => 'أمين الصندوق',
                'permissions' => ['payments.manage'],
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('permissions.0');

        // Test showRole endpoint for existing role
        $showRoleResponse = $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson("/api/v1/doctor/roles/{$this->secretaryRole->id}");

        $showRoleResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'id' => $this->secretaryRole->id,
                    'name' => 'سكرتيرة',
                ],
            ]);
    }

    /** @test */
    public function doctor_cannot_modify_default_system_role()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;
        $doctorRole = Role::where('clinic_id', $this->clinic->id)->where('is_default', true)->first();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/doctor/roles/{$doctorRole->id}", [
                'name' => 'تعديل الدور',
                'permissions' => ['appointments.read'],
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لا يمكن تعديل أو تغيير صلاحيات الأدوار الافتراضية للنظام (مثل حساب الطبيب المالك).',
            ]);
    }

    /** @test */
    public function doctor_cannot_assign_default_system_role_to_staff()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;
        $doctorRole = Role::where('clinic_id', $this->clinic->id)->where('is_default', true)->first();

        // Attempt store staff with doctor's default role
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/doctor/staff', [
                'name' => 'ممرضة جديدة',
                'phone' => '0508887766',
                'password' => 'secret12345',
                'staff_type' => 'nurse',
                'role_id' => $doctorRole->id,
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('role_id');
    }

    /** @test */
    public function updating_staff_password_revokes_active_tokens()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // Give secretary an active token
        $this->secretary->createToken('active_session', ['guard:staff']);
        $this->assertCount(1, $this->secretary->tokens);

        // Doctor updates secretary password
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->putJson("/api/v1/doctor/staff/{$this->secretary->id}", [
                'name' => $this->secretary->name,
                'phone' => $this->secretary->phone,
                'staff_type' => 'secretary',
                'role_id' => $this->secretaryRole->id,
                'password' => 'newpassword123',
            ]);

        $response->assertStatus(200);
        $this->secretary->refresh();
        $this->assertCount(0, $this->secretary->tokens);
    }

    /** @test */
    public function phone_is_unique_per_clinic_allowing_same_phone_in_different_clinic()
    {
        // 1. Create a second clinic
        $otherClinic = Clinic::create([
            'specialty_id' => $this->clinic->specialty_id,
            'name' => 'عيادة أخرى',
            'doctor_name' => 'د. حسام',
            'doctor_phone' => '0522222222',
            'primary_color' => '#10b981',
            'slug' => 'other-clinic',
            'status' => 'active',
        ]);

        $otherRole = Role::create([
            'clinic_id' => $otherClinic->id,
            'name' => 'سكرتيرة أخرى',
            'is_default' => false,
        ]);

        $otherDoctor = ClinicStaff::create([
            'clinic_id' => $otherClinic->id,
            'role_id' => $otherRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. حسام',
            'phone' => '0522222222',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);

        $otherDoctorToken = $otherDoctor->createToken('other_doc_token', ['guard:staff'])->plainTextToken;

        // 2. Doctor of second clinic can register a nurse using the SAME phone as secretary in first clinic
        $response = $this->withHeader('Authorization', 'Bearer '.$otherDoctorToken)
            ->postJson('/api/v1/doctor/staff', [
                'name' => 'ممرضة العيادة الثانية',
                'phone' => $this->secretary->phone, // same phone as first clinic's secretary!
                'password' => 'password123',
                'staff_type' => 'nurse',
                'role_id' => $otherRole->id,
            ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('clinic_staff', [
            'clinic_id' => $otherClinic->id,
            'phone' => $this->secretary->phone,
        ]);
    }

    /** @test */
    public function doctor_can_delete_unused_custom_role()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        $customRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'دور مؤقت فارغ',
            'is_default' => false,
        ]);
        $customRole->permissions()->attach(Permission::where('key', 'appointments.read')->first());

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/doctor/roles/{$customRole->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف الدور بنجاح.',
            ]);

        $this->assertDatabaseMissing('roles', [
            'id' => $customRole->id,
        ]);
    }

    /** @test */
    public function doctor_cannot_delete_default_system_role()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        $defaultRole = Role::where('clinic_id', $this->clinic->id)->where('is_default', true)->first();

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/doctor/roles/{$defaultRole->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لا يمكن حذف الأدوار الافتراضية للنظام (مثل حساب الطبيب المالك).',
            ]);

        $this->assertDatabaseHas('roles', [
            'id' => $defaultRole->id,
        ]);
    }

    /** @test */
    public function doctor_cannot_delete_role_assigned_to_staff()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        // $this->secretaryRole has $this->secretary assigned!
        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/doctor/roles/{$this->secretaryRole->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);
        $this->assertStringContainsString('لا يمكن حذف هذا الدور لأنه مرتبط بـ', $response->json('message'));

        $this->assertDatabaseHas('roles', [
            'id' => $this->secretaryRole->id,
        ]);
    }

    /** @test */
    public function doctor_cannot_delete_role_belonging_to_another_clinic()
    {
        $token = $this->doctor->createToken('test_token', ['guard:staff'])->plainTextToken;

        $otherClinic = Clinic::create([
            'name' => 'عيادة أخرى',
            'doctor_name' => 'د. خالد',
            'doctor_phone' => '0599999999',
            'primary_color' => '#10b981',
            'slug' => 'other-clinic',
            'status' => 'active',
        ]);

        $otherRole = Role::create([
            'clinic_id' => $otherClinic->id,
            'name' => 'دور عيادة أخرى',
            'is_default' => false,
        ]);

        $response = $this->withHeader('Authorization', 'Bearer '.$token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/doctor/roles/{$otherRole->id}");

        $response->assertStatus(404)
            ->assertJson([
                'success' => false,
                'message' => 'الدور المطلوب غير موجود في هذه العيادة.',
            ]);
    }

    /** @test */
    public function doctor_can_access_roles_screen_in_section_6()
    {
        $this->actingAs($this->doctor, 'staff');

        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->get('/mobile/doctor-admin/roles');

        $response->assertStatus(200);
        $response->assertSee('الأدوار والصلاحيات');
        $response->assertSee('25_RolesAndPermissionsScreen');
        $response->assertSee('إضافة دور');
    }

    /** @test */
    public function patient_cannot_access_roles_screen()
    {
        $patient = Patient::create([
            'name' => 'أحمد المريض',
            'phone' => '0566666666',
        ]);

        $this->actingAs($patient, 'patient');

        $response = $this->get('/mobile/doctor-admin/roles');
        $response->assertRedirect('/mobile/home');
    }
}
