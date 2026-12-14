<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicFeature;
use App\Models\ClinicStaff;
use App\Models\Feature;
use App\Models\Patient;
use App\Models\Role;
use App\Models\Specialty;
use App\Services\Clinic\ClinicVideoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Modules\ClinicVideo\Models\ClinicVideo;
use Modules\ClinicVideo\Models\ClinicVideoLike;
use Modules\ClinicVideo\Models\Story;
use Modules\ClinicVideo\Models\StoryLike;
use Tests\TestCase;

/**
 * The patient sees the doctor's stories and videos (home strip, videos page) and can only
 * like them; the doctor sees who liked. New uploads tell the clinic's patients.
 */
class ClinicMediaPatientSideTest extends TestCase
{
    use RefreshDatabase;

    private Clinic $clinic;
    private Clinic $otherClinic;
    private Patient $patient;
    private Patient $otherPatient;
    private ClinicStaff $doctor;
    private Story $story;
    private ClinicVideo $video;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');

        $specialty = Specialty::create(['name' => 'جلدية', 'is_active' => true]);
        $this->clinic = Clinic::create(['specialty_id' => $specialty->id, 'name' => 'عيادة منى', 'doctor_name' => 'د. منى', 'doctor_phone' => '01011112222', 'primary_color' => '#7C3AED', 'status' => 'active', 'app_type' => 'workspace']);
        $this->otherClinic = Clinic::create(['specialty_id' => $specialty->id, 'name' => 'عيادة أخرى', 'doctor_name' => 'د. آخر', 'doctor_phone' => '01099998888', 'primary_color' => '#2563eb', 'status' => 'active', 'app_type' => 'workspace']);
        Branch::create(['clinic_id' => $this->clinic->id, 'name' => 'الرئيسي', 'phone' => '01011113333', 'address' => 'الدقي', 'status' => 'active']);

        $feature = Feature::create(['key' => ClinicVideoService::FEATURE_KEY, 'name' => 'فيديوهات وقصص', 'price' => 0, 'price_type' => 'monthly', 'is_active' => true]);
        ClinicFeature::create(['clinic_id' => $this->clinic->id, 'feature_id' => $feature->id, 'is_enabled' => true, 'price' => 0]);

        $this->patient = Patient::create(['clinic_id' => $this->clinic->id, 'name' => 'أحمد سامي', 'phone' => '01090000201', 'status' => 'active']);
        $this->otherPatient = Patient::create(['clinic_id' => $this->otherClinic->id, 'name' => 'مريض عيادة أخرى', 'phone' => '01090000999', 'status' => 'active']);

        $role = Role::create(['clinic_id' => $this->clinic->id, 'name' => 'طبيب']);
        $this->doctor = ClinicStaff::create(['clinic_id' => $this->clinic->id, 'role_id' => $role->id, 'name' => 'د. منى', 'email' => 'mona@test.test', 'phone' => '01011112222', 'password' => bcrypt('x'), 'staff_type' => 'doctor', 'is_active' => true]);

        $this->story = Story::create(['clinic_id' => $this->clinic->id, 'title' => 'صورة من العيادة', 'video_path' => "stories/{$this->clinic->id}/a.webp", 'duration_seconds' => 7, 'uploaded_at' => now()->subHour(), 'expires_at' => now()->addHours(23)]);
        $this->video = ClinicVideo::create(['clinic_id' => $this->clinic->id, 'title' => 'نصائح العناية بالبشرة', 'video_path' => "videos/{$this->clinic->id}/v.mp4", 'duration_seconds' => 70, 'uploaded_at' => now()->subHour(), 'expires_at' => now()->addDays(6)]);
    }

    public function test_patient_home_shows_the_doctors_stories_and_videos(): void
    {
        $html = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.home', ['clinic_id' => $this->clinic->id]))
            ->assertOk()->getContent();

        $this->assertStringContainsString('id="home-stories"', $html);
        $this->assertStringContainsString('id="story-viewer"', $html);
        $this->assertStringContainsString('"media_type":"image"', $html);
        $this->assertStringContainsString('id="home-videos"', $html);
        $this->assertStringContainsString('نصائح العناية بالبشرة', $html);
        $this->assertStringContainsString('data-video-like="'.$this->video->id.'"', $html);
        // Like only: no comments, no share, no save.
        $this->assertStringNotContainsString('data-video-save', $html);
        $this->assertStringNotContainsString('>share<', $html);
    }

    public function test_the_feed_accepts_the_base_patient_model_that_token_logins_hand_over(): void
    {
        $basePatient = \Modules\Patient\Models\Patient::withoutGlobalScopes()->findOrFail($this->patient->id);

        $feed = app(\App\Services\Mobile\ClinicMediaFeed::class)->forHome($this->clinic, $basePatient);

        $this->assertCount(1, $feed['stories']);
        $this->assertCount(1, $feed['videos']);
    }

    public function test_home_hides_them_when_the_clinic_has_no_media_feature(): void
    {
        ClinicFeature::query()->withoutGlobalScopes()->where('clinic_id', $this->clinic->id)->update(['is_enabled' => false]);

        $html = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.home', ['clinic_id' => $this->clinic->id]))
            ->assertOk()->getContent();

        $this->assertStringNotContainsString('id="home-stories"', $html);
        $this->assertStringNotContainsString('id="home-videos"', $html);
    }

    public function test_expired_stories_and_videos_are_not_shown(): void
    {
        $this->story->update(['expires_at' => now()->subMinute()]);
        $this->video->update(['expires_at' => now()->subMinute()]);

        $html = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.home', ['clinic_id' => $this->clinic->id]))
            ->assertOk()->getContent();

        $this->assertStringNotContainsString('id="home-stories"', $html);
        $this->assertStringNotContainsString('id="home-videos"', $html);
    }

    public function test_videos_page_lists_the_clinic_videos_with_the_patients_like(): void
    {
        ClinicVideoLike::create(['clinic_id' => $this->clinic->id, 'clinic_video_id' => $this->video->id, 'patient_id' => $this->patient->id]);
        $this->video->update(['likes_count' => 1]);

        $html = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.videos', ['clinic_id' => $this->clinic->id, 'video' => $this->video->id]))
            ->assertOk()->getContent();

        $this->assertStringContainsString('id="video-'.$this->video->id.'"', $html);
        $this->assertStringContainsString('data-video-like="'.$this->video->id.'" aria-pressed="true"', $html);
        $this->assertStringContainsString('01:10', $html);
    }

    public function test_videos_page_shows_a_first_page_and_more_brings_the_rest_once(): void
    {
        // 14 more videos, older than the first one: 15 in all, 12 per page.
        for ($i = 1; $i <= 14; $i++) {
            ClinicVideo::create(['clinic_id' => $this->clinic->id, 'title' => "فيديو قديم {$i}", 'video_path' => "videos/{$this->clinic->id}/old{$i}.mp4", 'duration_seconds' => 30, 'uploaded_at' => now()->subDays($i), 'expires_at' => now()->addDays(6)]);
        }

        $html = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.videos', ['clinic_id' => $this->clinic->id]))
            ->assertOk()->getContent();
        $this->assertSame(12, substr_count($html, 'data-video-card'));
        $this->assertMatchesRegularExpression('/id="videos-more"[^>]*data-next-page="2"/', $html);
        $this->assertStringNotContainsString('فيديو قديم 14', $html);

        $more = $this->actingAs($this->patient, 'patient')
            ->getJson(route('mobile.videos.more', ['clinic_id' => $this->clinic->id, 'page' => 2]))
            ->assertOk();
        $this->assertSame(3, $more->json('count'));
        $this->assertFalse($more->json('has_more'));
        $this->assertStringContainsString('فيديو قديم 14', $more->json('html'));
        $this->assertStringNotContainsString('نصائح العناية بالبشرة', $more->json('html'));
    }

    public function test_a_shared_link_to_an_older_video_still_opens_it(): void
    {
        for ($i = 1; $i <= 14; $i++) {
            $last = ClinicVideo::create(['clinic_id' => $this->clinic->id, 'title' => "فيديو قديم {$i}", 'video_path' => "videos/{$this->clinic->id}/old{$i}.mp4", 'duration_seconds' => 30, 'uploaded_at' => now()->subDays($i), 'expires_at' => now()->addDays(6)]);
        }

        $html = $this->actingAs($this->patient, 'patient')
            ->get(route('mobile.videos', ['clinic_id' => $this->clinic->id, 'video' => $last->id]))
            ->assertOk()->getContent();
        $this->assertStringContainsString('id="video-'.$last->id.'"', $html);
    }

    public function test_more_videos_of_another_clinic_are_not_given_by_editing_the_link(): void
    {
        $response = $this->actingAs($this->otherPatient, 'patient')
            ->getJson(route('mobile.videos.more', ['clinic_id' => $this->clinic->id, 'page' => 1]));

        $this->assertContains($response->status(), [200, 403]);
        $this->assertStringNotContainsString('نصائح العناية بالبشرة', $response->getContent());
    }

    public function test_a_patient_of_another_clinic_cannot_see_its_videos_by_editing_the_link(): void
    {
        $response = $this->actingAs($this->otherPatient, 'patient')
            ->get(route('mobile.videos', ['clinic_id' => $this->clinic->id]));

        // Either refused outright or shown empty; never the other clinic's videos.
        $this->assertContains($response->status(), [200, 403]);
        $this->assertStringNotContainsString('نصائح العناية بالبشرة', $response->getContent());
    }

    public function test_doctor_sees_who_liked_a_story_and_a_video(): void
    {
        StoryLike::create(['clinic_id' => $this->clinic->id, 'story_id' => $this->story->id, 'patient_id' => $this->patient->id]);
        ClinicVideoLike::create(['clinic_id' => $this->clinic->id, 'clinic_video_id' => $this->video->id, 'patient_id' => $this->patient->id]);

        foreach ([['story', $this->story->id], ['video', $this->video->id]] as [$type, $id]) {
            $this->actingAs($this->doctor, 'staff')
                ->withSession(['active_clinic_id' => $this->clinic->id, 'active_doctor_id' => $this->doctor->id])
                ->getJson(route('mobile.doctor-admin.media-likers', ['type' => $type, 'id' => $id]))
                ->assertOk()
                ->assertJsonPath('data.0.name', 'أحمد سامي')
                ->assertJsonCount(1, 'data');
        }
    }

    public function test_doctor_cannot_read_likes_of_another_clinics_story(): void
    {
        $foreign = Story::create(['clinic_id' => $this->otherClinic->id, 'title' => 'x', 'video_path' => 'stories/x.mp4', 'duration_seconds' => 5, 'uploaded_at' => now(), 'expires_at' => now()->addDay()]);

        $this->actingAs($this->doctor, 'staff')
            ->withSession(['active_clinic_id' => $this->clinic->id, 'active_doctor_id' => $this->doctor->id])
            ->getJson(route('mobile.doctor-admin.media-likers', ['type' => 'story', 'id' => $foreign->id]))
            ->assertNotFound();
    }

    public function test_a_story_posted_from_the_app_tells_the_clinics_patients_and_opens_the_viewer(): void
    {
        Sanctum::actingAs($this->doctor, ['clinic:'.$this->clinic->id]);

        $this->withHeaders(['X-Clinic-ID' => (string) $this->clinic->id, 'Accept' => 'application/json'])
            ->postJson('/api/v1/doctor/stories', ['video' => UploadedFile::fake()->create('s.mp4', 500, 'video/mp4'), 'title' => 'جديد', 'duration_seconds' => 6])
            ->assertSuccessful();

        $this->assertDatabaseHas('mobile_patient_notifications', [
            'clinic_id' => $this->clinic->id,
            'patient_id' => $this->patient->id,
            'reference_type' => 'story',
            'action_url' => route('mobile.home', ['clinic_id' => $this->clinic->id, 'stories' => 1]),
        ]);
        $this->assertDatabaseMissing('mobile_patient_notifications', ['patient_id' => $this->otherPatient->id]);
    }
}
