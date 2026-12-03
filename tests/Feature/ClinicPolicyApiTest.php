<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Modules\Clinic\Models\ClinicPolicy;
use Tests\TestCase;

class ClinicPolicyApiTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected ClinicStaff $doctor;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected Permission $policyPermission;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب وجراحة العيون',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id' => $specialty->id,
            'name'         => 'مركز النور الطبي التخصصي',
            'doctor_name'  => 'د. أحمد رضوان',
            'doctor_phone' => '01001112233',
            'primary_color'=> '#0284c7',
            'slug'         => 'al-nour-clinic',
            'status'       => 'active',
        ]);

        $this->policyPermission = Permission::firstOrCreate(
            ['key' => 'manage_terms_and_policies'],
            [
                'name'        => 'إدارة الشروط والأحكام وسياسة الخصوصية',
                'description' => 'تعديل وصياغة بنود الشروط والأحكام وسياسة الخصوصية بالعيادة.',
                'is_active'   => true,
            ]
        );

        $doctorRole = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'طبيب',
            'is_default' => true,
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $doctorRole->id,
            'staff_type'  => 'doctor',
            'name'        => 'د. أحمد رضوان',
            'phone'       => '01001112233',
            'password'    => 'password123',
            'is_active'   => true,
        ]);

        $managerRole = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'مدير العيادة',
            'is_default' => false,
        ]);
        $managerRole->permissions()->attach($this->policyPermission->id);

        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $managerRole->id,
            'staff_type'  => 'secretary',
            'name'        => 'أستاذ محمود (إدارة)',
            'phone'       => '01002223344',
            'password'    => 'password123',
            'is_active'   => true,
        ]);

        $receptionRole = Role::create([
            'clinic_id'  => $this->clinic->id,
            'name'       => 'استقبال بدون صلاحيات سياسات',
            'is_default' => false,
        ]);

        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id'   => $this->clinic->id,
            'role_id'     => $receptionRole->id,
            'staff_type'  => 'secretary',
            'name'        => 'موظف استقبال',
            'phone'       => '01005556677',
            'password'    => 'password123',
            'is_active'   => true,
        ]);
    }

    /**
     * Test public Terms & Conditions API accessible without auth.
     */
    public function test_public_can_view_terms_without_auth(): void
    {
        $response = $this->getJson('/api/v1/public/terms?clinic_id=' . $this->clinic->id);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id'   => $this->clinic->id,
                    'clinic_name' => 'مركز النور الطبي التخصصي',
                    'type'        => 'terms',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.content'));
        $this->assertStringContainsString('مركز النور الطبي التخصصي', $response->json('data.content'));
    }

    /**
     * Test public Privacy Policy API accessible without auth via slug.
     */
    public function test_public_can_view_privacy_policy_via_slug_without_auth(): void
    {
        $response = $this->getJson('/api/v1/privacy-policy?slug=' . $this->clinic->slug);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id'   => $this->clinic->id,
                    'clinic_name' => 'مركز النور الطبي التخصصي',
                    'type'        => 'privacy',
                ],
            ]);

        $this->assertNotEmpty($response->json('data.content'));
        $this->assertStringContainsString('مركز النور الطبي التخصصي', $response->json('data.content'));
    }

    /**
     * Test doctor can view Terms and gets can_edit flag as true.
     */
    public function test_doctor_can_view_terms_with_edit_permission(): void
    {
        Sanctum::actingAs($this->doctor);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/clinic/terms');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id'   => $this->clinic->id,
                    'type'        => 'terms',
                    'permissions' => [
                        'can_edit' => true,
                    ],
                ],
            ]);
    }

    /**
     * Test doctor can update Terms & Conditions and persists exactly one record.
     */
    public function test_doctor_can_update_terms_and_preserves_single_record(): void
    {
        Sanctum::actingAs($this->doctor);

        $payload = [
            'title'   => 'الشروط والأحكام المحدثة لمركز النور',
            'content' => 'نص تجريبي جديد للشروط والأحكام الخاصة بالعيادة تم اعتماده.',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/terms', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id' => $this->clinic->id,
                    'type'      => 'terms',
                    'title'     => 'الشروط والأحكام المحدثة لمركز النور',
                    'content'   => 'نص تجريبي جديد للشروط والأحكام الخاصة بالعيادة تم اعتماده.',
                ],
            ]);

        // Verify only 1 terms record exists for this clinic
        $count = ClinicPolicy::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('type', 'terms')
            ->count();

        $this->assertEquals(1, $count);

        // Update again and verify it still remains exactly 1 record
        $secondPayload = [
            'title'   => 'الشروط والأحكام - التعديل الثاني',
            'content' => 'نص التعديل الثاني للتأكد من خاصية التعديل الواحد.',
        ];

        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/terms', $secondPayload)
            ->assertStatus(200);

        $newCount = ClinicPolicy::withoutGlobalScopes()
            ->where('clinic_id', $this->clinic->id)
            ->where('type', 'terms')
            ->count();

        $this->assertEquals(1, $newCount);

        // Verify public API returns the updated terms immediately
        $publicRes = $this->getJson('/api/v1/public/terms?clinic_id=' . $this->clinic->id);
        $publicRes->assertStatus(200)
            ->assertJsonPath('data.title', 'الشروط والأحكام - التعديل الثاني');
    }

    /**
     * Test doctor can update Privacy Policy.
     */
    public function test_doctor_can_update_privacy_policy(): void
    {
        Sanctum::actingAs($this->doctor);

        $payload = [
            'title'   => 'سياسة الخصوصية الخاصة بمركز النور',
            'content' => 'تلتزم العيادة بحماية وتشفير جميع السجلات الطبية للمرضى.',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/privacy-policy', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'clinic_id' => $this->clinic->id,
                    'type'      => 'privacy',
                    'title'     => 'سياسة الخصوصية الخاصة بمركز النور',
                ],
            ]);

        // Verify public API returns updated privacy policy
        $publicRes = $this->getJson('/api/v1/public/privacy-policy?clinic_id=' . $this->clinic->id);
        $publicRes->assertStatus(200)
            ->assertJsonPath('data.title', 'سياسة الخصوصية الخاصة بمركز النور');
    }

    /**
     * Test staff with permission can update terms and privacy.
     */
    public function test_authorized_staff_can_update_policies(): void
    {
        Sanctum::actingAs($this->authorizedStaff);

        $payload = [
            'title'   => 'تعديل بواسطة مدير العيادة',
            'content' => 'محتوى معتمد من إدارة العيادة.',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/terms', $payload);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data'    => [
                    'title' => 'تعديل بواسطة مدير العيادة',
                ],
            ]);
    }

    /**
     * Test validation error when content is empty.
     */
    public function test_update_policy_fails_validation_when_content_is_missing(): void
    {
        Sanctum::actingAs($this->doctor);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/terms', ['title' => 'عنوان بدون محتوى']);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['content']);
    }

    /**
     * Test public alias endpoints work properly.
     */
    public function test_public_alias_endpoints_work(): void
    {
        $res1 = $this->getJson('/api/v1/terms?clinic_id=' . $this->clinic->id);
        $res1->assertStatus(200)->assertJsonPath('data.type', 'terms');

        $res2 = $this->getJson('/api/v1/clinic/terms/public?clinic_id=' . $this->clinic->id);
        $res2->assertStatus(200)->assertJsonPath('data.type', 'terms');

        $res3 = $this->getJson('/api/v1/clinic/privacy-policy/public?clinic_id=' . $this->clinic->id);
        $res3->assertStatus(200)->assertJsonPath('data.type', 'privacy');
    }

    /**
     * Test staff without permission is denied (403).
     */
    public function test_unauthorized_staff_cannot_update_policies(): void
    {
        Sanctum::actingAs($this->unauthorizedStaff);

        $payload = [
            'title'   => 'محاولة غير مصرح بها',
            'content' => 'هذا التعديل يجب أن يفشل.',
        ];

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/terms', $payload);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
            ]);
    }

    /**
     * Test guest cannot access authenticated clinic management endpoints.
     */
    public function test_guest_cannot_access_clinic_management_endpoints(): void
    {
        $response = $this->getJson('/api/v1/clinic/terms');
        $response->assertStatus(401);

        $responsePrivacy = $this->getJson('/api/v1/clinic/privacy-policy');
        $responsePrivacy->assertStatus(401);

        $this->getJson('/api/v1/clinic/refund-policy')->assertStatus(401);
        $this->getJson('/api/v1/clinic/contact-us')->assertStatus(401);
        $this->getJson('/api/v1/clinic/about-us')->assertStatus(401);
    }

    /**
     * Test unauthorized staff cannot GET management endpoints either.
     */
    public function test_unauthorized_staff_cannot_view_management_endpoints(): void
    {
        Sanctum::actingAs($this->unauthorizedStaff);

        foreach (['terms', 'refund-policy', 'privacy-policy', 'contact-us', 'about-us'] as $slug) {
            $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
                ->getJson('/api/v1/clinic/' . $slug)
                ->assertStatus(403);
        }
    }

    /**
     * Test doctor can update refund policy, contact us, and about us preserving single record per type.
     */
    public function test_doctor_can_update_refund_contact_and_about_policies(): void
    {
        Sanctum::actingAs($this->doctor);

        // 1. Refund Policy
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/refund-policy', [
                'title'   => 'سياسة الاسترداد المعتمدة',
                'content' => 'يتم رد كامل المبلغ عند الإلغاء قبل الموعد بـ 24 ساعة.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.type', 'refund');

        // 2. Contact Us
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/contact-us', [
                'title'   => 'تواصل مع مركز النور',
                'email'   => 'care@alnour-clinic.com',
                'phone'   => '01009998877',
                'address' => 'المعادي - شارع النصر - برج الأطباء',
                'content' => 'يسعدنا تواصلكم يومياً.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.type', 'contact')
            ->assertJsonPath('data.contact.email', 'care@alnour-clinic.com')
            ->assertJsonPath('data.contact.phone', '01009998877')
            ->assertJsonPath('data.contact.address', 'المعادي - شارع النصر - برج الأطباء');

        // 3. About Us
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/about-us', [
                'title'   => 'من نحن - مركز النور',
                'content' => 'مركز طبي متخصص في رعاية المرضى بأحدث التقنيات.',
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.type', 'about');

        // Ensure exactly 1 record per type exists
        foreach (['refund', 'contact', 'about'] as $type) {
            $this->assertSame(
                1,
                ClinicPolicy::withoutGlobalScopes()
                    ->where('clinic_id', $this->clinic->id)
                    ->where('type', $type)
                    ->count()
            );
        }

        // Verify public endpoints reflect updated data
        $this->getJson('/api/v1/public/refund-policy?clinic_id=' . $this->clinic->id)
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'سياسة الاسترداد المعتمدة');

        $this->getJson('/api/v1/public/contact-us?clinic_id=' . $this->clinic->id)
            ->assertStatus(200)
            ->assertJsonPath('data.contact.email', 'care@alnour-clinic.com')
            ->assertJsonPath('data.contact.phone', '01009998877');

        $this->getJson('/api/v1/public/about-us?clinic_id=' . $this->clinic->id)
            ->assertStatus(200)
            ->assertJsonPath('data.title', 'من نحن - مركز النور');
    }

    /**
     * Test Contact Us validation requires email, phone, and address.
     */
    public function test_contact_us_validation_requires_email_phone_and_address(): void
    {
        Sanctum::actingAs($this->doctor);

        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->putJson('/api/v1/clinic/contact-us', [
                'email' => 'not-an-email',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'phone', 'address']);
    }
}
