<?php

namespace App\Providers;

use App\Models\Clinic;
use App\Models\ClinicApp as LegacyClinicApp;
use App\Models\ClinicBilling as LegacyClinicBilling;
use App\Models\ClinicFeature as LegacyClinicFeature;
use App\Models\Feature as LegacyFeature;
use App\Models\Package as LegacyPackage;
use App\Models\Specialty as LegacySpecialty;
use App\Services\Admin\ClinicFeatureService;
use App\Services\Tenancy\TenantManager;
use App\Support\PhoneNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Mcamara\LaravelLocalization\Traits\LoadsTranslatedCachedRoutes;
use Modules\Clinic\Models\ClinicApp as ModularClinicApp;
use Modules\Clinic\Models\ClinicFeature as ModularClinicFeature;
use Modules\Clinic\Models\Feature as ModularFeature;
use Modules\Clinic\Models\Package as ModularPackage;
use Modules\Clinic\Models\Specialty as ModularSpecialty;
use Modules\Clinic\Observers\ClinicAppObserver;
use Modules\Clinic\Observers\ClinicFeatureObserver;
use Modules\Clinic\Observers\ClinicObserver;
use Modules\Clinic\Observers\FeatureObserver;
use Modules\Clinic\Observers\PackageObserver;
use Modules\Clinic\Observers\SpecialtyObserver;
use Modules\Payment\Models\ClinicBilling as ModularClinicBilling;
use Modules\Payment\Observers\ClinicBillingObserver;

class AppServiceProvider extends ServiceProvider
{
    use LoadsTranslatedCachedRoutes;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        \App\Models\PlatformSetting::resetInMemoryCache();
        \App\Services\Storage\StorageConfigService::resetInMemoryCache();
        \App\Services\Storage\MediaCompressionService::resetFfmpegCache();
        \App\Support\SchemaCache::reset();
        $this->app->singleton(\App\Services\Storage\StorageConfigService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RouteServiceProvider::loadCachedRoutesUsing(fn () => $this->loadCachedRoutes());

        if ($trustedProxies = config('app.trusted_proxies')) {
            \Illuminate\Http\Middleware\TrustProxies::at($trustedProxies === '*' ? '*' : array_map('trim', explode(',', (string) $trustedProxies)));
        }

        \Illuminate\Database\Eloquent\Model::preventLazyLoading(! app()->isProduction());

        // A deleted video/story/prescription/... takes its patient notifications with it.
        \App\Services\Mobile\StaleNotificationCleaner::listen();

        // Production is served over HTTPS; force generated asset/URL schemes so
        // pages never emit http:// CSS/JS links (mixed content is blocked).
        if (app()->isProduction() && ! app()->runningUnitTests()) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        Paginator::useBootstrapFour();

        // PHPFlasher deduplicates assets by their exact URL. Reuse the same
        // jQuery and Toastr URLs as the admin layout so flash messages cannot
        // replace jQuery after page handlers have already been registered.
        config([
            'flasher.plugins.toastr.scripts' => [
                asset('admin/js/jquery-3.7.1.min.js'),
                asset('vendor/flasher/toastr.min.js'),
                asset('vendor/flasher/flasher-toastr.min.js'),
            ],
            'flasher.plugins.toastr.styles' => [asset('vendor/flasher/toastr.min.css')],
        ]);

        \Illuminate\Support\Facades\View::composer('layouts.admin._header', function ($view): void {
            $adminUser = auth('web')->user();
            $unreadNotificationsCount = 0;

            if ($adminUser instanceof \App\Models\User && $adminUser->isSuperAdmin() && ! $adminUser->is_suspended) {
                try {
                    $unreadNotificationsCount = app(\App\Services\Admin\AdminNotificationService::class)
                        ->getCachedUnreadCount($adminUser);
                } catch (\Throwable) {
                    $unreadNotificationsCount = 0;
                }
            }

            $view->with('unreadNotificationsCount', $unreadNotificationsCount);
        });

        // Share the clinic-level bilingual content toggle with every Doctor Admin view.
        \Illuminate\Support\Facades\View::composer('mobile.doctor-admin.*', function ($view): void {
            $clinic = app(TenantManager::class)->getTenant();

            if (! $clinic) {
                $clinic = auth('staff')->user()?->clinic
                    ?? request()->user()?->clinic
                    ?? app(\App\Services\Mobile\DoctorAdminHubService::class)->getActiveClinic();
            }

            $enabled = false;

            if ($clinic instanceof Clinic) {
                try {
                    $enabled = app(ClinicFeatureService::class)->isBilingualContentEnabled($clinic);
                } catch (\Throwable) {
                    $enabled = false;
                }
            }

            $view->with('bilingualContentEnabled', $enabled);
        });

        // Bind dynamic Cloudflare R2 disk settings configured by Super Admin.
        try {
            app(\App\Services\Storage\StorageConfigService::class)->applyRuntimeConfig();
        } catch (\Throwable) {
            // Do not block application boot if storage settings table is not ready yet.
        }

        \Illuminate\Support\Facades\Gate::before(function ($user, string $ability) {
            if (! str_starts_with($ability, 'admin.')) {
                return null;
            }

            return $user instanceof \App\Models\User
                && \App\Support\AdminAccess::allows($user, $ability);
        });
        \Illuminate\Support\Facades\Blade::if('adminRoute', fn (string $route) => \App\Support\AdminAccess::routeAllowed(auth('web')->user(), $route));

        // Preserve existing polymorphic type values while module models use their canonical namespaces.
        Relation::morphMap([
            \App\Models\Patient::class => \Modules\Patient\Models\Patient::class,
            \App\Models\ClinicStaff::class => \Modules\Clinic\Models\ClinicStaff::class,
            // Auth audit events store the role name as causer_type. Keep these after the class keys
            // so getMorphClass() still writes the class names above.
            'patient' => \Modules\Patient\Models\Patient::class,
            'staff' => \Modules\Clinic\Models\ClinicStaff::class,
        ]);

        // Register Model Observers for Cache Invalidation
        Clinic::observe(ClinicObserver::class);
        ModularClinicFeature::observe(ClinicFeatureObserver::class);
        ModularClinicApp::observe(ClinicAppObserver::class);
        ModularClinicBilling::observe(ClinicBillingObserver::class);
        ModularFeature::observe(FeatureObserver::class);
        ModularPackage::observe(PackageObserver::class);
        ModularSpecialty::observe(SpecialtyObserver::class);
        LegacyClinicFeature::observe(ClinicFeatureObserver::class);
        LegacyClinicApp::observe(ClinicAppObserver::class);
        LegacyClinicBilling::observe(ClinicBillingObserver::class);
        LegacyFeature::observe(FeatureObserver::class);
        LegacyPackage::observe(PackageObserver::class);
        LegacySpecialty::observe(SpecialtyObserver::class);

        // Local preview data is opt-in and development-only. Never seed an
        // authoritative mobile or release database during application boot.
        if (! app()->runningUnitTests()
            && app()->environment('local')
            && config('nativephp.android.allow_local_preview', false)
            && config('database.default') === 'sqlite') {
            try {
                if (\Illuminate\Support\Facades\Schema::hasTable('patients') && \App\Models\Patient::withoutGlobalScopes()->count() === 0) {
                    \Illuminate\Support\Facades\Artisan::call('db:seed', [
                        '--class' => 'MoSaberE2ESeeder',
                        '--force' => true,
                    ]);
                }
            } catch (\Throwable $e) {
                // Ignore seed errors during boot
            }
        }

        // ── Auth & Security Rate Limiters (Dual Independent Limits: IP & Phone) ──
        RateLimiter::for('auth-check-phone', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';
            $phone = PhoneNormalizer::normalize((string) $request->input('phone', ''));

            $responseCallback = function (Request $request, array $headers = []) {
                return response()->json([
                    'success' => false,
                    'status_code' => 429,
                    'message' => __('تجاوزت الحد الأقصى لمحاولات فحص رقم الهاتف. يرجى الانتظار دقيقة ثم المحاولة مجدداً.'),
                ], 429, $headers);
            };

            $limits = [
                Limit::perMinute(20)->by('check_phone_ip:'.$ip)->response($responseCallback),
            ];

            if ($phone !== '') {
                $limits[] = Limit::perMinute(10)->by('check_phone_phone:'.$phone)->response($responseCallback);
            }

            return $limits;
        });

        RateLimiter::for('auth-login', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';
            $phone = PhoneNormalizer::normalize((string) $request->input('phone', ''));

            $responseCallback = function (Request $request, array $headers = []) {
                return response()->json([
                    'success' => false,
                    'status_code' => 429,
                    'message' => __('تجاوزت الحد المسموح لمحاولات تسجيل الدخول. يرجى الانتظار دقيقة والمحاولة لاحقاً.'),
                ], 429, $headers);
            };

            $limits = [
                Limit::perMinute(10)->by('login_ip:'.$ip)->response($responseCallback),
            ];

            if ($phone !== '') {
                $limits[] = Limit::perMinute(5)->by('login_phone:'.$phone)->response($responseCallback);
                // A slow guesser from many addresses still meets a ceiling on the account itself.
                $limits[] = Limit::perHour(30)->by('login_phone_hour:'.$phone)->response($responseCallback);
            }

            return $limits;
        });

        // Clinic web dashboard sign-in: per address, and per account on this clinic, so trying many
        // passwords for one doctor from many addresses is still stopped.
        RateLimiter::for('clinic-web-login', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';
            $login = mb_strtolower(trim((string) $request->input('login', '')));
            $account = sha1((string) $request->route('clinic_slug').'|'.$login);

            $limits = [Limit::perMinute(10)->by('clinic_web_login_ip:'.$ip)];
            if ($login !== '') {
                $limits[] = Limit::perMinute(5)->by('clinic_web_login_acct:'.$account);
                $limits[] = Limit::perHour(30)->by('clinic_web_login_acct_hour:'.$account);
            }

            return $limits;
        });

        RateLimiter::for('auth-register', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';
            $phone = PhoneNormalizer::normalize((string) $request->input('phone', ''));

            $responseCallback = function (Request $request, array $headers = []) {
                return response()->json([
                    'success' => false,
                    'status_code' => 429,
                    'message' => __('تجاوزت الحد المسموح لطلبات إنشاء الحساب. يرجى الانتظار دقيقة.'),
                ], 429, $headers);
            };

            $limits = [
                Limit::perMinute(5)->by('register_ip:'.$ip)->response($responseCallback),
            ];

            if ($phone !== '') {
                $limits[] = Limit::perMinute(3)->by('register_phone:'.$phone)->response($responseCallback);
            }

            return $limits;
        });

        RateLimiter::for('auth-otp', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';
            $phone = PhoneNormalizer::normalize((string) $request->input('phone', ''));

            $responseCallback = function (Request $request, array $headers = []) {
                return response()->json([
                    'success' => false,
                    'status_code' => 429,
                    'message' => __('تجاوزت الحد الأقصى لعمليات التحقق من الكود (OTP). يرجى الانتظار دقيقة والمحاولة لاحقاً.'),
                ], 429, $headers);
            };

            $limits = [
                Limit::perMinute(10)->by('otp_ip:'.$ip)->response($responseCallback),
            ];

            if ($phone !== '') {
                $limits[] = Limit::perMinute(5)->by('otp_phone:'.$phone)->response($responseCallback);
            }

            return $limits;
        });

        RateLimiter::for('booking-create', function (Request $request) {
            $user = $request->user();
            $actor = $user?->getAuthIdentifier() ?? ($request->ip() ?: 'unknown');
            $clinic = $request->header('X-Clinic-ID')
                ?? $request->input('clinic_id')
                ?? $user?->clinic_id
                ?? 'unknown';

            return Limit::perMinute(10)->by('booking-create:'.$clinic.':'.$actor.':'.($request->ip() ?: 'unknown'));
        });

        RateLimiter::for('payment-init', function (Request $request) {
            $user = $request->user();
            $actor = $user?->getAuthIdentifier() ?? ($request->ip() ?: 'unknown');
            $appointment = $request->route('id') ?? $request->input('appointment_id', 'unknown');

            return Limit::perMinute(5)->by('payment-init:'.$actor.':'.$appointment.':'.($request->ip() ?: 'unknown'));
        });

        RateLimiter::for('admin-login', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';

            return Limit::perMinute(20)->by('admin-login-route:'.$ip);
        });

        // Sensitive account / financial / connectivity-test actions: 6 per minute, keyed per
        // route + authenticated user (or guest) + client IP so one admin cannot be locked out
        // by another and distinct actions do not share a budget.
        RateLimiter::for('sensitive-action', function (Request $request) {
            $actor = $request->user()?->getAuthIdentifier() ?? 'guest';
            $route = $request->route()?->getName() ?? $request->path();

            return Limit::perMinute(6)->by('sensitive:'.$route.':'.$actor.':'.($request->ip() ?: 'unknown'));
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $ip = $request->ip() ?: '127.0.0.1';
            $email = strtolower(trim((string) $request->input('email', '')));
            $emailHash = $email !== '' ? sha1($email) : 'none';

            $onLimit = function (Request $req, array $headers) use ($ip, $emailHash) {
                \Illuminate\Support\Facades\Log::warning('security.password_reset.rate_limited', [
                    'ip' => $ip,
                    'email_hash' => $emailHash,
                    'user_agent' => $req->userAgent(),
                    'retry_after' => $headers['Retry-After'] ?? null,
                ]);

                if ($req->expectsJson()) {
                    return response()->json([
                        'message' => __('passwords.throttled'),
                    ], 429, $headers);
                }

                return back()
                    ->withInput($req->only('email'))
                    ->withErrors(['email' => __('passwords.throttled')])
                    ->withHeaders($headers);
            };

            return [
                Limit::perMinute(3)->by('pw-reset:email:'.$emailHash)->response($onLimit),
                Limit::perMinute(10)->by('pw-reset:ip:'.$ip)->response($onLimit),
            ];
        });

        // ── Platform Migration Write-Lock Guard for Background Jobs ──
        \Illuminate\Support\Facades\Queue::before(function (\Illuminate\Queue\Events\JobProcessing $event): void {
            \App\Models\PlatformSetting::resetInMemoryCache();
            \App\Services\Storage\StorageConfigService::resetInMemoryCache();
            if (\App\Models\PlatformSetting::isWriteLocked()) {
                throw new \RuntimeException(sprintf(
                    'Background job [%s] aborted because platform migration write-lock is active (%s).',
                    $event->job->resolveName(),
                    \App\Models\PlatformSetting::getWriteLockReason()
                ));
            }
        });

        // ── A background job failed for good (all tries used): tell the admins in the panel ──
        // One alert per job type every 10 minutes, so a broken provider doesn't flood the bell.
        \Illuminate\Support\Facades\Queue::failing(static function (\Illuminate\Queue\Events\JobFailed $event): void {
            try {
                $jobName = class_basename((string) $event->job->resolveName());
                if (! \Illuminate\Support\Facades\Cache::add('admin-alert:job-failed:'.$jobName, 1, 600)) {
                    return;
                }
                app(\Modules\Notification\Services\AdminNotificationService::class)->sendToAdmins(
                    title: 'فشل تنفيذ مهمة في الخلفية',
                    message: "المهمة «{$jobName}» فشلت بعد كل المحاولات: "
                        .\Illuminate\Support\Str::limit($event->exception->getMessage(), 180),
                    url: null,
                    icon: 'error',
                    color: 'danger',
                    type: 'general',
                    extra: ['job' => $jobName, 'queue' => $event->job->getQueue()]
                );
            } catch (\Throwable $e) {
                // The alert must never break the worker.
                \Illuminate\Support\Facades\Log::warning('Failed-job admin alert not sent: '.$e->getMessage());
            }
        });

        Event::listen(\Illuminate\Database\Events\MigrationsEnded::class, static function (): void {
            \App\Support\SchemaCache::reset();
        });

        // ── NativePHP Android Configuration Sync Hooks ──
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            if (in_array($event->command, ['native:run', 'native:build', 'native:package'], true)
                && \App\Support\NativeAndroidCommandGuard::targetsAndroid($event->input)) {
                if (Artisan::call('native:sync-android-config') !== 0
                    || Artisan::call('native:sync-android-config', ['--check' => true]) !== 0) {
                    throw new \RuntimeException('NativePHP Android security synchronization failed; build/run aborted.');
                }
            }
        });

        Event::listen(CommandFinished::class, function (CommandFinished $event) {
            if (in_array($event->command, ['native:install', 'native:run', 'native:build', 'native:package'], true)
                && $event->exitCode === 0
                && \App\Support\NativeAndroidCommandGuard::targetsAndroid($event->input)) {
                if (Artisan::call('native:sync-android-config') !== 0
                    || Artisan::call('native:sync-android-config', ['--check' => true]) !== 0) {
                    throw new \RuntimeException('NativePHP Android security verification failed after the native command.');
                }
            }
        });

        // ── NativePHP iOS permission texts ──
        // NativePHP no longer reads them from nativephp.json: write them into the iOS project after
        // it is (re)installed and before every iOS run/build, so an iPhone app never ships without them.
        $syncIosPermissions = static function (): void {
            if (! is_dir(base_path('nativephp/ios'))) {
                return;
            }
            if (Artisan::call('native:sync-ios-permissions') !== 0
                || Artisan::call('native:sync-ios-permissions', ['--check' => true]) !== 0) {
                throw new \RuntimeException('NativePHP iOS permission texts could not be written; build/run aborted.');
            }
        };
        Event::listen(CommandStarting::class, function (CommandStarting $event) use ($syncIosPermissions) {
            if (in_array($event->command, ['native:run', 'native:build', 'native:package'], true)) {
                $syncIosPermissions();
            }
        });
        Event::listen(CommandFinished::class, function (CommandFinished $event) use ($syncIosPermissions) {
            if ($event->command === 'native:install' && $event->exitCode === 0) {
                $syncIosPermissions();
            }
        });

        // ── NativePHP Persistent Runtime Request Isolation ──
        if (class_exists(\Native\Mobile\Runtime::class)) {
            \Native\Mobile\Runtime::onReset(static function ($app) {
                \App\Models\PlatformSetting::resetInMemoryCache();
                \App\Services\Storage\StorageConfigService::resetInMemoryCache();
                \App\Support\SchemaCache::reset();
                if ($app->bound('auth')) {
                    $auth = $app->make('auth');
                    if (method_exists($auth, 'forgetGuards')) {
                        $auth->forgetGuards();
                    }
                    if (method_exists($auth, 'shouldUse')) {
                        $auth->shouldUse('web');
                    }
                }
            });
        }
    }
}
