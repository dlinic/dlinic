<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. محمد علي',
            'doctor_phone' => '01012345678',
            'name' => 'عيادة السلام للأطفال',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);
    }

    public function test_admin_can_view_permissions_index_page(): void
    {
        $permission = Permission::create([
            'name' => 'عرض المرضى',
            'key' => 'view_patients',
            'description' => 'صلاحية عرض سجلات المرضى',
            'is_active' => true,
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'طبيب',
            'is_default' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $response = $this->actingAs($this->admin)
            ->withoutMiddleware([
                \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
                \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            ])
            ->get('/admin/permissions');

        $response->assertOk();
        $response->assertViewHas('permissions');
        $response->assertSee('view_patients');
    }

    public function test_admin_can_view_permission_show_page(): void
    {
        $permission = Permission::create([
            'name' => 'إدارة المواعيد',
            'key' => 'manage_appointments',
            'description' => 'صلاحية إدارة المواعيد',
            'is_active' => true,
        ]);

        $role = Role::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'سكرتارية',
            'is_default' => false,
        ]);

        $role->permissions()->attach($permission->id);

        $response = $this->actingAs($this->admin)
            ->withoutMiddleware([
                \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
                \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            ])
            ->get('/admin/permissions/'.$permission->key);

        $response->assertOk();
        $response->assertViewHas('permission');
    }
}
