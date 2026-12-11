<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\Story;
use App\Services\Clinic\ClinicVideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DoctorStoryTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic1;
    protected Clinic $clinic2;
    protected Branch $branch1;
    protected ClinicStaff $doctor;
    protected ClinicStaff $authorizedStaff;
    protected ClinicStaff $unauthorizedStaff;
    protected Role $authorizedRole;
    protected Role $unauthorizedRole;
    protected Feature $feature;
    protected Permission $mediaPermission;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $specialty = Specialty::create([
            'name'      => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic1 = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مجمع الأمل الطبي',
            'doctor_name'   => 'د. محمد الأمل',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#10b981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->clinic2 = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز الشريف للأسنان',
            'doctor_name'   => 'د. أحمد الشريف',
            'doctor_phone'  => '01099998888',
            'primary_color' => '#2563eb',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch1 = Branch::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'الفرع الرئيسي',
            'phone'     => '01011113333',
            'address'   => 'الدقي',
            'status'    => 'active',
        ]);

        $this->feature = Feature::create([
            'key'         => ClinicVideoService::FEATURE_KEY,
            'name'        => 'فيديوهات وقصص العيادة القصيرة',
            'description' => 'محتوى توعوي وفيديوهات وقصص تعريفية',
            'price'       => 150.00,
            'price_type'  => 'monthly',
            'is_active'   => true,
        ]);

        ClinicFeature::create([
            'clinic_id'  => $this->clinic1->id,
            'feature_id' => $this->feature->id,
            'is_enabled' => true,
            'price'      => 150.00,
        ]);

        ClinicFeature::create([
            'clinic_id'  => $this->clinic2->id,
            'feature_id' => $this->feature->id,
            'is_enabled' => true,
            'price'      => 150.00,
        ]);

        $this->mediaPermission = Permission::create([
            'key'         => 'manage_media',
            'name'        => 'إدارة وسائط وفيديوهات العيادة',
            'description' => 'رفع وإدارة الفيديوهات والقصص',
            'feature_id'  => $this->feature->id,
            'is_active'   => true,
        ]);

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'طبيب مالك',
        ]);

        $this->doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. محمد الأمل',
            'email'      => 'doctor@elamal.test',
            'phone'      => '01011112222',
            'password'   => bcrypt('password'),
            'staff_type' => 'doctor',
            'is_active'  => true,
        ]);

        $this->authorizedRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'مدير محتوى',
        ]);
        $this->authorizedRole->permissions()->attach($this->mediaPermission->id);

        $this->authorizedStaff = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $this->authorizedRole->id,
            'name'       => 'سارة مديرة المحتوى',
            'email'      => 'sara@elamal.test',
            'phone'      => '01022223333',
            'password'   => bcrypt('password'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);

        $this->unauthorizedRole = Role::create([
            'clinic_id' => $this->clinic1->id,
            'name'      => 'سكرتير عام',
        ]);

        $this->unauthorizedStaff = ClinicStaff::create([
            'clinic_id'  => $this->clinic1->id,
            'role_id'    => $this->unauthorizedRole->id,
            'name'       => 'أحمد سكرتير',
            'email'      => 'ahmed@elamal.test',
            'phone'      => '01033334444',
            'password'   => bcrypt('password'),
            'staff_type' => 'secretary',
            'is_active'  => true,
        ]);
    }

    public function test_doctor_admin_stories_screen_is_accessible(): void
    {
        $response = $this->actingAs($this->doctor)
            ->withSession(['active_clinic_id' => $this->clinic1->id])
            ->get('/mobile/doctor-admin/stories');

        $response->assertStatus(200);
        $response->assertSee('الحالات والفيديوهات القصيرة');
        $response->assertSee('ضوابط نشر الحالات والقصص اليومية');
        $response->assertSee('24 ساعة');
    }

    public function test_doctor_can_list_active_stories_via_api(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        Story::create([
            'clinic_id'        => $this->clinic1->id,
            'branch_id'        => $this->branch1->id,
            'title'            => 'قصة صباحية 1',
            'video_path'       => 'stories/1/v1.mp4',
            'duration_seconds' => 20,
            'views_count'      => 15,
            'likes_count'      => 4,
            'uploaded_at'      => now()->subHours(2),
            'expires_at'       => now()->addHours(22),
        ]);

        Story::create([
            'clinic_id'        => $this->clinic1->id,
            'branch_id'        => $this->branch1->id,
            'title'            => 'قصة صباحية 2',
            'video_path'       => 'stories/1/v2.mp4',
            'duration_seconds' => 30,
            'views_count'      => 8,
            'likes_count'      => 2,
            'uploaded_at'      => now()->subHours(1),
            'expires_at'       => now()->addHours(23),
        ]);

        // Story from clinic 2
        Story::create([
            'clinic_id'        => $this->clinic2->id,
            'title'            => 'قصة عيادة أخرى',
            'video_path'       => 'stories/2/v3.mp4',
            'duration_seconds' => 15,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addHours(24),
        ]);

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->getJson('/api/v1/doctor/stories');

        $response->assertStatus(200);
        $response->assertJson([
            'success'     => true,
            'clinic_id'   => $this->clinic1->id,
            'count'       => 2,
            'total_views' => 23,
            'total_likes' => 6,
        ]);
        $response->assertJsonCount(2, 'data');
    }

    public function test_doctor_can_upload_story_with_video(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $videoFile = UploadedFile::fake()->create('story.mp4', 5000, 'video/mp4');

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->postJson('/api/v1/doctor/stories', [
            'video'            => $videoFile,
            'title'            => 'نصيحة اليوم لسلامة الأطفال',
            'branch_id'        => $this->branch1->id,
            'duration_seconds' => 45,
        ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'message' => 'تم نشر ستوري العيادة بنجاح وصلاحيتها 24 ساعة.',
        ]);

        $storyId = $response->json('data.id');
        $this->assertNotNull($storyId);

        $story = Story::find($storyId);
        $this->assertNotNull($story);
        $this->assertEquals($this->clinic1->id, $story->clinic_id);
        $this->assertEquals('نصيحة اليوم لسلامة الأطفال', $story->title);
        $this->assertEquals(45, $story->duration_seconds);
        $this->assertFalse($story->is_expired);
        $this->assertGreaterThan(23, $story->remaining_hours);

        Storage::disk('public')->assertExists($story->video_path);
    }

    public function test_doctor_can_post_a_photo_story(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->post('/api/v1/doctor/stories', [
            'video' => UploadedFile::fake()->image('story.jpg', 720, 1280),
            'title' => 'صورة اليوم',
        ]);

        $response->assertStatus(201);
        $story = Story::find($response->json('data.id'));
        $this->assertNotNull($story);
        $this->assertSame('image', $story->media_type);
        $this->assertSame('image', $response->json('data.media_type'));
        $this->assertSame(\Modules\ClinicVideo\Services\StoryService::IMAGE_DURATION_SECONDS, (int) $story->duration_seconds);
        Storage::disk('public')->assertExists($story->video_path);
    }

    public function test_a_photo_story_over_10_mb_is_refused(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->post('/api/v1/doctor/stories', [
            'video' => UploadedFile::fake()->create('big.jpg', 11 * 1024, 'image/jpeg'),
        ]);

        $response->assertStatus(422)->assertJsonValidationErrors('video');
        $this->assertSame(0, Story::count());
    }

    public function test_a_video_story_is_marked_as_video(): void
    {
        $story = new Story(['video_path' => 'stories/1/abc.mp4']);
        $this->assertSame('video', $story->media_type);
        $this->assertSame('image', (new Story(['video_path' => 'stories/1/abc.webp']))->media_type);
    }

    public function test_authorized_staff_with_manage_media_can_upload_story(): void
    {
        Sanctum::actingAs($this->authorizedStaff, ['clinic:' . $this->clinic1->id]);

        $videoFile = UploadedFile::fake()->create('staff_story.mp4', 4000, 'video/mp4');

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->postJson('/api/v1/doctor/stories', [
            'video'            => $videoFile,
            'title'            => 'ستوري بواسطة السكرتارية المصرحة',
            'duration_seconds' => 25,
        ]);

        $response->assertStatus(201);
        $response->assertJson(['success' => true]);
    }

    public function test_unauthorized_staff_cannot_upload_story(): void
    {
        Sanctum::actingAs($this->unauthorizedStaff, ['clinic:' . $this->clinic1->id]);

        $videoFile = UploadedFile::fake()->create('unauth.mp4', 1000, 'video/mp4');

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->postJson('/api/v1/doctor/stories', [
            'video' => $videoFile,
            'title' => 'محاولة غير مصرحة',
        ]);

        $response->assertStatus(403);
    }

    public function test_cannot_upload_story_exceeding_60_seconds(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $videoFile = UploadedFile::fake()->create('long.mp4', 4000, 'video/mp4');

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->postJson('/api/v1/doctor/stories', [
            'video'            => $videoFile,
            'title'            => 'فيديو طويل',
            'duration_seconds' => 75,
        ]);

        $response->assertStatus(422);
    }

    public function test_doctor_can_show_single_story(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $story = Story::create([
            'clinic_id'        => $this->clinic1->id,
            'title'            => 'قصة تفصيلية',
            'video_path'       => 'stories/1/detail.mp4',
            'duration_seconds' => 15,
            'views_count'      => 40,
            'likes_count'      => 12,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addHours(24),
        ]);

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->getJson("/api/v1/doctor/stories/{$story->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'id'          => $story->id,
                'title'       => 'قصة تفصيلية',
                'views_count' => 40,
                'likes_count' => 12,
            ],
        ]);
    }

    public function test_doctor_can_delete_own_story_and_cleans_file(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $fakePath = 'stories/1/delete_me.mp4';
        Storage::disk('public')->put($fakePath, 'dummy video binary content');

        $story = Story::create([
            'clinic_id'        => $this->clinic1->id,
            'title'            => 'ستوري للحذف',
            'video_path'       => $fakePath,
            'duration_seconds' => 20,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addHours(24),
        ]);

        $response = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->deleteJson("/api/v1/doctor/stories/{$story->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'message' => 'تم حذف الستوري بنجاح.',
        ]);

        $this->assertDatabaseMissing('stories', ['id' => $story->id]);
        Storage::disk('public')->assertMissing($fakePath);
    }

    public function test_clinic_tenant_isolation_prevents_viewing_or_deleting_other_clinic_story(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:' . $this->clinic1->id]);

        $otherStory = Story::create([
            'clinic_id'        => $this->clinic2->id,
            'title'            => 'ستوري لعيادة ثانية',
            'video_path'       => 'stories/2/secret.mp4',
            'duration_seconds' => 25,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addHours(24),
        ]);

        // Attempt show
        $responseShow = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->getJson("/api/v1/doctor/stories/{$otherStory->id}");

        $responseShow->assertStatus(404);

        // Attempt delete
        $responseDelete = $this->withHeaders([
            'X-Clinic-ID' => (string) $this->clinic1->id,
            'Accept'      => 'application/json',
        ])->deleteJson("/api/v1/doctor/stories/{$otherStory->id}");

        $responseDelete->assertStatus(404);
        $this->assertDatabaseHas('stories', ['id' => $otherStory->id]);
    }
}
