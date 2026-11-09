<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PlatformSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MaintenanceModeController extends Controller
{
    /**
     * Display current global maintenance mode state and configuration.
     */
    public function index(): View
    {
        $isMaintenanceMode = PlatformSetting::isMaintenanceMode();
        $message = PlatformSetting::getMaintenanceMessage();
        $bypassIps = PlatformSetting::get('mobile_maintenance_bypass_ips', '');
        $bypassKey = PlatformSetting::get('mobile_maintenance_bypass_key', 'clinic-ops-team');
        $endTime = PlatformSetting::get('mobile_maintenance_end_time', '');

        return view('admin.maintenance.index', compact(
            'isMaintenanceMode',
            'message',
            'bypassIps',
            'bypassKey',
            'endTime'
        ));
    }

    /**
     * Update maintenance mode configuration.
     */
    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mobile_maintenance_mode'       => ['nullable', 'boolean'],
            'mobile_maintenance_message'    => ['required', 'string', 'max:1000'],
            'mobile_maintenance_bypass_ips' => ['nullable', 'string', 'max:500'],
            'mobile_maintenance_bypass_key' => ['nullable', 'string', 'max:100'],
            'mobile_maintenance_end_time'   => ['nullable', 'string', 'max:50'],
        ]);

        $modeActive = $request->has('mobile_maintenance_mode');

        PlatformSetting::set('mobile_maintenance_mode', $modeActive);
        PlatformSetting::set('mobile_maintenance_message', $validated['mobile_maintenance_message']);
        PlatformSetting::set('mobile_maintenance_bypass_ips', $validated['mobile_maintenance_bypass_ips'] ?? '');
        PlatformSetting::set('mobile_maintenance_bypass_key', $validated['mobile_maintenance_bypass_key'] ?? '');
        PlatformSetting::set('mobile_maintenance_end_time', $validated['mobile_maintenance_end_time'] ?? '');

        $statusText = $modeActive ? 'تفعيل وضع الصيانة الشامل' : 'إيقاف وضع الصيانة وعودة التطبيق للعمل';

        return redirect()->route('admin.maintenance.index')
            ->with('success', "تم بنجاح {$statusText} لتطبيق الموبايل.");
    }
}
