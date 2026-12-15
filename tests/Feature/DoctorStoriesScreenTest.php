<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Clinic;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\ClinicVideo\Models\Story;
use Tests\TestCase;

class DoctorStoriesScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_stories_screen_renders_successfully(): void
    {
        $clinic = Clinic::factory()->create(['status' => 'active']);
        // The stories screen belongs to the clinic-stories-video plan feature.
        $this->enableClinicFeatureKeys((int) $clinic->id, ['clinic-stories-video']);
        $session = ['active_clinic_id' => $clinic->id];

        $empty = $this->withSession($session)->get('/mobile/booking/doctor-stories');
        $empty->assertOk()
            ->assertSee('فيديوهات واستوري الطبيب')
            ->assertSee('لا توجد فيديوهات منشورة حالياً')
            ->assertDontSee('أهم 5 علامات لسلامة نمو الطفل ومتابعة منحنيات الوزن والطول');

        Story::create([
            'clinic_id' => $clinic->id,
            'title' => 'نصيحة موثقة من سجل العيادة',
            'video_path' => 'stories/clinic-tip.mp4',
            'duration_seconds' => 25,
            'uploaded_at' => now(),
            'expires_at' => now()->addDay(),
            'moderation_status' => 'approved',
        ]);

        $response = $this->withSession($session)->get('/mobile/booking/doctor-stories');

        $response->assertOk()
            ->assertSee('نصيحة موثقة من سجل العيادة')
            ->assertSee($clinic->name)
            ->assertDontSee('أهم 5 علامات لسلامة نمو الطفل ومتابعة منحنيات الوزن والطول')
            ->assertSee('story-player-modal');
    }
}
