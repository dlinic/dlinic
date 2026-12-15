<?php

declare(strict_types=1);

namespace App\Services\Mobile;

use App\Models\Branch;
use App\Models\Clinic;
use App\Models\ClinicAppointmentSetting;
use App\Models\Schedule;
use App\Models\ScheduleException;
use Carbon\Carbon;

class BookingService
{
    /**
     * Check if doctor or clinic is currently on vacation mode.
     *
     * @param int|null $clinicId
     * @param int|null $doctorId
     * @return array{is_vacation: bool, message: string}
     */
    public function isDoctorOnVacation(?int $clinicId, ?int $doctorId = null): array
    {
        if (! $clinicId) {
            return ['is_vacation' => false, 'is_on_vacation' => false, 'message' => ''];
        }

        try {
            if (\App\Support\TableCheck::exists('clinic_appointment_settings')) {
                $setting = ClinicAppointmentSetting::withoutGlobalScopes()->where('clinic_id', $clinicId)->first();
                if ($setting && (bool) $setting->vacation_mode) {
                    return [
                        'is_vacation' => true,
                        'is_on_vacation' => true,
                        'message' => $setting->localized('vacation_message') ?: __('mobile.backend.booking.clinic_vacation_default'),
                    ];
                }
            }
        } catch (\Throwable) {}

        try {
            $cachedSettings = \Illuminate\Support\Facades\Cache::get("doctor_hub_c{$clinicId}_doctor_settings");
            if (is_array($cachedSettings) && !empty($cachedSettings['vacation_mode'])) {
                return [
                    'is_vacation' => true,
                    'is_on_vacation' => true,
                    'message' => $this->localizedCachedMessage($cachedSettings),
                ];
            }
        } catch (\Throwable) {}

        return ['is_vacation' => false, 'is_on_vacation' => false, 'message' => ''];
    }
    /**
     * Get available clinic branches for booking (Localized to Egypt).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableBranches(?int $clinicId = null): array
    {
        if (! $clinicId) {
            return [];
        }

        try {
            $centralConn = config('tenancy.central_connection', 'central');
            $clinic = Clinic::on($centralConn)->whereKey($clinicId)->where('status', 'active')->first();
            if (! $clinic) {
                return [];
            }

            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {}

            $branchConn = (new Branch)->getConnectionName() ?: config('tenancy.tenant_connection', 'tenant');

            $dbBranches = Branch::on($branchConn)
                ->where('clinic_id', $clinicId)
                ->where('status', 'active')
                ->orderBy('id', 'asc')
                ->get();

            if ($dbBranches->isNotEmpty()) {
                $schedulesByBranch = collect();
                try {
                    $schedulesByBranch = Schedule::where('clinic_id', $clinicId)
                        ->whereIn('branch_id', $dbBranches->pluck('id'))
                        ->where('is_active', true)
                        ->get(['branch_id', 'day_of_week', 'start_time', 'end_time'])
                        ->groupBy('branch_id');
                } catch (\Throwable) {
                    // Schedules unreadable: the card hides the days/hours row.
                }

                return $dbBranches->map(function ($b, $index) use ($schedulesByBranch) {
                    $summary = \App\Support\BranchScheduleSummary::for($schedulesByBranch->get($b->id, collect()));
                    $city = str_contains($b->address ?? '', 'الجيزة')
                        ? __('mobile.backend.booking.city_giza')
                        : (str_contains($b->address ?? '', 'الإسكندرية')
                            ? __('mobile.backend.booking.city_alexandria')
                            : __('mobile.backend.booking.city_cairo'));

                    return [
                        'id' => (string) $b->id,
                        'name' => $b->localized('name'),
                        'city' => $city,
                        'tag' => $b->localized('name'),
                        'address' => $b->localized('address'),
                        'icon' => $index === 0 ? 'apartment' : ($index === 1 ? 'domain' : 'location_city'),
                        'phone' => $b->phone,
                        'landline' => $b->phone,
                        'whatsapp' => $b->phone,
                        'lat' => null,
                        'lng' => null,
                        'type' => $index === 0 ? 'primary' : 'secondary',
                        'is_available' => true,
                        'working_days' => $summary['working_days'],
                        'working_hours' => $summary['working_hours'],
                        'schedule_groups' => $summary['groups'],
                        'schedule_text' => $summary['text'],
                    ];
                })->toArray();
            }
        } catch (\Throwable) {
            // Fail closed when the clinic catalog cannot be read.
        }

        return [];

    }

    /**
     * Get available specialized medical services & consultations.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAvailableServices(?int $clinicId = null): array
    {
        if (! $clinicId) {
            return [];
        }

        try {
            $centralConn = config('tenancy.central_connection', 'central');
            $clinic = Clinic::on($centralConn)->whereKey($clinicId)->where('status', 'active')->first();
            if (! $clinic) {
                return [];
            }

            try {
                app(\App\Services\Tenancy\TenantManager::class)->setTenant($clinic);
            } catch (\Throwable $e) {}

            $serviceConn = (new \App\Models\Service)->getConnectionName() ?: config('tenancy.tenant_connection', 'tenant');

            $dbServices = \App\Models\Service::on($serviceConn)
                ->where('clinic_id', $clinicId)
                ->where('is_active', true)
                ->with(['category' => fn ($query) => $query->select(['id', 'name', 'name_en'])])
                ->orderBy('id', 'asc')
                ->get();

            if ($dbServices->isNotEmpty()) {
                return $dbServices->map(function ($s, $index) {
                    $instructions = $s->localized('instructions');

                    return [
                        'id' => (string) $s->id,
                        'slug' => 'service-'.$s->id,
                        'title' => $s->localized('title'),
                        'description' => $s->localized('description'),
                        'instructions' => $instructions
                            ? array_values(array_filter(preg_split('/\\R/u', (string) $instructions) ?: []))
                            : [],
                        'duration' => $s->displayDuration(),
                        'price' => (float) $s->price,
                        'price_formatted' => __('mobile.backend.common.egp_amount', ['amount' => number_format((float) $s->price)]),
                        'icon' => $index === 0 ? 'stethoscope' : ($index === 1 ? 'vital_signs' : 'medical_services'),
                        'badge' => null,
                        'type' => 'primary',
                        'is_active' => (bool) $s->is_active,
                        'category' => $s->category?->localized('name') ?? 'consultations',
                        'category_id' => $s->category_id,
                    ];
                })->toArray();
            }
        } catch (\Throwable) {
        }

        return [];
    }

    /**
     * Generate calendar days based on clinic booking window and working schedules.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getUpcomingDates(?int $daysCount = null, ?int $branchId = null, ?int $doctorId = null, string $consultationType = 'in_clinic'): array
    {
        $dates = [];
        $today = Carbon::today();

        $clinicId = null;
        if ($branchId) {
            $clinicId = Branch::withoutGlobalScopes()->where('id', $branchId)->value('clinic_id');
        } elseif ($doctorId) {
            $clinicId = \App\Models\ClinicStaff::where('id', $doctorId)->value('clinic_id');
        }
        if (! $clinicId) {
            return [];
        }

        $setting = null;
        try {
            if (\App\Support\TableCheck::exists('clinic_appointment_settings')) {
                $setting = $clinicId ? ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;
            }
        } catch (\Throwable) {
        }
        $bookingWindowDays = $setting ? $setting->booking_window_days : 7;

        // Today plus every day the clinic lets patients book ahead (the server accepts up to today + window).
        $totalDays = $daysCount ?? ($bookingWindowDays !== null ? (int) $bookingWindowDays + 1 : 14);

        $dayIntMap = [
            0 => 'sunday',
            1 => 'monday',
            2 => 'tuesday',
            3 => 'wednesday',
            4 => 'thursday',
            5 => 'friday',
            6 => 'saturday',
        ];

        if ($consultationType === 'video_call') {
            $videoScheduleQuery = \Illuminate\Support\Facades\DB::table('video_calls_schedules')
                ->where('is_active', true)
                ->where('clinic_id', $clinicId);

            if ($doctorId) {
                $hasDocSched = (clone $videoScheduleQuery)->where('clinic_staff_id', $doctorId)->exists();
                if ($hasDocSched) {
                    $videoScheduleQuery->where('clinic_staff_id', $doctorId);
                }
            }

            $activeDays = $videoScheduleQuery
                ->pluck('day_of_week')
                ->map(function ($d) use ($dayIntMap) {
                    if (is_numeric($d)) {
                        return $dayIntMap[(int) $d] ?? (string) $d;
                    }

                    return strtolower(trim((string) $d));
                })
                ->unique()
                ->values()
                ->toArray();
        } else {
            // Fetch active days from schedules filtered by clinic, branch and doctor if provided
            $scheduleQuery = Schedule::withoutGlobalScopes()
                ->where('is_active', true)
                ->where('clinic_id', $clinicId)
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

            if ($doctorId) {
                $doctorSchedulesCount = (clone $scheduleQuery)->where('clinic_staff_id', $doctorId)->count();
                if ($doctorSchedulesCount > 0) {
                    $scheduleQuery->where('clinic_staff_id', $doctorId);
                }
            }

            $activeDays = $scheduleQuery
                ->pluck('day_of_week')
                ->map(function ($d) use ($dayIntMap) {
                    if (is_numeric($d)) {
                        return $dayIntMap[(int) $d] ?? (string) $d;
                    }

                    return strtolower(trim((string) $d));
                })
                ->unique()
                ->values()
                ->toArray();
        }

        $vacationStatus = $this->isDoctorOnVacation($clinicId, $doctorId);

        if (empty($activeDays) && ! $vacationStatus['is_vacation']) {
            return [];
        }

        $localizedDays = [
            'Saturday' => __('mobile.backend.booking.days.saturday'),
            'Sunday' => __('mobile.backend.booking.days.sunday'),
            'Monday' => __('mobile.backend.booking.days.monday'),
            'Tuesday' => __('mobile.backend.booking.days.tuesday'),
            'Wednesday' => __('mobile.backend.booking.days.wednesday'),
            'Thursday' => __('mobile.backend.booking.days.thursday'),
            'Friday' => __('mobile.backend.booking.days.friday'),
        ];

        $localizedMonths = [
            1 => __('mobile.backend.booking.months.1'),
            2 => __('mobile.backend.booking.months.2'),
            3 => __('mobile.backend.booking.months.3'),
            4 => __('mobile.backend.booking.months.4'),
            5 => __('mobile.backend.booking.months.5'),
            6 => __('mobile.backend.booking.months.6'),
            7 => __('mobile.backend.booking.months.7'),
            8 => __('mobile.backend.booking.months.8'),
            9 => __('mobile.backend.booking.months.9'),
            10 => __('mobile.backend.booking.months.10'),
            11 => __('mobile.backend.booking.months.11'),
            12 => __('mobile.backend.booking.months.12'),
        ];

        // Exceptions in range
        $startDate = $today->toDateString();
        $endDate = (clone $today)->addDays($totalDays)->toDateString();
        $exceptions = ScheduleException::withoutGlobalScopes()
            ->where('is_closed', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->whereBetween('date', [$startDate, $endDate])
            // Branch-wide first, the doctor's own last: keyBy keeps the last, so the doctor's wins.
            ->orderByRaw('clinic_staff_id IS NULL DESC')
            ->get()
            ->keyBy(fn ($e) => is_string($e->date) ? $e->date : $e->date->format('Y-m-d'));

        $vacationStatus = $this->isDoctorOnVacation($clinicId, $doctorId);

        for ($i = 0; $i < $totalDays; $i++) {
            $current = (clone $today)->addDays($i);
            $dateStr = $current->format('Y-m-d');
            $dayNameEnglish = $current->format('l');
            $dayOfWeekLocalized = $localizedDays[$dayNameEnglish] ?? $dayNameEnglish;
            $monthLocalized = $localizedMonths[(int) $current->format('n')] ?? $current->format('M');

            $isToday = ($i === 0);
            $isTomorrow = ($i === 1);

            $label = $isToday ? __('mobile.backend.booking.today') : ($isTomorrow ? __('mobile.backend.booking.tomorrow') : $dayOfWeekLocalized);

            $isWithinWindow = ($bookingWindowDays === null) || ($i <= $bookingWindowDays);
            $isRegularWorkDay = in_array(strtolower($dayNameEnglish), $activeDays, true);

            $isExceptionClosed = $exceptions->has($dateStr);
            $isWorkingDay = $isRegularWorkDay && ! $isExceptionClosed;
            $isAvailable = $isWithinWindow && $isWorkingDay;

            $statusText = '';
            if ($vacationStatus['is_vacation']) {
                $isWorkingDay = false;
                $isAvailable = false;
                $statusText = $vacationStatus['message'] ?: __('mobile.backend.booking.doctor_on_vacation');
            } elseif (! $isWithinWindow) {
                $statusText = __('mobile.backend.booking.outside_booking_window');
            } elseif ($isExceptionClosed) {
                $statusText = $exceptions->get($dateStr)->localized('reason') ?? __('mobile.backend.booking.exceptional_holiday');
            } elseif (! $isRegularWorkDay) {
                $statusText = __('mobile.backend.booking.weekly_off');
            } else {
                $statusText = __('mobile.backend.booking.available_for_booking');
            }

            $dates[] = [
                'is_vacation' => (bool) $vacationStatus['is_vacation'],
                'date_string' => $dateStr,
                'day_number' => $current->format('d'),
                'day_name' => $dayOfWeekLocalized,
                'month_name' => $monthLocalized,
                'label' => $label,
                'is_today' => $isToday,
                'is_tomorrow' => $isTomorrow,
                'is_working_day' => $isWorkingDay,
                'is_within_window' => $isWithinWindow,
                'is_available' => $isAvailable,
                'status_text' => $statusText,
            ];
        }

        return $dates;
    }

    /**
     * Get realistic time slots partitioned into Morning & Evening, or working hours for FIFO.
     *
     * @return array<string, mixed>
     */
    public function getTimeSlots(?string $date = null, string|int|null $branchId = null, ?int $doctorId = null, string $consultationType = 'in_clinic', ?int $excludeAppointmentId = null): array
    {
        try {
            $targetDate = $date ?: Carbon::tomorrow()->toDateString();
            $numericBranchId = is_numeric($branchId) ? (int) $branchId : null;

            $branch = null;
            if ($numericBranchId) {
                $branch = Branch::withoutGlobalScopes()->whereKey($numericBranchId)
                    ->where('status', 'active')
                    ->first();

                if ($branch) {
                    $centralConn = config('tenancy.central_connection', 'central');
                    $isClinicActive = Clinic::on($centralConn)->whereKey($branch->clinic_id)->where('status', 'active')->exists();
                    if (! $isClinicActive) {
                        $branch = null;
                    }
                }
            }

            $clinicId = $branch ? (int) $branch->clinic_id : null;
            if (! $clinicId && $doctorId) {
                $clinicId = \App\Models\ClinicStaff::whereKey($doctorId)->value('clinic_id');
            }

            if (! $branch && ! $clinicId) {
                return [
                    'is_time_slot_enabled' => true,
                    'booking_mode' => 'time_slots',
                    'working_hours' => null,
                    'morning' => [],
                    'evening' => [],
                ];
            }

            if (! $doctorId) {
                $doctor = \App\Models\ClinicStaff::where('clinic_id', $clinicId)
                    ->where('staff_type', 'doctor')
                    ->where('is_active', true)
                    ->first();
                $doctorId = $doctor ? (int) $doctor->id : null;
            } else {
                $doctorExists = \App\Models\ClinicStaff::whereKey($doctorId)
                    ->where('clinic_id', $clinicId)
                    ->where('staff_type', 'doctor')
                    ->where('is_active', true)
                    ->exists();
                if (! $doctorExists) {
                    return [
                        'is_time_slot_enabled' => true,
                        'booking_mode' => 'time_slots',
                        'working_hours' => null,
                        'morning' => [],
                        'evening' => [],
                    ];
                }
            }

            // Check doctor/clinic vacation mode
            $vacationStatus = $this->isDoctorOnVacation($clinicId, $doctorId);
            if ($vacationStatus['is_vacation']) {
                return [
                    'is_time_slot_enabled' => true,
                    'booking_mode' => 'vacation',
                    'vacation_mode' => true,
                    'vacation_message' => $vacationStatus['message'] ?: (\App\Services\AppContentService::text('clinic_default_vacation') ?? __('mobile.backend.booking.doctor_on_vacation')),
                    'working_hours' => null,
                    'morning' => [],
                    'evening' => [],
                ];
            }

            $dayName = strtolower(date('l', strtotime($targetDate)));

            // 🔹 If Online Video Consultation: ALWAYS Time Slots with duration (15 / 30 / 60 min)
            if ($consultationType === 'video_call') {
                $videoSchedules = \Illuminate\Support\Facades\DB::table('video_calls_schedules')
                    ->where('clinic_id', $clinicId)
                    ->where('is_active', true)
                    ->where('day_of_week', $dayName)
                    ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                    ->orderBy('start_time')
                    ->get();

                if ($videoSchedules->isEmpty()) {
                    return [
                        'is_time_slot_enabled' => true,
                        'booking_mode' => 'time_slots',
                        'working_hours' => null,
                        'morning' => [],
                        'evening' => [],
                    ];
                }

                $doctorAppointments = \App\Models\Appointment::where('clinic_id', $clinicId)
                    ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                    ->where('appointment_date', $targetDate)
                    ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                    ->when($excludeAppointmentId, fn ($q) => $q->whereKeyNot($excludeAppointmentId))
                    ->get(['start_time', 'end_time']);

                $videoLocks = collect();
                if (class_exists(\Modules\VideoCall\Models\VideoCall::class) && \App\Support\TableCheck::exists('video_calls')) {
                    $videoLocks = \Modules\VideoCall\Models\VideoCall::where('clinic_id', $clinicId)
                        ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                        ->where('call_date', \App\Support\DayValue::of($targetDate))
                        ->activeSlotLocks()
                        ->get(['start_time', 'end_time']);
                }

                $morning = [];
                $evening = [];
                $isToday = ($targetDate === Carbon::today()->format('Y-m-d'));
                $currentTime = Carbon::now()->format('H:i:s');

                foreach ($videoSchedules as $videoSchedule) {
                    $slotDuration = (int) ($videoSchedule->slot_duration ?? 30);
                    if ($slotDuration <= 0) {
                        $settingDuration = \Illuminate\Support\Facades\DB::table('clinic_video_settings')
                            ->where('clinic_id', $clinicId)
                            ->value('duration_minutes');
                        $slotDuration = (int) ($settingDuration ?: 30);
                    }

                    $startTime = Carbon::parse($targetDate.' '.$videoSchedule->start_time);
                    $endTime = Carbon::parse($targetDate.' '.$videoSchedule->end_time);
                    $curr = clone $startTime;

                    while ($curr->copy()->addMinutes($slotDuration)->lte($endTime)) {
                        $slotStart = $curr->format('H:i');
                        $slotStartFull = $curr->format('H:i:s');
                        $slotEndFull = $curr->copy()->addMinutes($slotDuration)->format('H:i:s');

                        $isApptClashing = $doctorAppointments->contains(function ($appt) use ($slotStartFull, $slotEndFull) {
                            $aStart = date('H:i:s', strtotime($appt->start_time));
                            $aEnd = date('H:i:s', strtotime($appt->end_time));
                            return ($slotStartFull < $aEnd) && ($slotEndFull > $aStart);
                        });

                        $isVideoClashing = $videoLocks->contains(function ($lock) use ($slotStartFull, $slotEndFull) {
                            $lStart = date('H:i:s', strtotime($lock->start_time));
                            $lEnd = date('H:i:s', strtotime($lock->end_time));
                            return ($slotStartFull < $lEnd) && ($slotEndFull > $lStart);
                        });

                        $isPast = $isToday && ($slotStartFull < $currentTime);
                        $isAvailable = ! $isApptClashing && ! $isVideoClashing && ! $isPast;

                        $displayTime = $curr->format('g:i');
                        $period = $curr->format('A') === 'AM' ? __('mobile.backend.common.am') : __('mobile.backend.common.pm');
                        $formattedTime = $displayTime.' '.$period;

                        $slotItem = [
                            'id' => $slotStart,
                            'time' => $formattedTime,
                            'time_24' => $slotStart,
                            'value' => $slotStart,
                            'period' => $curr->format('A') === 'AM' ? 'morning' : 'evening',
                            'is_available' => $isAvailable,
                            'duration' => $slotDuration,
                        ];

                        if ($curr->hour < 12) {
                            $morning[] = $slotItem;
                        } else {
                            $evening[] = $slotItem;
                        }

                        $curr->addMinutes($slotDuration);
                    }
                }

                return [
                    'is_time_slot_enabled' => true,
                    'booking_mode' => 'time_slots',
                    'working_hours' => null,
                    'morning' => $morning,
                    'evening' => $evening,
                ];
            }

                $setting = null;
                if (\App\Support\TableCheck::exists('clinic_appointment_settings')) {
                    $setting = $clinicId ? ClinicAppointmentSetting::where('clinic_id', $clinicId)->first() : null;
                }

                // Check whether time slot booking is enabled:
                // 1) From ClinicAppointmentSetting if specified.
                // 2) Otherwise check if schedules have a valid slot_duration > 0.
                $hasSlotDuration = Schedule::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branch->id)
                    ->where('is_active', true)
                    ->where('slot_duration', '>', 0)
                    ->exists();

                $isTimeSlotEnabled = ($setting && $setting->is_time_slot_enabled !== null)
                    ? ((bool) $setting->is_time_slot_enabled && $hasSlotDuration)
                    : $hasSlotDuration;

                // Compute working hours text from schedule for this specific day
                $dayName = strtolower(date('l', strtotime($targetDate)));
                $daySchedules = Schedule::withoutGlobalScopes()
                    ->where('clinic_id', $clinicId)
                    ->where('branch_id', $branch->id)
                    ->where('is_active', true)
                    ->where('day_of_week', $dayName)
                    ->when($doctorId, fn ($q) => $q->where('clinic_staff_id', $doctorId))
                    ->get();

                $workingHoursText = null;
                if ($daySchedules->isNotEmpty()) {
                    $minStart = $daySchedules->min('start_time');
                    $maxEnd = $daySchedules->max('end_time');
                    if ($minStart && $maxEnd) {
                        $startFormatted = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], date('h:i A', strtotime($minStart)));
                        $endFormatted = str_replace(['AM', 'PM'], [__('mobile.backend.common.am'), __('mobile.backend.common.pm')], date('h:i A', strtotime($maxEnd)));
                        $workingHoursText = __('mobile.backend.booking.working_hours_range', [
                            'start' => $startFormatted,
                            'end' => $endFormatted,
                        ]);
                    }
                }

                if (! $isTimeSlotEnabled) {
                    // Capacity mode: the patient picks a shift; each shows the places left.
                    $capacityRes = app(\App\Services\Schedule\SlotGenerationService::class)
                        ->generateSlots((int) $branch->id, $doctorId, $targetDate, $clinicId, 'in_clinic', $excludeAppointmentId);
                    $toLocal = fn (string $t) => str_replace(
                        ['AM', 'PM'],
                        [__('mobile.backend.common.am'), __('mobile.backend.common.pm')],
                        date('h:i A', strtotime($t))
                    );
                    $shifts = collect($capacityRes['data']['shifts'] ?? [])->map(fn ($s) => [
                        'start_time' => $s['start_time'],
                        'end_time' => $s['end_time'],
                        'label' => $toLocal($s['start_time']).' - '.$toLocal($s['end_time']),
                        'capacity' => $s['capacity'],
                        'remaining' => $s['remaining_capacity'],
                        'is_full' => (bool) ($s['is_full'] ?? false),
                    ])->values()->all();

                    return [
                        'is_time_slot_enabled' => false,
                        'booking_mode' => 'fifo',
                        'working_hours' => $workingHoursText,
                        'morning' => [],
                        'evening' => [],
                        'shifts' => $shifts,
                    ];
                }

                $slotService = app(\App\Services\Schedule\SlotGenerationService::class);
                $res = $slotService->generateSlots((int) $branch->id, $doctorId, $targetDate, $clinicId, 'in_clinic', $excludeAppointmentId);

                $morning = collect($res['data']['morning'] ?? [])->map(fn ($s) => [
                    'time' => $s['time'] ?? $s['start_time'],
                    'value' => $s['start_time'],
                    'is_available' => (bool) ($s['is_available'] ?? true),
                ])->values()->all();

                $evening = collect($res['data']['evening'] ?? [])->map(fn ($s) => [
                    'time' => $s['time'] ?? $s['start_time'],
                    'value' => $s['start_time'],
                    'is_available' => (bool) ($s['is_available'] ?? true),
                ])->values()->all();

                return [
                    'is_time_slot_enabled' => true,
                    'booking_mode' => 'time_slots',
                    'working_hours' => $workingHoursText,
                    'morning' => $morning,
                    'evening' => $evening,
                ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('getTimeSlots error: '.$e->getMessage().' in '.$e->getFile().':'.$e->getLine());
            // Fail closed: an unavailable schedule must not fabricate bookable slots.
        }

        return [
            'is_time_slot_enabled' => true,
            'booking_mode' => 'time_slots',
            'working_hours' => null,
            'morning' => [],
            'evening' => [],
        ];
    }

    /**
     * Process and record a confirmed booking.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function processBooking(array $data): array
    {
        $branchId = filter_var($data['branch_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (! $branchId) {
            return ['success' => false, 'status_code' => 422, 'message' => __('mobile.backend.booking.invalid_branch')];
        }

        $branch = Branch::withoutGlobalScopes()->whereKey($branchId)
            ->where('status', 'active')
            ->first();
        if (! $branch) {
            return ['success' => false, 'status_code' => 403, 'message' => __('mobile.backend.booking.branch_unavailable')];
        }

        $centralConn = config('tenancy.central_connection', 'central');
        $isClinicActive = Clinic::on($centralConn)->whereKey($branch->clinic_id)->where('status', 'active')->exists();
        if (! $isClinicActive) {
            return ['success' => false, 'status_code' => 403, 'message' => __('mobile.backend.booking.branch_not_active_clinic')];
        }

        $clinicId = (int) $branch->clinic_id;

        // Check if doctor or clinic is on vacation
        $doctorId = !empty($data['clinic_staff_id']) ? (int) $data['clinic_staff_id'] : null;
        $vacationStatus = $this->isDoctorOnVacation($clinicId, $doctorId);
        if ($vacationStatus['is_vacation']) {
            return [
                'success' => false,
                'status_code' => 422,
                'message' => $vacationStatus['message'] ?: __('mobile.backend.booking.doctor_vacation_cannot_book'),
            ];
        }

        $branches = collect($this->getAvailableBranches($clinicId));
        $selectedBranch = $branches->firstWhere('id', (string) $branchId);
        if (! $selectedBranch) {
            return ['success' => false, 'status_code' => 403, 'message' => __('mobile.backend.booking.branch_not_active_clinic')];
        }

        $rawServiceId = trim((string) ($data['service_id'] ?? ''));
        $rawConsultationType = $data['consultation_type'] ?? '';
        $isTelehealth = $rawServiceId === 'telehealth' || in_array($rawConsultationType, ['online', 'video', 'video_call'], true);
        $consultationType = $isTelehealth ? 'video_call' : ($rawConsultationType ?: 'in_clinic');

        if ($consultationType === 'video_call') {
            $clinic = \App\Models\Clinic::find($clinicId);
            if (! $clinic || ! $clinic->hasVideoConsultationsEnabled()) {
                $locale = app(\App\Services\Admin\ClinicFeatureService::class)->isMultiLanguageEnabled()
                    ? app()->getLocale()
                    : 'ar';

                return ['success' => false, 'status_code' => 422, 'message' => __('mobile.backend.booking.video_feature_disabled', [], $locale)];
            }
        }

        $serviceId = $isTelehealth
            ? (filter_var($rawServiceId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null)
            : filter_var($rawServiceId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (! $isTelehealth && ! $serviceId) {
            return ['success' => false, 'status_code' => 422, 'message' => __('mobile.backend.booking.invalid_service')];
        }

        $selectedService = null;
        if ($serviceId) {
            $services = collect($this->getAvailableServices($clinicId));
            $selectedService = $services->firstWhere('id', (string) $serviceId);
            if (! $selectedService) {
                return ['success' => false, 'status_code' => 403, 'message' => __('mobile.backend.booking.service_unavailable_clinic')];
            }
        }

        // Parse time to H:i
        $timeRaw = $data['appointment_time'] ?? null;
        $startTime = null;
        if (preg_match('/(\d{1,2}):(\d{2})/', (string) $timeRaw, $matches)) {
            $h = (int) $matches[1];
            $m = $matches[2];
            if (str_contains((string) $timeRaw, 'م') || str_contains((string) $timeRaw, 'PM')) {
                if ($h < 12) {
                    $h += 12;
                }
            } elseif (str_contains((string) $timeRaw, 'ص') || str_contains((string) $timeRaw, 'AM')) {
                if ($h === 12) {
                    $h = 0;
                }
            }
            $startTime = sprintf('%02d:%s', $h, $m);
        }
        if ($startTime === null) {
            return ['success' => false, 'status_code' => 422, 'message' => __('mobile.backend.booking.invalid_time')];
        }

        $appointmentService = app(\App\Services\Booking\AppointmentService::class);
        $user = auth('patient')->user() ?? request()->user();

        $result = $appointmentService->bookAppointment([
            'branch_id' => $branchId,
            'appointment_date' => $data['appointment_date'],
            'start_time' => $startTime,
            'clinic_id' => $clinicId,
            'service_id' => $serviceId,
            'consultation_type' => $consultationType,
            'visit_address' => $data['visit_address'] ?? null,
            'visit_latitude' => $data['visit_latitude'] ?? null,
            'visit_longitude' => $data['visit_longitude'] ?? null,
            'patient_name' => $data['patient_name'] ?? null,
            'patient_phone' => $data['patient_phone'] ?? null,
            'notes' => $data['notes'] ?? null,
            'idempotency_key' => $data['idempotency_key'] ?? request()->header('Idempotency-Key'),
            'family_link_id' => $data['family_link_id'] ?? null,
        ], $user);

        if (isset($result['success']) && $result['success'] === false) {
            return $result;
        }

        $bookingCode = $result['booking_code'] ?? ($result['data']['booking_code'] ?? null);
        $appointmentId = isset($result['data']['id']) ? $result['data']['id'] : (isset($result['data']->id) ? $result['data']->id : null);
        if (! $bookingCode || ! $appointmentId) {
            return ['success' => false, 'status_code' => 500, 'message' => __('mobile.backend.booking.server_booking_receive_error')];
        }

        $saved = \Modules\Appointment\Models\Appointment::query()->whereKey((int) $appointmentId)->first(['id', 'status', 'payment_status']);

        return [
            'success' => true,
            'booking_code' => $bookingCode,
            'appointment_id' => $appointmentId,
            'patient_name' => $data['patient_name'] ?? null,
            'patient_phone' => $data['patient_phone'] ?? null,
            'branch' => $selectedBranch,
            'service' => $selectedService,
            'appointment_date' => $data['appointment_date'],
            'appointment_time' => $data['appointment_time'],
            'notes' => $data['notes'] ?? null,
            // The booking's real state: it may still wait for the clinic's approval or for payment.
            'status' => $saved?->status ?? 'pending',
            'payment_status' => $saved?->payment_status,
            'created_at' => Carbon::now()->toDateTimeString(),
        ];
    }

    /**
     * Resolve a cached vacation message without bypassing the active locale.
     *
     * @param  array<string, mixed>  $cachedSettings
     */
    private function localizedCachedMessage(array $cachedSettings): string
    {
        if (app()->getLocale() === 'en') {
            $english = $cachedSettings['vacation_message_en'] ?? null;
            if (is_string($english) && trim($english) !== '') {
                return trim($english);
            }
        }

        $arabic = $cachedSettings['vacation_message'] ?? null;

        return is_string($arabic) && trim($arabic) !== ''
            ? $arabic
            : __('mobile.backend.booking.clinic_vacation_default');
    }
}
