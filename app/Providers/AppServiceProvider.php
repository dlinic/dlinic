<?php

namespace App\Providers;

use App\Models\Clinic;
use App\Models\ClinicApp;
use App\Models\ClinicBilling;
use App\Models\ClinicFeature;
use App\Models\Package;
use App\Models\Specialty;
use App\Observers\ClinicAppObserver;
use App\Observers\ClinicBillingObserver;
use App\Observers\ClinicFeatureObserver;
use App\Observers\ClinicObserver;
use App\Observers\PackageObserver;
use App\Observers\SpecialtyObserver;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFour();

        // Register Model Observers for Cache Invalidation
        Clinic::observe(ClinicObserver::class);
        ClinicFeature::observe(ClinicFeatureObserver::class);
        ClinicApp::observe(ClinicAppObserver::class);
        ClinicBilling::observe(ClinicBillingObserver::class);
        Package::observe(PackageObserver::class);
        Specialty::observe(SpecialtyObserver::class);
    }
}
