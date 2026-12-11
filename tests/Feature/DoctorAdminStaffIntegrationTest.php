<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Schedule;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DoctorAdminStaffIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $secretary;
    protected ClinicStaff $nurse;
    protected Role $secretaryRole;
    protected Role $nurseRole;
    protected Branch $branch;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name' => 'عيادة الشفاء التخصصية',
            'doctor_name' => 'د. حسام الدين',
            'doctor_phone' => '01000000001',
            'primary_color' => '#2563eb',
            'slug' => 'al-shifa-clinic',
            'status' => 'active',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'الفرع الرئيسي - المعادي',
            'address' => 'شارع النصر، المعادي',
            'status' => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $this->secretaryRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتيرة استقبال',
            'is_default' => false,
        ]);

        $this->nurseRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'تمريض ورعاية',
            'is_default' => false,
        ]);

        // Permissions
        $manageStaffPerm = Permission::create([
            'key' => 'manage_staff',
            'name' => 'إدارة الموظفين والأدوار',
            'is_active' => true,
        ]);

        $viewPatientsPerm = Permission::create([
            'key' => 'view_patients',
            'name' => 'عرض بيانات المرضى',
            'is_active' => true,
        ]);

        $vitalSignsPerm = Permission::create([
            'key' => 'vital_signs',
            'name' => 'قياس العلامات الحيوية',
            'is_active' => true,
        ]);

        // Doctor Staff
        $this->doctor = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $doctorRole->id,
            'staff_type' => 'doctor',
            'name' => 'د. حسام الدين',
            'phone' => '01000000001',
            'email' => 'doctor@shifa.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);

        // Secretary Staff (without manage_staff)
        $this->secretary = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->secretaryRole->id,
            'staff_type' => 'secretary',
            'name' => 'أ/ سارة محمود',
            'phone' => '01011122233',
            'email' => 'sara@shifa.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $this->secretary->branches()->sync([$this->branch->id]);
        $this->secretaryRole->permissions()->sync([$viewPatientsPerm->id]);

        // Nurse Staff with schedules
        $this->nurse = ClinicStaff::create([
            'clinic_id' => $this->clinic->id,
            'role_id' => $this->nurseRole->id,
            'staff_type' => 'nurse',
            'name' => 'أ/ مروة يوسف',
            'phone' => '01233344455',
            'email' => 'marwa@shifa.com',
            'password' => Hash::make('secret123'),
            'is_active' => true,
        ]);
        $this->nurse->branches()->sync([$this->branch->id]);
        $this->nurseRole->permissions()->sync([$vitalSignsPerm->id]);

        // Create schedules for nurse: Saturday, Monday, Wednesday from 16:00 to 22:00
        foreach (['saturday', 'monday', 'wednesday'] as $day) {
            Schedule::create([
                'clinic_id' => $this->clinic->id,
                'branch_id' => $this->branch->id,
                'clinic_staff_id' => $this->nurse->id,
                'day_of_week' => $day,
                'start_time' => '16:00:00',
                'end_time' => '22:00:00',
                'slot_duration' => 30,
                'is_active' => true,
            ]);
        }
    }

    /** @test */
    public function doctor_can_access_staff_management_screen_and_sees_real_database_staff()
    {
        $this->actingAs($this->doctor, 'staff');

        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->get('/mobile/doctor-admin/staff');

        $response->assertStatus(200);
        $response->assertSee('طاقم عمل العيادة');
        $response->assertSee('أ/ سارة محمود');
        $response->assertSee('أ/ مروة يوسف');
        // Working hours for nurse
        $response->assertSee('04:00 م - 10:00 م');
        $response->assertSee('السبت، الإثنين، الأربعاء');
        // Total staff count in summary
        $response->assertSee('إجمالي الطاقم: <strong>2</strong> أفراد', false);
    }

    /** @test */
    public function empty_state_is_rendered_when_clinic_has_no_assistants_or_secretaries()
    {
        // Delete all assistants and secretaries
        ClinicStaff::where('clinic_id', $this->clinic->id)
            ->where('staff_type', '!=', 'doctor')
            ->delete();

        $this->actingAs($this->doctor, 'staff');

        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->get('/mobile/doctor-admin/staff');

        $response->assertStatus(200);
        $response->assertSee('إجمالي الطاقم: <strong>0</strong> أفراد', false);
        $response->assertSee('لا يوجد موظفون في هذا القسم');
        $response->assertDontSee('أ/ سارة محمود');
    }

    /** @test */
    public function staff_member_with_manage_staff_permission_can_access_staff_screen()
    {
        // Grant manage_staff to secretaryRole
        $managePerm = Permission::where('key', 'manage_staff')->first();
        $this->secretaryRole->permissions()->syncWithoutDetaching([$managePerm->id]);

        $this->actingAs($this->secretary, 'staff');

        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_staff_id' => $this->secretary->id,
        ])->get('/mobile/doctor-admin/staff');

        $response->assertStatus(200);
        $response->assertSee('طاقم عمل العيادة');
    }

    /** @test */
    public function staff_member_without_manage_staff_permission_cannot_access_staff_screen()
    {
        // Secretary does not have manage_staff
        $this->actingAs($this->secretary, 'staff');

        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_staff_id' => $this->secretary->id,
        ])->get('/mobile/doctor-admin/staff');

        $response->assertStatus(403);
    }

    /** @test */
    public function patient_cannot_access_staff_management_screen()
    {
        $patient = Patient::create([
            'name' => 'عمر المريض',
            'phone' => '01599999999',
        ]);

        $this->actingAs($patient, 'patient');

        $response = $this->get('/mobile/doctor-admin/staff');
        $response->assertRedirect('/mobile/home');
    }

    /** @test */
    public function doctor_can_create_new_staff_member_with_working_shifts_via_api()
    {
        $token = $this->doctor->createToken('test_token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $payload = [
            'name' => 'أ/ نورا الشناوي',
            'phone' => '01099887766',
            'email' => 'noura@shifa.com',
            'password' => 'secret123',
            'staff_type' => 'nurse',
            'role_id' => $this->nurseRole->id,
            'branch_ids' => [$this->branch->id],
            'shift_start_time' => '14:00',
            'shift_end_time' => '22:00',
            'shift_days' => ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/staff', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'أ/ نورا الشناوي')
            ->assertJsonPath('data.staff_type', 'nurse');

        $createdStaff = ClinicStaff::where('phone', '01099887766')->first();
        $this->assertNotNull($createdStaff);
        $this->assertEquals(6, Schedule::where('clinic_staff_id', $createdStaff->id)->count());
        $this->assertStringContainsString('02:00 م - 10:00 م', $createdStaff->shift);
    }

    /** @test */
    public function doctor_can_update_staff_member_and_working_shifts_via_api()
    {
        $token = $this->doctor->createToken('test_token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        $payload = [
            'name' => 'أ/ سارة محمود المعدلة',
            'phone' => '01011122233',
            'staff_type' => 'secretary',
            'role_id' => $this->secretaryRole->id,
            'branch_ids' => [$this->branch->id],
            'shift_start_time' => '09:00',
            'shift_end_time' => '17:00',
            'shift_days' => ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'],
        ];

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/doctor/staff/' . $this->secretary->id, $payload);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'أ/ سارة محمود المعدلة');

        $this->secretary->refresh();
        $this->assertEquals('أ/ سارة محمود المعدلة', $this->secretary->name);
        $this->assertEquals(5, Schedule::where('clinic_staff_id', $this->secretary->id)->count());
        $this->assertStringContainsString('09:00 ص - 05:00 م', $this->secretary->shift);
    }

    /** @test */
    public function doctor_can_toggle_staff_status_and_delete_staff_via_api()
    {
        $token = $this->doctor->createToken('test_token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;

        // Toggle status to inactive
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->patchJson('/api/v1/doctor/staff/' . $this->secretary->id . '/toggle-status', [
                'is_active' => false,
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_active', false);

        $this->secretary->refresh();
        $this->assertFalse($this->secretary->is_active);

        // Delete staff
        $deleteResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->deleteJson('/api/v1/doctor/staff/' . $this->secretary->id);

        $deleteResponse->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('clinic_staff', ['id' => $this->secretary->id]);
    }

    /** @test */
    public function staff_screen_never_offers_or_preselects_the_doctors_own_role()
    {
        $this->actingAs($this->doctor, 'staff');
        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->get('/mobile/doctor-admin/staff');

        $response->assertOk();
        $roles = collect($response->viewData('data')['clinic_roles'])->pluck('id')->all();
        $this->assertEqualsCanonicalizing([$this->secretaryRole->id, $this->nurseRole->id], $roles);
        $this->assertStringNotContainsString('roleInput.value = roles[0].id', $response->getContent());
    }

    /** @test */
    public function new_clinic_with_only_the_doctor_role_offers_no_role_for_staff()
    {
        Role::whereIn('id', [$this->secretaryRole->id, $this->nurseRole->id])->update(['is_default' => true]);

        $this->actingAs($this->doctor, 'staff');
        $response = $this->withSession([
            'active_clinic_id' => $this->clinic->id,
            'active_doctor_id' => $this->doctor->id,
        ])->get('/mobile/doctor-admin/staff');

        $response->assertOk();
        $this->assertSame([], $response->viewData('data')['clinic_roles']);
        $response->assertSee('function noRolesHtml()', false);
    }

    /** @test */
    public function the_doctors_own_role_cannot_be_given_to_a_staff_member()
    {
        $token = $this->doctor->createToken('test_token', ['guard:clinic_staff', 'clinic:' . $this->clinic->id])->plainTextToken;
        $ownerRole = Role::where('clinic_id', $this->clinic->id)->where('is_default', true)->firstOrFail();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/doctor/staff', [
                'name' => 'أ/ تجربة',
                'phone' => '01099887700',
                'password' => 'secret123',
                'staff_type' => 'secretary',
                'role_id' => $ownerRole->id,
                'branch_ids' => [$this->branch->id],
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('role_id');

        $this->assertDatabaseMissing('clinic_staff', ['phone' => '01099887700']);
    }
}
