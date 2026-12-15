<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\Patient;
use App\Models\Specialty;
use App\Models\Story;
use App\Models\StoryLike;
use App\Models\StoryView;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientStoryTest extends TestCase
{
    use RefreshDatabase;

    protected Clinic $clinic;
    protected Branch $branch;
    protected Patient $patient;
    protected Story $story1;
    protected Story $story2;
    protected Story $story3;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $specialty = Specialty::create([
            'name'      => 'طب الأسنان وجراحة الفم',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'specialty_id'  => $specialty->id,
            'name'          => 'مركز الدكتور أحمد الشريف',
            'doctor_name'   => 'د. أحمد الشريف',
            'doctor_phone'  => '01011112222',
            'primary_color' => '#2563eb',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $this->branch = Branch::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'فرع مدينة نصر',
            'phone'     => '01011113333',
            'address'   => 'شارع مكرم عبيد',
            'status'    => 'active',
        ]);

        $this->patient = Patient::create([
            'clinic_id' => $this->clinic->id,
            'name'      => 'عمر خالد',
            'phone'     => '01012345678',
            'status'    => 'active',
        ]);

        // Create 3 active stories within the 24-hour window
        $this->story1 = Story::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'title'            => 'نصيحة صباحية لصحة اللثة',
            'video_path'       => "stories/{$this->clinic->id}/story1.mp4",
            'duration_seconds' => 15,
            'views_count'      => 10,
            'likes_count'      => 3,
            'uploaded_at'      => now()->subHours(5),
            'expires_at'       => now()->subHours(5)->addHours(24),
        ]);

        $this->story2 = Story::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'title'            => 'كواليس تبييض الأسنان بالليزر',
            'video_path'       => "stories/{$this->clinic->id}/story2.mp4",
            'duration_seconds' => 30,
            'views_count'      => 25,
            'likes_count'      => 8,
            'uploaded_at'      => now()->subHours(3),
            'expires_at'       => now()->subHours(3)->addHours(24),
        ]);

        $this->story3 = Story::create([
            'clinic_id'        => $this->clinic->id,
            'branch_id'        => $this->branch->id,
            'title'            => 'إرشادات ما بعد زراعة الأسنان',
            'video_path'       => "stories/{$this->clinic->id}/story3.mp4",
            'duration_seconds' => 20,
            'views_count'      => 5,
            'likes_count'      => 1,
            'uploaded_at'      => now()->subHour(),
            'expires_at'       => now()->subHour()->addHours(24),
        ]);

        // This test is about the screens, not the paid-feature locks.
        $this->enableGatedFeaturesForExistingClinics();
    }

    /**
     * 1. كمريض داخل على شاشة هشوف الستوريز بتاع العياده عاوز الستوريز كلها اللي نزلت حسب توقيت النزول
     */
    public function test_patient_can_list_active_stories_chronologically(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/stories');

        $response->assertStatus(200);
        $response->assertJson([
            'success'   => true,
            'clinic_id' => $this->clinic->id,
            'count'     => 3,
        ]);

        $data = $response->json('data');
        $this->assertCount(3, $data);

        // Verify chronological order: story1 (5h ago), story2 (3h ago), story3 (1h ago)
        $this->assertEquals($this->story1->id, $data[0]['id']);
        $this->assertEquals('نصيحة صباحية لصحة اللثة', $data[0]['title']);
        $this->assertEquals(15, $data[0]['duration_seconds']);
        $this->assertNotNull($data[0]['video_url']);
        $this->assertEquals(10, $data[0]['views_count']);
        $this->assertEquals(3, $data[0]['likes_count']);

        $this->assertEquals($this->story2->id, $data[1]['id']);
        $this->assertEquals(30, $data[1]['duration_seconds']);

        $this->assertEquals($this->story3->id, $data[2]['id']);
        $this->assertEquals(20, $data[2]['duration_seconds']);
    }

    /**
     * Test stories older than 24 hours are expired and do not appear for the patient.
     */
    public function test_stories_older_than_24_hours_do_not_appear(): void
    {
        // Expired story (uploaded 25 hours ago)
        Story::create([
            'clinic_id'        => $this->clinic->id,
            'title'            => 'ستوري قديمة منتهية',
            'video_path'       => "stories/{$this->clinic->id}/expired.mp4",
            'duration_seconds' => 25,
            'uploaded_at'      => now()->subHours(25),
            'expires_at'       => now()->subHour(), // Expired 1 hour ago
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson('/api/v1/patient/stories');

        $response->assertStatus(200);
        $this->assertEquals(3, $response->json('count')); // Expired story omitted
    }

    /**
     * 2. api عشان اقدر اعمل اعجاب: هيضغط مره يعمل اعجاب هيضغط تاني هيشيل الاعجاب
     */
    public function test_patient_can_toggle_like_on_story(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $initialLikes = $this->story1->likes_count;

        // 1st click: Like
        $response1 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/stories/{$this->story1->id}/like");

        $response1->assertStatus(200);
        $response1->assertJson([
            'success' => true,
            'data'    => [
                'story_id'    => $this->story1->id,
                'is_liked'    => true,
                'likes_count' => $initialLikes + 1,
            ],
        ]);

        $this->assertDatabaseHas('story_likes', [
            'clinic_id'  => $this->clinic->id,
            'story_id'   => $this->story1->id,
            'patient_id' => $this->patient->id,
        ]);

        // 2nd click: Unlike
        $response2 = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->postJson("/api/v1/patient/stories/{$this->story1->id}/like");

        $response2->assertStatus(200);
        $response2->assertJson([
            'success' => true,
            'data'    => [
                'story_id'    => $this->story1->id,
                'is_liked'    => false,
                'likes_count' => $initialLikes,
            ],
        ]);

        $this->assertDatabaseMissing('story_likes', [
            'story_id'   => $this->story1->id,
            'patient_id' => $this->patient->id,
        ]);
    }

    /**
     * 3. api عشان اشوف الفيديو نفسه show مع شريط الواتساب فوق لكل ستوريز الـ 24 ساعة ومتابعة الثواني
     */
    public function test_patient_can_show_story_with_whatsapp_style_segments_and_playlist(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        // Request story 2 (the middle story)
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/stories/{$this->story2->id}");

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'success',
            'clinic_id',
            'data' => [
                'current_story' => [
                    'id',
                    'title',
                    'video_url',
                    'duration_seconds',
                    'views_count',
                    'likes_count',
                    'is_liked',
                    'is_viewed',
                ],
                'current_index',
                'total_stories',
                'total_duration_seconds',
                'previous_story_id',
                'next_story_id',
                'progress_bar_segments' => [
                    '*' => [
                        'story_id',
                        'title',
                        'duration_seconds',
                        'is_current',
                        'is_completed',
                        'is_viewed',
                        'index',
                    ],
                ],
                'playlist',
            ],
        ]);

        $data = $response->json('data');

        // Verify current story is story2
        $this->assertEquals($this->story2->id, $data['current_story']['id']);
        $this->assertEquals(1, $data['current_index']); // index 1 (second story)
        $this->assertEquals(3, $data['total_stories']);
        $this->assertEquals(65, $data['total_duration_seconds']); // 15 + 30 + 20 = 65

        // Verify navigation pointers
        $this->assertEquals($this->story1->id, $data['previous_story_id']);
        $this->assertEquals($this->story3->id, $data['next_story_id']);

        // Verify WhatsApp progress bar segments: 3 segments with respective durations
        $segments = $data['progress_bar_segments'];
        $this->assertCount(3, $segments);

        // Segment 0: completed, duration 15s
        $this->assertEquals(15, $segments[0]['duration_seconds']);
        $this->assertTrue($segments[0]['is_completed']);
        $this->assertFalse($segments[0]['is_current']);

        // Segment 1: current story, duration 30s
        $this->assertEquals(30, $segments[1]['duration_seconds']);
        $this->assertTrue($segments[1]['is_current']);
        $this->assertFalse($segments[1]['is_completed']);
        $this->assertTrue($segments[1]['is_viewed']);

        // Segment 2: upcoming story, duration 20s
        $this->assertEquals(20, $segments[2]['duration_seconds']);
        $this->assertFalse($segments[2]['is_current']);
        $this->assertFalse($segments[2]['is_completed']);
    }

    /**
     * بالنسبه للمشاهده ف طالما فتح الستوري اتحسبت مشاهده حتى لو ثانيه واحده
     */
    public function test_viewing_story_immediately_increments_views_count(): void
    {
        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $initialViews = $this->story1->views_count;

        // Open story 1 via show
        $response = $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/stories/{$this->story1->id}");

        $response->assertStatus(200);

        // Verify views_count incremented by 1 immediately
        $this->assertEquals($initialViews + 1, $this->story1->fresh()->views_count);

        $this->assertDatabaseHas('story_views', [
            'clinic_id'  => $this->clinic->id,
            'story_id'   => $this->story1->id,
            'patient_id' => $this->patient->id,
        ]);
    }

    /**
     * Test tenant isolation prevents viewing another clinic's story.
     */
    public function test_patient_cannot_view_other_clinic_story(): void
    {
        $otherClinic = Clinic::create([
            'specialty_id'  => $this->clinic->specialty_id,
            'name'          => 'عيادة ثانية',
            'doctor_name'   => 'د. مروان',
            'doctor_phone'  => '01099998888',
            'primary_color' => '#10b981',
            'status'        => 'active',
            'app_type'      => 'workspace',
        ]);

        $otherStory = Story::create([
            'clinic_id'        => $otherClinic->id,
            'title'            => 'ستوري عيادة ثانية',
            'video_path'       => "stories/{$otherClinic->id}/other.mp4",
            'duration_seconds' => 15,
            'uploaded_at'      => now(),
            'expires_at'       => now()->addHours(24),
        ]);

        Sanctum::actingAs($this->patient, ['clinic:' . $this->clinic->id]);

        $this->withHeader('X-Clinic-ID', (string) $this->clinic->id)
            ->getJson("/api/v1/patient/stories/{$otherStory->id}")
            ->assertStatus(404);
    }

    /**
     * Test cron command automatically deletes expired stories (> 24h) and cleans storage.
     */
    public function test_cron_deletes_expired_stories_after_24_hours(): void
    {
        $expiredFile = "stories/{$this->clinic->id}/expired_vid.mp4";
        Storage::disk('public')->put($expiredFile, 'fake stream');

        $expiredStory = Story::create([
            'clinic_id'        => $this->clinic->id,
            'title'            => 'ستوري قديمة يجب حذفها',
            'video_path'       => $expiredFile,
            'duration_seconds' => 20,
            'uploaded_at'      => now()->subHours(26),
            'expires_at'       => now()->subHours(2), // Expired 2 hours ago
        ]);

        $this->assertTrue(Storage::disk('public')->exists($expiredFile));

        $this->artisan('clinic-stories:delete-expired')
            ->expectsOutputToContain('تمت المعالجة بنجاح')
            ->assertExitCode(0);

        $this->assertDatabaseMissing('stories', ['id' => $expiredStory->id]);
        $this->assertFalse(Storage::disk('public')->exists($expiredFile));

        // Active stories still exist
        $this->assertDatabaseHas('stories', ['id' => $this->story1->id]);
    }
}
