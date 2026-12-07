<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Patient-facing "working days / working hours" text for one branch, built from its
 * active schedules (shared by the home screen and the booking branch picker).
 */
final class BranchScheduleSummary
{
    private const DAYS = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    /**
     * @param  Collection<int, object>  $schedules  rows with day_of_week, start_time, end_time
     * @return array{working_days: ?string, working_hours: ?string}
     */
    public static function for(Collection $schedules): array
    {
        $locale = app()->getLocale();
        $delimiter = $locale === 'ar' ? '، ' : ', ';

        $scheduledDays = $schedules->pluck('day_of_week')
            ->map(fn ($day) => strtolower((string) $day))
            ->unique();
        $days = collect(self::DAYS)
            ->filter(fn (string $day) => $scheduledDays->contains($day))
            ->map(fn (string $day) => __('mobile.backend.booking.days.'.$day))
            ->implode($delimiter);

        $hours = $schedules
            ->map(fn ($schedule) => [(string) $schedule->start_time, (string) $schedule->end_time])
            ->filter(fn (array $range) => $range[0] !== '' && $range[1] !== '')
            ->unique(fn (array $range) => $range[0].'-'.$range[1])
            ->sortBy(fn (array $range) => $range[0])
            ->map(fn (array $range) => Carbon::parse($range[0])->locale($locale)->translatedFormat('g:i A')
                .' - '.Carbon::parse($range[1])->locale($locale)->translatedFormat('g:i A'))
            ->implode($delimiter);

        return [
            'working_days' => $days !== '' ? $days : null,
            'working_hours' => $hours !== '' ? $hours : null,
        ];
    }
}
