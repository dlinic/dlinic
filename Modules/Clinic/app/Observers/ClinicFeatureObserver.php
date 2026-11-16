<?php

namespace Modules\Clinic\Observers;

use Modules\Clinic\Models\ClinicFeature;
use Illuminate\Support\Facades\Cache;

class ClinicFeatureObserver
{
    /**
     * Handle the ClinicFeature "saved" event.
     */
    public function saved(ClinicFeature $clinicFeature): void
    {
        $this->clearCache($clinicFeature);
    }

    /**
     * Handle the ClinicFeature "deleted" event.
     */
    public function deleted(ClinicFeature $clinicFeature): void
    {
        $this->clearCache($clinicFeature);
    }

    /**
     * Clear features and app config cache.
     */
    protected function clearCache(ClinicFeature $clinicFeature): void
    {
        $clinicId = $clinicFeature->clinic_id;

        Cache::forget("clinic_{$clinicId}_features_matrix");
        Cache::forget("clinic_{$clinicId}_active_features");
        Cache::forget("api_clinic_app_config_{$clinicId}");

        $clinic = $clinicFeature->clinic;
        if ($clinic && !empty($clinic->slug)) {
            Cache::forget("api_clinic_app_config_slug_{$clinic->slug}");
        }

        Cache::forget('admin_dashboard_stats_v5');
    }
}
