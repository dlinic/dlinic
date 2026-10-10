<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Support\Facades\Route;
use Illuminate\Foundation\Configuration\Middleware;

if (! function_exists('module_path')) {
    function module_path(string $name, string $path = ''): string
    {
        $base = base_path('Modules/' . $name);
        try {
            if (function_exists('app') && app()->bound('modules')) {
                $module = app('modules')->find($name);
                if ($module) {
                    $base = $module->getPath();
                }
            }
        } catch (\Throwable $e) {}

        return $base . ($path ? DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR) : '');
    }
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            \Illuminate\Support\Facades\Broadcast::routes(['middleware' => ['web', 'auth:sanctum']]);
            require __DIR__.'/../routes/channels.php';
            Route::middleware('web')
                ->group(base_path('routes/mobile.php'));
            Route::middleware('web')
                ->group(base_path('routes/dlinic.php'));

            // Explicitly mount module API routes to guarantee availability across all runtimes
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Auth/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Clinic/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Appointment/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Payment/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Chat/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/VideoCall/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/ClinicVideo/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Patient/routes/api.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('Modules/Notification/routes/api.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Register IdentifyTenant to run on every request (global)
        $middleware->append(\App\Http\Middleware\IdentifyTenant::class);

        $middleware->alias([
            'localize'                => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            'localizationRedirect'    => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect'   => \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            'localeCookieRedirect'    => \Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect::class,
            'localeViewPath'          => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
            'ensure.clinic.token'     => \App\Http\Middleware\EnsureTokenMatchesClinicWorkspace::class,
            'ensure.doctor'           => \App\Http\Middleware\EnsureUserIsDoctor::class,
            'staff.permission'        => \App\Http\Middleware\CheckStaffPermission::class,
            'identify.tenant'         => \App\Http\Middleware\IdentifyTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->withProviders([
        App\Providers\AuthServiceProvider::class,
    ])
    ->create();
