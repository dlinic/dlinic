<?php

namespace Tests\Feature\Admin;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin user
        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        // Create a specialty and clinic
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

    /**
     * Test admin can view branches index page.
     */
    public function test_admin_can_view_branches_index_page(): void
    {
        $response = $this->actingAs($this->admin)
            ->withoutMiddleware([
                \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
                \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            ])
            ->get('/admin/branches');

        $response->assertOk();
    }

    /**
     * Test admin can create a branch with valid fields.
     */
    public function test_admin_can_create_branch_with_valid_fields(): void
    {
        $branchData = [
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع التجمع الخامس',
            'phone' => '022345678',
            'address' => 'شارع التسعين، التجمع الخامس',
            'google_maps_url' => 'https://maps.google.com/?q=New+Cairo',
            'latitude' => 30.0275,
            'longitude' => 31.4913,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.branches.store'), $branchData);

        $response->assertRedirect(route('admin.branches.index'));
        $this->assertDatabaseHas('branches', [
            'name' => 'فرع التجمع الخامس',
            'latitude' => 30.0275,
            'longitude' => 31.4913,
        ]);
    }

    /**
     * Test validation fails when only latitude is provided.
     */
    public function test_validation_fails_when_only_latitude_provided(): void
    {
        $branchData = [
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع مدينة نصر',
            'address' => 'شارع عباس العقاد، مدينة نصر',
            'latitude' => 30.0275,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.branches.store'), $branchData);

        $response->assertSessionHasErrors(['longitude']);
    }

    /**
     * Test validation fails when only longitude is provided.
     */
    public function test_validation_fails_when_only_longitude_provided(): void
    {
        $branchData = [
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع المهندسين',
            'address' => 'شارع جامعة الدول العربية',
            'longitude' => 31.4913,
            'status' => 'active',
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.branches.store'), $branchData);

        $response->assertSessionHasErrors(['latitude']);
    }

    /**
     * Test admin can toggle branch status.
     */
    public function test_admin_can_toggle_branch_status(): void
    {
        $branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name' => 'فرع الدقي',
            'address' => 'شارع التحرير، الدقي',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.branches.toggle-status', $branch), [
                'status' => 'inactive',
            ]);

        $response->assertJson([
            'success' => true,
            'status' => 'inactive',
        ]);

        $branch->refresh();
        $this->assertEquals('inactive', $branch->status);
    }
}
