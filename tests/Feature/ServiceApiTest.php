<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Category;
use App\Models\Patient;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Service;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ServiceApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Clinic $otherClinic;
    protected Branch $branch1;
    protected Branch $branch2;
    protected Branch $otherBranch;
    protected ClinicStaff $doctor;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected Permission $servicesPermission;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب وجراحة القلب',
            'is_active' => true,
        ]);

        // Main Clinic
        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الأمل التخصصية',
            'doctor_name'   => 'د. أحمد خليل',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#1E6BFF',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        // Other Clinic for Tenant Isolation checks
        $this->otherClinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الشفاء',
            'doctor_name'   => 'د. محمود علي',
            'doctor_phone'  => '01099998888',
            'primary_color' => '#059669',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        // Branches
        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع المعادي',
            'phone'     => '01011113333',
            'address'   => 'شارع النصر، المعادي',
            'status'    => 'active',
        ]);

        $this->branch2 = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع التجمع الخامس',
            'phone'     => '01011114444',
            'address'   => 'شارع التسعين، التجمع الخامس',
            'status'    => 'active',
        ]);

        $this->otherBranch = Branch::create([
            'clinic_id' => $this->otherClinic->id,
            'name'      => 'فرع الجيزة لعيادة أخرى',
            'phone'     => '01055556666',
            'address'   => 'شارع الهرم، الجيزة',
            'status'    => 'active',
        ]);

        // Permission: manage_services
        $this->servicesPermission = Permission::firstOrCreate(
            ['key' => 'manage_services'],
            [
                'name'        => 'إدارة الخدمات والأسعار',
                'description' => 'إضافة وتعديل وحذف وتفعيل خدمات العيادة وأسعارها.',
                'is_active'   => true,
            ]
        );

        // Doctor Staff (Doctor always bypasses permission checks)
        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'طبيب معالج رئيسي',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. أحمد خليل',
            'phone'      => '01011112222',
            'email'      => 'doctor@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'doctor',
            'is_active'  => true,
        ]);

        // Authorized Secretary Staff (has manage_services permission)
        $authorizedRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'سكرتيرة مخولة',
        ]);
        $authorizedRole->permissions()->attach($this->servicesPermission->id);

        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $authorizedRole->id,
            'name'       => 'أستاذة مريم (سكرتيرة مخولة)',
            'phone'      => '01022223333',
            'email'      => 'secretary.auth@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        // Unauthorized Staff (e.g. nurse without manage_services)
        $unauthorizedRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تمريض',
        ]);

        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $unauthorizedRole->id,
            'name'       => 'ممرضة العيادة',
            'phone'      => '01033334444',
            'email'      => 'nurse@clinic.com',
            'password'   => bcrypt('password123'),
            'staff_type' => 'nurse',
            'is_active'  => true,
        ]);
    }

    /**
     * Helper to authenticate staff member with Sanctum.
     */
    protected function authenticateAs(ClinicStaff $staff): void
    {
        Sanctum::actingAs($staff, ['clinic:' . $staff->clinic_id]);
    }

    /**
     * Test Doctor can list clinic services and filter.
     */
    public function test_doctor_can_list_services(): void
    {
        $this->authenticateAs($this->doctor);

        // Create service for all branches (branch_id = null)
        Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => null,
            'title'     => 'كشف استشاري عام (كل الفروع)',
            'price'     => 400.00,
            'is_active' => true,
        ]);

        // Create service for branch1
        Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch1->id,
            'title'     => 'رسم قلب مجهد (فرع المعادي فقط)',
            'price'     => 350.00,
            'is_active' => true,
        ]);

        // Service for other clinic
        Service::create([
            'clinic_id' => $this->otherClinic->id,
            'branch_id' => null,
            'title'     => 'خدمة عيادة أخرى',
            'price'     => 999.00,
            'is_active' => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/services');

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'clinic_id' => $this->clinic->id,
                'count'     => 2,
            ]);

        $this->assertCount(2, $response->json('data'));
        $this->assertStringNotContainsString('خدمة عيادة أخرى', json_encode($response->json('data')));
    }

    /**
     * Test Doctor can create a global service (branch_id = null) and specific branch service.
     */
    public function test_doctor_can_create_service(): void
    {
        $this->authenticateAs($this->doctor);

        // 1. Create global service
        $payload1 = [
            'title'     => 'كشف استشاري قلب',
            'price'     => 450.00,
            'branch_id' => null,
            'is_active' => true,
        ];

        $res1 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', $payload1);

        $res1->assertStatus(201)
            ->assertJson([
                'success' => true,
                'message' => 'تم إضافة الخدمة بنجاح.',
                'data'    => [
                    'clinic_id' => $this->clinic->id,
                    'branch_id' => null,
                    'title'     => 'كشف استشاري قلب',
                    'price'     => '450.00',
                    'is_active' => true,
                ],
            ]);

        $this->assertDatabaseHas('services', [
            'clinic_id' => $this->clinic->id,
            'branch_id' => null,
            'title'     => 'كشف استشاري قلب',
            'is_active' => 1,
        ]);

        // 2. Create specific branch service
        $payload2 = [
            'title'     => 'إيكو قلب متقدم',
            'price'     => 700.50,
            'branch_id' => $this->branch1->id,
        ];

        $res2 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', $payload2);

        $res2->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id' => $this->clinic->id,
                    'branch_id' => $this->branch1->id,
                    'title'     => 'إيكو قلب متقدم',
                    'price'     => '700.50',
                    'is_active' => true, // default
                ],
            ]);
    }

    /**
     * Test validation fails when branch does not belong to clinic.
     */
    public function test_cannot_create_service_with_branch_from_other_clinic(): void
    {
        $this->authenticateAs($this->doctor);

        $payload = [
            'title'     => 'خدمة بفرع خاطئ',
            'price'     => 200.00,
            'branch_id' => $this->otherBranch->id,
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', $payload);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'الفرع المحدد لا ينتمي إلى هذه العيادة.',
            ]);
    }

    /**
     * Test validation requires title and valid price.
     */
    public function test_service_validation_rules(): void
    {
        $this->authenticateAs($this->doctor);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', [
                'title' => '',
                'price' => -50,
            ]);

        $response->assertStatus(422)
            ->assertJsonStructure(['success', 'message', 'errors' => ['title', 'price']]);
    }

    /**
     * Test show single service.
     */
    public function test_show_service(): void
    {
        $this->authenticateAs($this->doctor);

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch1->id,
            'title'     => 'فحص شامل',
            'price'     => 300.00,
            'is_active' => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'        => $service->id,
                    'title'     => 'فحص شامل',
                    'branch_id' => $this->branch1->id,
                ],
            ]);
    }

    /**
     * Test Doctor can update service.
     */
    public function test_doctor_can_update_service(): void
    {
        $this->authenticateAs($this->doctor);

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'branch_id' => $this->branch1->id,
            'title'     => 'رسم قلب قديم',
            'price'     => 300.00,
            'is_active' => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/services/{$service->id}", [
                'title'     => 'رسم قلب رقمي حديث',
                'price'     => 380.00,
                'branch_id' => null, // change to all branches
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تحديث بيانات الخدمة بنجاح.',
                'data'    => [
                    'title'     => 'رسم قلب رقمي حديث',
                    'price'     => '380.00',
                    'branch_id' => null,
                ],
            ]);

        $this->assertDatabaseHas('services', [
            'id'        => $service->id,
            'title'     => 'رسم قلب رقمي حديث',
            'branch_id' => null,
        ]);
    }

    /**
     * Test toggle status of service.
     */
    public function test_toggle_service_status(): void
    {
        $this->authenticateAs($this->doctor);

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'خدمة للاختبار',
            'price'     => 150.00,
            'is_active' => true,
        ]);

        // Toggle to inactive
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->patchJson("/api/v1/services/{$service->id}/toggle-status");

        $response->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'is_active' => false,
            ]);

        $this->assertDatabaseHas('services', [
            'id'        => $service->id,
            'is_active' => 0,
        ]);

        // Toggle back to active
        $response2 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->patchJson("/api/v1/services/{$service->id}/toggle-status");

        $response2->assertStatus(200)
            ->assertJson([
                'success'   => true,
                'is_active' => true,
            ]);

        $this->assertDatabaseHas('services', [
            'id'        => $service->id,
            'is_active' => 1,
        ]);
    }

    /**
     * Test Doctor can delete service.
     */
    public function test_doctor_can_delete_service(): void
    {
        $this->authenticateAs($this->doctor);

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'خدمة للحذف',
            'price'     => 100.00,
            'is_active' => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/services/{$service->id}");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم حذف الخدمة بنجاح.',
            ]);

        $this->assertDatabaseMissing('services', ['id' => $service->id]);
    }

    /**
     * Test authorized staff (with manage_services permission) CAN manage services.
     */
    public function test_authorized_staff_can_manage_services(): void
    {
        $this->authenticateAs($this->authorizedStaff);

        // Store
        $storeRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', [
                'title'     => 'خدمة مضافة بواسطة السكرتيرة',
                'price'     => 250.00,
                'branch_id' => null,
            ]);

        $storeRes->assertStatus(201)
            ->assertJson(['success' => true]);

        $serviceId = $storeRes->json('data.id');

        // Toggle
        $toggleRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->patchJson("/api/v1/services/{$serviceId}/toggle-status");

        $toggleRes->assertStatus(200)
            ->assertJson(['success' => true, 'is_active' => false]);
    }

    /**
     * Test unauthorized staff WITHOUT manage_services permission is rejected with 403 Forbidden.
     */
    public function test_unauthorized_staff_cannot_manage_services(): void
    {
        $this->authenticateAs($this->unauthorizedStaff);

        // GET index
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/services');

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'ليس لديك صلاحية لإدارة خدمات وأسعار العيادة.',
            ]);

        // POST store
        $postResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', [
                'title' => 'محاولة غير مصرح بها',
                'price' => 100,
            ]);

        $postResponse->assertStatus(403);
    }

    /**
     * Test clinic tenant isolation: cannot modify or delete service from another clinic.
     */
    public function test_tenant_isolation_cannot_access_other_clinic_service(): void
    {
        $this->authenticateAs($this->doctor);

        // Service owned by other clinic
        $otherService = Service::create([
            'clinic_id' => $this->otherClinic->id,
            'title'     => 'خدمة خاصة بالعيادة الأخرى',
            'price'     => 500.00,
            'is_active' => true,
        ]);

        // Trying to view
        $viewRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/services/{$otherService->id}");

        $viewRes->assertStatus(404);

        // Trying to update
        $updateRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/services/{$otherService->id}", [
                'title' => 'محاولة تعديل قرصنة',
            ]);

        $updateRes->assertStatus(404);

        // Trying to delete
        $deleteRes = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/services/{$otherService->id}");

        $deleteRes->assertStatus(404);

        // Verify service was untouched
        $this->assertDatabaseHas('services', [
            'id'    => $otherService->id,
            'title' => 'خدمة خاصة بالعيادة الأخرى',
        ]);
    }

    /**
     * Test Doctor can create a service with category and clinical details.
     */
    public function test_doctor_can_create_service_with_category_and_clinical_details(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فحوصات القلب المتقدمة',
        ]);

        $payload = [
            'title'              => 'إيكو دوبلر ملون على القلب',
            'price'              => 650.00,
            'branch_id'          => $this->branch1->id,
            'category_id'        => $category->id,
            'estimated_duration' => '30 دقيقة',
            'description'        => 'فحص متقدم لصمامات القلب والضخ الشرياني',
            'instructions'       => 'ارتداء ملابس مريحة والتواجد قبل الموعد بـ 10 دقائق',
            'is_active'          => true,
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', $payload);

        $response->assertStatus(201)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id'          => $this->clinic->id,
                    'category_id'        => $category->id,
                    'title'              => 'إيكو دوبلر ملون على القلب',
                    'estimated_duration' => '30 دقيقة',
                    'description'        => 'فحص متقدم لصمامات القلب والضخ الشرياني',
                    'instructions'       => 'ارتداء ملابس مريحة والتواجد قبل الموعد بـ 10 دقائق',
                    'category'           => [
                        'id'   => $category->id,
                        'name' => 'فحوصات القلب المتقدمة',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('services', [
            'clinic_id'          => $this->clinic->id,
            'category_id'        => $category->id,
            'estimated_duration' => '30 دقيقة',
        ]);
    }

    /**
     * Test cannot create service with category belonging to another clinic.
     */
    public function test_cannot_create_service_with_category_from_other_clinic(): void
    {
        $this->authenticateAs($this->doctor);

        $otherCategory = Category::create([
            'clinic_id' => $this->otherClinic->id,
            'name'      => 'تصنيف يخص عيادة ثانية',
        ]);

        $payload = [
            'title'       => 'خدمة بتصنيف خاطئ',
            'price'       => 250.00,
            'category_id' => $otherCategory->id,
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/services', $payload);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'التصنيف المحدد لا ينتمي إلى هذه العيادة.',
            ]);
    }

    /**
     * Test Doctor can update service category and instructions.
     */
    public function test_doctor_can_update_service_category_and_details(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'كشوفات عامة',
        ]);

        $service = Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'كشف أولي',
            'price'     => 200.00,
            'is_active' => true,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson("/api/v1/services/{$service->id}", [
                'category_id'        => $category->id,
                'estimated_duration' => '20 دقيقة',
                'description'        => 'كشف وتشخيص أولي',
                'instructions'       => 'إحضار الفحوصات السابقة',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'id'                 => $service->id,
                    'category_id'        => $category->id,
                    'estimated_duration' => '20 دقيقة',
                    'instructions'       => 'إحضار الفحوصات السابقة',
                    'category'           => [
                        'id'   => $category->id,
                        'name' => 'كشوفات عامة',
                    ],
                ],
            ]);
    }

    /**
     * Test deleting a category fails when services are linked to it, and succeeds once services are unlinked.
     */
    public function test_deleting_category_fails_if_services_linked_until_unlinked(): void
    {
        $this->authenticateAs($this->doctor);

        $category = Category::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'تصنيف سيتم حذفه',
        ]);

        $service = Service::create([
            'clinic_id'   => $this->clinic->id,
            'category_id' => $category->id,
            'title'       => 'خدمة تابعة للتصنيف',
            'price'       => 300.00,
            'is_active'   => true,
        ]);

        // Attempt delete with linked service -> Fails with 422
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/categories/{$category->id}");

        $response->assertStatus(422)
            ->assertJson([
                'success'        => false,
                'services_count' => 1,
                'services'       => [
                    [
                        'id'   => $service->id,
                        'name' => 'خدمة تابعة للتصنيف',
                    ]
                ],
            ]);

        $this->assertDatabaseHas('categories', ['id' => $category->id]);

        // Unlink service from category
        $service->update(['category_id' => null]);

        // Now deletion succeeds
        $response2 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->deleteJson("/api/v1/categories/{$category->id}");

        $response2->assertStatus(200)
            ->assertJson(['success' => true]);

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    /**
     * Test patient can list only active services of their clinic.
     */
    public function test_patient_can_view_active_services(): void
    {
        $patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'أحمد محمود (مريض)',
            'phone'     => '01012345678',
        ]);

        Sanctum::actingAs($patient, ['clinic:' . $this->clinic->id]);

        // Active service
        Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'خدمة مفعلة للمريض',
            'price'     => 150.00,
            'is_active' => true,
        ]);

        // Inactive service
        Service::create([
            'clinic_id' => $this->clinic->id,
            'title'     => 'خدمة معطلة لن يراها المريض',
            'price'     => 300.00,
            'is_active' => false,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/services');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'count'   => 1,
            ]);

        $this->assertCount(1, $response->json('data'));
        $this->assertSame('خدمة مفعلة للمريض', $response->json('data.0.title'));
    }
}
