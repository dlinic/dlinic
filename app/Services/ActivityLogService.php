<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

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
        ?int $causerId = null,
        ?string $result = null,
        array $metadata = [],
        array $oldValues = [],
        array $newValues = []
    ): ActivityLog {
        // Resolve causer from authenticated user if not provided
        if (is_null($causerType) && is_null($causerId)) {
            $user = auth()->user();
            if ($user) {
                $causerType = get_class($user);
                $causerId = $user->id;
            }
        }

        $description = (string) $this->redact($description);
        $metadata = (array) $this->redact($metadata);
        $oldValues = $oldValues !== [] ? (array) $this->redact($oldValues) : null;
        $newValues = $newValues !== [] ? (array) $this->redact($newValues) : null;
        if ($result !== null) {
            $description = trim($description.' ['.$result.']');
        }

        return ActivityLog::create([
            'clinic_id'    => $clinicId,
            'causer_type'  => $causerType ?: (auth()->check() ? get_class(auth()->user()) : null),
            'causer_id'    => $causerId ?: auth()->id(),
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id'   => $subject ? $subject->id : null,
            'action'       => $action,
            'description'  => $description,
            'old_values'   => $oldValues,
            'new_values'   => $newValues,
            'metadata'     => $metadata,
        ]);
    }

    public function redact(mixed $value): mixed
    {
        $blocked = [
            'password',
            'otp',
            'token',
            'authorization',
            'bearer',
            'qr_token',
            'recovery_url',
            'reset_token',
            'api_key',
            'hmac_secret',
            'secret_key',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'recovery_codes',
            'secret',
        ];
        if (is_array($value)) {
            $out = [];
            foreach ($value as $key => $item) {
                $keyString = strtolower((string) $key);
                $out[$key] = in_array($keyString, $blocked, true)
                    || Str::contains($keyString, ['password', 'otp', 'token', 'secret', 'api_key', 'hmac'])
                    ? '[REDACTED]' : $this->redact($item);
            }
            return $out;
        }
        if (is_string($value)) return preg_replace('/(bearer\s+)[^\s]+/i', '$1[REDACTED]', $value) ?? $value;
        return $value;
    }
}
