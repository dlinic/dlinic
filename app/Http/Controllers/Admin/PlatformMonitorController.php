<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicApp;
use App\Http\Requests\Admin\UpdateClinicAppModeRequest;
use App\Services\Admin\PlatformMonitorService;

class PlatformMonitorController extends Controller
{
    public function __construct(private readonly PlatformMonitorService $platformMonitorService) {}

    public function devices()
    {
        return view('admin.platform-monitor.devices', $this->platformMonitorService->devices());
    }

    public function telehealth()
    {
        return view('admin.platform-monitor.telehealth', $this->platformMonitorService->telehealth());
    }

    public function updateMode(UpdateClinicAppModeRequest $request, ClinicApp $clinicApp)
    {
        $this->platformMonitorService->updateMode($clinicApp, $request->validated()['app_mode']);

        return back()->with('success', __('admin.messages.app_mode_updated'));
    }

    public function modes()
    {
        $clinics = $this->platformMonitorService->modes();

        return view('admin.platform-monitor.modes', compact('clinics'));
    }
}
