<?php

namespace Tests\Unit;

use App\Support\CircuitBreaker;
use Illuminate\Support\Facades\Cache;
use Modules\Clinic\Services\AppVersionService;
use Tests\TestCase;

class WhiteLabelMinimumVersionTest extends TestCase
{
    private function app(array $overrides = []): array
    {
        return array_merge([
            'app_name' => 'Clinic', 'version' => '2.0.0', 'status' => 'published',
            'google_play_url' => 'https://play.google.com/store/apps/details?id=x', 'app_store_url' => null,
            'min_supported_version' => null,
        ], $overrides);
    }

    public function test_older_install_than_the_minimum_must_update(): void
    {
        $versions = app(AppVersionService::class);

        $result = $versions->checkWhiteLabelApp($this->app(['min_supported_version' => '1.5.0']), 'android', '1.4.9');
        $this->assertTrue($result['force_update']);
        $this->assertSame('1.5.0', $result['min_supported_version']);

        $this->assertFalse($versions->checkWhiteLabelApp($this->app(['min_supported_version' => '1.5.0']), 'android', '1.5.0')['force_update']);
        $this->assertFalse($versions->checkWhiteLabelApp($this->app(), 'android', '1.0.0')['force_update']);
        $this->assertTrue($versions->checkWhiteLabelApp($this->app(), 'android', '1.0.0')['update_available']);
        // A minimum above the store version is ignored (nobody could reach it).
        $this->assertFalse($versions->checkWhiteLabelApp($this->app(['min_supported_version' => '3.0.0']), 'android', '1.0.0')['force_update']);
    }

    public function test_circuit_breaker_opens_after_repeated_failures_and_success_resets_the_count(): void
    {
        Cache::flush();
        for ($i = 0; $i < 4; $i++) {
            CircuitBreaker::recordFailure('svc');
        }
        CircuitBreaker::recordSuccess('svc');
        CircuitBreaker::recordFailure('svc');
        $this->assertFalse(CircuitBreaker::isOpen('svc'));

        for ($i = 0; $i < 4; $i++) {
            CircuitBreaker::recordFailure('svc');
        }
        $this->assertTrue(CircuitBreaker::isOpen('svc'));
        $this->assertFalse(CircuitBreaker::isOpen('other'));
    }
}
