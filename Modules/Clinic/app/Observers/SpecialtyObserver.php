<?php

namespace Modules\Clinic\Observers;

use Modules\Clinic\Models\Specialty;
use Illuminate\Support\Facades\Cache;

class SpecialtyObserver
{
    /**
     * Handle the Specialty "saved" event.
     */
    public function saved(Specialty $specialty): void
    {
        Cache::forget('all_active_specialties');
        \Illuminate\Support\Facades\Cache::forget(\App\Services\LandingPageService::CACHE_KEY_PAYLOAD); // the public landing page lists them
    }

    /**
     * Handle the Specialty "deleted" event.
     */
    public function deleted(Specialty $specialty): void
    {
        Cache::forget('all_active_specialties');
        \Illuminate\Support\Facades\Cache::forget(\App\Services\LandingPageService::CACHE_KEY_PAYLOAD); // the public landing page lists them
    }
}
