<?php

namespace Tests\Unit\Appointment;

use Modules\Appointment\Services\ScheduleManagementService;
use Tests\TestCase;

class ParseDayToNameTest extends TestCase
{
    public function test_day_numbers_follow_carbon_and_iso_numbering(): void
    {
        $service = app(ScheduleManagementService::class);
        $expected = [0 => 'sunday', 1 => 'monday', 2 => 'tuesday', 3 => 'wednesday', 4 => 'thursday', 5 => 'friday', 6 => 'saturday', 7 => 'sunday'];
        foreach ($expected as $number => $name) {
            $this->assertSame($name, $service->parseDayToName($number), "day {$number}");
            $this->assertSame($name, $service->parseDayToName((string) $number), "day '{$number}'");
        }
        $this->assertSame('friday', $service->parseDayToName(' Friday '));
    }
}
