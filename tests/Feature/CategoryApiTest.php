<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\PatientGlobalProfile;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CategoryApiTest extends TestCase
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
            'name'      => 'طب وجراحة العيون',
            'is_active' => true,
        ]);

        // Main Clinic
        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز النور التخصصي للعيون',
            'doctor_name'   => 'د. حازم طارق',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#2563EB',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        // Other Clinic for Tenant Isolation checks
        $this->otherClinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة البصائر',
            'doctor_name'   => 'د. عادل إبراهيم',
            'doctor_phone'  => '01099998888',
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

        // Doctor Staff (Doctor always bypasses permission checks)
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'استشاري العيون الرئيسي',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. حازم طارق',
            'phone'      => '01011112222',
            'email'      => 'doctor.hazem@clinic.com',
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
            'name'       => 'سارة (استقبال مخول)',
            'phone'      => '01033332222',
            'email'      => 'reception@clinic.com',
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
            'name'       => 'فني تمريض',
            'phone'      => '01044445555',
            'email'      => 'nurse.eye@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'nurse',
            'is_active'  => true,
        ]);
    }

    protected function authenticateAs(ClinicStaff $staff): void
    {
        Sanctum::actingAs($staff, ['clinic:' . $staff->clinic_id]);
    }

    /**
     * Test Doctor can create a category.
     */
    public function test_doctor_can_create_category(): void
    {
        $this->authenticateAs($this->doctor);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/categories', [
                'name' => 'فحوصات قاع العين والشبكية',
            ]);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم إنشاء التصنيف بنجاح.',
                'data'    => [
                    'clinic_id' => $this->clinic->id,
                    'name'      => 'فحوصات قاع العين والشبكية',
                ],
            ]);

        $this->assertDatabaseHas('categories', [
            'clinic_id' => $this->clinic->id,
            'name'      => 'فحوصات قاع العين والشبكية',
        ]);
    }

    /**
     * Test validation requires name.
     */
    public function test_category_validation_requires_name(): void
    {
        $this->authenticateAs($this->doctor);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/categories', [
                'name' => '',
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors' => ['name']]);
    }

    /**
     * Test Doctor can list categories with services and uncategorized services.
     */
    public function test_doctor_can_list_categories_with_services_and_uncategorized(): void
    {
        $this->authenticateAs($this->doctor);

        $cat1 = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'عمليات تصحيح الإبصار',
        ]);

        Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $cat1->id,
            'title'       => 'ليزك مخصص تفصيلي',
            'price'       => 5000.00,
            'is_active'   => true,
        ]);

        // Uncategorized service (category_id is null)
        Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => null,
            'title'       => 'كشف استشاري عام بدون تصنيف',
            'price'       => 350.00,
            'is_active'   => true,
        ]);

        // Category for other clinic
        Category::create([
            'clinic_id' => $this->otherClinic->id,
            'name'      => 'تصنيف عيادة أخرى',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/categories');

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'clinic_id' => $this->clinic->id,
                'count'     => 1,
            ]);

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('عمليات تصحيح الإبصار', $response->json('data.0.name'));
        $this->assertCount(1, $response->json('data.0.services'));
        $this->assertSame('ليزك مخصص تفصيلي', $response->json('data.0.services.0.title'));

        // Check uncategorized services
        $this->assertCount(1, $response->json('uncategorized_services'));
        $this->assertSame('كشف استشاري عام بدون تصنيف', $response->json('uncategorized_services.0.title'));

        // Ensure other clinic data is not present
        $this->assertStringNotContainsString('تصنيف عيادة أخرى', json_encode($response->json()));
    }

    /**
     * Test Doctor can show single category.
     */
    public function test_doctor_can_show_category(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'كشوفات تخصصية',
        ]);

        Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'فحص القرنية المخروطية',
            'price'       => 450.00,
            'is_active'   => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'   => $category->id,
                    'name' => 'كشوفات تخصصية',
                ],
            ]);

        $this->assertCount(1, $response->json('data.services'));
    }

    /**
     * Test Doctor can update category name.
     */
    public function test_doctor_can_update_category(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'اسم قديم للتصنيف',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/categories/{$category->id}", [
                'name' => 'اسم حديث ومعدل للتصنيف',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تحديث بيانات التصنيف بنجاح.',
                'data'    => [
                    'name' => 'اسم حديث ومعدل للتصنيف',
                ],
            ]);

        $this->assertDatabaseHas('categories', [
            'id'   => $category->id,
            'name' => 'اسم حديث ومعدل للتصنيف',
        ]);
    }

    /**
     * Test Doctor can delete category safely when it has no linked services.
     */
    public function test_doctor_can_delete_category(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تصنيف فارغ يراد حذفه',
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/categories/{$category->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف التصنيف بنجاح.',
            ]);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    /**
     * Test cannot delete category if it has linked services, and returns services with id and name.
     */
    public function test_cannot_delete_category_with_linked_services(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تصنيف يحتوي على خدمات',
        ]);

        $service1 = Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'فحص قاع العين المتقدم',
            'price'       => 400.00,
            'is_active'   => true,
        ]);

        $service2 = Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'تصوير القرنية الطبقي',
            'price'       => 600.00,
            'is_active'   => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/categories/{$category->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success'        => false,
                'services_count' => 2,
                'services'       => [
                    [
                        'id'   => $service1->id,
                        'name' => 'فحص قاع العين المتقدم',
                    ],
                    [
                        'id'   => $service2->id,
                        'name' => 'تصوير القرنية الطبقي',
                    ],
                ],
            ]);

        // Category was NOT deleted
        $this->assertDatabaseHas('categories', ['id' => $category->id]);
    }

    /**
     * Test authorized staff can manage categories.
     */
    public function test_authorized_staff_can_create_and_manage_categories(): void
    {
        $this->authenticateAs($this->authorizedStaff);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/categories', [
                'name' => 'تصنيف مضاف من موظفة الاستقبال',
            ]);

        $response->assertStatus(201)
            ->assertJson(['success' => true]);
    }

    /**
     * Test unauthorized staff without manage_services is rejected with 403.
     */
    public function test_unauthorized_staff_cannot_manage_categories(): void
    {
        $this->authenticateAs($this->unauthorizedStaff);

        // Try to store
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/categories', [
                'name' => 'محاولة غير مصرح بها',
            ]);

        $response->assertStatus(403);
    }

    /**
     * Test clinic tenant isolation: cannot view or modify category belonging to another clinic.
     */
    public function test_tenant_isolation_cannot_access_other_clinic_category(): void
    {
        $this->authenticateAs($this->doctor);

        $otherCategory = Category::create([
            'clinic_id' => $this->otherClinic->id,
            'name'      => 'تصنيف عيادة أخرى حصري',
        ]);

        // Show
        $showRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/categories/{$otherCategory->id}");
        $showRes->assertStatus(404);

        // Update
        $updateRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/categories/{$otherCategory->id}", [
                'name' => 'محاولة قرصنة',
            ]);
        $updateRes->assertStatus(404);

        // Delete
        $deleteRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/categories/{$otherCategory->id}");
        $deleteRes->assertStatus(404);

        // Verify category is untouched
        $this->assertDatabaseHas('categories', [
            'id'   => $otherCategory->id,
            'name' => 'تصنيف عيادة أخرى حصري',
        ]);
    }

    /**
     * Test patient can list categories with only active services.
     */
    public function test_patient_can_view_categories_with_active_services(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'مريض العيادة المتطوع',
            'phone'     => '01055557777',
        ]);

        Sanctum::actingAs($patient, ['clinic:' . $this->clinic->id]);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فحوصات البصر',
        ]);

        // Active service in category
        Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'قياس ضغط العين',
            'price'       => 120.00,
            'is_active'   => true,
        ]);

        // Inactive service in category (should NOT appear for patient)
        Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'فحص تجريبي معطل',
            'price'       => 200.00,
            'is_active'   => false,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/categories');

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'clinic_id' => $this->clinic->id,
            ]);

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('فحوصات البصر', $response->json('data.0.name'));

        // Only active service should be in the category services array
        $services = $response->json('data.0.services');
        $this->assertCount(1, $services);
        $this->assertSame('قياس ضغط العين', $services[0]['title']);
    }

    /**
     * Test patient in Workspace environment switches clinic correctly via X-Clinic-ID.
     */
    public function test_patient_workspace_header_resolves_acting_clinic_categories(): void
    {
        $globalProfile = PatientGlobalProfile::create([
            'phone'    => '01088889999',
            'name'     => 'مريض متعدد العيادات',
            'password' => bcrypt('password123'),
        ]);

        $patient1 = Patient::create([
            'clinic_id'         => $this->clinic->id,
            'global_profile_id' => $globalProfile->id,
            'name'              => 'مريض متعدد العيادات',
            'phone'             => '01088889999',
            'password'          => $globalProfile->password,
        ]);

        $patient2 = Patient::create([
            'clinic_id'         => $this->otherClinic->id,
            'global_profile_id' => $globalProfile->id,
            'name'              => 'مريض متعدد العيادات',
            'phone'             => '01088889999',
            'password'          => $globalProfile->password,
        ]);

        // Real Sanctum token with abilities for both workspace clinics
        $token = $patient1->createToken('workspace_token', [
            'guard:patient',
            'clinic:' . $this->clinic->id,
            'clinic:' . $this->otherClinic->id,
        ])->plainTextToken;

        // Category in clinic 1
        Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تصنيف عيادة النور',
        ]);

        // Category in clinic 2
        Category::create([
            'clinic_id' => $this->otherClinic->id,
            'name'      => 'تصنيف عيادة البصائر',
        ]);

        // Request for clinic 1
        $res1 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/categories');

        $res1->assertStatus(200);
        $this->assertCount(1, $res1->json('data'));
        $this->assertSame('تصنيف عيادة النور', $res1->json('data.0.name'));

        // Request for clinic 2 (Workspace Switch)
        $res2 = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->withHeader('X-Clinic-ID', (string) $this->otherClinic->id)
            ->getJson('/api/v1/patient/categories');

        $res2->assertStatus(200);
        $this->assertCount(1, $res2->json('data'));
        $this->assertSame('تصنيف عيادة البصائر', $res2->json('data.0.name'));
    }
}
