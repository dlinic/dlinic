<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StoreBranchApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $staffWithPermission;
    protected ClinicStaff $staffWithoutPermission;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب الأطفال وحديثي الولادة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل التخصصية',
            'doctor_name'   => 'د. محمد علي',
            'doctor_phone'  => '01012345678',
            'primary_color' => '#1E6BFF',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        // Doctor Role
        $doctorRole = Role::create([
            'clinic_id'   => $this->clinic->id,
            'name'        => 'طبيب معالج',
            'is_default'  => true,
        ]);

        // Doctor Staff
        $this->doctor = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $doctorRole->id,
            'name'        => 'د. محمد علي',
            'phone'       => '01012345678',
            'email'       => 'doctor@test.com',
            'password'    => bcrypt('password'),
            'staff_type'  => 'doctor',
            'is_active'   => true,
        ]);

        // Role with manage_branch_schedule
        $roleWithPerm = Role::create([
            'clinic_id'   => $this->clinic->id,
            'name'        => 'مدير العيادة',
            'is_default'  => false,
        ]);

        $perm = Permission::firstOrCreate(
            ['key' => 'manage_branch_schedule'],
            ['name' => 'إدارة مواعيد عمل الفروع والإجازات', 'is_active' => true]
        );
        $roleWithPerm->permissions()->syncWithoutDetaching([$perm->id]);

        $this->staffWithPermission = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $roleWithPerm->id,
            'name'        => 'أحمد السكرتير',
            'phone'       => '01122334455',
            'email'       => 'secretary@test.com',
            'password'    => bcrypt('password'),
            'staff_type'  => 'secretary',
            'is_active'   => true,
        ]);

        // Role without permission
        $roleWithoutPerm = Role::create([
            'clinic_id'   => $this->clinic->id,
            'name'        => 'ممرض',
            'is_default'  => false,
        ]);

        $this->staffWithoutPermission = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $roleWithoutPerm->id,
            'name'        => 'سعيد الممرض',
            'phone'       => '01233445566',
            'email'       => 'nurse@test.com',
            'password'    => bcrypt('password'),
            'staff_type'  => 'nurse',
            'is_active'   => true,
        ]);
    }

    public function test_doctor_can_create_new_branch_with_x_clinic_id_header(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $payload = [
            'name'            => 'فرع مدينة نصر (شارع عباس العقاد)',
            'phone'           => '01099887766',
            'address'         => 'عمارة النصر، الدور الثالث، شقة 6',
            'google_maps_url' => 'https://maps.google.com/?q=30.0561,31.3412',
            'latitude'        => 30.0561,
            'longitude'       => 31.3412,
            'status'          => 'active',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/branches', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم إنشاء وإضافة الفرع بنجاح.',
                'data'    => [
                    'clinic_id'       => $this->clinic->id,
                    'name'            => 'فرع مدينة نصر (شارع عباس العقاد)',
                    'phone'           => '01099887766',
                    'address'         => 'عمارة النصر، الدور الثالث، شقة 6',
                    'google_maps_url' => 'https://maps.google.com/?q=30.0561,31.3412',
                    'status'          => 'active',
                ],
            ]);

        $this->assertDatabaseHas('branches', [
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع مدينة نصر (شارع عباس العقاد)',
            'phone'     => '01099887766',
        ]);
    }

    public function test_staff_with_permission_can_create_new_branch(): void
    {
        Sanctum::actingAs($this->staffWithPermission, ['clinic:' . $this->clinic->id]);

        $payload = [
            'name'    => 'فرع المهندسين',
            'phone'   => '01211112222',
            'address' => 'شارع جامعة الدول العربية، الدور الثاني',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/branches', $payload);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.name', 'فرع المهندسين');

        $this->assertDatabaseHas('branches', [
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع المهندسين',
        ]);
    }

    public function test_staff_without_permission_is_forbidden(): void
    {
        Sanctum::actingAs($this->staffWithoutPermission, ['clinic:' . $this->clinic->id]);

        $payload = [
            'name'    => 'فرع بدون صلاحية',
            'address' => 'عنوان تجريبي',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/branches', $payload);

        $response->assertStatus(403);
    }

    public function test_unauthenticated_request_is_unauthorized(): void
    {
        $payload = [
            'name'    => 'فرع غير مسجل',
            'address' => 'عنوان تجريبي',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/branches', $payload);

        $response->assertStatus(401);
    }

    public function test_validation_fails_when_name_or_address_missing(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/branches', [
                'phone' => '01000000000',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'address']);
    }

    public function test_doctor_can_get_branches_with_weekly_schedules_from_schedules_table(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع المعادي الرئيسي',
            'phone'     => '01012345678',
            'address'   => 'برج الأطباء - شارع النصر',
            'status'    => 'active',
        ]);

        \App\Models\Schedule::create([
            'clinic_id'       => $this->clinic->id,
            'branch_id'       => $branch->id,
            'clinic_staff_id' => $this->doctor->id,
            'day_of_week'     => 'saturday',
            'start_time'      => '17:00:00',
            'end_time'        => '22:00:00',
            'slot_duration'   => 20,
            'capacity'        => 15,
            'is_active'       => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/doctor/branches-schedules');

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('clinic_id', $this->clinic->id);

        $branches = $response->json('data.branches');
        $this->assertNotEmpty($branches);

        $target = collect($branches)->firstWhere('id', $branch->id);
        $this->assertNotNull($target);
        $this->assertEquals('فرع المعادي الرئيسي', $target['name']);

        // Check Saturday working days in response
        $saturday = collect($target['working_days'])->firstWhere('day_key', 'saturday');
        $this->assertNotNull($saturday);
        $this->assertTrue($saturday['is_open']);
        $this->assertEquals('17:00:00', $saturday['start_time']);
        $this->assertEquals('22:00:00', $saturday['end_time']);
        $this->assertEquals(15, $saturday['capacity']);
    }

    public function test_doctor_can_update_weekly_schedule_for_branch(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع مدينة نصر',
            'address'   => 'شارع الطيران',
            'status'    => 'active',
        ]);

        $payload = [
            'slot_duration' => 25,
            'working_days'  => [
                [
                    'day'           => 'saturday',
                    'is_open'       => true,
                    'start_time'    => '16:00',
                    'end_time'      => '21:00',
                    'slot_duration' => 25,
                    'capacity'      => 12,
                ],
                [
                    'day'     => 'sunday',
                    'is_open' => false,
                ],
                [
                    'day'           => 'monday',
                    'is_open'       => true,
                    'start_time'    => '18:00',
                    'end_time'      => '23:00',
                    'slot_duration' => 25,
                    'capacity'      => 10,
                ],
            ],
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/branches/{$branch->id}/schedules", $payload);

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', 'تم حفظ وتحديث جدول مواعيد العمل الأسبوعي للفرع بنجاح.');

        $this->assertDatabaseHas('schedules', [
            'clinic_id'   => $this->clinic->id,
            'branch_id'   => $branch->id,
            'day_of_week' => 'saturday',
            'is_active'   => true,
            'capacity'    => 12,
        ]);

        $this->assertDatabaseHas('schedules', [
            'clinic_id'   => $this->clinic->id,
            'branch_id'   => $branch->id,
            'day_of_week' => 'sunday',
            'is_active'   => false,
        ]);
    }
}
