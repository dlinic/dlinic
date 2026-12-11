<?php

namespace Tests\Unit\Mobile;

use Tests\TestCase;

/**
 * A story can be a photo: the doctor can pick one, preview it and play it,
 * and the patient's stories page shows it.
 */
class PhotoStoryScreensTest extends TestCase
{
    public function test_doctor_stories_screen_takes_and_plays_photos(): void
    {
        $view = file_get_contents(resource_path('views/mobile/doctor-admin/stories.blade.php'));

        $this->assertMatchesRegularExpression('/id="story-file-input" accept="[^"]*image\/jpeg[^"]*image\/png/', $view);
        $this->assertStringContainsString('id="story-preview-image"', $view);
        $this->assertStringContainsString('id="player-active-image"', $view);
        $this->assertStringContainsString("media_type: '{{ \$s->media_type }}'", $view);
        $this->assertStringContainsString("if (story.media_type === 'image') {", $view);
        $this->assertStringContainsString("if ((file.type || '').startsWith('image/')) {", $view);
    }

    public function test_patient_stories_page_shows_photos(): void
    {
        $view = file_get_contents(resource_path('views/mobile/booking/doctor-stories.blade.php'));

        $this->assertStringContainsString("(\$story['media_type'] ?? 'video') === 'image'", $view);
        $this->assertMatchesRegularExpression('/<img src="\{\{ \$story\[\'video_url\'\] \}\}"/', $view);
    }
}
