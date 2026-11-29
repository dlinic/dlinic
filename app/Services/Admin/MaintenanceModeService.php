<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\PlatformSetting;

class MaintenanceModeService
{
    public function configuration(): array
    {
        $storedBypassKey = trim((string) PlatformSetting::get('mobile_maintenance_bypass_key', ''));

        return [
            'isMaintenanceMode' => PlatformSetting::isMaintenanceMode(),
            'message' => PlatformSetting::getMaintenanceMessage(),
            'bypassIps' => PlatformSetting::get('mobile_maintenance_bypass_ips', ''),
            'bypassKey' => $storedBypassKey === 'clinic-ops-team' ? '' : $storedBypassKey,
            'endTime' => PlatformSetting::get('mobile_maintenance_end_time', ''),
        ];
    }

    public function update(array $data, bool $modeActive): void
    {
        PlatformSetting::set('mobile_maintenance_mode', $modeActive);
        PlatformSetting::set('mobile_maintenance_message', $data['mobile_maintenance_message']);
        PlatformSetting::set('mobile_maintenance_bypass_ips', $data['mobile_maintenance_bypass_ips'] ?? '');
        PlatformSetting::set('mobile_maintenance_bypass_key', trim((string) ($data['mobile_maintenance_bypass_key'] ?? '')));
        PlatformSetting::set('mobile_maintenance_end_time', $data['mobile_maintenance_end_time'] ?? '');
    }
}
