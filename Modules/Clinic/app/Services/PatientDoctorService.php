<?php

declare(strict_types=1);

namespace Modules\Clinic\Services;

use App\Http\Controllers\Concerns\ResolvesActingClinicContext;
use App\Models\Clinic;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Modules\Appointment\Models\Schedule;
use Modules\Appointment\Models\ScheduleException;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class PatientDoctorService
{
    use ResolvesActingClinicContext;

    public function doctorCertificates(ClinicStaff $doctor, Clinic $clinic)
    {
        return $doctor->certificates()
            ->where(function ($query) use ($clinic) {
                $query->where('clinic_id', $clinic->id)->orWhereNull('clinic_id');
            })
            ->orderByDesc('year')
            ->get();
    }

    public function doctorAwards(ClinicStaff $doctor, Clinic $clinic)
    {
        return $doctor->awards()
            ->where(function ($query) use ($clinic) {
                $query->where('clinic_id', $clinic->id)->orWhereNull('clinic_id');
            })
            ->orderByDesc('year')
            ->get();
    }

    public function profileCertificates(ClinicStaff $doctor)
    {
        return $doctor->certificates()
            ->orderByDesc('year')
            ->take(2)
            ->get(['id', 'name', 'name_en', 'institution', 'institution_en', 'year']);
    }

    public function profileAvailability(ClinicStaff $doctor, Request $request): array
    {
        $simulationTime = $request->query('simulated_time');
        $checkTime = $simulationTime ? Carbon::parse($simulationTime) : Carbon::now();

        return $this->calculateDoctorAvailability($doctor, $checkTime);
    }

    public function resolveClinicAndDoctor(Request $request): array
    {
        $user = $request->user();
        if ($user instanceof Patient) {
            $user = $this->resolveActingPatient($request, $user);
        }

        $clinicId = $this->resolveActingClinicId($request, $user);

        if (!$clinicId) {
            $clinicId = (int) ($request->input('clinic_id')
                ?? $request->header('X-Clinic-ID')
                ?? 0);
        }

        if (!$clinicId && tenant_id()) {
            $clinicId = (int) tenant_id();
        }

        if (!$clinicId) {
            return [null, null, __('تعذر تحديد العيادة الحالية.')];
        }

        $clinic = Clinic::find($clinicId);
        if (!$clinic) {
            return [null, null, __('العيادة المطلوبة غير موجودة.')];
        }

        $doctorId = $request->query('doctor_id');
        $doctor = $doctorId
            ? ClinicStaff::where('clinic_id', $clinic->id)->where('staff_type', 'doctor')->find($doctorId)
            : $clinic->doctorOwner();

        if (!$doctor || $doctor->kyc_status !== 'approved') {
            $approvedDoctor = ClinicStaff::where('clinic_id', $clinic->id)
                ->where('staff_type', 'doctor')
                ->where(function ($q) {
                    $q->where('kyc_status', 'approved');
                })
                ->where('is_active', true)
                ->first();

            if ($approvedDoctor) {
                $doctor = $approvedDoctor;
            }
        }

        if (!$doctor) {
            return [$clinic, null, __('لا يوجد أطباء معتمدون في هذه العيادة حالياً.')];
        }

        if ($doctor->kyc_status !== 'approved') {
            return [$clinic, null, __('الطبيب قيد مراجعة وتدقيق التراخيص المهنية ولم يتم اعتماده بعد.')];
        }

        return [$clinic, $doctor, null];
    }


    public function calculateDoctorAvailability(ClinicStaff $doctor, Carbon $dateTime): array
    {
        $todayDate = $dateTime->toDateString();
        $dayName = strtolower($dateTime->format('l'));
        $dayNumber = $dateTime->dayOfWeek; // 0 = Sunday ... 6 = Saturday
        $currentTime = $dateTime->format('H:i:s');

        // أ) التحقق من وجود استثناء (إجازة استثنائية أو تعديل مواعيد خاصة باليوم)
        $exception = ScheduleException::withoutGlobalScopes()
            ->where(function ($q) use ($doctor) {
                if ($doctor->clinic_id) {
                    $q->where('clinic_id', $doctor->clinic_id);
                }
            })
            ->where(function ($q) use ($doctor) {
                $q->where('clinic_staff_id', $doctor->id)
                  ->orWhereNull('clinic_staff_id');
            })
            ->where('date', \App\Support\DayValue::of($todayDate))
            ->first();

        if ($exception) {
            if ($exception->is_closed) {
                return [
                    'is_available_now'    => false,
                    'availability_status' => 'closed',
                    'status_label'        => __('غير متواجد (عطلة استثنائية)'),
                    'working_today'       => false,
                    'reason'              => $exception->localized('reason') ?: __('العيادة مغلقة اليوم (إجازة استثنائية)'),
                    'shifts'              => [],
                ];
            }

            $start = Carbon::parse($exception->start_time)->format('H:i');
            $end = Carbon::parse($exception->end_time)->format('H:i');
            $isAvailable = ($currentTime >= $exception->start_time && $currentTime <= $exception->end_time);

            return [
                'is_available_now'    => $isAvailable,
                'availability_status' => $isAvailable ? 'available' : 'off_duty',
                'status_label'        => $isAvailable ? __('متواجد الآن بالعيادة') : __('غير متواجد حالياً'),
                'working_today'       => true,
                'shifts'              => [
                    [
                        'start_time' => $start,
                        'end_time'   => $end,
                        'is_current' => $isAvailable,
                    ]
                ],
                'reason'              => $exception->localized('reason'),
            ];
        }

        // ب) التحقق من جدول العمل الأسبوعي المنتظم
        $schedules = Schedule::withoutGlobalScopes()
            ->where(function ($q) use ($doctor) {
                if ($doctor->clinic_id) {
                    $q->where('clinic_id', $doctor->clinic_id);
                }
            })
            ->where(function ($q) use ($doctor) {
                $q->where('clinic_staff_id', $doctor->id)
                  ->orWhereNull('clinic_staff_id');
            })
            ->where(function ($q) use ($dayName, $dayNumber) {
                $q->where('day_of_week', $dayName)
                  ->orWhere('day_of_week', (string) $dayNumber);
            })
            ->where('is_active', true)
            ->get();

        if ($schedules->isEmpty()) {
            return [
                'is_available_now'    => false,
                'availability_status' => 'day_off',
                'status_label'        => __('غير متواجد اليوم (عطلة أسبوعية)'),
                'working_today'       => false,
                'shifts'              => [],
            ];
        }

        $isAvailableNow = false;
        $shifts = [];
        foreach ($schedules as $schedule) {
            $start = Carbon::parse($schedule->start_time)->format('H:i');
            $end = Carbon::parse($schedule->end_time)->format('H:i');
            $inShift = ($currentTime >= $schedule->start_time && $currentTime <= $schedule->end_time);

            if ($inShift) {
                $isAvailableNow = true;
            }

            $shifts[] = [
                'branch_id'  => $schedule->branch_id,
                'start_time' => $start,
                'end_time'   => $end,
                'is_current' => $inShift,
            ];
        }

        return [
            'is_available_now'    => $isAvailableNow,
            'availability_status' => $isAvailableNow ? 'available' : 'off_duty',
            'status_label'        => $isAvailableNow ? __('متواجد الآن بالعيادة') : __('غير متواجد حالياً (خارج مواعيد العمل)'),
            'working_today'       => true,
            'shifts'              => $shifts,
        ];
    }


    public function getDoctorBranchesWithSchedules(Clinic $clinic, ClinicStaff $doctor, Request $request): array
    {
        // 1. تحديد الفروع التابعة للطبيب
        $assignedBranchIds = [];
        try {
            $assignedBranchIds = \Illuminate\Support\Facades\DB::connection('tenant')->table('staff_branches')
                ->where('clinic_staff_id', $doctor->id)
                ->pluck('branch_id')
                ->toArray();
        } catch (\Throwable $e) {
            // fallback if staff_branches is not present in some sqlite test environments
        }

        $scheduledBranchIds = Schedule::withoutGlobalScopes()
            ->where('clinic_staff_id', $doctor->id)
            ->pluck('branch_id')
            ->toArray();

        $branchIds = array_unique(array_merge($assignedBranchIds, $scheduledBranchIds));

        $branchesQuery = Branch::withoutGlobalScopes()
            ->where('clinic_id', $clinic->id)
            ->where('status', 'active');

        if (!empty($branchIds)) {
            $branchesQuery->whereIn('id', $branchIds);
        }

        $branches = $branchesQuery->orderBy('id', 'asc')->get();

        $simulationTime = $request->query('simulated_time');
        $now = $simulationTime ? Carbon::parse($simulationTime) : Carbon::now();
        $todayDate = $now->toDateString();
        $todayDayNum = $now->dayOfWeek; // 0 = Sunday ... 6 = Saturday
        $currentTime = $now->format('H:i:s');

        $dayNamesAr = [
            0 => __('الأحد'),
            1 => __('الإثنين'),
            2 => __('الثلاثاء'),
            3 => __('الأربعاء'),
            4 => __('الخميس'),
            5 => __('الجمعة'),
            6 => __('السبت'),
        ];

        $dayKeys = [
            0 => 'sunday',
            1 => 'monday',
            2 => 'tuesday',
            3 => 'wednesday',
            4 => 'thursday',
            5 => 'friday',
            6 => 'saturday',
        ];

        $result = [];

        foreach ($branches as $branch) {
            $schedules = Schedule::withoutGlobalScopes()
                ->where('branch_id', $branch->id)
                ->where(function ($q) use ($doctor) {
                    $q->where('clinic_staff_id', $doctor->id)
                      ->orWhereNull('clinic_staff_id');
                })
                ->where('is_active', true)
                ->orderBy('start_time', 'asc')
                ->get();

            // تجميع المواعيد حسب اليوم في الأسبوع (0 - 6)
            $byDay = [];
            foreach ($schedules as $sc) {
                $dayNum = $this->normalizeDayNumber($sc->day_of_week);
                if ($dayNum === null) {
                    continue;
                }
                $byDay[$dayNum][] = $sc;
            }
            ksort($byDay);

            $workingDays = [];
            $todayShifts = [];
            $isAvailableNow = false;

            // التحقق من وجود استثناء خاص باليوم في هذا الفرع
            $exception = ScheduleException::withoutGlobalScopes()
                ->where(function ($q) use ($doctor, $clinic) {
                    if ($clinic->id) {
                        $q->where('clinic_id', $clinic->id);
                    }
                })
                ->where('branch_id', $branch->id)
                ->where(function ($q) use ($doctor) {
                    $q->where('clinic_staff_id', $doctor->id)
                      ->orWhereNull('clinic_staff_id');
                })
                ->where('date', \App\Support\DayValue::of($todayDate))
                ->first();

            $isClosedException = ($exception && $exception->is_closed);

            foreach ($byDay as $dayNum => $scList) {
                $shifts = [];
                $shiftIdx = 1;

                foreach ($scList as $sc) {
                    $st = Carbon::parse($sc->start_time);
                    $et = Carbon::parse($sc->end_time);
                    $fmtStart = $this->formatArabicTime($st);
                    $fmtEnd = $this->formatArabicTime($et);
                    $label = count($scList) > 1
                        ? ($st->hour < 14 ? __('فترة صباحية') : __('فترة مسائية'))
                        : ($st->hour < 14 ? __('فترة صباحية') : __('فترة مسائية'));

                    $shiftItem = [
                        'id'             => $sc->id,
                        'shift_number'   => $shiftIdx++,
                        'shift_label'    => $label,
                        'start_time'     => $st->format('H:i'),
                        'end_time'       => $et->format('H:i'),
                        'formatted_time' => "{$fmtStart} - {$fmtEnd}",
                        'slot_duration'  => (int) $sc->slot_duration,
                        'is_active'      => (bool) $sc->is_active,
                    ];
                    $shifts[] = $shiftItem;

                    if ($dayNum === $todayDayNum && !$isClosedException) {
                        $todayShifts[] = $shiftItem;
                        if ($currentTime >= $sc->start_time && $currentTime <= $sc->end_time) {
                            $isAvailableNow = true;
                        }
                    }
                }

                $workingDays[] = [
                    'day_of_week'     => (string) $dayNum,
                    'day_key'         => $dayKeys[$dayNum] ?? 'day_' . $dayNum,
                    'day_name'        => $dayNamesAr[$dayNum] ?? (string) $dayNum,
                    'is_today'        => ($dayNum === $todayDayNum),
                    'shifts_count'    => count($shifts),
                    'shifts'          => $shifts,
                    'formatted_hours' => implode(' | ', array_column($shifts, 'formatted_time')),
                ];
            }

            // في حال وجود استثناء بساعات عمل معدلة لليوم
            if ($exception && !$exception->is_closed && !empty($exception->start_time) && !empty($exception->end_time)) {
                $st = Carbon::parse($exception->start_time);
                $et = Carbon::parse($exception->end_time);
                $fmtStart = $this->formatArabicTime($st);
                $fmtEnd = $this->formatArabicTime($et);
                $isAvailableNow = ($currentTime >= $exception->start_time && $currentTime <= $exception->end_time);
                $todayShifts = [
                    [
                        'id'             => $exception->id,
                        'shift_number'   => 1,
                        'shift_label'    => __('موعد استثنائي'),
                        'start_time'     => $st->format('H:i'),
                        'end_time'       => $et->format('H:i'),
                        'formatted_time' => "{$fmtStart} - {$fmtEnd}",
                        'slot_duration'  => 30,
                        'is_active'      => true,
                    ]
                ];
            }

            $isWorkingToday = !empty($todayShifts) && !$isClosedException;
            $statusLabel = $isClosedException
                ? __('مغلق اليوم (عطلة استثنائية)')
                : ($isWorkingToday
                    ? ($isAvailableNow ? __('متاح الآن') : __('متاح اليوم'))
                    : __('غير متاح اليوم (عطلة)'));

            $result[] = [
                'id'                 => $branch->id,
                'name'               => $branch->localized('name'),
                'phone'              => $branch->phone,
                'address'            => $branch->localized('address'),
                'google_maps_url'    => $branch->google_maps_url,
                'latitude'           => $branch->latitude !== null ? (float) $branch->latitude : null,
                'longitude'          => $branch->longitude !== null ? (float) $branch->longitude : null,
                'working_days_count' => count($workingDays),
                'is_available_today' => $isWorkingToday,
                'is_available_now'   => $isAvailableNow,
                'status_label'       => $statusLabel,
                'today_schedule'     => [
                    'is_working_today' => $isWorkingToday,
                    'is_available_now' => $isAvailableNow,
                    'status'           => $isClosedException ? 'closed' : ($isWorkingToday ? ($isAvailableNow ? 'available_now' : 'available_today') : 'day_off'),
                    'status_label'     => $statusLabel,
                    'reason'           => $exception?->localized('reason'),
                    'shifts_count'     => count($todayShifts),
                    'shifts'           => $todayShifts,
                ],
                'working_days'       => $workingDays,
            ];
        }

        return $result;
    }


    public function normalizeDayNumber(string|int|null $day): ?int
    {
        if ($day === null) {
            return null;
        }

        if (is_numeric($day)) {
            return ((int) $day) % 7;
        }

        $map = [
            'sunday'    => 0,
            'monday'    => 1,
            'tuesday'   => 2,
            'wednesday' => 3,
            'thursday'  => 4,
            'friday'    => 5,
            'saturday'  => 6,
        ];

        return $map[strtolower(trim((string) $day))] ?? null;
    }


    public function formatArabicTime(Carbon $time): string
    {
        $formatted = $time->format('h:i');
        $period = $time->format('A') === 'AM' ? __('ص') : __('م');
        return "{$formatted} {$period}";
    }
}
