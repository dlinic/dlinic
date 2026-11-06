<?php

namespace App\Policies;

use App\Models\ClinicStaff;
use App\Models\Schedule;

class SchedulePolicy
{
    public function view(mixed $user, Schedule $schedule): bool
    {
        return $user instanceof ClinicStaff && (int) $user->clinic_id === (int) $schedule->clinic_id;
    }

    public function manage(mixed $user, Schedule $schedule): bool
    {
        return $this->view($user, $schedule) && $user->is_active && $user->hasPermission('manage_branch_schedule');
    }
}
