<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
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
        $user = auth()->user();
        if (is_null($causerType) && is_null($causerId) && $user) {
            $causerType = get_class($user);
            $causerId = $user->id;
        }

        $request = app()->bound('request') ? request() : null;
        $requestId = null;
        if ($request) {
            $requestId = $request->attributes->get('audit_request_id')
                ?? ($request->header('X-Request-Id') ?: (string) Str::uuid());
            $request->attributes->set('audit_request_id', $requestId);
        }

        $resolvedCauserType = $causerType ?: ($user ? get_class($user) : null);
        $resolvedCauserId = $causerId ?: ($user?->id ?? null);

        $enrichedMetadata = array_merge([
            'request_id' => $requestId,
            'ip' => $request?->ip(),
            'user_agent' => $request?->userAgent(),
            'route' => $request?->route()?->getName() ?: $request?->path(),
            'method' => $request?->method(),
            'occurred_at' => now()->toIso8601String(),
        ], $metadata);

        if ($result !== null) {
            $enrichedMetadata['result'] = $result;
        }

        if ($user && ! isset($enrichedMetadata['causer_email']) && isset($user->email)) {
            $enrichedMetadata['causer_email'] = $user->email;
        }

        $description = (string) $this->redact($description);
        $enrichedMetadata = (array) $this->redact($enrichedMetadata);
        $oldValues = $oldValues !== [] ? (array) $this->redact($oldValues) : null;
        $newValues = $newValues !== [] ? (array) $this->redact($newValues) : null;
        if ($result !== null) {
            $description = trim($description.' ['.$result.']');
        }

        // subject_id is a number column: a string key (e.g. a session id) would be rejected by
        // strict MySQL, so keep only a short hash of it instead of the raw value.
        $subjectId = $subject ? $subject->getKey() : null;
        if ($subjectId !== null && ! is_int($subjectId) && ! ctype_digit((string) $subjectId)) {
            $enrichedMetadata['subject_ref'] = substr(hash('sha256', (string) $subjectId), 0, 16);
            $subjectId = null;
        }

        $record = ActivityLog::create([
            'clinic_id'    => $clinicId,
            'causer_type'  => $resolvedCauserType,
            'causer_id'    => $resolvedCauserId,
            'subject_type' => $subject ? get_class($subject) : null,
            'subject_id'   => $subjectId,
            'action'       => $action,
            'description'  => $description,
            'old_values'   => $oldValues,
            'new_values'   => $newValues,
            'metadata'     => $enrichedMetadata,
        ]);

        try {
            Log::channel(config('logging.audit_channel', 'audit'))->info('audit.event', [
                'audit_id' => $record->id,
                'clinic_id' => $clinicId,
                'causer_type' => $resolvedCauserType,
                'causer_id' => $resolvedCauserId,
                'subject_type' => $record->subject_type,
                'subject_id' => $record->subject_id,
                'action' => $action,
                'result' => $result,
                'request_id' => $enrichedMetadata['request_id'] ?? null,
                'occurred_at' => $enrichedMetadata['occurred_at'] ?? null,
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'metadata' => $enrichedMetadata,
            ]);
        } catch (\Throwable) {
            // Never let secondary audit sink I/O interrupt the primary transaction.
        }

        return $record;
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
