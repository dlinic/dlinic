<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use Modules\Appointment\Models\ClinicAppointmentSetting;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Carbon\Carbon;

class SlotGenerationService
{
    /**
     * الوقت الفاصل بين فترة الصباح والمساء.
     * أي slot يبدأ من هذا الوقت أو بعده يُعتبر مسائياً.
     */
    // Same split as the ص/م label: every PM time is in the evening list.
    public const EVENING_CUTOFF = '12:00:00';

    /**
     * توليد الـ Slots المتاحة ليوم معيّن لفرع وطبيب.
     */
    public function generateSlots(
        int $branchId,
        int $clinicStaffId,
        string $date,
        ?int $clinicId = null,
        string $consultationType = 'in_clinic',
        ?int $excludeAppointmentId = null
    ): array
    {
        if (! $clinicId && $branchId) {
            $clinicId = (int) Branch::where('id', $branchId)->value('clinic_id');
        }
        if (! $clinicId && $clinicStaffId) {
            $clinicId = (int) \Modules\Clinic\Models\ClinicStaff::where('id', $clinicStaffId)->value('clinic_id');
        }

        if ($clinicId) {
            app(\Modules\Appointment\Services\AppointmentService::class)->cancelExpiredPaymentAppointments($clinicId);
        }

        $isVideo = in_array($consultationType, ['video_call', 'video', 'online'], true);

        $setting = null;
        if (\App\Support\TableCheck::exists('clinic_appointment_settings')) {
            $setting = $clinicId ? ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;
        }
        $isTimeSlotEnabled = $isVideo ? true : ($setting ? (bool) $setting->is_time_slot_enabled : true);
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;

        // فحص نافذة الحجز المسبق (Booking Window Check)
        if ($bookingWindowDays !== null && $bookingWindowDays > 0) {
            $maxAllowedDate = Carbon::today()->addDays((int) $bookingWindowDays)->format('Y-m-d');
            if ($date > $maxAllowedDate) {
                return [
                    'success' => false,
                    'booking_mode' => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
                    'message' => __('الحجز غير متاح لهذا التاريخ. أقصى موعد متاح للحجز مسبقاً هو حتى :max_allowed_date (خلال :booking_window_days يوماً).', ['max_allowed_date' => $maxAllowedDate, 'booking_window_days' => $bookingWindowDays]),
                    'data' => [
                        'shifts' => [],
                        'morning' => [],
                        'evening' => [],
                    ],
                ];
            }
        }

        $workingShifts = $this->resolveWorkingShifts($branchId, $clinicStaffId, $date, $consultationType, $clinicId);

        if ($workingShifts === null) {
            return [
                'success' => true,
                'booking_mode' => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
                'message' => __('الفرع أو الطبيب في إجازة أو مغلق في هذا اليوم.'),
                'data' => [
                    'shifts' => [],
                    'morning' => [],
                    'evening' => [],
                ],
            ];
        }

        if (empty($workingShifts)) {
            return [
                'success' => true,
                'booking_mode' => $isTimeSlotEnabled ? 'time_slots' : 'capacity',
                'message' => __('لا توجد ساعات عمل مجدولة في هذا اليوم.'),
                'data' => [
                    'shifts' => [],
                    'morning' => [],
                    'evening' => [],
                ],
            ];
        }

        if (! $isTimeSlotEnabled) {
            $shiftsData = [];
            foreach ($workingShifts as $shift) {
                $startTime = is_array($shift) ? $shift['start_time'] : $shift->start_time;
                $endTime = is_array($shift) ? $shift['end_time'] : $shift->end_time;
                $capacity = is_array($shift) ? ($shift['capacity'] ?? null) : ($shift->capacity ?? null);
                $capacity = $capacity !== null ? (int) $capacity : null;

                $bookedCount = Appointment::where('branch_id', $branchId)
                    ->whereDate('appointment_date', $date)
                    ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                    ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                    ->when($excludeAppointmentId, fn ($q) => $q->whereKeyNot($excludeAppointmentId))
                    ->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime)
                    ->inClinic() // online consultations take no place in a shift
                    ->count();

                $remainingCapacity = $capacity !== null ? max(0, $capacity - $bookedCount) : null;
                $isFull = $capacity !== null ? ($bookedCount >= $capacity) : false;
                $period = (strtotime($startTime) < strtotime(self::EVENING_CUTOFF)) ? 'morning' : 'evening';

                $shiftsData[] = [
                    'period' => $period,
                    'start_time' => date('H:i', strtotime($startTime)),
                    'end_time' => date('H:i', strtotime($endTime)),
                    'capacity' => $capacity,
                    'booked_count' => $bookedCount,
                    'remaining_capacity' => $remainingCapacity,
                    'is_full' => $isFull,
                ];
            }

            return [
                'success' => true,
                'booking_mode' => 'capacity',
                'data' => [
                    'shifts' => $shiftsData,
                    'morning' => array_values(array_filter($shiftsData, fn ($s) => $s['period'] === 'morning')),
                    'evening' => array_values(array_filter($shiftsData, fn ($s) => $s['period'] === 'evening')),
                ],
            ];
        }

        [$morningSlots, $eveningSlots] = $this->buildSlots($workingShifts, $branchId, $clinicStaffId, $date, $clinicId, $consultationType, $excludeAppointmentId);

        return [
            'success' => true,
            'booking_mode' => 'time_slots',
            'data' => [
                'morning' => $morningSlots,
                'evening' => $eveningSlots,
            ],
        ];
    }

    /**
     * يحدد الشيفتات الفعلية لليوم المطلوب مع مراعاة الاستثناءات واستقلالية مواعيد الفيديو.
     */
    public function resolveWorkingShifts(
        int $branchId,
        int $clinicStaffId,
        string $date,
        string $consultationType = 'in_clinic',
        ?int $clinicId = null
    ): ?array {
        $dayName = strtolower(date('l', strtotime($date)));

        if (in_array($consultationType, ['video_call', 'video', 'online'], true)) {
            if (! $clinicId && $clinicStaffId) {
                $clinicId = (int) \Modules\Clinic\Models\ClinicStaff::where('id', $clinicStaffId)->value('clinic_id');
            }
            if (! $clinicId && $branchId) {
                $clinicId = (int) Branch::where('id', $branchId)->value('clinic_id');
            }

            if ($branchId) {
                $exception = ScheduleException::where('branch_id', $branchId)
                    ->where('clinic_staff_id', $clinicStaffId)
                    ->whereDate('date', $date)
                    ->first();
                if ($exception && $exception->is_closed) {
                    return null;
                }
            }

            if (! \Illuminate\Support\Facades\Schema::hasTable('video_calls_schedules')) {
                return [];
            }

            $query = \Illuminate\Support\Facades\DB::table('video_calls_schedules')
                ->where('clinic_id', $clinicId)
                ->where('day_of_week', $dayName)
                ->where('is_active', true);

            if ($clinicStaffId) {
                $hasDoc = (clone $query)->where('clinic_staff_id', $clinicStaffId)->exists();
                if ($hasDoc) {
                    $query->where('clinic_staff_id', $clinicStaffId);
                }
            }

            $videoSchedules = $query->orderBy('start_time')->get();

            $shifts = [];
            foreach ($videoSchedules as $vs) {
                $duration = (int) ($vs->slot_duration ?? 30);
                if ($duration <= 0) {
                    $duration = 30;
                }
                $shifts[] = (object) [
                    'start_time' => $vs->start_time,
                    'end_time' => $vs->end_time,
                    'slot_duration' => $duration,
                    'capacity' => null,
                ];
            }

            return $shifts;
        }

        // 1. استثناء خاص بالطبيب في هذا التاريخ
        $exception = ScheduleException::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->whereDate('date', $date)
            ->first();

        // 2. استثناء على مستوى الفرع كاملاً (بدون طبيب محدد)
        $exception ??= ScheduleException::where('branch_id', $branchId)
            ->whereNull('clinic_staff_id')
            ->whereDate('date', $date)
            ->first();

        if ($exception) {
            if ($exception->is_closed) {
                return null;
            }

            $duration = $this->findClosestSlotDuration($branchId, $clinicStaffId, $dayName, $exception->start_time);

            return [(object) [
                'start_time' => $exception->start_time,
                'end_time' => $exception->end_time,
                'slot_duration' => $duration,
                'capacity' => $exception->capacity,
            ]];
        }

        // 3. جدول الطبيب الأسبوعي
        $shifts = Schedule::where('branch_id', $branchId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->get()
            ->toArray();

        // 4. Fallback لجدول الفرع العام
        if (empty($shifts)) {
            $shifts = Schedule::where('branch_id', $branchId)
                ->whereNull('clinic_staff_id')
                ->where('day_of_week', $dayName)
                ->where('is_active', true)
                ->get()
                ->toArray();
        }

        return $shifts;
    }

    /**
     * يجلب slot_duration من الشيفت الأقرب لوقت بداية الاستثناء.
     */
    public function findClosestSlotDuration(int $branchId, int $clinicStaffId, string $dayName, ?string $targetTime): int
    {
        $defaultDuration = 30;

        $schedules = Schedule::where('branch_id', $branchId)
            ->where('day_of_week', $dayName)
            ->where(function ($q) use ($clinicStaffId) {
                $q->where('clinic_staff_id', $clinicStaffId)
                    ->orWhereNull('clinic_staff_id');
            })
            ->orderByRaw('clinic_staff_id IS NULL ASC')
            ->get();

        if ($schedules->isEmpty()) {
            return $defaultDuration;
        }

        if (! $targetTime) {
            return (int) $schedules->first()->slot_duration;
        }

        $targetMinutes = $this->timeToMinutes($targetTime);

        return (int) $schedules->sortBy(function ($s) use ($targetMinutes) {
            return abs($this->timeToMinutes($s->start_time) - $targetMinutes);
        })->first()->slot_duration;
    }

    /**
     * يحوّل وقت HH:MM أو HH:MM:SS لعدد دقائق منذ منتصف الليل.
     */
    public function timeToMinutes(string $time): int
    {
        [$h, $m] = explode(':', $time);

        return ((int) $h) * 60 + ((int) $m);
    }

    /**
     * يبني قائمة الـ Slots مقسّمة لصباح ومساء مع منع التعارض التبادلي بين العيادة والفيديو.
     */
    public function buildSlots(
        array $shifts,
        int $branchId,
        int $clinicStaffId,
        string $date,
        ?int $clinicId = null,
        string $consultationType = 'in_clinic',
        ?int $excludeAppointmentId = null
    ): array {
        if (! $clinicId && $branchId) {
            $clinicId = (int) Branch::where('id', $branchId)->value('clinic_id');
        }
        if (! $clinicId && $clinicStaffId) {
            $clinicId = (int) \Modules\Clinic\Models\ClinicStaff::where('id', $clinicStaffId)->value('clinic_id');
        }

        $morningSlots = [];
        $eveningSlots = [];
        $isToday = ($date === Carbon::today()->format('Y-m-d'));
        $currentTime = Carbon::now()->format('H:i:s');

        // The day's bookings and video calls, read once (same filters as before) and
        // matched to each slot in memory instead of two queries per slot.
        $apptQuery = Appointment::whereDate('appointment_date', $date)
            ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
            // A patient moving their own booking may keep its time.
            ->when($excludeAppointmentId, fn ($q) => $q->whereKeyNot($excludeAppointmentId));
        if ($clinicStaffId && $clinicId) {
            $apptQuery->where('clinic_id', $clinicId)->where('clinic_staff_id', $clinicStaffId);
        } elseif ($branchId) {
            $apptQuery->where('branch_id', $branchId)
                ->where(function ($q) use ($clinicStaffId) {
                    $q->where('clinic_staff_id', $clinicStaffId)
                        ->orWhereNull('clinic_staff_id');
                });
        }
        $busy = $this->timeRanges($apptQuery->get(['start_time', 'end_time']));
        $videoBusy = [];
        if ($clinicStaffId && $clinicId && class_exists(\Modules\VideoCall\Models\VideoCall::class) && \App\Support\TableCheck::exists('video_calls')) {
            $videoBusy = $this->timeRanges(\Modules\VideoCall\Models\VideoCall::where('clinic_id', $clinicId)
                ->where('clinic_staff_id', $clinicStaffId)
                ->whereDate('call_date', $date)
                ->activeSlotLocks()
                ->get(['start_time', 'end_time']));
        }

        foreach ($shifts as $shift) {
            $shift = (object) $shift;
            $currentStart = Carbon::parse("{$date} {$shift->start_time}");
            $shiftEnd = Carbon::parse("{$date} {$shift->end_time}");
            $duration = (int) $shift->slot_duration;
            if ($duration <= 0) {
                continue;
            }

            while ($currentStart->copy()->addMinutes($duration)->lte($shiftEnd)) {
                $slotStart = $currentStart->format('H:i:s');
                $slotEnd = $currentStart->copy()->addMinutes($duration)->format('H:i:s');

                // 1. Bookings in the clinic for the doctor; 2. the doctor's active video calls.
                $isBooked = $this->overlapsAny($busy, $slotStart, $slotEnd)
                    || $this->overlapsAny($videoBusy, $slotStart, $slotEnd);

                $isPast = $isToday && ($slotStart < $currentTime);
                $isAvailable = ! $isBooked && ! $isPast;
                $status = $isBooked ? 'booked' : ($isPast ? 'past' : 'available');

                $slotData = [
                    'time' => $this->formatTimeToArabic($slotStart),
                    'start_time' => $slotStart,
                    'end_time' => $slotEnd,
                    'is_available' => $isAvailable,
                    'status' => $status,
                ];

                if ($slotStart < self::EVENING_CUTOFF) {
                    $morningSlots[] = $slotData;
                } else {
                    $eveningSlots[] = $slotData;
                }

                $currentStart->addMinutes($duration);
            }
        }

        return [$morningSlots, $eveningSlots];
    }

    /**
     * Start/end pairs as "HH:MM:SS" strings; rows missing either time are left out
     * (a database comparison with an empty time is never true either).
     *
     * @return list<array{0: string, 1: string}>
     */
    private function timeRanges(iterable $rows): array
    {
        $ranges = [];
        foreach ($rows as $row) {
            if ($row->start_time === null || $row->end_time === null || $row->start_time === '' || $row->end_time === '') {
                continue;
            }
            $ranges[] = [$this->normalizeTime((string) $row->start_time), $this->normalizeTime((string) $row->end_time)];
        }

        return $ranges;
    }

    private function normalizeTime(string $time): string
    {
        $parts = array_map('intval', explode(':', substr($time, -8)));

        return sprintf('%02d:%02d:%02d', $parts[0] ?? 0, $parts[1] ?? 0, $parts[2] ?? 0);
    }

    /** True when any range overlaps [start, end), as start_time < end AND end_time > start. */
    private function overlapsAny(array $ranges, string $start, string $end): bool
    {
        foreach ($ranges as [$rangeStart, $rangeEnd]) {
            if ($rangeStart < $end && $rangeEnd > $start) {
                return true;
            }
        }

        return false;
    }

    /**
     * يحوّل وقت HH:MM:SS لتنسيق عربي مع ص/م.
     */
    public function formatTimeToArabic(string $timeString): string
    {
        $time = Carbon::parse($timeString);
        $hour = $time->format('g:i');
        $suffix = $time->format('A') === 'AM' ? __('ص') : __('م');

        return "{$hour} {$suffix}";
    }
}
