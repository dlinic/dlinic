<?php
namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        \Modules\Appointment\Models\Appointment::class => \Modules\Appointment\Policies\AppointmentPolicy::class,
        \Modules\Appointment\Models\Schedule::class => \Modules\Appointment\Policies\SchedulePolicy::class,
        \Modules\Clinic\Models\ClinicStaff::class => \Modules\Clinic\Policies\ClinicStaffPolicy::class,
        \Modules\Patient\Models\Patient::class => \Modules\Patient\Policies\PatientPolicy::class,
    ];
    /**
     * Register any authentication / authorization services.
     */

    public function boot(): void
    {
        $this->registerPolicies();
        auth()->shouldUse('web');

        \Laravel\Sanctum\Sanctum::usePersonalAccessTokenModel(\App\Models\PersonalAccessToken::class);
    }
}
