<?php

namespace App\Support;

use App\Models\Clinic;

/**
 * Two kinds of stopped clinic: the platform stops one by itself when its paid subscription ends
 * (status "suspended" with subscription_suspended_at set), and the admin stops one by hand
 * (status "suspended" without it, or archived). Paying again undoes only the first kind.
 */
final class ClinicSuspension
{
    public static function isStoppedByAdmin(Clinic $clinic): bool
    {
        if ($clinic->archived_at) {
            return true;
        }

        return $clinic->status === 'suspended' && $clinic->subscription_suspended_at === null;
    }
}
