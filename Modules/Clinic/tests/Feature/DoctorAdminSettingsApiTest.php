<?php

namespace Modules\Clinic\Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorAdminSettingsApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinicPediatrics;
    protected Clinic $clinicDental;
    protected ClinicStaff $doctorPediatrics;
    protected ClinicStaff $doctorDental;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected string $doctorToken;
    protected string $authorizedStaffToken;
    protected string $unauthorizedStaffToken;

    protected function setUp(): void
    {
        parent::setUp();

        $pediatricsSpecialty = Specialty::create([
            'name' => 'طب الأطفال والمبتسرين',
            'slug' => 'pediatrics',
            'is_active' => true,
        ]);

        $dentistrySpecialty = Specialty::create([
            'name' => 'طب وجراحة الأسنان',
            'slug' => 'dentistry',
            'is_active' => true,
        ]);

        $this->clinicPediatrics = Clinic::create([
            'specialty_id' => $pediatricsSpecialty->id,
            'name' => 'مجمع الأمل الطبي للأطفال',
            'doctor_name' => 'د. سارة أحمد حسن',
            'doctor_phone' => '01234567890',
            'primary_color' => '#0284c7',
            'slug' => 'elamal-pediatrics',
            'status' => 'active',
        ]);

        $this->clinicDental = Clinic::create([
            'specialty_id' => $dentistrySpecialty->id,
            'name' => 'مركز النخبة لطب الأسنان',
            'doctor_name' => 'د. طارق محمود المنشاوي',
            'doctor_phone' => '01099887766',
            'primary_color' => '#0d9488',
            'slug' => 'el-nokhba-dental',
            'status' => 'active',
        ]);

        // Branches
        Branch::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'name' => 'فرع الدقي',
            'address' => 'الدقي، الجيزة',
            'status' => 'active',
        ]);
        Branch::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'name' => 'فرع الشيخ زايد',
            'address' => 'الشيخ زايد',
            'status' => 'active',
        ]);

        // Permissions
        $manageSettingsPerm = Permission::create([
            'key' => 'manage_clinic_settings',
            'name' => 'إدارة إعدادات العيادة',
            'is_active' => true,
        ]);

        // Roles
        $doctorRole = Role::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'name' => 'طبيب مالك',
            'is_default' => true,
        ]);

        $managerRole = Role::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'name' => 'مدير العيادة',
            'is_default' => false,
        ]);
        $managerRole->permissions()->attach($manageSettingsPerm->id);

        $nurseRole = Role::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'name' => 'تمريض',
            'is_default' => false,
        ]);

        // Doctor
        $this->doctorPediatrics = ClinicStaff::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'role_id' => $doctorRole->id,
            'name' => 'د. سارة أحمد حسن',
            'title' => 'استشاري أول طب الأطفال والحديثي الولادة',
            'specialty' => 'طب الأطفال والمبتسرين',
            'experience_years' => 16,
            'email' => 'sara@example.com',
            'phone' => '01234567890',
            'password' => bcrypt('password123'),
            'staff_type' => 'doctor',
            'status' => 'active',
        ]);

        // Authorized Staff (has manage_clinic_settings permission)
        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'role_id' => $managerRole->id,
            'name' => 'أحمد المدير',
            'title' => 'مدير إداري',
            'email' => 'manager@example.com',
            'phone' => '01011112222',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'status' => 'active',
        ]);

        // Unauthorized Staff (no manage_clinic_settings permission)
        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id' => $this->clinicPediatrics->id,
            'role_id' => $nurseRole->id,
            'name' => 'سارة التمريض',
            'title' => 'ممرضة',
            'email' => 'nurse@example.com',
            'phone' => '01033334444',
            'password' => bcrypt('password123'),
            'staff_type' => 'nurse',
            'status' => 'active',
        ]);

        $this->doctorToken = $this->doctorPediatrics->createToken('doc', ['guard:clinic_staff', 'clinic:' . $this->clinicPediatrics->id])->plainTextToken;
        $this->authorizedStaffToken = $this->authorizedStaff->createToken('mgr', ['guard:clinic_staff', 'clinic:' . $this->clinicPediatrics->id])->plainTextToken;
        $this->unauthorizedStaffToken = $this->unauthorizedStaff->createToken('nrs', ['guard:clinic_staff', 'clinic:' . $this->clinicPediatrics->id])->plainTextToken;
    }

    public function test_doctor_can_access_settings_api(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->doctorToken,
            'X-Clinic-ID' => (string) $this->clinicPediatrics->id,
        ])->getJson('/api/v1/doctor/settings');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'doctor_name' => 'د. سارة أحمد حسن',
                    'specialty' => 'طب الأطفال والمبتسرين',
                    'branches_count' => 2,
                    'experience_years' => 16,
                    'clinic_id' => $this->clinicPediatrics->id,
                ],
            ]);
    }

    public function test_staff_with_manage_clinic_settings_permission_can_access(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->authorizedStaffToken,
            'X-Clinic-ID' => (string) $this->clinicPediatrics->id,
        ])->getJson('/api/v1/doctor/settings');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'doctor_name' => 'د. سارة أحمد حسن',
                    'branches_count' => 2,
                ],
            ]);
    }

    public function test_staff_without_permission_is_forbidden_403(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'Authorization' => 'Bearer ' . $this->unauthorizedStaffToken,
            'X-Clinic-ID' => (string) $this->clinicPediatrics->id,
        ])->getJson('/api/v1/doctor/settings');

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_unauthorized_401(): void
    {
        $response = $this->withHeaders([
            'Accept' => 'application/json',
            'X-Clinic-ID' => (string) $this->clinicPediatrics->id,
        ])->getJson('/api/v1/doctor/settings');

        $response->assertStatus(401);
    }

    public function test_doctor_admin_settings_view_contains_bound_hero_card_elements_and_hydration(): void
    {
        $response = $this->actingAs($this->doctorPediatrics, 'staff')
            ->withSession([
                'active_clinic_id' => $this->clinicPediatrics->id,
                'active_doctor_id' => $this->doctorPediatrics->id,
            ])
            ->get('/mobile/doctor-admin/settings');

        $response->assertOk();
        $response->assertSee('doctor-hero-avatar', false);
        $response->assertSee('doctor-hero-name', false);
        $response->assertSee('doctor-hero-title', false);
        $response->assertSee('doctor-hero-experience', false);
        $response->assertSee('doctor-hero-branches', false);
        $response->assertSee('doctor-hero-specialty', false);
        $response->assertSee('/api/v1/doctor/settings', false);
    }
}
