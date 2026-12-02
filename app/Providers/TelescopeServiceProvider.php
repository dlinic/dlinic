<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AdminSessionSecurity;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Laravel\Telescope\IncomingEntry;
use Laravel\Telescope\Telescope;
use Laravel\Telescope\TelescopeApplicationServiceProvider;

class TelescopeServiceProvider extends TelescopeApplicationServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Telescope::night();

        $this->hideSensitiveRequestDetails();

        Telescope::$filterUsing = [];

        Telescope::filter(static function (IncomingEntry $entry): bool {
            static::redactEntryContent($entry);

            return app()->environment('local') ||
                   $entry->isReportableException() ||
                   $entry->isFailedRequest() ||
                   $entry->isFailedJob() ||
                   $entry->isScheduledTask() ||
                   $entry->hasMonitoredTag();
        });
    }

    /**
     * Configure Telescope authorization for all environments, including local.
     */
    protected function authorization(): void
    {
        $this->gate();

        Telescope::auth(static function ($request): bool {
            return Gate::forUser($request->user('web'))->check('viewTelescope', [$request]);
        });
    }

    /**
     * Prevent sensitive request details from being logged by Telescope.
     */
    protected function hideSensitiveRequestDetails(): void
    {
        $requestParameters = [
            '_token',
            'password',
            'password_confirmation',
            'current_password',
            'new_password',
            'old_password',
            'pin',
            'token',
            'access_token',
            'refresh_token',
            'reset_token',
            'auth_token',
            'qr_token',
            'fcm_token',
            'device_token',
            'otp',
            'otp_code',
            'code',
            'api_key',
            'sandbox_api_key',
            'secret',
            'secret_key',
            'sandbox_secret_key',
            'public_key',
            'sandbox_public_key',
            'hmac',
            'hmac_secret',
            'sandbox_hmac_secret',
            'client_secret',
            'app_secret',
            'turn_secret',
            'turn_credential',
            'payment_key',
            'payment_token',
            'cvv',
            'card_number',
        ];
        Telescope::hideRequestParameters(array_values(array_diff($requestParameters, Telescope::$hiddenRequestParameters)));

        $responseParameters = [
            'token',
            'access_token',
            'refresh_token',
            'reset_token',
            'auth_token',
            'qr_token',
            'api_key',
            'secret',
            'secret_key',
            'hmac',
            'hmac_secret',
            'password',
            'otp',
            'otp_code',
            'payment_key',
            'payment_token',
            'client_secret',
            'data.token',
            'data.access_token',
            'data.refresh_token',
            'data.api_key',
            'data.hmac_secret',
        ];
        Telescope::hideResponseParameters(array_values(array_diff($responseParameters, Telescope::$hiddenResponseParameters)));

        Telescope::hideRequestHeaders([
            'authorization',
            'php-auth-pw',
            'cookie',
            'set-cookie',
            'x-csrf-token',
            'x-xsrf-token',
            'x-api-key',
            'x-hmac-signature',
            'x-paymob-hmac',
        ]);
    }

    /**
     * Recursively redact nested sensitive keys and Bearer tokens on recorded entries.
     */
    protected static function redactEntryContent(IncomingEntry $entry): void
    {
        foreach (['headers', 'response_headers', 'payload', 'session', 'response', 'data', 'context'] as $section) {
            if (array_key_exists($section, $entry->content)) {
                $entry->content[$section] = static::redactValue($entry->content[$section]);
            }
        }
    }

    /**
     * Redact sensitive keys and authorization tokens inside nested entry payloads.
     */
    protected static function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $sanitized = [];
            foreach ($value as $key => $item) {
                if (is_string($key) && static::isSensitiveKey($key)) {
                    $sanitized[$key] = '********';
                } else {
                    $sanitized[$key] = static::redactValue($item);
                }
            }

            return $sanitized;
        }

        if (is_string($value)) {
            return preg_replace('/\b(Bearer\s+)\S+/i', '$1********', $value) ?? $value;
        }

        return $value;
    }

    /**
     * Determine whether an array key represents a secret, credential, or session header.
     */
    protected static function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower($key);

        if (in_array($normalized, [
            '_token',
            'token',
            'code',
            'pin',
            'cvv',
            'secret',
            'hmac',
            'cookie',
            'set-cookie',
            'authorization',
            'php-auth-pw',
            'x-api-key',
            'x-csrf-token',
            'x-xsrf-token',
            'x-hmac-signature',
            'x-paymob-hmac',
        ], true)) {
            return true;
        }

        foreach ([
            'password',
            'secret',
            'hmac',
            'api_key',
            'access_token',
            'refresh_token',
            'reset_token',
            'auth_token',
            'qr_token',
            'fcm_token',
            'device_token',
            'payment_token',
            'payment_key',
            'otp',
            'card_number',
            'turn_credential',
            'private_key',
            'public_key',
        ] as $needle) {
            if (str_contains($normalized, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Register the Telescope gate.
     *
     * This gate determines who can access Telescope across all environments.
     */
    protected function gate(): void
    {
        Gate::define('viewTelescope', function (?User $user = null, ?Request $request = null): bool {
            if (! $user instanceof User || ! \App\Support\AdminAccess::isRoot($user)
                || ! AdminSessionSecurity::hasVerifiedTwoFactor($user, $request ?? request())) {
                return false;
            }

            $allowedEmails = array_filter(array_map(
                static fn (string $email): string => strtolower(trim($email)),
                explode(',', (string) config('telescope.allowed_emails', ''))
            ));

            if ($allowedEmails !== []) {
                return in_array(strtolower((string) $user->email), $allowedEmails, true);
            }

            return true;
        });
    }
}
