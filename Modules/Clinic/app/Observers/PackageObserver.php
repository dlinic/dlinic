<?php

namespace Modules\Clinic\Observers;

use Modules\Clinic\Models\Package;
use Modules\Clinic\Services\PackageService;

class PackageObserver
{
    /**
     * Handle the Package "saved" event.
     */
    public function saved(Package $package): void
    {
        $this->clearCache();
    }

    /**
     * Handle the Package "deleted" event.
     */
    public function deleted(Package $package): void
    {
        $this->clearCache();
    }

    /**
     * Clear package and dashboard caches.
     */
    protected function clearCache(): void
    {
        PackageService::forgetCaches();
        \Illuminate\Support\Facades\Cache::forget(\App\Services\LandingPageService::CACHE_KEY_PAYLOAD); // the public landing page lists them
    }
}
