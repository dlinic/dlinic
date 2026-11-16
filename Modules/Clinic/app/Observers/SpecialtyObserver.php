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
    }

    /**
     * Handle the Specialty "deleted" event.
     */
    public function deleted(Specialty $specialty): void
    {
        Cache::forget('all_active_specialties');
    }
}
