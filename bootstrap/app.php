<?php

use App\Http\Resources\Api\ApiResponse;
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

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Mobile JS translations as one cacheable script: no session, cookies or auth needed.
            // Uptime monitor: no session or cookies, so a check every minute writes nothing.
            Route::get('/health', \App\Http\Controllers\HealthCheckController::class)
                ->middleware('throttle:60,1')
                ->name('health');
            Route::get('/mobile-i18n/{locale}', [\App\Http\Controllers\Mobile\MobileTranslationsController::class, 'show'])
                ->where('locale', '[a-z]{2}')
                ->name('mobile.i18n');
            Route::middleware(['web', 'central.only', \App\Http\Middleware\SetMobileLocale::class, \App\Http\Middleware\EnsureClinicIsActive::class, \App\Http\Middleware\EnforceTrialRestrictions::class])
                ->group(base_path('routes/mobile.php'));
            Route::middleware(['web', 'central.only', \App\Http\Middleware\SetMobileLocale::class, \App\Http\Middleware\EnsureClinicIsActive::class, \App\Http\Middleware\EnforceTrialRestrictions::class])
                ->group(base_path('routes/dlinic.php'));

        }
    )
    // Live channels (chat, inbox, video calls, admin alerts). Loaded on boot, not inside the
    // routes "then" above: with cached routes that block never runs, every channel rule went
    // missing and each private channel was refused (403).
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['middleware' => ['web', 'auth:sanctum']])
    ->withCommands([
        __DIR__.'/../app/Console/Commands',
        \App\Console\Commands\ReconcilePendingPaymentsCommand::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\ProtectClinicRequestWrites::class);

        // Trust the reverse proxy / tunnel in front of the app when explicitly
        // configured (Cloudflare, Cloudflare Tunnel, load balancer). This keeps
        // generated redirects on HTTPS and preserves the client IP.
        // The list itself is read from config('app.trusted_proxies') in AppServiceProvider::boot,
        // so it keeps working after `config:cache` (env() is empty then).

        // NativePHP raw-body normalization must stay global so CSRF / validation see parsed input.
        $middleware->append(\App\Http\Middleware\NormalizeNativeRequestBody::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        // The migration write-lock only inspects method + path (locale-aware) and needs no session,
        // so it stays global and keeps rejecting writes to every URL (including unmatched ones).
        $middleware->append(\App\Http\Middleware\RejectWritesDuringMigration::class);

        // Tenancy + platform policies run inside the web/api groups (not globally) so that, on web
        // requests, EncryptCookies/StartSession have already run and auth('web')->user() is visible
        // (super-admin central bypass, maintenance bypass). Every route (including module routes,
        // mobile/dlinic routes and broadcasting auth) is registered under 'web' or 'api'.
        $tenantStack = [
            // Must precede IdentifyTenant: a clinic's own app switches this request to its clinic.
            \App\Http\Middleware\ApplyWhiteLabelAppContext::class,
            \App\Http\Middleware\IdentifyTenant::class,
            \App\Http\Middleware\EnforceMobilePlatformPolicies::class,
        ];
        $middleware->web(append: [\App\Http\Middleware\EnsureUserSession::class, \App\Http\Middleware\EnsureAdminSession::class, ...$tenantStack]);
        // A suspended clinic is stopped on the API too, not only on the app's screens.
        $middleware->api(prepend: [\App\Http\Middleware\SetApiLocale::class], append: [...$tenantStack, \App\Http\Middleware\EnsureClinicIsActive::class, \App\Http\Middleware\EnforceTrialRestrictions::class]);

        // Tenant resolution (and the platform maintenance gate, as before) must run right
        // after the session starts and before authentication, throttling and implicit route-model
        // binding (which query tenant databases).
        $middleware->appendToPriorityList(\Illuminate\Session\Middleware\StartSession::class, \App\Http\Middleware\IdentifyTenant::class);
        $middleware->appendToPriorityList(\Illuminate\Session\Middleware\StartSession::class, \App\Http\Middleware\BlockClinicSubdomainOnCentralRoutes::class);
        $middleware->prependToPriorityList(\Illuminate\Auth\Middleware\Authenticate::class, \App\Http\Middleware\BlockClinicSubdomainOnCentralRoutes::class);
        $middleware->appendToPriorityList(\App\Http\Middleware\IdentifyTenant::class, \App\Http\Middleware\EnforceMobilePlatformPolicies::class);
        $middleware->prependToPriorityList(\App\Http\Middleware\IdentifyTenant::class, \App\Http\Middleware\ApplyWhiteLabelAppContext::class);
        $middleware->encryptCookies(except: [
            'myclinic_preferences_configured',
            'myclinic_has_seen_onboarding',
            'myclinic_theme_mode',
            'myclinic_locale',
            'mobile_locale',
            'active_clinic_id',
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request) {
            if ($request->routeIs('clinic.*')) {
                return route('clinic.login');
            }

            return route($request->routeIs('admin.*') ? 'admin.login' : 'login');
        });

        $middleware->redirectUsersTo(function (\Illuminate\Http\Request $request) {
            if ($request->routeIs('clinic.*') && auth('clinic_web')->check()) {
                return route('clinic.dashboard');
            }

            $user = $request->user('web');
            if ($user && $user->isSuperAdmin() && $request->routeIs('admin.*')) {
                return route('admin.dashboard');
            }

            return route('dashboard');
        });

        $middleware->alias([
            'localize' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRoutes::class,
            'localizationRedirect' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationRedirectFilter::class,
            'localeSessionRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleSessionRedirect::class,
            'localeCookieRedirect' => \Mcamara\LaravelLocalization\Middleware\LocaleCookieRedirect::class,
            'localeViewPath' => \Mcamara\LaravelLocalization\Middleware\LaravelLocalizationViewPath::class,
            'ensure.clinic.token' => \App\Http\Middleware\EnsureTokenMatchesClinicWorkspace::class,
            'ensure.doctor' => \App\Http\Middleware\EnsureUserIsDoctor::class,
            'staff.permission' => \App\Http\Middleware\CheckStaffPermission::class,
            'medical.access' => \App\Http\Middleware\LogMedicalAccess::class,
            'deprecated' => \App\Http\Middleware\MarkDeprecatedRoute::class,
            'identify.tenant' => \App\Http\Middleware\IdentifyTenant::class,
            'ensure.clinic.active' => \App\Http\Middleware\EnsureClinicIsActive::class,
            'clinic.feature' => \App\Http\Middleware\EnsureClinicFeatureEnabled::class,
            'clinic.subdomain' => \App\Http\Middleware\ResolveClinicSubdomain::class,
            'clinic.web.auth' => \App\Http\Middleware\EnsureClinicWebAccess::class,
            'central.only' => \App\Http\Middleware\BlockClinicSubdomainOnCentralRoutes::class,
            'super.admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            'admin.permission' => \App\Http\Middleware\EnsureAdminPermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash([
            'national_id',
            'api_key',
            'hmac_secret',
            'sandbox_api_key',
            'sandbox_hmac_secret',
            'production_api_key',
            'production_hmac_secret',
            'secret_key',
            'client_secret',
            'access_token',
            'refresh_token',
            'webhook_secret',
            'sandbox_secret_key',
            'sandbox_public_key',
            'production_secret_key',
            'production_public_key',
        ]);

        $exceptions->render(function (\Throwable $e, \Illuminate\Http\Request $request) {
            // 1. API or JSON requests: return clean, structured JSON without dumping stack traces
            if ($request->is('api/*') || $request->expectsJson()) {
                if ($e instanceof \Illuminate\Http\Exceptions\HttpResponseException) {
                    return $e->getResponse();
                }
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return ApiResponse::error(422, 'بيانات الطلب غير صالحة.', 'VALIDATION_ERROR', $e->errors());
                }
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return ApiResponse::error(401, 'يرجى تسجيل الدخول للمتابعة.', 'AUTHENTICATION_REQUIRED');
                }
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return ApiResponse::error(404, 'العنصر المطلوب غير موجود.', 'NOT_FOUND');
                }

                $status = ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface)
                    ? $e->getStatusCode()
                    : 500;

                return ApiResponse::error($status,
                    config('app.debug') && ! app()->environment('production')
                        ? $e->getMessage()
                        : 'عذراً، حدث خطأ في معالجة الطلب. يرجى المحاولة لاحقاً.');
            }

            // 2. Mobile routes (/mobile/*): protect users from raw server exceptions
            if ($request->is('mobile/*')) {
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return null;
                }

                \Illuminate\Support\Facades\Log::error('[MobileException] '.$e->getMessage(), [
                    // The path only: query strings can carry tokens and must not reach the log.
                    'url' => $request->url(),
                    'trace' => $e->getTraceAsString(),
                ]);

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->view('mobile.errors.404', [], 404);
                }

                if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface || $e instanceof \Illuminate\Auth\AuthenticationException || $e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    $status = method_exists($e, 'getStatusCode') ? $e->getStatusCode() : ($e instanceof \Illuminate\Auth\AuthenticationException ? 401 : 403);

                    // 401 Unauthorized: Redirect to login with friendly message
                    if ($status === 401) {
                        if ($request->expectsJson() || $request->ajax()) {
                            return response()->json([
                                'success' => false,
                                'message' => $e->getMessage() ?: 'يجب تسجيل الدخول للمتابعة.',
                            ], 401);
                        }

                        return redirect()->route('mobile.login', [
                            'return_to' => $request->fullUrl(),
                        ])->with('warning', $e->getMessage() ?: 'يرجى تسجيل الدخول أولاً للمتابعة.');
                    }

                    // 403 Forbidden: Render friendly access restricted screen
                    if ($status === 403) {
                        if ($request->expectsJson() || $request->ajax()) {
                            return response()->json([
                                'success' => false,
                                'message' => $e->getMessage() ?: 'غير مصرح بالوصول إلى هذا المحتوى.',
                            ], 403);
                        }

                        return response()->view('mobile.errors.403', [
                            'exception' => $e,
                            'message' => $e->getMessage() ?: 'غير مصرح بالوصول إلى هذه الصفحة أو العيادة.',
                        ], 403);
                    }

                    // 419 Page Expired / CSRF Token Mismatch
                    if ($status === 419 || $e instanceof \Illuminate\Session\TokenMismatchException) {
                        if ($request->expectsJson() || $request->ajax()) {
                            return response()->json([
                                'success' => false,
                                'message' => 'انتهت صلاحية الجلسة، يرجى إعادة المحاولة.',
                            ], 419);
                        }

                        return redirect()->route('mobile.login')->with('warning', 'انتهت صلاحية الجلسة، يرجى تسجيل الدخول مجدداً.');
                    }

                    // 404 Not Found
                    if ($status === 404) {
                        return response()->view('mobile.errors.404', [], 404);
                    }

                    if ($status < 500) {
                        if ($request->expectsJson() || $request->ajax()) {
                            return response()->json([
                                'success' => false,
                                'message' => $e->getMessage() ?: 'تعذر استكمال الطلب.',
                            ], $status);
                        }

                        return redirect()->route('mobile.home')->with('warning', $e->getMessage() ?: 'تعذر استكمال الطلب المطلوب.');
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

$storagePath = env('LARAVEL_STORAGE_PATH')
    ?: getenv('LARAVEL_STORAGE_PATH')
    ?: ($_SERVER['LARAVEL_STORAGE_PATH'] ?? null);

if (empty($storagePath) || ! is_dir($storagePath)) {
    $fallbackStorage = dirname(__DIR__, 2).'/persisted_data/storage';
    if (is_dir($fallbackStorage)) {
        $storagePath = $fallbackStorage;
    }
}

if (! empty($storagePath) && is_dir($storagePath)) {
    $app->useStoragePath($storagePath);
}

return $app;
