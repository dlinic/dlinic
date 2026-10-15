<?php

namespace App\Services\Mobile;

use App\Models\Appointment;
use App\Models\Patient;
use App\Models\User;
use App\Services\Booking\AppointmentService;
use Illuminate\Support\Facades\Auth;

class AppointmentsService
{
    public function __construct(
        protected AppointmentService $appointmentService
    ) {}

    /**
     * Get patient's comprehensive appointments & consultations lifecycle data
     */
    public function getAppointmentsData(?int $clinicId = null): array
    {
        try {
            // 1. Resolve Patient
            $patient = $this->resolvePatient();

            if ($patient) {
                return $this->appointmentService->getPatientAppointments($patient, $clinicId);
            }

            // 2. In simulator / guest view, prioritize patient who has upcoming appointments in this clinic
            $patientWithUpcoming = Patient::when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                ->whereHas('appointments', fn ($q) => $q->whereDate('appointment_date', '>=', now()->toDateString())->when($clinicId, fn ($sq) => $sq->where('clinic_id', $clinicId)))
                ->first();
            if ($patientWithUpcoming) {
                return $this->appointmentService->getPatientAppointments($patientWithUpcoming, $clinicId);
            }

            // 3. Fallback to any patient with appointments
            $patientWithAppointments = Patient::when($clinicId, fn ($q) => $q->where('clinic_id', $clinicId))
                ->whereHas('appointments', fn ($q) => $q->when($clinicId, fn ($sq) => $sq->where('clinic_id', $clinicId)))
                ->latest()
                ->first();
            if ($patientWithAppointments) {
                return $this->appointmentService->getPatientAppointments($patientWithAppointments, $clinicId);
            }
        } catch (\Throwable) {
            // Fallback for testing / unmigrated environments
        }

        // 4. If no appointments in database, return clean empty structure
        return [
            'counts' => [
                'upcoming' => 0,
                'past' => 0,
                'cancelled' => 0,
            ],
            'upcoming' => [],
            'past' => [],
            'cancelled' => [],
        ];
    }

    /**
     * Resolve the active patient model
     */
    protected function resolvePatient(): ?Patient
    {
        $user = Auth::guard('patient')->user() ?? request()->user();
        if ($user instanceof Patient) {
            return $user;
        }

        if ($user instanceof User) {
            if ($user->patient) {
                return $user->patient;
            }
            $patient = Patient::where('phone', $user->phone)->first();
            if ($patient) {
                return $patient;
            }
        }

        if (request()->has('patient_id')) {
            $patient = Patient::find((int) request('patient_id'));
            if ($patient) {
                return $patient;
            }
        }

        if (request()->has('appointment_id')) {
            $appointment = Appointment::find((int) request('appointment_id'));
            if ($appointment && $appointment->patient) {
                return $appointment->patient;
            }
        }

        return null;
    }
}
