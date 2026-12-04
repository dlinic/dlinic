<?php

namespace Modules\Clinic\Observers;

use App\Models\Clinic;
use Modules\Clinic\Services\ClinicFeatureService;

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
        ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);

        $originalSlug = $clinic->getOriginal('slug');
        if (is_string($originalSlug) && $originalSlug !== '' && $originalSlug !== $clinic->slug) {
            ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $originalSlug);
        }
    }
}
