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
use App\Support\PhoneNormalizer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Console\Events\CommandFinished;
use Illuminate\Console\Events\CommandStarting;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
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

        // Auto-seed for mobile SQLite app if database has patients table but no patients
        if (! app()->runningUnitTests() && config('database.default') === 'sqlite') {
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
                    'message' => 'تجاوزت الحد الأقصى لمحاولات فحص رقم الهاتف. يرجى الانتظار دقيقة ثم المحاولة مجدداً.',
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
                    'message' => 'تجاوزت الحد المسموح لمحاولات تسجيل الدخول. يرجى الانتظار دقيقة والمحاولة لاحقاً.',
                ], 429, $headers);
            };

            $limits = [
                Limit::perMinute(10)->by('login_ip:'.$ip)->response($responseCallback),
            ];

            if ($phone !== '') {
                $limits[] = Limit::perMinute(5)->by('login_phone:'.$phone)->response($responseCallback);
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
                    'message' => 'تجاوزت الحد المسموح لطلبات إنشاء الحساب. يرجى الانتظار دقيقة.',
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
                    'message' => 'تجاوزت الحد الأقصى لعمليات التحقق من الكود (OTP). يرجى الانتظار دقيقة والمحاولة لاحقاً.',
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

        // ── NativePHP Android Configuration Sync Hooks ──
        Event::listen(CommandStarting::class, function (CommandStarting $event) {
            if (in_array($event->command, ['native:run', 'native:build'], true)) {
                Artisan::call('native:sync-android-config');
            }
        });

        Event::listen(CommandFinished::class, function (CommandFinished $event) {
            if (in_array($event->command, ['native:install', 'native:run', 'native:build'], true) && $event->exitCode === 0) {
                Artisan::call('native:sync-android-config');
            }
        });

        // ── NativePHP Persistent Runtime Request Isolation ──
        if (class_exists(\Native\Mobile\Runtime::class)) {
            \Native\Mobile\Runtime::onReset(function ($app) {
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
