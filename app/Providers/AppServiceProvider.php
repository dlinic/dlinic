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

        // Auto-ensure essential mobile tables exist in single-database / SQLite runtime (excluding test environment)
        if (! app()->runningUnitTests() && (config('database.default') === 'sqlite' || ! app()->runningInConsole())) {
            try {
                if (! \Illuminate\Support\Facades\Schema::hasTable('branches')) {
                    \Illuminate\Support\Facades\Schema::create('branches', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('name');
                        $table->string('phone')->nullable();
                        $table->text('address')->nullable();
                        $table->string('google_maps_url')->nullable();
                        $table->decimal('latitude', 10, 7)->nullable();
                        $table->decimal('longitude', 10, 7)->nullable();
                        $table->string('status')->default('active');
                        $table->timestamps();
                    });
                }
                if (! \Illuminate\Support\Facades\Schema::hasTable('clinic_staff')) {
                    \Illuminate\Support\Facades\Schema::create('clinic_staff', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('name')->nullable();
                        $table->string('phone')->nullable()->index();
                        $table->string('email')->nullable();
                        $table->string('role')->default('doctor');
                        $table->string('status')->default('active');
                        $table->timestamps();
                    });
                }
                if (! \Illuminate\Support\Facades\Schema::hasTable('appointments')) {
                    \Illuminate\Support\Facades\Schema::create('appointments', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->unsignedBigInteger('patient_id')->nullable()->index();
                        $table->unsignedBigInteger('branch_id')->nullable()->index();
                        $table->unsignedBigInteger('service_id')->nullable()->index();
                        $table->string('booking_code')->nullable()->index();
                        $table->date('appointment_date')->nullable();
                        $table->time('start_time')->nullable();
                        $table->string('status')->default('pending');
                        $table->text('notes')->nullable();
                        $table->timestamps();
                    });
                }
                if (! \Illuminate\Support\Facades\Schema::hasTable('schedules')) {
                    \Illuminate\Support\Facades\Schema::create('schedules', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->unsignedBigInteger('branch_id')->nullable()->index();
                        $table->unsignedBigInteger('clinic_staff_id')->nullable()->index();
                        $table->string('day_of_week', 20)->nullable()->index();
                        $table->time('start_time')->nullable();
                        $table->time('end_time')->nullable();
                        $table->unsignedInteger('slot_duration')->default(30);
                        $table->unsignedSmallInteger('capacity')->nullable();
                        $table->boolean('is_active')->default(true);
                        $table->timestamps();
                    });
                }
                if (! \Illuminate\Support\Facades\Schema::hasTable('clinic_apps')) {
                    \Illuminate\Support\Facades\Schema::create('clinic_apps', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->string('app_name')->nullable();
                        $table->string('icon')->nullable();
                        $table->string('splash_screen')->nullable();
                        $table->string('primary_color')->default('#0284c7');
                        $table->string('secondary_color')->nullable();
                        $table->string('android_package_name')->nullable();
                        $table->string('ios_bundle_id')->nullable();
                        $table->string('version')->nullable();
                        $table->unsignedInteger('build_number')->nullable();
                        $table->string('status')->default('draft');
                        $table->string('google_play_url')->nullable();
                        $table->string('app_store_url')->nullable();
                        $table->timestamps();
                    });
                }
                if (! \Illuminate\Support\Facades\Schema::hasTable('features')) {
                    \Illuminate\Support\Facades\Schema::create('features', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->string('name')->nullable();
                        $table->string('key')->nullable()->index();
                        $table->text('description')->nullable();
                        $table->decimal('price', 10, 2)->default(0);
                        $table->string('price_type')->default('monthly');
                        $table->boolean('is_active')->default(true);
                        $table->timestamps();
                    });
                }
                if (! \Illuminate\Support\Facades\Schema::hasTable('clinic_features')) {
                    \Illuminate\Support\Facades\Schema::create('clinic_features', function (\Illuminate\Database\Schema\Blueprint $table) {
                        $table->id();
                        $table->unsignedBigInteger('clinic_id')->nullable()->index();
                        $table->unsignedBigInteger('feature_id')->nullable()->index();
                        $table->boolean('is_enabled')->default(true);
                        $table->decimal('price', 10, 2)->default(0);
                        $table->timestamp('enabled_at')->nullable();
                        $table->timestamp('disabled_at')->nullable();
                        $table->text('notes')->nullable();
                        $table->timestamps();
                    });
                }
            } catch (\Throwable $e) {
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
