<?php

namespace Tests\Feature\Admin;

use App\Models\Clinic;
use App\Models\ClinicVideo;
use App\Models\QaQuestion;
use App\Models\Specialty;
use App\Models\Story;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ContentModerationTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Clinic $clinic;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutMiddleware([
            \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
        ]);

        $this->admin = User::factory()->rootAdmin()->create(['is_super_admin' => true]);

        $specialty = Specialty::create([
            'name' => 'طب الأطفال',
            'is_active' => true,
        ]);

        $this->clinic = Clinic::create([
            'user_id' => $this->admin->id,
            'specialty_id' => $specialty->id,
            'doctor_name' => 'د. محمد طارق',
            'doctor_phone' => '01022334455',
            'name' => 'عيادة الشفاء',
            'primary_color' => '#123456',
            'app_type' => 'white_label',
            'status' => 'active',
            'starts_at' => date('Y-m-d'),
            'ends_at' => date('Y-m-d', strtotime('+1 year')),
        ]);
    }

    public function test_guest_cannot_access_content_moderation(): void
    {
        $response = $this->get('/admin/moderation');
        $response->assertRedirect(route('admin.login'));
    }

    public function test_admin_can_view_content_moderation_queue_tabs(): void
    {
        app()->setLocale('ar');
        $response = $this->actingAs($this->admin, 'web')->get('/admin/moderation');

        $response->assertStatus(200);
        $response->assertViewIs('admin.moderation.index');
        $response->assertSee('مركز الرقابة الطبية على المحتوى');
        $response->assertSee('الفيديوهات الطبية');
        $response->assertSee('حالات الستوريز 24 ساعة');
        $response->assertSee('استشارات وأجوبة الأطباء', false);
    }

    public function test_admin_can_ban_and_unban_medical_video(): void
    {
        $video = ClinicVideo::create([
            'clinic_id'         => $this->clinic->id,
            'title'             => 'نصائح طبية لعلاج النزلات',
            'video_path'        => 'videos/test.mp4',
            'duration_seconds'  => 45,
            'moderation_status' => 'approved',
        ]);

        // 1. Ban the video
        $response = $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/video/{$video->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'ban',
                'reason' => 'محتوى مخالف للشروط الطبية',
            ]);

        $response->assertStatus(302);
        $this->assertEquals('banned', $video->fresh()->moderation_status);
        $this->assertEquals('محتوى مخالف للشروط الطبية', $video->fresh()->moderation_reason);

        // Verify banned video is excluded from active videos scope
        $activeVideos = ClinicVideo::active()->pluck('id');
        $this->assertNotContains($video->id, $activeVideos);

        // 2. Unban/Approve the video
        $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/video/{$video->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'approve',
            ]);

        $this->assertEquals('approved', $video->fresh()->moderation_status);
        $this->assertNull($video->fresh()->moderation_reason);

        // Verify now included in active videos scope
        $activeVideosAfter = ClinicVideo::active()->pluck('id');
        $this->assertContains($video->id, $activeVideosAfter);
    }

    public function test_admin_can_ban_and_approve_story(): void
    {
        $story = Story::create([
            'clinic_id'         => $this->clinic->id,
            'title'             => 'ستوري يومي',
            'video_path'        => 'stories/story.mp4',
            'duration_seconds'  => 30,
            'uploaded_at'       => now(),
            'expires_at'        => now()->addHours(24),
            'moderation_status' => 'approved',
        ]);

        // 1. Ban story
        $response = $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/story/{$story->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'ban',
                'reason' => 'ستوري مضلل',
            ]);

        $response->assertStatus(302);
        $this->assertEquals('banned', $story->fresh()->moderation_status);

        // Verify excluded from active stories
        $activeStories = Story::active()->pluck('id');
        $this->assertNotContains($story->id, $activeStories);

        // 2. Approve story
        $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/story/{$story->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'approve',
            ]);

        $this->assertEquals('approved', $story->fresh()->moderation_status);
    }

    public function test_admin_can_moderate_qa_question_and_answer(): void
    {
        $qa = QaQuestion::create([
            'clinic_id'    => $this->clinic->id,
            'question'     => 'هل يمكن تناول الدواء بدون استشارة؟',
            'answer'       => 'نعم بدون مشاكل.',
            'status'       => 'answered',
            'is_published' => true,
        ]);

        // 1. Ban/Reject inappropriate answer
        $response = $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/qa/{$qa->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'ban',
                'reason' => 'إجابة غير دقيقة وتشكل خطراً على المريض',
            ]);

        $response->assertStatus(302);
        $this->assertFalse($qa->fresh()->is_published);
        $this->assertEquals('rejected', $qa->fresh()->status);
        $this->assertEquals('إجابة غير دقيقة وتشكل خطراً على المريض', $qa->fresh()->moderation_reason);

        // 2. Approve Q&A
        $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/qa/{$qa->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'approve',
            ]);

        $this->assertTrue($qa->fresh()->is_published);
        $this->assertEquals('answered', $qa->fresh()->status);
    }

    public function test_admin_can_moderate_global_question_without_touching_clinic_question(): void
    {
        $global = QaQuestion::create(['clinic_id' => null, 'question' => 'Global question', 'status' => 'pending', 'is_published' => false]);
        $local = QaQuestion::create(['clinic_id' => $this->clinic->id, 'question' => 'Clinic question', 'status' => 'pending', 'is_published' => false]);

        $this->actingAs($this->admin, 'web')->post("/admin/moderation/qa/{$global->id}/status", ['action' => 'approve'])->assertRedirect();
        $this->assertTrue($global->fresh()->is_published);
        $this->actingAs($this->admin, 'web')->post("/admin/moderation/qa/{$local->id}/status", ['action' => 'approve'])->assertNotFound();
        $this->assertFalse($local->fresh()->is_published);
    }

    public function test_admin_can_delete_inappropriate_content(): void
    {
        $video = ClinicVideo::create([
            'clinic_id'         => $this->clinic->id,
            'title'             => 'فيديو سيتم حذفه',
            'video_path'        => 'videos/del.mp4',
            'duration_seconds'  => 20,
        ]);

        $this->actingAs($this->admin, 'web')
            ->post("/admin/moderation/video/{$video->id}/status", [
                'clinic_id' => $this->clinic->id,
                'action' => 'delete',
            ]);

        $this->assertDatabaseMissing('clinic_videos', ['id' => $video->id]);
    }
}
