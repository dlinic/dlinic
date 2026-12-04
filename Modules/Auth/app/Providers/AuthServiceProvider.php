<?php

namespace Modules\Auth\Providers;

use Nwidart\Modules\Support\ModuleServiceProvider;
use Illuminate\Console\Scheduling\Schedule;

class AuthServiceProvider extends ModuleServiceProvider
{
    /**
     * Register module services.
     *
     * Laravel 12 returns a constructor parameter's default value instead of
     * auto-resolving an optional class dependency when no explicit binding
     * exists. UnifiedAuthService declares `?OtpSenderService $otpSenderService
     * = null`, so without these bindings OTP delivery silently became a no-op.
     */
    public function register(): void
    {
        parent::register();

        $this->app->singleton(\Modules\Auth\Services\OtpSenderService::class, function ($app) {
            // Honor explicit legacy bindings/instances (integration points and
            // tests still mock the App\Services\OtpSenderService name).
            if ($app->bound(\App\Services\OtpSenderService::class)) {
                $legacy = $app->make(\App\Services\OtpSenderService::class);

                if ($legacy instanceof \Modules\Auth\Services\OtpSenderService) {
                    return $legacy;
                }
            }

            return new \Modules\Auth\Services\OtpSenderService();
        });
    }

    /**
     * The name of the module.
     */
    protected string $name = 'Auth';

    /**
     * The lowercase version of the module name.
     */
    protected string $nameLower = 'auth';

    /**
     * Command classes to register.
     *
     * @var string[]
     */
    // protected array $commands = [];

    /**
     * Provider classes to register.
     *
     * @var string[]
     */
    protected array $providers = [
        EventServiceProvider::class,
        RouteServiceProvider::class,
    ];

    /**
     * Define module schedules.
     * 
     * @param $schedule
     */
    // protected function configureSchedules(Schedule $schedule): void
    // {
    //     $schedule->command('inspire')->hourly();
    // }
}
