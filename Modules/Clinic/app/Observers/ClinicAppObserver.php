<?php

namespace Modules\Clinic\Observers;

use Modules\Clinic\Models\ClinicApp;
use Illuminate\Support\Facades\Cache;

class ClinicAppObserver
{
    /**
     * Handle the ClinicApp "saved" event.
     */
    public function saved(ClinicApp $clinicApp): void
    {
        $this->clearCache($clinicApp);
    }

    /**
     * Handle the ClinicApp "deleted" event.
     */
    public function deleted(ClinicApp $clinicApp): void
    {
        $this->clearCache($clinicApp);
    }

    /**
     * Clear app config cache.
     */
    protected function clearCache(ClinicApp $clinicApp): void
    {
        $clinicId = $clinicApp->clinic_id;

        Cache::forget("api_clinic_app_config_{$clinicId}");

        $clinic = $clinicApp->clinic;
        if ($clinic && !empty($clinic->slug)) {
            Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
        }

        Cache::forget('admin_dashboard_stats_v5');
    }
}
