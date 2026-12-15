<?php

namespace Tests\Unit\Mobile;

use PHPUnit\Framework\TestCase;

/** The offline pieces must agree with each other, or offline mode silently stops working. */
class OfflineContractTest extends TestCase
{
    public function test_service_worker_finds_the_precache_list_even_with_a_nonce(): void
    {
        $root = dirname(__DIR__, 3);
        $sw = file_get_contents($root.'/public/mobile-sw.js');
        preg_match('#html\.match\(/(.+?)/\)#', $sw, $m);
        $this->assertNotEmpty($m[1] ?? null, 'precache pattern not found in mobile-sw.js');
        $pattern = '#'.str_replace('\\/', '/', $m[1]).'#';

        $html = '<script nonce="abc123" type="application/json" id="offline-precache">["/build/a.js"]</script>';
        $this->assertSame(1, preg_match($pattern, $html, $found));
        $this->assertSame('["/build/a.js"]', $found[1]);
    }

    public function test_snapshot_identity_matches_the_layout_identity(): void
    {
        $root = dirname(__DIR__, 3);
        $service = file_get_contents($root.'/app/Services/Mobile/OfflineSnapshotService.php');
        $layout = file_get_contents($root.'/resources/views/components/mobile/layout.blade.php');

        $this->assertStringContainsString("'patient:'.\$patient->clinic_id.':'.\$patient->id", $service);
        $this->assertStringContainsString("'staff:'.\$staff->clinic_id.':'.\$staff->id", $service);
        $this->assertStringContainsString("'patient:'.auth('patient')->user()->clinic_id.':'.auth('patient')->id()", $layout);
        $this->assertStringContainsString("'staff:'.auth('staff')->user()->clinic_id.':'.auth('staff')->id()", $layout);
    }
}
