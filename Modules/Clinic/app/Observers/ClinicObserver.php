<?php

namespace Modules\Clinic\Observers;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\ClinicService;
use Modules\Clinic\Services\DoctorKycService;
use Modules\ClinicVideo\Services\ContentModerationService;
use Modules\Payment\Services\BillingService;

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
        \Illuminate\Support\Facades\Cache::forget(\App\Services\LandingPageService::CACHE_KEY_PAYLOAD); // the public landing page lists them
        ClinicService::forgetDropdownCaches();
        ClinicService::forgetExpiringContractsCache();
        BillingService::forgetExpiringSubscriptionsCache();
        TenantManager::forgetDistinctDatabasesCache();
        DoctorKycService::forgetStatsCache();
        ContentModerationService::forgetStatsCache();
        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        $originalSlug = $clinic->getOriginal('slug');
        if (is_string($originalSlug) && $originalSlug !== '' && $originalSlug !== $clinic->slug) {
            ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $originalSlug);
        }
    }
}
