<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Validates critical security and session settings before deploying to production.
 */
class CheckProductionConfig extends Command
{
    protected $signature = 'platform:check-production-config';

    protected $description = 'Verify production environment configuration is hardened (debug off, encrypted secure sessions, simulation/OTP debug disabled)';

    public function handle(): int
    {
        $failures = [];
        $env = (string) config('app.env');

        if ($env !== 'production') {
            $this->warn("APP_ENV is '{$env}' (expected 'production' on live servers).");
        }

        if ($env === 'production' && config('app.debug') === true) {
            $failures[] = 'APP_DEBUG must be false when APP_ENV=production.';
        }

        if ($env === 'production' && strtolower((string) config('logging.channels.' . config('logging.default') . '.level', env('LOG_LEVEL', 'debug'))) === 'debug') {
            $failures[] = 'LOG_LEVEL should not be "debug" in production (use warning or error).';
        }

        if (! config('session.encrypt')) {
            $failures[] = 'SESSION_ENCRYPT must be true to protect temporary passwords and session payloads at rest.';
        }

        if ($env === 'production' && ! config('session.secure')) {
            $failures[] = 'SESSION_SECURE_COOKIE must be true in production.';
        }

        if ($env === 'production' && ! str_starts_with((string) config('app.url'), 'https://')) {
            $failures[] = 'APP_URL must use https:// in production.';
        }

        if ($env === 'production' && config('clinicapps.simulate_build')) {
            $failures[] = 'CLINIC_APPS_SIMULATE_BUILD must be false in production.';
        }

        if ($env === 'production' && (config('app.allow_otp_debug', env('ALLOW_OTP_DEBUG', false)) || ! empty(config('auth.otp_test_code')))) {
            $failures[] = 'ALLOW_OTP_DEBUG and AUTH_OTP_TEST_CODE must be disabled/empty in production.';
        }

        if (! config('auth.admin_require_two_factor', true)) {
            $failures[] = 'ADMIN_REQUIRE_TWO_FACTOR must be true.';
        }

        if ($failures !== []) {
            foreach ($failures as $failure) {
                $this->error($failure);
            }

            return self::FAILURE;
        }

        $this->info('Production configuration check passed.');

        return self::SUCCESS;
    }
}
