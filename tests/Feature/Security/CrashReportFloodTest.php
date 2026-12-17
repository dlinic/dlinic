<?php

namespace Tests\Feature\Security;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CrashReportFloodTest extends TestCase
{
    use RefreshDatabase;

    public function test_crash_reports_from_one_address_are_limited(): void
    {
        foreach (['/api/v1/clinic-app/crash-report', '/api/v1/telemetry/crash'] as $index => $url) {
            $ip = '10.1.0.'.($index + 1);
            for ($i = 0; $i < 30; $i++) {
                $this->assertNotSame(429, $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson($url, [])->getStatusCode());
            }

            $this->withServerVariables(['REMOTE_ADDR' => $ip])->postJson($url, [])->assertStatus(429);
        }
    }
}
