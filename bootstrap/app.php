<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

if (! function_exists('module_path')) {
    function module_path(string $name, string $path = ''): string
    {
        $base = base_path('Modules/'.$name);
        try {
            if (function_exists('app') && app()->bound('modules')) {
                $module = app('modules')->find($name);
                if ($module) {
                    $base = $module->getPath();
                }
            }
        } catch (\Throwable $e) {
        }

        return $base.($path ? DIRECTORY_SEPARATOR.ltrim($path, DIRECTORY_SEPARATOR) : '');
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

        $middleware->encryptCookies(except: [
            'myclinic_preferences_configured',
            'myclinic_has_seen_onboarding',
            'myclinic_theme_mode',
            'myclinic_locale',
            'active_clinic_id',
        ]);

        $middleware->alias([
            'localize' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            'localizationRedirect' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            'localeCookieRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect::class,
            'localeViewPath' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
            'ensure.clinic.token' => \App\Http\Middleware\EnsureTokenMatchesClinicWorkspace::class,
            'ensure.doctor' => \App\Http\Middleware\EnsureUserIsDoctor::class,
            'staff.permission' => \App\Http\Middleware\CheckStaffPermission::class,
            'identify.tenant' => \App\Http\Middleware\IdentifyTenant::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            // 1. API or JSON requests: return clean, structured JSON without dumping stack traces
            if ($request->is('api/*') || $request->expectsJson()) {
                if ($e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                    return $e->getResponse();
                }
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return null; // Laravel default validation handler is already properly formatted
                }
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'يرجى تسجيل الدخول للمتابعة.',
                    ], 401);
                }
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'العنصر المطلوب غير موجود.',
                    ], 404);
                }

                $status = ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface)
                    ? $e->getStatusCode()
                    : 500;

                return response()->json([
                    'success' => false,
                    'message' => config('app.debug') && ! app()->environment('production')
                        ? $e->getMessage()
                        : 'عذراً، حدث خطأ في معالجة الطلب. يرجى المحاولة لاحقاً.',
                ], $status);
            }

            // 2. Mobile routes (/mobile/*): protect users from raw server exceptions
            if ($request->is('mobile/*')) {
                \Illuminate\Support\Facades\Log::error('[MobileException] '.$e->getMessage(), [
                    'url' => $request->fullUrl(),
                    'trace' => $e->getTraceAsString(),
                ]);

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->view('mobile.errors.404', [], 404);
                }

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                    $status = $e->getStatusCode();
                    if ($status < 500) {
                        return response()->view('mobile.errors.500', [
                            'exception' => $e,
                        ], $status);
                    }
                }

                // If exception occurs on logout or auth entry points, safely redirect
                if ($request->is('mobile/logout') || $request->is('mobile/auth-welcome')) {
                    return redirect()->route('mobile.auth-welcome');
                }

                return response()->view('mobile.errors.500', [
                    'exception' => $e,
                ], 500);
            }
        });
    })
    ->withProviders([
        App\Providers\AuthServiceProvider::class,
    ])
    ->create();
