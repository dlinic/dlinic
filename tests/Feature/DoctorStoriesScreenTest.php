<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DoctorStoriesScreenTest extends TestCase
{
    use RefreshDatabase;

    public function test_doctor_stories_screen_renders_successfully(): void
    {
        $response = $this->get('/mobile/booking/doctor-stories');

        $response->assertOk();
        $response->assertSee('فيديوهات واستوري الطبيب');
        $response->assertSee('استوري الطبيب اليومي');
        $response->assertSee('أهم 5 علامات لسلامة نمو الطفل ومتابعة منحنيات الوزن والطول');
        $response->assertSee('نصائح طبية');
        $response->assertSee('إرشادات طوارئ');
        $response->assertSee('احجز كشفاً الآن');
        $response->assertSee('story-player-modal');
    }
}
