<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\VideoCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VideoCategoryTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;
    protected Clinic $clinic2;
    protected Branch $branch1;
    protected ClinicStaff $doctor;
    protected Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $specialty = Specialty::create([
            'name'      => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic1 = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز الأمل للأطفال',
            'doctor_name'   => 'د. أحمد علي',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#2563eb',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->clinic2 = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة النور التخصصية',
            'doctor_name'   => 'د. سمير محمود',
            'doctor_phone'  => '01033334444',
            'primary_color' => '#10b981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'فرع الدقي',
            'phone'     => '01011113333',
            'address'   => 'الدقي، الجيزة',
            'status'    => 'active',
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'طبيب',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. أحمد علي',
            'phone'      => '01011112222',
            'email'      => 'doctor@elamal.com',
            'password'   => 'password123',
            'staff_type' => 'doctor',
            'status'     => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'كريم فتحي',
            'phone'     => '01077778888',
            'status'    => 'active',
        ]);
    }

    public function test_can_list_video_categories_with_clinic_header(): void
    {
        VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'نصائح عامة']);
        VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'صحة نفسية']);
        VideoCategory::create(['clinic_id' => $this->clinic2->id, 'name' => 'تغذية علاجية']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->getJson('/api/v1/clinic-video-categories');

        $response->assertStatus(200);
        $response->assertJson([
            'success'   => true,
            'clinic_id' => $this->clinic1->id,
            'count'     => 2,
        ]);

        $names = collect($response->json('data'))->pluck('name');
        $this->assertTrue($names->contains('نصائح عامة'));
        $this->assertTrue($names->contains('صحة نفسية'));
        $this->assertFalse($names->contains('تغذية علاجية'));
    }

    public function test_can_create_video_category_for_clinic(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->postJson('/api/v1/clinic-video-categories', [
                'name' => 'جراحة الفم والأسنان',
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'تم إنشاء تصنيف الفيديو بنجاح.',
            'data'    => [
                'name' => 'جراحة الفم والأسنان',
            ],
        ]);

        $this->assertDatabaseHas('video_categories', [
            'clinic_id' => $this->clinic1->id,
            'name'      => 'جراحة الفم والأسنان',
        ]);
    }

    public function test_cannot_create_video_category_without_name(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->postJson('/api/v1/clinic-video-categories', [
                'name' => '',
            ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name']);
    }

    public function test_cannot_create_duplicate_category_in_same_clinic(): void
    {
        VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'نصائح وقائية']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->postJson('/api/v1/clinic-video-categories', [
                'name' => 'نصائح وقائية',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'هذا التصنيف موجود بالفعل في العيادة.',
        ]);
    }

    public function test_can_show_video_category(): void
    {
        $category = VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'إرشادات الرضاعة']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->getJson("/api/v1/clinic-video-categories/{$category->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'id'   => $category->id,
                'name' => 'إرشادات الرضاعة',
            ],
        ]);
    }

    public function test_can_update_video_category(): void
    {
        $category = VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'اسم قديم']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->putJson("/api/v1/clinic-video-categories/{$category->id}", [
                'name' => 'اسم جديد ومعدل',
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'تم تحديث تصنيف الفيديو بنجاح.',
            'data'    => [
                'name' => 'اسم جديد ومعدل',
            ],
        ]);

        $this->assertDatabaseHas('video_categories', [
            'id'   => $category->id,
            'name' => 'اسم جديد ومعدل',
        ]);
    }

    public function test_cannot_update_with_duplicate_name_in_same_clinic(): void
    {
        VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'تصنيف أول']);
        $cat2 = VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'تصنيف ثان']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->putJson("/api/v1/clinic-video-categories/{$cat2->id}", [
                'name' => 'تصنيف أول',
            ]);

        $response->assertStatus(422);
        $response->assertJson([
            'success' => false,
            'message' => 'يوجد تصنيف آخر بنفس الاسم في العيادة.',
        ]);
    }

    public function test_can_delete_video_category(): void
    {
        $category = VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'تصنيف مؤقت']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->deleteJson("/api/v1/clinic-video-categories/{$category->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'تم حذف تصنيف الفيديو بنجاح.',
        ]);

        $this->assertDatabaseMissing('video_categories', [
            'id' => $category->id,
        ]);
    }

    public function test_cannot_update_or_delete_other_clinic_category(): void
    {
        $otherCategory = VideoCategory::create(['clinic_id' => $this->clinic2->id, 'name' => 'خاص بالعيادة الثانية']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $responseUpdate = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->putJson("/api/v1/clinic-video-categories/{$otherCategory->id}", [
                'name' => 'محاولة اختراق التعديل',
            ]);

        $this->assertTrue(in_array($responseUpdate->status(), [403, 404]));

        $responseDelete = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->deleteJson("/api/v1/clinic-video-categories/{$otherCategory->id}");

        $this->assertTrue(in_array($responseDelete->status(), [403, 404]));
    }

    public function test_doctor_alias_routes_work(): void
    {
        VideoCategory::create(['clinic_id' => $this->clinic1->id, 'name' => 'فحوصات دورية']);

        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->getJson('/api/v1/doctor/video-categories');

        $response->assertStatus(200);
        $response->assertJson([
            'success'   => true,
            'clinic_id' => $this->clinic1->id,
        ]);
    }

    public function test_doctor_admin_video_categories_screen_accessible(): void
    {
        $this->actingAs($this->doctor, 'staff');

        session([
            'auth_token' => 'test-token',
            'mobile_active_clinic_id' => $this->clinic1->id,
        ]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic1->id)
            ->get('/mobile/doctor-admin/video-categories');

        $response->assertStatus(200);
        $response->assertSee('تصنيفات الفيديوهات');
        $response->assertSee('إضافة تصنيف');
    }
}
