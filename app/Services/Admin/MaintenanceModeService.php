<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\PlatformSetting;
use App\Services\ActivityLogService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class MaintenanceModeService
{
    public function __construct(
        private readonly ?ActivityLogService $activityLogService = null,
    ) {}

    public function configuration(): array
    {
        $storedBypassKey = trim((string) PlatformSetting::get('mobile_maintenance_bypass_key', ''));

        return [
            'isMaintenanceMode' => PlatformSetting::isMaintenanceMode(),
            'message' => PlatformSetting::getMaintenanceMessage(),
            'bypassIps' => PlatformSetting::get('mobile_maintenance_bypass_ips', ''),
            'bypassKey' => $storedBypassKey === 'clinic-ops-team' ? '' : $storedBypassKey,
            // Only a masked form of the key may be rendered in HTML.
            'maskedBypassKey' => ($storedBypassKey === '' || $storedBypassKey === 'clinic-ops-team')
                ? ''
                : str_repeat('•', 8).mb_substr($storedBypassKey, -4),
            'endTime' => PlatformSetting::get('mobile_maintenance_end_time', ''),
            'endsAt' => PlatformSetting::get('mobile_maintenance_ends_at', ''),
            'isWriteLocked' => PlatformSetting::isWriteLocked(),
        ];
    }

    public function update(array $data, bool $modeActive): void
    {
        $beforeConfig = $this->configuration();
        $beforeSnapshot = [
            'mobile_maintenance_mode' => $beforeConfig['isMaintenanceMode'],
            'mobile_maintenance_message' => $beforeConfig['message'],
            'mobile_maintenance_bypass_ips' => $beforeConfig['bypassIps'],
            'has_bypass_key' => $beforeConfig['bypassKey'] !== '',
            'mobile_maintenance_end_time' => $beforeConfig['endTime'],
            'mobile_maintenance_ends_at' => $beforeConfig['endsAt'],
        ];

        $newBypassKey = trim((string) ($data['mobile_maintenance_bypass_key'] ?? ''));
        // The admin form never receives the stored key (it is masked), so an empty field from the
        // form means "keep the current key" unless the admin explicitly ticked "clear".
        if ($newBypassKey === ''
            && filter_var($data['keep_existing_bypass_key'] ?? false, FILTER_VALIDATE_BOOLEAN)
            && ! filter_var($data['clear_bypass_key'] ?? false, FILTER_VALIDATE_BOOLEAN)) {
            $newBypassKey = $beforeConfig['bypassKey'];
        }
        $newEndTime = (string) ($data['mobile_maintenance_end_time'] ?? '');
        $newEndsAt = $this->resolveEndsAt($data['mobile_maintenance_ends_at'] ?? null, $newEndTime);

        $conn = (new PlatformSetting())->getConnectionName();
        DB::connection($conn)->transaction(function () use ($data, $modeActive, $newBypassKey, $newEndTime, $newEndsAt): void {
            PlatformSetting::set('mobile_maintenance_mode', $modeActive);
            PlatformSetting::set('mobile_maintenance_message', $data['mobile_maintenance_message']);
            PlatformSetting::set('mobile_maintenance_bypass_ips', $data['mobile_maintenance_bypass_ips'] ?? '');
            PlatformSetting::set('mobile_maintenance_bypass_key', $newBypassKey);
            PlatformSetting::set('mobile_maintenance_end_time', $newEndTime);
            PlatformSetting::set('mobile_maintenance_ends_at', $newEndsAt);
        });

        $afterSnapshot = [
            'mobile_maintenance_mode' => $modeActive,
            'mobile_maintenance_message' => $data['mobile_maintenance_message'],
            'mobile_maintenance_bypass_ips' => $data['mobile_maintenance_bypass_ips'] ?? '',
            'has_bypass_key' => $newBypassKey !== '',
            'mobile_maintenance_end_time' => $newEndTime,
            'mobile_maintenance_ends_at' => $newEndsAt,
        ];

        ($this->activityLogService ?? app(ActivityLogService::class))->log(
            clinicId: null,
            action: 'platform.maintenance.updated',
            description: $modeActive ? 'Platform maintenance mode enabled' : 'Platform maintenance mode updated/disabled',
            causerType: auth()->check() ? get_class(auth()->user()) : null,
            causerId: auth()->id(),
            result: 'success',
            metadata: [
                'mode_active' => $modeActive,
                'ends_at' => $newEndsAt !== '' ? $newEndsAt : null,
            ],
            oldValues: $beforeSnapshot,
            newValues: $afterSnapshot,
        );
    }

    private function resolveEndsAt(mixed $explicitEndsAt, string $displayEndTime): string
    {
        $rawExplicit = trim((string) ($explicitEndsAt ?? ''));
        if ($rawExplicit !== '') {
            return Carbon::parse($rawExplicit)->toIso8601String();
        }

        $trimmedDisplay = trim($displayEndTime);
        if ($trimmedDisplay !== '' && preg_match('/\d{4}-\d{2}-\d{2}/', $trimmedDisplay) === 1) {
            try {
                return Carbon::parse($trimmedDisplay)->toIso8601String();
            } catch (\Throwable) {
                return '';
            }
        }

        return '';
    }
}
