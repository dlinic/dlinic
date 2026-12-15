<?php

declare(strict_types=1);

namespace Modules\Appointment\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Modules\Appointment\Models\Appointment;

/**
 * Keeps a day's queue numbers in the order patients will actually be seen:
 * by appointment time (the shift start in capacity mode), then by who booked first.
 *
 * Once the doctor has started calling patients that day the numbers are frozen,
 * so nobody's number changes while they are sitting in the waiting room;
 * later bookings are simply added to the end.
 */
class QueueNumbering
{
    private const INACTIVE = ['cancelled', 'rejected'];

    public static function renumberDay(int $clinicId, ?int $branchId, ?int $clinicStaffId, string $date): void
    {
        if ($clinicId < 1 || $date === '') {
            return;
        }

        $day = fn () => Appointment::withoutGlobalScopes()
            ->where('clinic_id', $clinicId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId), fn ($q) => $q->whereNull('branch_id'))
            ->when($clinicStaffId, fn ($q) => $q->where('clinic_staff_id', $clinicStaffId), fn ($q) => $q->whereNull('clinic_staff_id'))
            ->where('appointment_date', \App\Support\DayValue::of($date))
            ->inClinic(); // online consultations are not in the clinic queue

        $started = $day()->where(fn ($q) => $q->whereNotNull('called_in_at')
            ->orWhereIn('queue_status', ['in_consultation', 'completed']))->exists();

        if ($started) {
            // Frozen: only give a number to anyone who has none yet, after everyone else.
            $next = (int) $day()->max('queue_number');
            foreach ($day()->whereNotIn('status', self::INACTIVE)->whereNull('queue_number')->orderBy('id')->get(['id']) as $row) {
                DB::table('appointments')->where('id', $row->id)->update(['queue_number' => ++$next]);
            }

            return;
        }

        $rows = $day()->whereNotIn('status', self::INACTIVE)
            ->orderBy('start_time')
            ->orderBy('id')
            ->get(['id', 'queue_number']);

        $number = 0;
        foreach ($rows as $row) {
            $number++;
            if ((int) $row->queue_number !== $number) {
                DB::table('appointments')->where('id', $row->id)->update(['queue_number' => $number]);
            }
        }
    }

    /** Renumber the day this appointment is on now, and the day it was on before a move. */
    public static function syncFor(Appointment $appointment): void
    {
        if ((string) $appointment->consultation_type === 'video_call') {
            if ($appointment->queue_number !== null) {
                DB::table('appointments')->where('id', $appointment->id)->update(['queue_number' => null]);
            }
            if (! $appointment->wasChanged('consultation_type')) {
                return;
            }
        }

        $watched = ['status', 'appointment_date', 'start_time', 'branch_id', 'clinic_staff_id'];
        if (! $appointment->wasRecentlyCreated && ! $appointment->wasChanged($watched)) {
            return;
        }

        $dateOf = fn ($value) => $value ? Carbon::parse($value)->toDateString() : '';

        $days = [[
            (int) $appointment->clinic_id,
            $appointment->branch_id ? (int) $appointment->branch_id : null,
            $appointment->clinic_staff_id ? (int) $appointment->clinic_staff_id : null,
            $dateOf($appointment->appointment_date),
        ]];

        if (! $appointment->wasRecentlyCreated && $appointment->wasChanged(['appointment_date', 'branch_id', 'clinic_staff_id'])) {
            // A moved booking leaves its old number behind: on a day the doctor already started
            // calling (numbers frozen) it must get a new one at the end, not keep a number
            // another patient already holds there.
            DB::table('appointments')->where('id', $appointment->id)->update(['queue_number' => null]);
            $original = $appointment->getOriginal();
            $days[] = [
                (int) ($original['clinic_id'] ?? $appointment->clinic_id),
                ! empty($original['branch_id']) ? (int) $original['branch_id'] : null,
                ! empty($original['clinic_staff_id']) ? (int) $original['clinic_staff_id'] : null,
                $dateOf($original['appointment_date'] ?? null),
            ];
        }

        foreach (array_unique($days, SORT_REGULAR) as [$clinicId, $branchId, $staffId, $date]) {
            self::renumberDay($clinicId, $branchId, $staffId, $date);
        }

        $fresh = DB::table('appointments')->where('id', $appointment->id)->value('queue_number');
        $appointment->setRawAttributes(array_merge($appointment->getAttributes(), ['queue_number' => $fresh]), true);
    }
}
