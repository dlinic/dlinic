<?php

declare(strict_types=1);

namespace Tests\Unit\Support;

use App\Support\ClinicTime;
use PHPUnit\Framework\TestCase;

class ClinicTimeTest extends TestCase
{
    public function test_iso_carries_the_clinic_zone_offset_including_summer_time(): void
    {
        $this->assertSame('2026-12-20T14:00:00+02:00', ClinicTime::iso('2026-12-20', '14:00:00', 'Africa/Cairo'));
        // Egypt's summer time (+03:00) is applied by the zone, not by hand.
        $this->assertSame('2026-07-20T14:00:00+03:00', ClinicTime::iso('2026-07-20', '14:00', 'Africa/Cairo'));
        $this->assertSame('2026-12-20T14:00:00+03:00', ClinicTime::iso('2026-12-20 00:00:00', '14:00:00', 'Asia/Riyadh'));
        $this->assertNull(ClinicTime::iso(null, '14:00', 'Africa/Cairo'));
        $this->assertNull(ClinicTime::iso('2026-12-20', null, 'Africa/Cairo'));
    }

    public function test_only_real_zone_names_are_valid(): void
    {
        $this->assertTrue(ClinicTime::valid('Africa/Cairo'));
        $this->assertFalse(ClinicTime::valid('Cairo'));
        $this->assertFalse(ClinicTime::valid(''));
        $this->assertFalse(ClinicTime::valid(null));
    }
}
