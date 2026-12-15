<?php

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\ClinicStaff;
use App\Models\Patient;
use App\Support\BookingQr;
use Carbon\Carbon;

/**
 * What the phone keeps to show when there is no internet:
 * - a patient: their upcoming bookings (and their family's), each with its signed ticket QR
 *   once the clinic has approved it;
 * - the clinic team: what the QR scanner needs to check tickets offline.
 */
class OfflineSnapshotService
{
    private const MAX_BOOKINGS = 20;

    /** @return array<string, mixed> */
    public function forPatient(Patient $patient): array
    {
        $patientIds = \App\Support\Family\FamilyAccess::bookingPatientIds($patient);
        $ownIds = \App\Support\Family\FamilyAccess::ownPatientIds($patient);
        $today = Carbon::today()->toDateString();
        $nowTime = Carbon::now()->format('H:i:s');

        $appointments = Appointment::withoutGlobalScopes()
            ->with(['patient', 'branch', 'clinic', 'service'])
            ->where(fn ($q) => $q->whereIn('patient_id', $patientIds)->orWhereIn('booked_by_patient_id', $ownIds))
            // This clinic only (the one the app is open on).
            ->where('clinic_id', $patient->clinic_id)
            ->whereIn('status', ['confirmed', 'pending', 'rescheduled'])
            ->where('appointment_date', '>=', \App\Support\DayValue::of($today))
            // What is still ahead: today's bookings drop off once their time is over.
            ->where(fn ($q) => $q->where('appointment_date', '>', \App\Support\DayValue::of($today))
                ->orWhere(fn ($t) => $t->whereNotNull('end_time')->where('end_time', '>', $nowTime))
                ->orWhere(fn ($t) => $t->whereNull('end_time')->where('start_time', '>=', $nowTime)))
            ->orderBy('appointment_date')
            ->orderBy('start_time')
            ->limit(self::MAX_BOOKINGS)
            ->get();

        return [
            'kind' => 'patient',
            'identity' => 'patient:'.$patient->clinic_id.':'.$patient->id,
            'saved_at' => now()->toIso8601String(),
            'bookings' => $appointments->map(fn ($a) => $this->booking($a, $ownIds))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    public function forStaff(ClinicStaff $staff, bool $canCheckIn): array
    {
        return [
            'kind' => 'staff',
            'identity' => 'staff:'.$staff->clinic_id.':'.$staff->id,
            'saved_at' => now()->toIso8601String(),
            'staff' => [
                'clinic_id' => (int) $staff->clinic_id,
                'clinic_name' => $staff->clinic?->localized('name'),
                'can_check_in' => $canCheckIn,
                'qr_public_key' => $canCheckIn ? BookingQr::publicKeySpki() : null,
            ],
        ];
    }

    /**
     * @param  array<int, int>  $ownIds
     * @return array<string, mixed>
     */
    private function booking(\Illuminate\Database\Eloquent\Model $appointment, array $ownIds): array
    {
        $date = $appointment->appointment_date instanceof \DateTimeInterface
            ? $appointment->appointment_date->format('Y-m-d')
            : substr((string) $appointment->appointment_date, 0, 10);
        $approved = $appointment->status !== 'pending';

        return [
            'id' => (int) $appointment->id,
            'code' => $appointment->booking_code,
            'date' => $date,
            'time' => $appointment->start_time ? substr((string) $appointment->start_time, 0, 5) : null,
            'ends' => $appointment->end_time ? substr((string) $appointment->end_time, 0, 5) : null,
            'queue_number' => $appointment->queue_number ? (int) $appointment->queue_number : null,
            'clinic' => $appointment->clinic?->localized('name'),
            'doctor' => $appointment->clinic?->localized('doctor_name'),
            'branch' => $appointment->branch?->localized('name'),
            'service' => $appointment->service?->title,
            'patient_name' => $appointment->patient?->name,
            'for_member' => in_array((int) $appointment->patient_id, $ownIds, true) ? null : $appointment->patient?->name,
            'awaiting_approval' => ! $approved,
            // The check-in code appears once the clinic approves the booking.
            'qr' => $approved ? BookingQr::forAppointment($appointment) : null,
        ];
    }
}
