<?php

declare(strict_types=1);

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Patient-facing "working days / working hours" text for one branch, built from its
 * active schedules (shared by the home screen, the booking branch picker and the chat).
 *
 * Days that share the same periods are grouped, so a day is never shown with a period
 * it doesn't have (Saturday + Wednesday 12–4 and 6–9, Monday 12–4 only).
 */
final class BranchScheduleSummary
{
    private const DAYS = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday'];

    /**
     * @param  Collection<int, object>  $schedules  rows with day_of_week, start_time, end_time
     * @return array{working_days: ?string, working_hours: ?string, groups: list<array{days: string, hours: string}>, text: ?string}
     */
    public static function for(Collection $schedules): array
    {
        $locale = app()->getLocale();
        $delimiter = $locale === 'ar' ? '، ' : ', ';
        $format = fn (string $time) => Carbon::parse($time)->locale($locale)->translatedFormat('g:i A');

        // day => its own sorted periods
        $periodsByDay = [];
        foreach ($schedules as $schedule) {
            $day = strtolower((string) $schedule->day_of_week);
            $start = (string) $schedule->start_time;
            $end = (string) $schedule->end_time;
            if (! in_array($day, self::DAYS, true) || $start === '' || $end === '') {
                continue;
            }
            $periodsByDay[$day][$start.'-'.$end] = [$start, $end];
        }

        // Group the days (in week order) whose periods are identical.
        $groups = [];
        foreach (self::DAYS as $day) {
            if (empty($periodsByDay[$day])) {
                continue;
            }
            $periods = $periodsByDay[$day];
            ksort($periods);
            $key = implode('|', array_keys($periods));
            if (! isset($groups[$key])) {
                $groups[$key] = [
                    'days' => [],
                    'hours' => implode($delimiter, array_map(
                        fn (array $range) => $format($range[0]).' - '.$format($range[1]),
                        array_values($periods)
                    )),
                ];
            }
            $groups[$key]['days'][] = __('mobile.backend.booking.days.'.$day);
        }

        $groups = array_values(array_map(fn (array $group) => [
            'days' => implode($delimiter, $group['days']),
            'hours' => $group['hours'],
        ], $groups));

        $allDays = collect(self::DAYS)
            ->filter(fn (string $day) => ! empty($periodsByDay[$day]))
            ->map(fn (string $day) => __('mobile.backend.booking.days.'.$day))
            ->implode($delimiter);

        $allHours = collect($periodsByDay)
            ->flatMap(fn (array $periods) => array_values($periods))
            ->unique(fn (array $range) => $range[0].'-'.$range[1])
            ->sortBy(fn (array $range) => $range[0])
            ->map(fn (array $range) => $format($range[0]).' - '.$format($range[1]))
            ->implode($delimiter);

        $text = implode(' • ', array_map(fn (array $group) => $group['days'].': '.$group['hours'], $groups));

        return [
            'working_days' => $allDays !== '' ? $allDays : null,
            'working_hours' => $allHours !== '' ? $allHours : null,
            'groups' => $groups,
            'text' => $text !== '' ? $text : null,
        ];
    }
}
