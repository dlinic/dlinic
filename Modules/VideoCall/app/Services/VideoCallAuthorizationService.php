<?php

declare(strict_types=1);

namespace Modules\VideoCall\Services;

use App\Models\ClinicStaff;
use App\Models\Patient;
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

        if ($user instanceof Patient && (int) $appointment->patient_id === (int) $user->id) {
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
        $date = $appointment->appointment_date ?: $videoCall->call_date;
        $start = $appointment->start_time ?: $videoCall->start_time;
        $end = $appointment->end_time ?: $videoCall->end_time;

        if (! $date || ! $start || ! $end) {
            return true;
        }

        $applicationTimezone = config('app.timezone', 'UTC');
        $dateValue = $date instanceof Carbon
            ? $date->copy()->setTimezone($applicationTimezone)->format('Y-m-d')
            : (string) $date;
        $opensAt = Carbon::parse("{$dateValue} {$start}", $applicationTimezone)->subMinutes(15);
        $closesAt = Carbon::parse("{$dateValue} {$end}", $applicationTimezone);

        // A consultation may cross midnight (for example 23:45–00:15).
        // Interpret an end time earlier than the start as the following day.
        if ($closesAt->lessThanOrEqualTo($opensAt->copy()->addMinutes(15))) {
            $closesAt->addDay();
        }

        $closesAt->addMinutes(30);

        return now()->lt($opensAt) || now()->gt($closesAt);
    }
}
