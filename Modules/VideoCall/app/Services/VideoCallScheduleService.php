<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Appointment\Models\Appointment;
use Modules\VideoCall\Models\VideoCall;
use Modules\VideoCall\Models\VideoCallSchedule;

class VideoCallScheduleService
{
    /**
     * Get schedules for a clinic and doctor.
     */
    public function getSchedules(int $clinicId, ?int $clinicStaffId = null): Collection
    {
        $query = VideoCallSchedule::where('clinic_id', $clinicId);

        if ($clinicStaffId) {
            $query->where('clinic_staff_id', $clinicStaffId);
        }

        return $query->orderBy('day_of_week')->orderBy('start_time')->get();
    }

    /**
     * Save weekly schedules.
     */
    public function saveWeeklySchedule(int $clinicId, ?int $clinicStaffId, array $schedulesData): Collection
    {
        return DB::transaction(function () use ($clinicId, $clinicStaffId, $schedulesData) {
            $days = collect($schedulesData)->pluck('day_of_week')->unique()->all();

            VideoCallSchedule::where('clinic_id', $clinicId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereIn('day_of_week', $days)
                ->delete();

            $created = collect();
            foreach ($schedulesData as $item) {
                $created->push(VideoCallSchedule::create([
                    'clinic_id'       => $clinicId,
                    'clinic_staff_id' => $clinicStaffId,
                    'day_of_week'     => strtolower($item['day_of_week']),
                    'start_time'      => $item['start_time'],
                    'end_time'        => $item['end_time'],
                    'slot_duration'   => $item['slot_duration'] ?? 30,
                    'is_active'       => $item['is_active'] ?? true,
                ]));
            }

            return $created;
        });
    }

    /**
     * Replace the doctor's whole online week with the shifts given (days not listed are
     * closed). Refuses overlapping shifts in a day, and closing a day that still has
     * upcoming online bookings.
     *
     * @return array{success: bool, message: string, status_code?: int, data?: Collection}
     */
    public function replaceWeek(int $clinicId, ?int $clinicStaffId, array $schedulesData): array
    {
        $byDay = collect($schedulesData)->groupBy(fn ($item) => strtolower((string) $item['day_of_week']));
        foreach ($byDay as $shifts) {
            $sorted = $shifts->sortBy('start_time')->values();
            for ($i = 1; $i < $sorted->count(); $i++) {
                if ($sorted[$i]['start_time'] < $sorted[$i - 1]['end_time']) {
                    return ['success' => false, 'status_code' => 422, 'message' => __('فيه فترتين متداخلين في نفس اليوم.')];
                }
            }
        }

        $closedDays = VideoCallSchedule::where('clinic_id', $clinicId)
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('is_active', true)
            ->pluck('day_of_week')
            ->map(fn ($day) => strtolower((string) $day))
            ->unique()
            ->diff($byDay->keys())
            ->values();

        if ($closedDays->isNotEmpty()) {
            $upcoming = Appointment::where('clinic_id', $clinicId)
                ->where('consultation_type', 'video_call')
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->whereIn('status', ['pending', 'confirmed', 'rescheduled'])
                ->where('appointment_date', '>=', \App\Support\DayValue::of(Carbon::today()->toDateString()))
                ->get(['appointment_date'])
                ->first(fn ($appointment) => $closedDays->contains(strtolower(Carbon::parse($appointment->appointment_date)->englishDayOfWeek)));
            if ($upcoming) {
                return ['success' => false, 'status_code' => 422, 'message' => __('لا يمكن قفل يوم عليه استشارات أونلاين قادمة. ألغِ أو انقل الحجوزات أولاً.')];
            }
        }

        // Every online appointment lasts the length set in the online settings.
        $settingMinutes = (int) (DB::table('clinic_video_settings')->where('clinic_id', $clinicId)->value('duration_minutes') ?? 0);

        $saved = DB::transaction(function () use ($clinicId, $clinicStaffId, $schedulesData, $settingMinutes) {
            VideoCallSchedule::where('clinic_id', $clinicId)
                ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->delete();

            return collect($schedulesData)->map(fn ($item) => VideoCallSchedule::create([
                'clinic_id' => $clinicId,
                'clinic_staff_id' => $clinicStaffId,
                'day_of_week' => strtolower($item['day_of_week']),
                'start_time' => $item['start_time'],
                'end_time' => $item['end_time'],
                'slot_duration' => $settingMinutes > 0 ? $settingMinutes : ($item['slot_duration'] ?? 30),
                'is_active' => true,
            ]));
        });

        return ['success' => true, 'message' => __('تم حفظ مواعيد الاستشارات الأونلاين.'), 'data' => $saved];
    }

    /**
     * Generate available slots for a given date.
     */
    public function getAvailableSlots(int $clinicId, ?int $clinicStaffId, string $date): array
    {
        $carbonDate = Carbon::parse($date);
        $dayName = strtolower($carbonDate->englishDayOfWeek);

        if ($this->doctorIsOff($clinicId, $clinicStaffId, $date)) {
            return [];
        }

        $schedules = VideoCallSchedule::where('clinic_id', $clinicId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->get();

        if ($schedules->isEmpty()) {
            return [];
        }

        $existingBookings = VideoCall::where('clinic_id', $clinicId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('call_date', \App\Support\DayValue::of($date))
            ->activeSlotLocks()
            ->get(['start_time', 'end_time']);

        $existingAppointments = collect();
        if (class_exists(Appointment::class) && \App\Support\TableCheck::exists('appointments')) {
            $existingAppointments = Appointment::where('clinic_id', $clinicId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->where('appointment_date', \App\Support\DayValue::of($date))
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->get(['start_time', 'end_time']);
        }

        $isToday = ($date === Carbon::today()->format('Y-m-d'));
        $currentTime = Carbon::now()->format('H:i:s');
        $slots = [];

        foreach ($schedules as $schedule) {
            $duration = $schedule->slot_duration > 0 ? $schedule->slot_duration : 30;
            $start = Carbon::createFromFormat('H:i:s', strlen($schedule->start_time) === 5 ? "{$schedule->start_time}:00" : $schedule->start_time);
            $end   = Carbon::createFromFormat('H:i:s', strlen($schedule->end_time) === 5 ? "{$schedule->end_time}:00" : $schedule->end_time);

            while ($start->copy()->addMinutes($duration)->lte($end)) {
                $slotStart = $start->format('H:i:s');
                $slotEnd   = $start->copy()->addMinutes($duration)->format('H:i:s');

                $isPast = $isToday && ($slotStart < $currentTime);

                $isVideoClashing = $existingBookings->contains(function ($booking) use ($slotStart, $slotEnd) {
                    $bStart = date('H:i:s', strtotime($booking->start_time));
                    $bEnd   = date('H:i:s', strtotime($booking->end_time));
                    return ($slotStart < $bEnd) && ($slotEnd > $bStart);
                });

                $isApptClashing = $existingAppointments->contains(function ($booking) use ($slotStart, $slotEnd) {
                    $bStart = date('H:i:s', strtotime($booking->start_time));
                    $bEnd   = date('H:i:s', strtotime($booking->end_time));
                    return ($slotStart < $bEnd) && ($slotEnd > $bStart);
                });

                if (!$isVideoClashing && !$isApptClashing && !$isPast) {
                    $slots[] = [
                        'start_time' => substr($slotStart, 0, 5),
                        'end_time'   => substr($slotEnd, 0, 5),
                        'formatted'  => date('h:i A', strtotime($slotStart)) . ' - ' . date('h:i A', strtotime($slotEnd)),
                    ];
                }

                $start->addMinutes($duration);
            }
        }

        return $slots;
    }

    /**
     * Check if a specific slot is available.
     * Enforces schedule existence and cross-clash prevention against both video calls and appointments.
     */
    public function isSlotAvailable(int $clinicId, ?int $clinicStaffId, string $date, string $startTime, string $endTime, ?int $excludeAppointmentId = null): bool
    {
        $formattedStart = date('H:i:s', strtotime($startTime));
        $formattedEnd   = date('H:i:s', strtotime($endTime));

        $carbonDate = Carbon::parse($date);
        $dayName = strtolower($carbonDate->englishDayOfWeek);

        // 0. Not on a day the doctor took off.
        if ($this->doctorIsOff($clinicId, $clinicStaffId, $date)) {
            return false;
        }

        // 1. Must be within doctor's active online schedule
        $inSchedule = VideoCallSchedule::where('clinic_id', $clinicId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('day_of_week', $dayName)
            ->where('is_active', true)
            ->where('start_time', '<=', $formattedStart)
            ->where('end_time', '>=', $formattedEnd)
            ->exists();

        if (!$inSchedule) {
            return false;
        }

        // 2. Video Call clashing check
        $videoClash = VideoCall::where('clinic_id', $clinicId)
            ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
            ->where('call_date', \App\Support\DayValue::of($date))
            ->activeSlotLocks()
            ->when($excludeAppointmentId, fn($q) => $q->where(fn($w) => $w->whereNull('appointment_id')->orWhere('appointment_id', '!=', $excludeAppointmentId)))
            ->where('start_time', '<', $formattedEnd)
            ->where('end_time', '>', $formattedStart)
            ->exists();

        if ($videoClash) {
            return false;
        }

        // 3. In-clinic Appointment clashing check
        if (class_exists(Appointment::class) && \App\Support\TableCheck::exists('appointments')) {
            $appointmentClash = Appointment::where('clinic_id', $clinicId)
                ->when($clinicStaffId, fn($q) => $q->where('clinic_staff_id', $clinicStaffId))
                ->when($excludeAppointmentId, fn($q) => $q->where('id', '!=', $excludeAppointmentId))
                ->where('appointment_date', \App\Support\DayValue::of($date))
                ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
                ->where('start_time', '<', $formattedEnd)
                ->where('end_time', '>', $formattedStart)
                ->exists();

            if ($appointmentClash) {
                return false;
            }
        }

        return true;
    }

    /** A day off the doctor set (a closed day in the schedule exceptions) also has no online calls. */
    private function doctorIsOff(int $clinicId, ?int $clinicStaffId, string $date): bool
    {
        if (! $clinicStaffId || ! \App\Support\TableCheck::exists('schedule_exceptions')) {
            return false;
        }

        return \Modules\Appointment\Models\ScheduleException::query()
            ->where('clinic_id', $clinicId)
            ->where('clinic_staff_id', $clinicStaffId)
            ->where('date', \App\Support\DayValue::of($date))
            ->where('is_closed', true)
            ->exists();
    }
}
