<?php

namespace Modules\Clinic\Observers;

use App\Models\Clinic;
use Illuminate\Support\Facades\Cache;

class ClinicObserver
{
    /**
     * Handle the Clinic "saved" event (covers created and updated).
     */
    public function saved(Clinic $clinic): void
    {
        $this->clearCache($clinic);
    }

    /**
     * Handle the Clinic "deleted" event.
     */
    public function deleted(Clinic $clinic): void
    {
        $this->clearCache($clinic);
    }

    /**
     * Clear clinic caches.
     */
    protected function clearCache(Clinic $clinic): void
    {
        Cache::forget("clinic_{$clinic->id}_features_matrix");
        Cache::forget("clinic_{$clinic->id}_active_features");
        Cache::forget("api_clinic_app_config_{$clinic->id}");
        
        if (!empty($clinic->slug)) {
            Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
        }

        Cache::forget('admin_dashboard_stats_v5');
    }
}
