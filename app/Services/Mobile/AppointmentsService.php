<?php

namespace App\Services\Mobile;

use App\Models\User;
use App\Services\Booking\AppointmentService;
use Illuminate\Support\Facades\Auth;
use Modules\Patient\Models\Patient;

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

            // Guest pages must never select the first patient with appointments. That
            // behavior exposed another patient's booking history to any visitor.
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

        return null;
    }
}
