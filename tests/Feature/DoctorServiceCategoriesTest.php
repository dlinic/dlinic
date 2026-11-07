<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DoctorServiceCategoriesTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Clinic $otherClinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected Permission $servicesPermission;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب الأطفال وحديثي الولادة',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز المستقبل الطبي',
            'doctor_name'   => 'د. أحمد سمير',
            'doctor_phone'  => '01012345678',
            'primary_color' => '#2563EB',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->otherClinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل',
            'doctor_name'   => 'د. محمود علي',
            'doctor_phone'  => '01087654321',
            'primary_color' => '#059669',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        // Permission: manage_services
        $this->servicesPermission = Permission::firstOrCreate(
            ['key' => 'manage_services'],
            [
                'name'        => 'إدارة الخدمات والأسعار',
                'description' => 'إضافة وتعديل وحذف وتفعيل خدمات وتصنيفات العيادة.',
                'is_active'   => true,
            ]
        );

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'الطبيب الرئيسي',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. أحمد سمير',
            'phone'      => '01012345678',
            'email'      => 'doctor.ahmed@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active'  => true,
        ]);

        // Authorized Secretary Staff
        $authorizedRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'سكرتارية الاستقبال المعتمدة',
        ]);
        $authorizedRole->permissions()->attach($this->servicesPermission->id);

        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $authorizedRole->id,
            'name'       => 'منى (استقبال مخول)',
            'phone'      => '01033334444',
            'email'      => 'reception.mona@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        // Unauthorized Staff
        $unauthorizedRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'مساعد تمريض',
        ]);

        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $unauthorizedRole->id,
            'name'       => 'خالد (تمريض غير مخول)',
            'phone'      => '01055556666',
            'email'      => 'nurse.khaled@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'nurse',
            'is_active'  => true,
        ]);
    }

    /**
     * Test Doctor can view service categories screen in Section 6.
     */
    public function test_doctor_can_view_service_categories_screen(): void
    {
        $this->actingAs($this->doctor, 'staff');

        Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'كشوفات واستشارات تخصصية',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get('/mobile/doctor-admin/service-categories');

        $response->assertStatus(200);
        $response->assertSee('تصنيفات الخدمات');
        $response->assertSee('كشوفات واستشارات تخصصية');
        $response->assertSee('إضافة تصنيف');
    }

    /**
     * Test authorized staff with manage_services permission can access the screen.
     */
    public function test_authorized_staff_can_view_service_categories_screen(): void
    {
        $this->actingAs($this->authorizedStaff, 'staff');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->get('/mobile/doctor-admin/service-categories');

        $response->assertStatus(200);
        $response->assertSee('تصنيفات الخدمات');
    }

    /**
     * Test unauthorized staff without manage_services is rejected with 403 on API.
     */
    public function test_unauthorized_staff_cannot_manage_categories(): void
    {
        Sanctum::actingAs($this->unauthorizedStaff, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/categories', [
                'name' => 'محاولة غير مصرح بها',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test Doctor can create a service category with X-Clinic-ID header.
     */
    public function test_doctor_can_create_service_category_with_x_clinic_id(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/clinic-service-categories', [
                'name' => 'فحوصات الموجات الصوتية والسونار',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id' => $this->clinic->id,
                    'name'      => 'فحوصات الموجات الصوتية والسونار',
                ],
            ]);

        $this->assertDatabaseHas('categories', [
            'clinic_id' => $this->clinic->id,
            'name'      => 'فحوصات الموجات الصوتية والسونار',
        ]);
    }

    /**
     * Test validation error when name is missing.
     */
    public function test_create_category_validation_error_when_name_is_missing(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/clinic-service-categories', [
                'name' => '',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['errors' => ['name']]);
    }

    /**
     * Test Doctor can update a service category.
     */
    public function test_doctor_can_update_service_category(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'اسم قديم',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/clinic-service-categories/{$category->id}", [
                'name' => 'اسم جديد محدث',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseHas('categories', [
            'id'   => $category->id,
            'name' => 'اسم جديد محدث',
        ]);
    }

    /**
     * Test Doctor can delete unlinked service category.
     */
    public function test_doctor_can_delete_unlinked_category(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تصنيف بدون خدمات',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/clinic-service-categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        $this->assertDatabaseMissing('categories', [
            'id' => $category->id,
        ]);
    }

    /**
     * Test cannot delete category if it has linked services.
     */
    public function test_cannot_delete_category_with_linked_services(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic->id]);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تصنيف مرتبط بخدمة',
        ]);

        Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'كشف استشاري أطفال',
            'price'       => 400.00,
            'is_active'   => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/clinic-service-categories/{$category->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
        ]);
    }

    /**
     * Test mobile controller endpoints work with session/CSRF.
     */
    public function test_mobile_controller_endpoints(): void
    {
        $this->actingAs($this->doctor, 'staff');

        // Store
        $postRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/mobile/doctor-admin/service-categories', [
                'name' => 'تصنيف عبر الموبايل كنترولر',
            ]);

        $postRes->assertStatus(201)
            ->assertJson(['success' => true]);

        $cat = Category::where('name', 'تصنيف عبر الموبايل كنترولر')->firstOrFail();

        // Update
        $putRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/mobile/doctor-admin/service-categories/{$cat->id}", [
                'name' => 'تصنيف معدل عبر الكنترولر',
            ]);
        $putRes->assertStatus(200);

        // Delete
        $delRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/mobile/doctor-admin/service-categories/{$cat->id}");
        $delRes->assertStatus(200);

        $this->assertDatabaseMissing('categories', ['id' => $cat->id]);
    }
}
