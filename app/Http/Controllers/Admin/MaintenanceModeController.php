<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateMaintenanceModeRequest;
use App\Http\Requests\Admin\UpdateTelescopeRetentionRequest;
use App\Services\Admin\MaintenanceModeService;
use App\Services\Admin\TelescopeRetentionService;
use App\Support\AdminAccess;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class MaintenanceModeController extends Controller
{
    public function __construct(private readonly MaintenanceModeService $maintenanceModeService, private readonly TelescopeRetentionService $telescopeRetentionService) {}
    /**
     * Display current global maintenance mode state and configuration.
     */
    public function index(): View
    {
        $configuration = $this->maintenanceModeService->configuration();
        // Never hand the raw bypass secret to the view; only whether one exists and a masked hint.
        $configuration['hasBypassKey'] = $configuration['bypassKey'] !== '';
        unset($configuration['bypassKey']);
        $configuration['canManageTelescopeRetention'] = AdminAccess::isRoot(auth('web')->user());
        if ($configuration['canManageTelescopeRetention']) {
            // Never render a stale enabled/disabled choice after another worker
            // changed the policy; submitting stale state could re-enable cleanup.
            try {
                $configuration['telescopeRetention'] = $this->telescopeRetentionService->configuration(true);
                $configuration['telescopeRetentionRevision'] = $this->telescopeRetentionService->revision($configuration['telescopeRetention']);
                $configuration['telescopeRetentionUnavailable'] = false;
            } catch (QueryException) {
                // Keep the existing maintenance controls usable, but do not
                // offer a potentially misleading or unsafe retention form.
                $configuration['telescopeRetentionUnavailable'] = true;
            }
        }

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

    public function updateTelescopeRetention(UpdateTelescopeRetentionRequest $request): RedirectResponse
    {
        $this->telescopeRetentionService->update(
            $request->boolean('telescope_retention_enabled'),
            (int) $request->validated('telescope_retention_days'),
            $request->validated('telescope_retention_revision')
        );

        return redirect()->route('admin.maintenance.index')->with('success', __('admin.maintenance.telescope_saved'));
    }
}
