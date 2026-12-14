<?php

namespace Tests\Feature;

use App\Http\Controllers\HealthCheckController;
use App\Support\LandingImage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class HealthCheckAndLandingImagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_is_ok_and_hides_detail_without_the_token(): void
    {
        Cache::put(HealthCheckController::SCHEDULER_HEARTBEAT_KEY, now()->timestamp, 600);

        $response = $this->getJson('/health')->assertOk()->assertExactJson(['status' => 'ok']);
        $this->assertNull($response->headers->getCookies()[0] ?? null, 'no session cookie for the monitor');
    }

    public function test_health_shows_detail_with_the_token_and_fails_when_the_scheduler_stopped(): void
    {
        config(['app.health_token' => 'test-health-token']);
        Cache::forget(HealthCheckController::SCHEDULER_HEARTBEAT_KEY);

        $this->withHeader('X-Health-Token', 'test-health-token')
            ->getJson('/health')
            ->assertStatus(503)
            ->assertJsonPath('status', 'fail')
            ->assertJsonPath('checks.scheduler', false)
            ->assertJsonPath('checks.database', true);

        $this->withHeader('X-Health-Token', 'wrong')
            ->getJson('/health')
            ->assertStatus(503)
            ->assertJsonMissingPath('checks');
    }

    public function test_landing_images_use_the_webp_copy_when_there_is_one(): void
    {
        $dir = public_path('images/landing/test-webp');
        File::ensureDirectoryExists($dir);
        $png = 'images/landing/test-webp/shot.png';
        $image = imagecreatetruecolor(20, 40);
        imagepng($image, public_path($png));
        imagedestroy($image);

        try {
            $this->assertSame($png, LandingImage::webp($png), 'no copy yet: the original');
            $this->assertSame('images/landing/test-webp/shot.webp', LandingImage::makeWebp($png));
            $this->assertFileExists(public_path('images/landing/test-webp/shot.webp'));
            $this->assertSame('images/landing/test-webp/shot.webp', LandingImage::webp($png));
            $this->assertSame('https://cdn.example.com/a.png', LandingImage::webp('https://cdn.example.com/a.png'));

            LandingImage::deleteWebp($png);
            $this->assertFileDoesNotExist(public_path('images/landing/test-webp/shot.webp'));
        } finally {
            File::deleteDirectory($dir);
        }
    }
}
