<?php

namespace Modules\Appointment\Policies;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class AppointmentPolicy
{
    public function view(mixed $user, Appointment $appointment): bool
    {
        if ($user instanceof ClinicStaff) return (int) $user->clinic_id === (int) $appointment->clinic_id;
        if ($user instanceof Patient) return (int) $user->id === (int) $appointment->patient_id;
        return false;
    }

    public function update(mixed $user, Appointment $appointment): bool
    {
        return $this->view($user, $appointment) && ! in_array($appointment->status, ['completed', 'cancelled', 'rejected', 'no_show'], true);
    }

    public function manage(mixed $user, Appointment $appointment): bool
    {
        return $user instanceof ClinicStaff
            && (int) $user->clinic_id === (int) $appointment->clinic_id
            && $user->is_active
            && $user->hasPermission('manage_appointments');
    }
}
