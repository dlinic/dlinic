<?php

namespace Modules\Clinic\Policies;

use Modules\Clinic\Models\ClinicStaff;

class ClinicStaffPolicy
{
    public function viewAny(mixed $user): bool
    {
        return $user instanceof ClinicStaff && $user->is_active && $user->hasPermission('view_patients');
    }

    public function manage(mixed $user, ClinicStaff $staff): bool
    {
        return $user instanceof ClinicStaff && $user->is_active && (int) $user->clinic_id === (int) $staff->clinic_id && $user->hasPermission('manage_staff');
    }
}
