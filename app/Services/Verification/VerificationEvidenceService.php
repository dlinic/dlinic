<?php

namespace App\Services\Verification;

use App\Services\ActivityLogService;
use Illuminate\Support\Str;

class VerificationEvidenceService
{
    public function __construct(protected ?ActivityLogService $activity = null)
    {
        $this->activity ??= app(ActivityLogService::class);
    }

    public function record(array $event): array
    {
        $safe = $this->redact($event);
        $safe['run_id'] ??= (string) Str::uuid();
        $safe['recorded_at'] ??= now()->toIso8601String();
        if (! empty($safe['action'])) {
            $this->activity->log(
                isset($safe['clinic_id']) ? (int) $safe['clinic_id'] : null,
                (string) $safe['action'],
                (string) ($safe['description'] ?? 'Verification event'),
                null,
                $safe['actor_type'] ?? null,
                isset($safe['actor_id']) ? (int) $safe['actor_id'] : null,
                $safe['result'] ?? null,
                $safe['metadata'] ?? []
            );
        }
        return $safe;
    }

    public function redact(array $payload): array
    {
        $blocked = ['password', 'password_confirmation', 'otp', 'otp_code', 'token', 'access_token', 'bearer', 'authorization', 'qr_token', 'recovery_url', 'reset_token'];
        $walk = function (mixed $value) use (&$walk, $blocked): mixed {
            if (! is_array($value)) return $value;
            $result = [];
            foreach ($value as $key => $item) {
                $keyString = strtolower((string) $key);
                $result[$key] = in_array($keyString, $blocked, true) || Str::contains($keyString, ['password', 'otp', 'token'])
                    ? '[REDACTED]' : $walk($item);
            }
            return $result;
        };
        return $walk($payload);
    }
}
