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
        $slug = $clinicApp->relationLoaded('clinic')
            ? $clinicApp->clinic?->slug
            : ($clinicId > 0 ? \App\Models\Clinic::whereKey($clinicId)->value('slug') : null);

        ClinicFeatureService::forgetClinicCaches($clinicId, $slug);

        // The clinic app's identity (version, store links, status) is cached for the running apps:
        // drop it, under the current and the previous package / bundle id, so updates show at once.
        if ($slug) {
            $identifiers = array_filter(array_unique([
                (string) $clinicApp->android_package_name,
                (string) $clinicApp->ios_bundle_id,
                (string) $clinicApp->getOriginal('android_package_name'),
                (string) $clinicApp->getOriginal('ios_bundle_id'),
            ]));
            foreach ($identifiers as $identifier) {
                \App\Services\Mobile\WhiteLabelAppResolver::forget($identifier, (string) $slug);
            }
        }
    }
}
