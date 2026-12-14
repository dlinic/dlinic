<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\ClinicVideo;
use App\Models\ClinicVideoLike;
use App\Models\ClinicVideoSave;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Models\VideoCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientClinicVideoTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected Patient $patient;
    protected VideoCategory $categoryPsych;
    protected VideoCategory $categoryDental;
    protected ClinicVideo $video1;
    protected ClinicVideo $video2;
    protected ClinicVideo $videoNoCategory;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $specialty = Specialty::create([
            'name'      => 'طب الأسرة والطب النفسي',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'عيادة الشفاء التخصصية',
            'doctor_name'   => 'د. أحمد سالم',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#2563eb',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'الفرع الرئيسي',
            'phone'     => '01011113333',
            'address'   => 'شارع الهرم، الجيزة',
            'status'    => 'active',
        ]);

        // Setup Feature: clinic-stories-video
        $videoFeature = Feature::create([
            'name'        => 'الفيديوهات التعريفية القصيرة',
            'key'         => 'clinic-stories-video',
            'description' => 'رفع وإدارة الفيديوهات التعريفية',
            'price'       => 150.00,
            'price_type'  => 'monthly',
            'is_active'   => true,
        ]);

        ClinicFeature::create([
            'clinic_id'   => $this->clinic->id,
            'feature_id'  => $videoFeature->id,
            'is_enabled'  => true,
            'price'       => 150.00,
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'محمود حسن',
            'phone'     => '01099887766',
            'status'    => 'active',
        ]);

        // Create Categories
        $this->categoryPsych = VideoCategory::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'صحة نفسية',
        ]);

        $this->categoryDental = VideoCategory::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'طب الأسنان الوقائي',
        ]);

        // Create Videos
        $this->video1 = ClinicVideo::create([
            'clinic_id'         => $this->clinic->id,
            'branch_id'         => $this->branch->id,
            'video_category_id' => $this->categoryPsych->id,
            'title'             => 'كيف تتعامل مع التوتر اليومي؟',
            'video_path'        => "clinic_videos/{$this->clinic->id}/psych1.mp4",
            'description'       => 'نصائح سهلة للسيطرة على القلق',
            'hashtags'          => ['#صحه_نفسيه', '#قلق'],
            'duration_seconds'  => 45,
            'views_count'       => 50,
            'likes_count'       => 5,
            'saves_count'       => 2,
            'uploaded_at'       => now(),
            'expires_at'        => now()->addDays(7),
        ]);

        $this->video2 = ClinicVideo::create([
            'clinic_id'         => $this->clinic->id,
            'branch_id'         => $this->branch->id,
            'video_category_id' => $this->categoryDental->id,
            'title'             => 'طرق تنظيف الأسنان الصحيحة',
            'video_path'        => "clinic_videos/{$this->clinic->id}/dental1.mp4",
            'description'       => 'فيديو توعوي لصحة اللثة',
            'hashtags'          => ['#صحة_الأسنان', '#توعية'],
            'duration_seconds'  => 30,
            'views_count'       => 120,
            'likes_count'       => 15,
            'saves_count'       => 8,
            'uploaded_at'       => now(),
            'expires_at'        => now()->addDays(7),
        ]);

        // Video without category (nullable category support)
        $this->videoNoCategory = ClinicVideo::create([
            'clinic_id'         => $this->clinic->id,
            'branch_id'         => $this->branch->id,
            'video_category_id' => null,
            'title'             => 'فيديو عام ترحيبي',
            'video_path'        => "clinic_videos/{$this->clinic->id}/welcome.mp4",
            'description'       => 'مرحبا بكم في العيادة',
            'hashtags'          => ['#عيادة_الشفاء'],
            'duration_seconds'  => 20,
            'views_count'       => 10,
            'likes_count'       => 2,
            'saves_count'       => 1,
            'uploaded_at'       => now(),
            'expires_at'        => now()->addDays(7),
        ]);
    }

    /**
     * 1. كمريض داخل على شاشة الفيديوهات عاوز الفيديوهات ترجعلي تصنيفات وكل تصنيف جواه فيديو
     * مع tabs للفيديوهات بناءا على التصنيف وفي الكل بعدد الاعجابات والمشاهدات.
     */
    public function test_patient_can_get_videos_with_categories_tabs_and_all_tab(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'clinic_id',
            'data' => [
                'active_tab',
                'tabs' => [
                    '*' => ['id', 'name', 'count'],
                ],
                'categories' => [
                    '*' => ['id', 'name', 'videos_count'],
                ],
                // Each video once, a page at a time.
                'videos' => [
                    '*' => [
                        'id',
                        'title',
                        'description',
                        'video_category_id',
                        'category_name',
                        'hashtags',
                        'duration_seconds',
                        'views_count',
                        'likes_count',
                        'saves_count',
                        'is_liked',
                        'is_saved',
                        'video_url',
                    ],
                ],
                'pagination' => ['current_page', 'per_page', 'total', 'has_more', 'next_page'],
            ],
        ]);

        // Verify tabs include 'all' tab with 3 videos total
        $tabs = $response->json('data.tabs');
        $this->assertEquals('all', $tabs[0]['id']);
        $this->assertEquals('الكل', $tabs[0]['name']);
        $this->assertEquals(3, $tabs[0]['count']);

        // Verify category 1 has video 1
        $categories = $response->json('data.categories');
        $psychCategory = collect($categories)->firstWhere('id', $this->categoryPsych->id);
        $this->assertNotNull($psychCategory);
        $this->assertEquals('صحة نفسية', $psychCategory['name']);
        $this->assertEquals(1, $psychCategory['videos_count']);
        $this->assertArrayNotHasKey('videos', $psychCategory);
        $this->assertArrayNotHasKey('all_videos', $response->json('data'));

        $psychVideo = collect($response->json('data.videos'))->firstWhere('video_category_id', $this->categoryPsych->id);
        $this->assertEquals('كيف تتعامل مع التوتر اليومي؟', $psychVideo['title']);
        $this->assertEquals(['#صحه_نفسيه', '#قلق'], $psychVideo['hashtags']);
        $this->assertEquals(50, $psychVideo['views_count']);
        $this->assertEquals(5, $psychVideo['likes_count']);
        $this->assertCount(3, $response->json('data.videos'));
        $this->assertFalse($response->json('data.pagination.has_more'));
    }

    public function test_patient_videos_come_a_page_at_a_time(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $first = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos?per_page=2')
            ->assertOk();
        $this->assertCount(2, $first->json('data.videos'));
        $this->assertTrue($first->json('data.pagination.has_more'));
        $this->assertSame(2, $first->json('data.pagination.next_page'));
        $this->assertSame(3, $first->json('data.tabs.0.count'));

        $second = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos?per_page=2&page=2')
            ->assertOk();
        $this->assertCount(1, $second->json('data.videos'));
        $this->assertFalse($second->json('data.pagination.has_more'));
        $this->assertEmpty(array_intersect(
            array_column($first->json('data.videos'), 'id'),
            array_column($second->json('data.videos'), 'id')
        ));
    }

    /**
     * Test filtering patient videos by tab / category query param.
     */
    public function test_patient_can_filter_videos_by_tab_or_category(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/clinic-videos?tab={$this->categoryDental->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.active_tab', (string) $this->categoryDental->id);
        $this->assertCount(1, $response->json('data.videos'));
        $this->assertEquals('طرق تنظيف الأسنان الصحيحة', $response->json('data.videos.0.title'));
        $this->assertEquals($this->categoryDental->id, $response->json('data.videos.0.video_category_id'));
        $this->assertCount(1, $response->json('data.categories'));
        $this->assertEquals($this->categoryDental->id, $response->json('data.categories.0.id'));
        $this->assertArrayNotHasKey('all_videos', $response->json('data'));
    }

    /**
     * 2. api عشان اقدر اعمل اعجاب: هيضغط مره يعمل اعجاب هيضغط تاني هيشيل الاعجاب
     */
    public function test_patient_can_toggle_like_on_and_off(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $initialLikes = $this->video1->likes_count;

        // 1st click: Like
        $response1 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video1->id}/like");

        $response1->assertStatus(200);
        $response1->assertJson([
            'success' => true,
            'data'    => [
                'video_id'    => $this->video1->id,
                'is_liked'    => true,
                'likes_count' => $initialLikes + 1,
            ],
        ]);

        $this->assertDatabaseHas('clinic_video_likes', [
            'clinic_id'       => $this->clinic->id,
            'clinic_video_id' => $this->video1->id,
            'patient_id'      => $this->patient->id,
        ]);

        // 2nd click: Unlike (remove like)
        $response2 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video1->id}/like");

        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'data'    => [
                'video_id'    => $this->video1->id,
                'is_liked'    => false,
                'likes_count' => $initialLikes,
            ],
        ]);

        $this->assertDatabaseMissing('clinic_video_likes', [
            'clinic_video_id' => $this->video1->id,
            'patient_id'      => $this->patient->id,
        ]);
    }

    /**
     * 3. api عشان اعمل حفظ للقائمه: هيضغط مره هيحفظ هيضغط تاني هيتشال الحفظ
     */
    public function test_patient_can_toggle_save_on_and_off(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $initialSaves = $this->video2->saves_count;

        // 1st click: Save to playlist
        $response1 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video2->id}/save");

        $response1->assertStatus(200);
        $response1->assertJson([
            'success' => true,
            'data'    => [
                'video_id'    => $this->video2->id,
                'is_saved'    => true,
                'saves_count' => $initialSaves + 1,
            ],
        ]);

        $this->assertDatabaseHas('clinic_video_saves', [
            'clinic_id'       => $this->clinic->id,
            'clinic_video_id' => $this->video2->id,
            'patient_id'      => $this->patient->id,
        ]);

        // Verify patient saved videos list includes it
        $savedResponse = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos/saved');
        $savedResponse->assertStatus(200);
        $savedResponse->assertJsonPath('count', 1);
        $savedResponse->assertJsonPath('data.0.id', $this->video2->id);

        // 2nd click: Unsave
        $response2 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video2->id}/save");

        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'data'    => [
                'video_id'    => $this->video2->id,
                'is_saved'    => false,
                'saves_count' => $initialSaves,
            ],
        ]);

        $this->assertDatabaseMissing('clinic_video_saves', [
            'clinic_video_id' => $this->video2->id,
            'patient_id'      => $this->patient->id,
        ]);
    }

    /**
     * المشاهدة تتحسب لو المريض شاف 5 ثواني أو أكتر، أو خلّص فيديو أقصر من كده
     */
    public function test_view_is_not_counted_if_watched_less_than_5_seconds(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $initialViews = $this->video1->views_count;

        // Watched 3 seconds (< 5s) -> should NOT increment views_count
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video1->id}/view", [
                'seconds_watched' => 3,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'counted' => false,
            'data'    => [
                'counted'         => false,
                'seconds_watched' => 3,
                'views_count'     => $initialViews,
            ],
        ]);

        $this->assertEquals($initialViews, $this->video1->fresh()->views_count);
    }

    public function test_short_video_watched_to_the_end_is_counted(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);
        $initialViews = $this->video1->views_count;

        // A 3-second video watched to the end counts.
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video1->id}/view", [
                'seconds_watched' => 3,
                'completed' => true,
            ])
            ->assertOk()
            ->assertJson(['success' => true, 'counted' => true]);

        $this->assertEquals($initialViews + 1, $this->video1->fresh()->views_count);
    }

    public function test_view_is_counted_if_watched_5_seconds_or_more(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $initialViews = $this->video1->views_count;

        // Watched 15 seconds (>= 5s) -> should increment views_count
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/clinic-videos/{$this->video1->id}/view", [
                'seconds_watched' => 15,
            ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'counted' => true,
            'data'    => [
                'counted'         => true,
                'seconds_watched' => 15,
                'views_count'     => $initialViews + 1,
            ],
        ]);

        $this->assertEquals($initialViews + 1, $this->video1->fresh()->views_count);

        $this->assertDatabaseHas('clinic_video_views', [
            'clinic_id'       => $this->clinic->id,
            'clinic_video_id' => $this->video1->id,
            'patient_id'      => $this->patient->id,
            'seconds_watched' => 15,
            'counted'         => true,
        ]);
    }

    /**
     * 4. api عشان اشوف الفيديو نفسه show
     */
    public function test_patient_can_show_video_with_details_likes_and_views(): void
    {
        // Like and save video1 first
        ClinicVideoLike::create([
            'clinic_id'       => $this->clinic->id,
            'clinic_video_id' => $this->video1->id,
            'patient_id'      => $this->patient->id,
        ]);

        ClinicVideoSave::create([
            'clinic_id'       => $this->clinic->id,
            'clinic_video_id' => $this->video1->id,
            'patient_id'      => $this->patient->id,
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/clinic-videos/{$this->video1->id}");

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'id'                => $this->video1->id,
                'title'             => 'كيف تتعامل مع التوتر اليومي؟',
                'video_category_id' => $this->categoryPsych->id,
                'category_name'     => 'صحة نفسية',
                'hashtags'          => ['#صحه_نفسيه', '#قلق'],
                'duration_seconds'  => 45,
                'views_count'       => 50,
                'is_liked'          => true,
                'is_saved'          => true,
            ],
        ]);
    }

    /**
     * Test cannot show expired video or video from another clinic.
     */
    public function test_patient_cannot_view_expired_video_or_other_clinic_video(): void
    {
        // Expired video
        $expiredVideo = ClinicVideo::create([
            'clinic_id'        => $this->clinic->id,
            'video_path'       => "clinic_videos/{$this->clinic->id}/expired.mp4",
            'title'            => 'فيديو قديم',
            'duration_seconds' => 30,
            'uploaded_at'      => now()->subDays(10),
            'expires_at'       => now()->subDays(3),
        ]);

        // Other clinic video
        $otherClinic = Clinic::create([
            'specialty_id'  => $this->clinic->specialty_id,
            'name'          => 'عيادة أخرى',
            'doctor_name'   => 'د. سامي',
            'doctor_phone'  => '01033334444',
            'primary_color' => '#10b981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $otherVideo = ClinicVideo::create([
            'clinic_id'        => $otherClinic->id,
            'video_path'       => "clinic_videos/{$otherClinic->id}/other.mp4",
            'title'            => 'فيديو عيادة أخرى',
            'duration_seconds' => 30,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addDays(7),
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // Attempt expired
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/clinic-videos/{$expiredVideo->id}")
            ->assertStatus(404);

        // Attempt other clinic
        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/clinic-videos/{$otherVideo->id}")
            ->assertStatus(404);
    }

    /**
     * Test doctor can upload video with title, category, and hashtags.
     */
    public function test_doctor_can_upload_video_with_category_title_and_hashtags(): void
    {
        // Clear previous videos to stay within the 3-videos-per-week quota
        ClinicVideo::where('clinic_id', $this->clinic->id)->delete();

        $doctorRole = Role::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'دكتور',
        ]);

        $doctor = ClinicStaff::create([
            'clinic_id'  => $this->clinic->id,
            'role_id'    => $doctorRole->id,
            'name'       => 'د. أحمد سالم',
            'phone'      => '01011112222',
            'email'      => 'doctor@clinic.com',
            'password'   => 'password123',
            'staff_type' => 'doctor',
            'status'     => 'active',
        ]);

        Sanctum::actingAs($doctor, ['clinic:' . $this->clinic->id]);

        $videoFile = UploadedFile::fake()->create('reels.mp4', 5000, 'video/mp4');

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson('/api/v1/clinic-videos', [
                'video'             => $videoFile,
                'branch_id'         => $this->branch->id,
                'video_category_id' => $this->categoryPsych->id,
                'title'             => 'أهمية النوم لصحة الدماغ',
                'description'       => 'نصيحة أسبوعية سريعة',
                'hashtags'          => ['#صحه_نفسيه', '#نوم_صحي'],
                'duration_seconds'  => 40,
            ]);

        $response->assertStatus(201);
        $response->assertJson([
            'success' => true,
            'data'    => [
                'title'             => 'أهمية النوم لصحة الدماغ',
                'video_category_id' => $this->categoryPsych->id,
                'hashtags'          => ['#صحه_نفسيه', '#نوم_صحي'],
            ],
        ]);

        $this->assertDatabaseHas('clinic_videos', [
            'clinic_id'         => $this->clinic->id,
            'video_category_id' => $this->categoryPsych->id,
            'title'             => 'أهمية النوم لصحة الدماغ',
        ]);
    }

    /**
     * Test patient can list categories alone.
     */
    public function test_patient_can_list_categories(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/clinic-videos/categories');

        $response->assertStatus(200);
        $response->assertJsonPath('success', true);
        $this->assertCount(2, $response->json('data'));
    }
}
