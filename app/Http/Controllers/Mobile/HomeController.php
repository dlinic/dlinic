<?php

declare(strict_types=1);

namespace App\Http\Controllers\Mobile;

use App\Http\Controllers\Controller;
use App\Services\Mobile\HomeService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(
        protected HomeService $homeService
    ) {}

    /**
     * Display the dynamic mobile patient home screen.
     */
    public function index(Request $request): View|\Illuminate\Http\RedirectResponse
    {
        // 1. Global Maintenance Mode Gate
        if (\Illuminate\Support\Facades\Schema::hasTable('platform_settings')) {
            if (\App\Models\PlatformSetting::isMaintenanceMode() && ! \App\Models\PlatformSetting::isBypassed($request)) {
                return view('mobile.maintenance', [
                    'maintenanceMessage' => \App\Models\PlatformSetting::getMaintenanceMessage(),
                    'endTime'            => \App\Models\PlatformSetting::get('mobile_maintenance_end_time'),
                ]);
            }
        }

        $appMode = config('clinicapps.app_mode', 'aggregator');
        if ($appMode === 'aggregator') {
            $activeClinicId = $request->query('clinic_id')
                ?? session('active_clinic_id')
                ?? $request->cookie('active_clinic_id');

            if (! $activeClinicId && auth('patient')->check()) {
                $user = auth('patient')->user();
                $activeClinicId = ($user instanceof \App\Models\Patient) ? $user->clinic_id : null;
            }

            if (! $activeClinicId) {
                return redirect()->route('mobile.workspaces');
            }
        }

        $homeData = $this->homeService->getHomeData($request);

        return view('mobile.home', $homeData);
    }
}
