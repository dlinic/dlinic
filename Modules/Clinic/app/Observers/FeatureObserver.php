<?php

declare(strict_types=1);

namespace Modules\Clinic\Observers;

use App\Models\Clinic;
use Modules\Clinic\Models\Feature;
use Modules\Clinic\Services\ClinicFeatureService;
use Modules\Clinic\Services\FeatureService;

class FeatureObserver
{
    /**
     * Handle the Feature "saved" event.
     */
    public function saved(Feature $feature): void
    {
        $this->clearCache();
    }

    /**
     * Handle the Feature "deleted" event.
     */
    public function deleted(Feature $feature): void
    {
        $this->clearCache();
    }

    /**
     * Clear feature catalog caches and per-clinic feature/app config caches.
     */
    protected function clearCache(): void
    {
        FeatureService::forgetCaches();

        try {
            Clinic::query()->select(['id', 'slug'])->chunkById(100, static function ($clinics): void {
                foreach ($clinics as $clinic) {
                    ClinicFeatureService::forgetClinicCaches((int) $clinic->id, $clinic->slug);
                }
            });
        } catch (\Throwable) {
            // Non-blocking if clinics table is not migrated yet during CLI/setup.
        }
    }
}
