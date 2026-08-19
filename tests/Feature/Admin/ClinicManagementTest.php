<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\Feature;
use App\Models\Package;
use App\Models\Specialty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClinicManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Specialty $specialty;
    protected Package $package;

    protected function setUp(): void
    {
        parent::setUp();

        // Create an admin user
        $this->admin = User::factory()->create();

        // Create a specialty
        $this->specialty = Specialty::create([
            'name' => 'طب الأسنان',
            'is_active' => true,
        ]);

        // Create a package
        $this->package = Package::create([
            'name' => 'الباقة الفضية',
            'price' => 150.00,
            'billing_cycle' => 'monthly',
            'is_active' => true,
        ]);
    }

    /**
     * Test admin can view clinics index page.
     */
    public function test_admin_can_view_clinics_index_page(): void
    {
        $response = $this->actingAs($this->admin)
            ->withoutMiddleware([
                \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
                \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            ])
            ->get('/admin/clinics');

        $response->assertOk();
    }

    /**
     * Test creating a clinic with white-label app type does not generate workspace QR token.
     */
    public function test_admin_can_create_clinic_with_white_label_app_type(): void
    {
        $clinicData = [
            'doctor_name' => 'د. حسام حسن',
            'doctor_phone' => '01012345678',
            'doctor_email' => 'hosam@example.com',
            'name' => 'مركز النخبة للأسنان',
            'specialty_id' => $this->specialty->id,
            'description' => 'عيادة أسنان تخصصية',
            'primary_color' => '#123456',
            'secondary_color' => '#654321',
            'status' => 'active',
            'package_id' => $this->package->id,
            'app_type' => 'white_label',
            'starts_at' => date('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.store'), $clinicData);

        $response->assertRedirect(route('admin.clinics.index'));
        $this->assertDatabaseHas('clinics', [
            'name' => 'مركز النخبة للأسنان',
            'app_type' => 'white_label',
            'workspace_qr_token' => null,
        ]);
    }

    /**
     * Test creating a clinic with workspace app type generates a workspace QR token.
     */
    public function test_admin_can_create_clinic_with_workspace_app_type(): void
    {
        $clinicData = [
            'doctor_name' => 'د. خالد سليم',
            'doctor_phone' => '01211112222',
            'doctor_email' => 'khaled@example.com',
            'name' => 'مجمع رعاية الفم',
            'specialty_id' => $this->specialty->id,
            'description' => 'عيادة أسنان تخصصية',
            'primary_color' => '#123456',
            'secondary_color' => '#654321',
            'status' => 'active',
            'package_id' => $this->package->id,
            'app_type' => 'workspace',
            'starts_at' => date('Y-m-d'),
        ];

        $response = $this->actingAs($this->admin)
            ->post(route('admin.clinics.store'), $clinicData);

        $response->assertRedirect(route('admin.clinics.index'));
        
        $clinic = Clinic::where('name', 'مجمع رعاية الفم')->first();
        $this->assertNotNull($clinic);
        $this->assertEquals('workspace', $clinic->app_type);
        $this->assertNotNull($clinic->workspace_qr_token);
        $this->assertEquals(64, strlen($clinic->workspace_qr_token));
    }

    /**
     * Test app_type cannot be changed via update.
     */
    public function test_app_type_is_not_changeable_via_update_request(): void
    {
        $clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $this->specialty->id,
            'doctor_name' => 'د. رامي سعيد',
            'doctor_phone' => '01122223333',
            'name' => 'عيادة رامي التخصصية',
            'primary_color' => '#000000',
            'app_type' => 'white_label',
            'status' => 'active',
            'slug' => 'rami-clinic',
        ]);

        $updateData = [
            'doctor_name' => 'د. رامي سعيد المعدل',
            'doctor_phone' => '01122223333',
            'name' => 'عيادة رامي التخصصية',
            'specialty_id' => $this->specialty->id,
            'primary_color' => '#000000',
            'status' => 'active',
            'package_id' => $this->package->id,
            'app_type' => 'workspace', // Attempting to change to workspace
        ];

        $response = $this->actingAs($this->admin)
            ->put(route('admin.clinics.update', $clinic), $updateData);

        $response->assertSessionHasNoErrors();
        $clinic->refresh();
        $this->assertEquals('د. رامي سعيد المعدل', $clinic->doctor_name);
        $this->assertEquals('white_label', $clinic->app_type); // Remains white_label
        $this->assertNull($clinic->workspace_qr_token);
    }
}
