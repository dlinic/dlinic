<?php

namespace Tests\Unit\Support;

use App\Support\BranchScheduleSummary;
use Tests\TestCase;

/**
 * The branch card used to list every day next to every period, so Monday looked like
 * it had an evening session and Thursday's 3–8 sat beside Sunday's 4–9.
 */
class BranchScheduleSummaryTest extends TestCase
{
    private function rows(array $rows)
    {
        return collect($rows)->map(fn (array $r) => (object) ['day_of_week' => $r[0], 'start_time' => $r[1], 'end_time' => $r[2]]);
    }

    public function test_days_are_grouped_by_their_own_periods(): void
    {
        app()->setLocale('en');

        $summary = BranchScheduleSummary::for($this->rows([
            ['saturday', '12:00:00', '16:00:00'],
            ['saturday', '18:00:00', '21:00:00'],
            ['monday', '12:00:00', '16:00:00'],
            ['wednesday', '18:00:00', '21:00:00'],
            ['wednesday', '12:00:00', '16:00:00'],
        ]));

        $this->assertCount(2, $summary['groups']);
        $this->assertSame(__('mobile.backend.booking.days.saturday').', '.__('mobile.backend.booking.days.wednesday'), $summary['groups'][0]['days']);
        $this->assertSame('12:00 PM - 4:00 PM, 6:00 PM - 9:00 PM', $summary['groups'][0]['hours']);
        $this->assertSame(__('mobile.backend.booking.days.monday'), $summary['groups'][1]['days']);
        $this->assertSame('12:00 PM - 4:00 PM', $summary['groups'][1]['hours']);
    }

    public function test_a_day_with_different_hours_gets_its_own_row(): void
    {
        app()->setLocale('en');

        $summary = BranchScheduleSummary::for($this->rows([
            ['sunday', '16:00:00', '21:00:00'],
            ['tuesday', '16:00:00', '21:00:00'],
            ['thursday', '15:00:00', '20:00:00'],
        ]));

        $this->assertSame([
            ['days' => __('mobile.backend.booking.days.sunday').', '.__('mobile.backend.booking.days.tuesday'), 'hours' => '4:00 PM - 9:00 PM'],
            ['days' => __('mobile.backend.booking.days.thursday'), 'hours' => '3:00 PM - 8:00 PM'],
        ], $summary['groups']);
    }

    public function test_no_schedules_gives_nothing(): void
    {
        $summary = BranchScheduleSummary::for(collect());

        $this->assertSame([], $summary['groups']);
        $this->assertNull($summary['text']);
        $this->assertNull($summary['working_days']);
    }
}
