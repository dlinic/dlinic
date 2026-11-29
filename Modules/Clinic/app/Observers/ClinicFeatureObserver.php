<?php

namespace Modules\Clinic\Observers;

use Modules\Clinic\Models\ClinicFeature;
use Modules\Clinic\Services\ClinicFeatureService;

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
        $clinicId = (int) $clinicFeature->clinic_id;
        $slug = $clinicFeature->clinic?->slug;

        ClinicFeatureService::forgetClinicCaches($clinicId, $slug);
    }
}
