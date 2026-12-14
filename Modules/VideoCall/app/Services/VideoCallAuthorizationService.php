<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Carbon\Carbon;
use Illuminate\Contracts\Auth\Authenticatable;
use Modules\VideoCall\Models\VideoCall;

/**
 * Single authorization boundary for a video consultation.
 * A room id is only a lookup key; access is derived from the appointment.
 */
class VideoCallAuthorizationService
{
    public const GENERIC_DENIAL = 'غير مصرح لك بالدخول إلى هذه المكالمة.';

    public function resolve(
        int|VideoCall $call,
        ?Authenticatable $user,
        ?int $clinicId = null,
        bool $allowTerminal = false,
    ): ?array {
        if (! $user) {
            return null;
        }

        $videoCall = $call instanceof VideoCall
            ? $call->loadMissing('appointment')
            : VideoCall::with('appointment')->find($call);

        if (! $videoCall || ! $videoCall->appointment_id || ! $videoCall->appointment) {
            return null;
        }

        $appointment = $videoCall->appointment;
        $resolvedClinicId = $clinicId ?: (int) ($user->clinic_id ?? 0);
        $isTerminal = in_array((string) $videoCall->status, ['ended', 'missed'], true)
            || $videoCall->ended_at !== null
            || in_array((string) $videoCall->call_status, ['completed', 'cancelled', 'rejected'], true);

        if ($resolvedClinicId <= 0
            || (int) $videoCall->clinic_id !== $resolvedClinicId
            || (int) $appointment->clinic_id !== $resolvedClinicId
            || (int) $videoCall->patient_id !== (int) $appointment->patient_id
            || (int) $videoCall->clinic_staff_id !== (int) $appointment->clinic_staff_id) {
            return null;
        }

        if ($isTerminal && ! $allowTerminal) {
            return null;
        }

        if (! $isTerminal && (
            ! in_array((string) $appointment->status, ['confirmed', 'rescheduled'], true)
            || (string) $videoCall->call_status !== 'confirmed'
            || ($videoCall->access_expires_at && now()->greaterThan($videoCall->access_expires_at))
            || $this->outsideJoinWindow($videoCall, $appointment)
        )) {
            return null;
        }

        // The patient, or the family account that manages this booking (a parent joining a child's call).
        if ($user instanceof Patient && ((int) $appointment->patient_id === (int) $user->id
            || \App\Support\Family\FamilyAccess::canActOnAppointment($user, $appointment))) {
            return [
                'call' => $videoCall,
                'role' => 'patient',
                'user_id' => (int) $user->id,
                'offer_creator' => false,
            ];
        }

        if ($user instanceof ClinicStaff && (int) $appointment->clinic_staff_id === (int) $user->id) {
            return [
                'call' => $videoCall,
                'role' => 'doctor',
                'user_id' => (int) $user->id,
                'offer_creator' => true,
            ];
        }

        return null;
    }

    public function allows(int|VideoCall $call, ?Authenticatable $user, ?int $clinicId = null): bool
    {
        return $this->resolve($call, $user, $clinicId) !== null;
    }

    private function outsideJoinWindow(VideoCall $videoCall, object $appointment): bool
    {
        $bounds = $this->joinWindow($videoCall, $appointment);
        if ($bounds === null) {
            return true;
        }

        return now(config('app.timezone', 'UTC'))->lt($bounds[0]) || now(config('app.timezone', 'UTC'))->gt($bounds[1]);
    }

    /**
     * Has the room's join window already closed (30 minutes after the booked end)?
     * The doctor's list shows such a call as over instead of offering to join it.
     */
    public function joinWindowClosed(VideoCall $videoCall): bool
    {
        $appointment = $videoCall->appointment ?? $videoCall;
        $bounds = $this->joinWindow($videoCall, $appointment);

        return $bounds !== null && now(config('app.timezone', 'UTC'))->gt($bounds[1]);
    }

    /**
     * When the room opens (an hour before) and closes (30 minutes after the end).
     *
     * @return array{0: Carbon, 1: Carbon}|null
     */
    private function joinWindow(VideoCall $videoCall, object $appointment): ?array
    {
        $date = $appointment->appointment_date ?: $videoCall->call_date;
        $start = $appointment->start_time ?: $videoCall->start_time;
        $end = $appointment->end_time ?: $videoCall->end_time;

        if (! $date || ! $start || ! $end) {
            return null;
        }

        $applicationTimezone = config('app.timezone', 'UTC');
        $storedDate = method_exists($appointment, 'getRawOriginal')
            ? $appointment->getRawOriginal('appointment_date')
            : null;
        // SQLite and some SQL drivers return DATE columns as midnight
        // timestamps (Y-m-d 00:00:00), while TIME columns are plain strings.
        // Parse each component independently so we never concatenate two times.
        $dateValue = Carbon::parse($storedDate ?: $date, 'UTC')->format('Y-m-d');
        $startValue = $this->normalizeTime($start, $applicationTimezone);
        $endValue = $this->normalizeTime($end, $applicationTimezone);

        $startWallTime = Carbon::parse("{$dateValue} {$startValue}", 'UTC');
        $endWallTime = Carbon::parse("{$dateValue} {$endValue}", 'UTC');
        [$startAt, $closesAt] = $this->resolveAppointmentTimes(
            $dateValue,
            $startValue,
            $endValue,
            $startWallTime,
            $endWallTime,
            $applicationTimezone,
        );

        // A consultation may cross midnight (for example 23:45–00:15).
        // Interpret an end time earlier than the start as the following day,
        // unless the pair spans a repeated hour during a DST fall-back.
        if ($endWallTime->lessThanOrEqualTo($startWallTime) && $closesAt->lessThanOrEqualTo($startAt)) {
            $closesAt->addDay();
        }

        $closesAt->addMinutes(30);
        // The room opens an hour before the consultation (the patient's join button shows then too).
        $opensAt = $startAt->copy()->subHour();

        return [$opensAt, $closesAt];
    }

    /**
     * Resolve local date/time columns into instants, including the repeated
     * hour when the application's timezone moves its clocks back.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveAppointmentTimes(
        string $date,
        string $start,
        string $end,
        Carbon $startWallTime,
        Carbon $endWallTime,
        string $timezone,
    ): array {
        $zone = new \DateTimeZone($timezone);
        $wallStart = $startWallTime->getTimestamp();
        $wallEnd = $endWallTime->getTimestamp();
        $transitions = $zone->getTransitions($wallStart - 86400, $wallStart + 172800) ?: [];

        for ($index = 1; $index < count($transitions); $index++) {
            $previousOffset = (int) $transitions[$index - 1]['offset'];
            $transition = $transitions[$index];
            $nextOffset = (int) $transition['offset'];

            if ($nextOffset >= $previousOffset) {
                continue;
            }

            $repeatedStart = (int) $transition['ts'] + $nextOffset;
            $repeatedEnd = (int) $transition['ts'] + $previousOffset;
            $startIsRepeated = $wallStart >= $repeatedStart && $wallStart < $repeatedEnd;
            $endIsRepeated = $wallEnd >= $repeatedStart && $wallEnd < $repeatedEnd;

            if (! $startIsRepeated || ! $endIsRepeated) {
                continue;
            }

            if ($wallEnd < $wallStart) {
                // Earlier wall-clock end means the appointment crosses the
                // fall-back: start in the first occurrence, end in the second.
                $startOffset = $previousOffset;
                $endOffset = $nextOffset;
            } else {
                // For times wholly inside the repeated hour, use the occurrence
                // active now so the same displayed schedule is reachable.
                $activeOffset = now($timezone)->getTimestamp() < (int) $transition['ts']
                    ? $previousOffset
                    : $nextOffset;
                $startOffset = $activeOffset;
                $endOffset = $activeOffset;
            }

            return [
                Carbon::createFromTimestamp($wallStart - $startOffset, $timezone),
                Carbon::createFromTimestamp($wallEnd - $endOffset, $timezone),
            ];
        }

        $startAt = Carbon::parse("{$date} {$start}", $timezone);
        $endAt = Carbon::parse("{$date} {$end}", $timezone);

        return [$startAt, $endAt];
    }

    private function normalizeTime(mixed $value, string $timezone): string
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->format('H:i:s');
        }

        $value = trim((string) $value);
        if (preg_match('/(?:^|\s)(\d{1,2}:\d{2}(?::\d{2})?)(?:$|\s)/', $value, $matches)) {
            $value = $matches[1];
        }

        return Carbon::parse($value, $timezone)->format('H:i:s');
    }
}
