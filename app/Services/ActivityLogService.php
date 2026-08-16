<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogService
{
    /**
     * Log an activity in the system.
     *
     * @param int|null $clinicId
     * @param string $action
     * @param string $description
     * @param Model|null $subject
     * @param string|null $causerType
     * @param int|null $causerId
     * @return ActivityLog
     */
    public function log(
        ?int $clinicId,
        string $action,
        string $description,
        ?Model $subject = null,
        ?string $causerType = null,
        ?int $causerId = null
    ): ActivityLog {
        // Resolve causer from authenticated user if not provided
        if (is_null($causerType) && is_null($causerId)) {
            $user = auth()->user();
            if ($user) {
                $causerType = get_class($user);
                $causerId = $user->id;
            }
        }

        return ActivityLog::create([
            'clinic_id'    => $clinicId,
            'user_id'      => $causerId ?: auth()->id(),
            'causer_type'  => $causerType ?: (auth()->check() ? get_class(auth()->user()) : null),
            'causer_id'    => $causerId ?: auth()->id(),
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id'   => $subject ? $subject->id : null,
            'action'       => $action,
            'description'  => $description,
        ]);
    }
}
