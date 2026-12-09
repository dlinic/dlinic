<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PatientBranchResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array for patient booking screen.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $schedules = $this->relationLoaded('schedules')
            ? $this->schedules->where('is_active', true)
            : $this->schedules()->where('is_active', true)->orderBy('start_time', 'asc')->get();

        [$workingDays, $workingHours, $workingHoursDetails, $workingHoursSummary] = $this->buildScheduleDetails($schedules);

        return [
            'id'                    => $this->id,
            'name'                  => $this->localized('name'),
            'address'               => $this->localized('address'),
            'phone'                 => $this->phone,
            'google_maps_url'       => $this->google_maps_url,
            'latitude'              => $this->latitude !== null ? (float) $this->latitude : null,
            'longitude'             => $this->longitude !== null ? (float) $this->longitude : null,
            'working_days'          => $workingDays,
            'working_hours'         => $workingHours,
            'working_hours_summary' => $workingHoursSummary,
            'working_hours_details' => $workingHoursDetails,
        ];
    }

    /**
     * Build days and hours information based on active schedules.
     *
     * @param  \Illuminate\Support\Collection  $schedules
     * @return array{0: string, 1: string|array, 2: array, 3: string}
     */
    protected function buildScheduleDetails($schedules): array
    {
        if ($schedules->isEmpty()) {
            return [
                __('لا توجد مواعيد محددة'),
                __('غير متوفر'),
                [],
                __('غير متوفر'),
            ];
        }

        $dayOrder = [
            'saturday'  => ['order' => 1, 'name' => __('السبت')],
            'sunday'    => ['order' => 2, 'name' => __('الأحد')],
            'monday'    => ['order' => 3, 'name' => __('الإثنين')],
            'tuesday'   => ['order' => 4, 'name' => __('الثلاثاء')],
            'wednesday' => ['order' => 5, 'name' => __('الأربعاء')],
            'thursday'  => ['order' => 6, 'name' => __('الخميس')],
            'friday'    => ['order' => 7, 'name' => __('الجمعة')],
        ];

        // Group schedules by normalized day
        $grouped = [];
        foreach ($schedules as $schedule) {
            $dayKey = $this->normalizeDay($schedule->day_of_week);
            if (!isset($dayOrder[$dayKey])) {
                continue;
            }
            $grouped[$dayKey][] = $schedule;
        }

        // Sort days by standard week order (Saturday -> Friday)
        uksort($grouped, fn($a, $b) => ($dayOrder[$a]['order'] ?? 99) <=> ($dayOrder[$b]['order'] ?? 99));

        $workingHoursDetails = [];
        $workingHoursByDay = [];
        $distinctFormattedHours = [];
        $activeDayNames = [];
        $activeDayKeys = array_keys($grouped);

        foreach ($grouped as $dayKey => $daySchedules) {
            $dayName = $dayOrder[$dayKey]['name'];
            $activeDayNames[] = $dayName;

            // Sort shifts by start_time
            usort($daySchedules, fn($a, $b) => strcmp((string) $a->start_time, (string) $b->start_time));

            $shifts = [];
            $shiftIndex = 1;
            foreach ($daySchedules as $sc) {
                $st = Carbon::parse($sc->start_time);
                $et = Carbon::parse($sc->end_time);
                $label = count($daySchedules) > 1
                    ? ($st->hour < 14 ? __('فترة صباحية') : __('فترة مسائية'))
                    : __('فترة عمل');

                $shifts[] = [
                    'shift_number'   => $shiftIndex++,
                    'shift_label'    => $label,
                    'start_time'     => $st->format('H:i'),
                    'end_time'       => $et->format('H:i'),
                    'formatted_time' => $this->formatArabicTime($st) . ' - ' . $this->formatArabicTime($et),
                ];
            }

            $formattedHours = implode(' | ', array_column($shifts, 'formatted_time'));
            $distinctFormattedHours[$formattedHours] = true;

            $dayData = [
                'day_key'         => $dayKey,
                'day_name'        => $dayName,
                'shifts_count'    => count($shifts),
                'shifts'          => $shifts,
                'formatted_hours' => $formattedHours,
            ];

            $workingHoursDetails[] = $dayData;

            $workingHoursByDay[] = [
                'day'    => $dayName,
                'hours'  => $formattedHours,
                'shifts' => $shifts,
            ];
        }

        // 1. Calculate working_days text summary
        $workingDays = $this->summarizeWorkingDays($activeDayKeys, $activeDayNames);

        // 2. Calculate working_hours
        // If all days have the exact same hours and shifts, return simple string "04:00 م - 09:00 م"
        // Otherwise, return array of days with their specific hours/shifts
        $areAllHoursSame = count($distinctFormattedHours) === 1;

        if ($areAllHoursSame) {
            $commonHours = array_key_first($distinctFormattedHours);
            $workingHours = $commonHours;
            $workingHoursSummary = $commonHours;
        } else {
            $workingHours = $workingHoursByDay;
            $workingHoursSummary = __('مواعيد متفاوتة حسب اليوم (') . implode(__('، '), $activeDayNames) . ')';
        }

        return [
            $workingDays,
            $workingHours,
            $workingHoursDetails,
            $workingHoursSummary,
        ];
    }

    /**
     * Summarize active days into a human-readable Arabic string.
     *
     * @param  array<string>  $dayKeys
     * @param  array<string>  $dayNames
     */
    protected function summarizeWorkingDays(array $dayKeys, array $dayNames): string
    {
        if (count($dayKeys) === 7) {
            return __('طوال أيام الأسبوع');
        }

        // Check if Saturday to Thursday (6 days)
        $satToThu = ['saturday', 'sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
        if ($dayKeys === $satToThu) {
            return __('السبت إلى الخميس');
        }

        // Check if Sunday to Thursday (5 days)
        $sunToThu = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday'];
        if ($dayKeys === $sunToThu) {
            return __('الأحد إلى الخميس');
        }

        return implode(__('، '), $dayNames);
    }

    /**
     * Normalize day of week (name or number) to lowercase English day key.
     */
    protected function normalizeDay(string|int|null $day): string
    {
        if ($day === null) {
            return '';
        }

        $cleaned = strtolower(trim((string) $day));

        if (is_numeric($cleaned)) {
            $numMap = [
                0 => 'sunday',
                1 => 'monday',
                2 => 'tuesday',
                3 => 'wednesday',
                4 => 'thursday',
                5 => 'friday',
                6 => 'saturday',
            ];
            return $numMap[((int) $cleaned) % 7] ?? 'sunday';
        }

        return $cleaned;
    }

    /**
     * Format Carbon time to Arabic 12-hour format (e.g. "04:00 م").
     */
    protected function formatArabicTime(Carbon $time): string
    {
        $formatted = $time->format('h:i');
        $period = $time->format('A') === 'AM' ? __('ص') : __('م');
        return "{$formatted} {$period}";
    }
}
