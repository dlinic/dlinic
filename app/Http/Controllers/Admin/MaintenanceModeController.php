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
        return view('admin.maintenance.index', $this->maintenanceModeService->configuration());
    }

    /**
     * Update maintenance mode configuration.
     */
    public function update(UpdateMaintenanceModeRequest $request): RedirectResponse
    {
        $modeActive = $request->has('mobile_maintenance_mode');
        $this->maintenanceModeService->update($request->validated(), $modeActive);

        $statusText = $modeActive ? 'تفعيل وضع الصيانة الشامل' : 'إيقاف وضع الصيانة وعودة التطبيق للعمل';

        return redirect()->route('admin.maintenance.index')
            ->with('success', "تم بنجاح {$statusText} لتطبيق الموبايل.");
    }
}
