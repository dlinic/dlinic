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

        \Illuminate\Support\Facades\Event::listen(\Illuminate\Auth\Events\Login::class, function ($event) {
            if ($event->guard === 'web' && $event->user instanceof \App\Models\User) {
                \App\Support\UserSessionSecurity::bind($event->user, request());
            }
        });
        foreach ([\Illuminate\Auth\Events\Logout::class, \Illuminate\Auth\Events\CurrentDeviceLogout::class] as $eventClass) {
            \Illuminate\Support\Facades\Event::listen($eventClass, function ($event) {
                if ($event->guard === 'web' && $event->user instanceof \App\Models\User) {
                    \App\Support\UserSessionSecurity::revokeCurrent($event->user, request());
                }
            });
        }

        \Laravel\Sanctum\Sanctum::usePersonalAccessTokenModel(\App\Models\PersonalAccessToken::class);
    }
}
