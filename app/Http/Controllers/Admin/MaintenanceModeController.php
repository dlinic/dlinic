<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMaintenanceModeRequest;
use App\Services\Admin\MaintenanceModeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MaintenanceModeController extends Controller
{
    public function __construct(private readonly MaintenanceModeService $maintenanceModeService) {}
    /**
     * Display current global maintenance mode state and configuration.
     */
    public function index(): View
    {
        $configuration = $this->maintenanceModeService->configuration();
        // Never hand the raw bypass secret to the view; only whether one exists and a masked hint.
        $configuration['hasBypassKey'] = $configuration['bypassKey'] !== '';
        unset($configuration['bypassKey']);

        return view('admin.maintenance.index', $configuration);
    }

    /**
     * Update maintenance mode configuration.
     */
    public function update(UpdateMaintenanceModeRequest $request): RedirectResponse
    {
        $modeActive = $request->boolean('mobile_maintenance_mode');
        $this->maintenanceModeService->update($request->validated(), $modeActive);

        $statusMessage = $modeActive ? __('admin.messages.maintenance_enabled') : __('admin.messages.maintenance_disabled');

        return redirect()->route('admin.maintenance.index')
            ->with('success', $statusMessage);
    }
}
