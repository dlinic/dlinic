<?php

namespace Modules\Patient\Policies;

use Modules\Patient\Models\Patient;

class PatientPolicy
{
    public function view(mixed $user, Patient $patient): bool
    {
        return $user instanceof Patient && (int) $user->id === (int) $patient->id;
    }

    public function update(mixed $user, Patient $patient): bool
    {
        return $this->view($user, $patient);
    }
}
