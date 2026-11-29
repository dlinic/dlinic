<?php

namespace Modules\Clinic\Observers;

use Modules\Clinic\Models\ClinicApp;
use Modules\Clinic\Services\ClinicFeatureService;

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
        $clinicId = (int) $clinicApp->clinic_id;
        $slug = $clinicApp->clinic?->slug;

        ClinicFeatureService::forgetClinicCaches($clinicId, $slug);
    }
}
