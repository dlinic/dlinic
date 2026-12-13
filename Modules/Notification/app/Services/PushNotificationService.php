<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\Branch;
use Modules\Chat\Models\ChatConversation;
use Modules\Chat\Models\ChatMessage;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Modules\Notification\Models\DeviceToken;

/**
 * PushNotificationService
 * -----------------------
 * Service for dispatching Push Notifications via Firebase (FCM).
 * Supports FCM HTTP v1 (modern standard) and legacy fallback.
 * Supports polymorphic tokens for:
 * - Patients (Patient)
 * - Clinic Staff & Doctors (ClinicStaff)
 */
class PushNotificationService
{
    private const FCM_LEGACY_ENDPOINT = 'https://fcm.googleapis.com/fcm/send';

    // =========================================================================
    // 1. Core Sending Engine
    // =========================================================================

    /**
     * Send notification to a list of tokens.
     *
     * @param  string[]  $tokens
     */
    public function send(
        array $tokens,
        string $title,
        string $body,
        array $data = []
    ): bool {
        return $this->sendWithReport($tokens, $title, $body, $data)['all_succeeded'];
    }

    /**
     * Send push notifications and return per-token delivery results for safe partial retries.
     *
     * @param  string[]  $tokens
     * @return array{succeeded_tokens: array<int, string>, failed_tokens: array<int, string>, all_succeeded: bool}
     */
    /**
     * Owners of the tokens from the last getPatientTokens() call, for family routing:
     * token => ['kind' => 'self'|'guardian', 'file' => member clinic file id, 'guardian' => guardian profile id].
     *
     * @var array<string, array<string, mixed>>
     */
    private array $familyTokenOwners = [];

    public function sendWithReport(
        array $tokens,
        string $title,
        string $body,
        array $data = []
    ): array {
        $owners = $this->familyTokenOwners;
        $this->familyTokenOwners = [];
        if ($owners) {
            return $this->sendRoutedToFamily($tokens, $owners, $title, $body, $data);
        }

        return $this->sendPlainWithReport($tokens, $title, $body, $data);
    }

    /**
     * A patient's notification with family members in it: the member keeps theirs (not the payment
     * of a booking the family pays), guardians get a copy naming the member, by kind of news.
     *
     * @param  array<string, array<string, mixed>>  $owners
     */
    private function sendRoutedToFamily(array $tokens, array $owners, string $title, string $body, array $data): array
    {
        $category = \App\Support\Family\FamilyNotificationRouter::category($data['type'] ?? null);
        $appointment = ! empty($data['appointment_id']) ? Appointment::withoutGlobalScopes()->find((int) $data['appointment_id']) : null;
        $files = [];
        $allowedGuardians = [];
        $plain = [];
        $forGuardians = []; // member first name => tokens

        foreach (array_unique($tokens) as $token) {
            $owner = $owners[$token] ?? null;
            if (! $owner) {
                $plain[] = $token;
                continue;
            }
            $file = $files[$owner['file']] ??= Patient::withoutGlobalScopes()->find($owner['file']);
            if (! $file) {
                continue;
            }
            if ($owner['kind'] === 'self') {
                if (\App\Support\Family\FamilyNotificationRouter::memberGets($file, $category, $appointment)) {
                    $plain[] = $token;
                }
                continue;
            }
            $allowedGuardians[$file->id] ??= collect(\App\Support\Family\FamilyNotificationRouter::guardiansFor($file, $category, $appointment))
                ->mapWithKeys(fn ($g) => [(int) $g['link']->guardian_profile_id => $g['member_first_name']])->all();
            $firstName = $allowedGuardians[$file->id][(int) $owner['guardian']] ?? null;
            if ($firstName !== null) {
                $forGuardians[$firstName][] = $token;
            }
        }

        $report = $this->sendPlainWithReport($plain, $title, $body, $data);
        foreach ($forGuardians as $firstName => $guardianTokens) {
            $guardianData = $data;
            if ($category === \App\Support\Family\FamilyNotificationRouter::MEDICAL) {
                $guardianData['url'] = '/mobile/profile/family-members';
            }
            $part = $this->sendPlainWithReport($guardianTokens, \App\Support\Family\FamilyNotificationRouter::prefixed($title, $firstName), $body, $guardianData);
            $report['succeeded_tokens'] = array_merge($report['succeeded_tokens'] ?? [], $part['succeeded_tokens'] ?? []);
            $report['failed_tokens'] = array_merge($report['failed_tokens'] ?? [], $part['failed_tokens'] ?? []);
        }
        $report['all_succeeded'] = empty($report['failed_tokens']) && ! empty($report['succeeded_tokens']);

        return $report;
    }

    private function sendPlainWithReport(
        array $tokens,
        string $title,
        string $body,
        array $data = []
    ): array {
        $cleanTokens = array_values(array_filter(array_unique($tokens)));

        if (empty($cleanTokens)) {
            return [
                'succeeded_tokens' => [],
                'failed_tokens' => [],
                'all_succeeded' => false,
            ];
        }

        $report = $this->deliver($cleanTokens, $title, $body, $data);

        Log::log(empty($report['failed_tokens']) ? 'info' : 'warning', '[PushNotification] Delivery result', [
            'type' => $data['type'] ?? null,
            'title' => $title,
            'tokens_count' => count($cleanTokens),
            'succeeded' => count($report['succeeded_tokens'] ?? []),
            'failed' => count($report['failed_tokens'] ?? []),
        ]);

        return $report;
    }

    /**
     * @param  string[]  $cleanTokens
     */
    private function deliver(array $cleanTokens, string $title, string $body, array $data): array
    {

        // 1. Check for Modern FCM HTTP v1 Credentials
        try {
            $credentials = $this->getCredentials();
            $accessToken = $this->getAccessToken();
        } catch (\Throwable $exception) {
            // No notification request has been sent yet, so an auth/configuration
            // failure is safe to retry rather than an unknown delivery outcome.
            Log::warning('[PushNotification] Unable to prepare delivery credentials.', ['exception' => get_class($exception)]);

            return ['succeeded_tokens' => [], 'failed_tokens' => $cleanTokens, 'unknown_tokens' => [], 'all_succeeded' => false];
        }
        $projectId = $credentials['project_id'] ?? config('services.fcm.project_id');

        if ($accessToken && $projectId) {
            return $this->sendViaHttpV1WithReport($cleanTokens, $title, $body, $data, $accessToken, $projectId);
        }

        // 2. Fallback to Legacy FCM Server Key if configured
        $serverKey = config('services.fcm.server_key');
        if (! empty($serverKey)) {
            return $this->sendViaLegacyWithReport($cleanTokens, $title, $body, $data, $serverKey);
        }

        // 3. Graceful Fallback: Log simulated/skipped payload with masked tokens
        $maskedTokens = array_map(
            fn ($t) => strlen((string) $t) > 10 ? substr((string) $t, 0, 6) . '...' . substr((string) $t, -4) : '***',
            $cleanTokens
        );

        Log::channel('stack')->info('[PushNotification] FCM not configured. Notification skipped/simulated:', [
            'tokens_count' => count($cleanTokens),
            'masked_tokens' => $maskedTokens,
            'title' => $title,
            'status' => 'skipped_unconfigured',
            'reason' => $this->unconfiguredReason($credentials, $accessToken, $projectId),
        ]);

        $ok = app()->environment('testing');

        return [
            'succeeded_tokens' => $ok ? $cleanTokens : [],
            'failed_tokens' => $ok ? [] : $cleanTokens,
            'all_succeeded' => $ok,
        ];
    }

    /**
     * Send via FCM HTTP v1 API (OAuth2 Bearer Token).
     */
    protected function sendViaHttpV1(
        array $tokens,
        string $title,
        string $body,
        array $data,
        string $accessToken,
        string $projectId
    ): bool {
        return $this->sendViaHttpV1WithReport($tokens, $title, $body, $data, $accessToken, $projectId)['all_succeeded'];
    }

    /**
     * Send via FCM HTTP v1 API and return per-token success/failure lists.
     *
     * @return array{succeeded_tokens: array<int, string>, failed_tokens: array<int, string>, all_succeeded: bool}
     */
    protected function sendViaHttpV1WithReport(
        array $tokens,
        string $title,
        string $body,
        array $data,
        string $accessToken,
        string $projectId
    ): array {
        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // FCM v1 requires all values in data to be strings
        $formattedData = [];
        foreach ($data as $key => $value) {
            $formattedData[(string) $key] = is_scalar($value) ? (string) $value : json_encode($value);
        }

        $succeededTokens = [];
        $failedTokens = [];
        $unknownTokens = [];

        $buildPayload = static function (string $token) use ($title, $body, $formattedData): array {
            $payload = [
                'message' => [
                    'token' => $token,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                    ],
                ],
            ];

            if (! empty($formattedData)) {
                $payload['message']['data'] = $formattedData;

                // Attach OS-level collapse/tag identifiers when a logical message_id is provided
                // so Android/iOS deduplicate retried deliveries on the device even when backgrounded.
                $messageId = trim((string) ($formattedData['message_id'] ?? ''));
                if ($messageId !== '') {
                    $collapseKey = substr($messageId, 0, 64);
                    $payload['message']['android'] = [
                        'collapse_key' => $collapseKey,
                        'notification' => [
                            'tag' => $collapseKey,
                        ],
                    ];
                    $payload['message']['apns'] = [
                        'headers' => [
                            'apns-collapse-id' => $collapseKey,
                        ],
                    ];
                }

                // The queue's bell must reach a sleeping phone now and ring/vibrate it.
                if (($formattedData['type'] ?? '') === 'queue_turn_progress') {
                    $android = $payload['message']['android'] ?? [];
                    $android['priority'] = 'high';
                    $android['notification'] = array_merge($android['notification'] ?? [], [
                        // The app's vibrating channel (DlinicMessagingService.CHANNEL_ID); an
                        // older app without it falls back to its default channel.
                        'channel_id' => 'dlinic_alerts',
                        'notification_priority' => 'PRIORITY_HIGH',
                        'default_sound' => true,
                        'default_vibrate_timings' => true,
                    ]);
                    $payload['message']['android'] = $android;
                }
            }

            return $payload;
        };

        if (count($tokens) === 1) {
            $token = $tokens[0];
            try {
                $response = Http::withHeaders([
                    'Authorization' => "Bearer {$accessToken}",
                    'Content-Type' => 'application/json',
                ])->timeout(10)->post($endpoint, $buildPayload($token));

                if ($response->failed()) {
                    $failedTokens[] = $token;
                    $this->handleFcmV1FailedResponse($token, $response);
                } else {
                    $succeededTokens[] = $token;
                }
            } catch (\Throwable $e) {
                $unknownTokens[] = $token;
                Log::error('[PushNotification] FCM v1 dispatch exception: '.$e->getMessage(), [
                    'exception' => $e,
                ]);
            }

            return [
                'succeeded_tokens' => $succeededTokens,
                'failed_tokens' => $failedTokens,
                'unknown_tokens' => $unknownTokens,
                'all_succeeded' => $failedTokens === [] && $unknownTokens === [],
            ];
        }

        foreach (array_chunk($tokens, 25) as $tokenChunk) {
            try {
                $responses = Http::pool(function (Pool $pool) use ($tokenChunk, $endpoint, $accessToken, $buildPayload): void {
                    foreach ($tokenChunk as $idx => $token) {
                        $pool->as((string) $idx)
                            ->withHeaders([
                                'Authorization' => "Bearer {$accessToken}",
                                'Content-Type' => 'application/json',
                            ])
                            ->timeout(10)
                            ->post($endpoint, $buildPayload($token));
                    }
                });

                foreach ($tokenChunk as $idx => $token) {
                    $response = $responses[(string) $idx] ?? null;

                    if ($response instanceof \Throwable) {
                        $unknownTokens[] = $token;
                        Log::error('[PushNotification] FCM v1 pooled dispatch exception: '.$response->getMessage(), [
                            'masked_token' => $this->maskToken($token),
                        ]);
                        continue;
                    }

                    if ($response instanceof Response && $response->failed()) {
                        $failedTokens[] = $token;
                        $this->handleFcmV1FailedResponse($token, $response);
                    } elseif (! $response instanceof Response) {
                        $unknownTokens[] = $token;
                    } else {
                        $succeededTokens[] = $token;
                    }
                }
            } catch (\Throwable $e) {
                foreach ($tokenChunk as $token) {
                    $unknownTokens[] = $token;
                }
                Log::error('[PushNotification] FCM v1 pool exception: '.$e->getMessage(), [
                    'exception' => $e,
                ]);
            }
        }

        return [
            'succeeded_tokens' => $succeededTokens,
            'failed_tokens' => $failedTokens,
            'unknown_tokens' => $unknownTokens,
            'all_succeeded' => $failedTokens === [] && $unknownTokens === [],
        ];
    }

    /**
     * Absolute path of the Firebase service-account file. A relative FIREBASE_CREDENTIALS
     * value is resolved from the project root: PHP-FPM runs from public/, so a relative
     * path only worked from artisan (CLI) and every web-triggered push was skipped.
     */
    protected function credentialsFilePath(): ?string
    {
        $path = trim((string) config('services.fcm.credentials_file', ''));
        if ($path === '') {
            return null;
        }

        $isAbsolute = str_starts_with($path, '/') || str_starts_with($path, '\\') || preg_match('/^[A-Za-z]:[\\\\\/]/', $path) === 1;

        return $isAbsolute ? $path : base_path(ltrim($path, './\\'));
    }

    /**
     * Why FCM delivery could not be prepared, without exposing any secret, so a
     * production log says what to fix (missing file, unreadable file, no token...).
     *
     * @return array<string, mixed>
     */
    protected function unconfiguredReason(?array $credentials, ?string $accessToken, mixed $projectId): array
    {
        $file = $this->credentialsFilePath() ?? '';

        return [
            'credentials_loaded' => $credentials !== null,
            'access_token_loaded' => $accessToken !== null && $accessToken !== '',
            'project_id_present' => ! empty($projectId),
            'credentials_file_configured' => $file !== '',
            'credentials_file_exists' => $file !== '' && @file_exists($file),
            'credentials_file_readable' => $file !== '' && @is_readable($file),
            'credentials_file_name' => $file !== '' ? basename($file) : null,
            'php_sapi' => PHP_SAPI,
            'open_basedir' => ini_get('open_basedir') !== '' && ini_get('open_basedir') !== false,
        ];
    }

    /**
     * Log FCM v1 error details and prune permanently unregistered device tokens.
     */
    protected function handleFcmV1FailedResponse(string $token, Response $response): void
    {
        $responseBody = $response->json();

        Log::warning('[PushNotification] FCM v1 send failed for token', [
            'status' => $response->status(),
            'provider_status' => $responseBody['error']['status'] ?? null,
            'provider_error_code' => $responseBody['error']['details'][0]['errorCode'] ?? null,
            'masked_token' => $this->maskToken($token),
        ]);

        $errorCode = $responseBody['error']['details'][0]['errorCode'] ?? null;
        $status = $responseBody['error']['status'] ?? null;

        if ($errorCode === 'UNREGISTERED' || $status === 'NOT_FOUND' || $response->status() === 404) {
            DeviceToken::where('token', $token)->delete();
            Log::info('[PushNotification] Removed an unregistered device token.', [
                'masked_token' => $this->maskToken($token),
            ]);
        }
    }

    /**
     * Send via Legacy FCM HTTP API (Server Key).
     */
    protected function sendViaLegacy(
        array $tokens,
        string $title,
        string $body,
        array $data,
        string $serverKey
    ): bool {
        return $this->sendViaLegacyWithReport($tokens, $title, $body, $data, $serverKey)['all_succeeded'];
    }

    protected function sendViaLegacyWithReport(array $tokens, string $title, string $body, array $data, string $serverKey): array
    {
        $succeeded = [];
        $failed = [];
        $unknown = [];

        foreach (array_chunk($tokens, 500) as $tokenChunk) {
            try {
                $legacyPayload = [
                    'registration_ids' => $tokenChunk,
                    'notification' => [
                        'title' => $title,
                        'body' => $body,
                        'sound' => 'default',
                    ],
                    'data' => $data,
                ];
                $messageId = is_scalar($data['message_id'] ?? null) ? trim((string) $data['message_id']) : '';
                if ($messageId !== '') {
                    $collapseKey = substr($messageId, 0, 64);
                    $legacyPayload['collapse_key'] = $collapseKey;
                    $legacyPayload['notification']['tag'] = $collapseKey;
                }

                $response = Http::withHeaders([
                    'Authorization' => "key={$serverKey}",
                    'Content-Type' => 'application/json',
                ])->timeout(10)->post(self::FCM_LEGACY_ENDPOINT, $legacyPayload);

                if ($response->failed()) {
                    array_push($failed, ...$tokenChunk);
                    Log::warning('[PushNotification] FCM Legacy request failed', [
                        'status' => $response->status(),
                        'provider_status' => $response->json('error') ?? null,
                    ]);
                } else {
                    $results = $response->json('results');
                    foreach ($tokenChunk as $index => $token) {
                        $result = is_array($results) ? ($results[$index] ?? null) : null;
                        if (is_array($result) && ! empty($result['message_id'])) {
                            $succeeded[] = $token;
                        } elseif (is_array($result) && ! empty($result['error'])) {
                            $failed[] = $token;
                        } else {
                            $unknown[] = $token;
                        }
                    }
                }
            } catch (\Throwable $e) {
                array_push($unknown, ...$tokenChunk);
                Log::error('[PushNotification] FCM Legacy dispatch error: '.$e->getMessage(), [
                    'exception' => $e,
                ]);
            }
        }

        return ['succeeded_tokens' => $succeeded, 'failed_tokens' => $failed, 'unknown_tokens' => $unknown, 'all_succeeded' => $failed === [] && $unknown === []];
    }

    /**
     * Get OAuth 2.0 Access Token using Google Service Account credentials.
     * Caches token for 50 minutes to avoid hitting Google token endpoint on every request.
     */
    public function getAccessToken(): ?string
    {
        $credentials = $this->getCredentials();
        if (! $credentials || empty($credentials['client_email']) || empty($credentials['private_key'])) {
            return null;
        }

        $cacheKey = 'fcm_v1_access_token_'.md5($credentials['client_email']);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($credentials) {
            $now = time();

            $header = $this->base64UrlEncode(json_encode([
                'alg' => 'RS256',
                'typ' => 'JWT',
            ]));

            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'exp' => $now + 3600,
                'iat' => $now,
            ]));

            $signatureInput = $header.'.'.$claims;
            $privateKey = $credentials['private_key'];

            $key = openssl_pkey_get_private($privateKey);
            if (! $key) {
                Log::error('[PushNotification] Invalid Firebase private key provided.');

                return null;
            }

            $signature = '';
            if (! openssl_sign($signatureInput, $signature, $key, OPENSSL_ALGO_SHA256)) {
                Log::error('[PushNotification] Failed to sign JWT with private key: '.openssl_error_string());

                return null;
            }

            $jwt = $signatureInput.'.'.$this->base64UrlEncode($signature);

            $response = Http::asForm()->timeout(10)->connectTimeout(5)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->failed()) {
                Log::error('[PushNotification] Failed to fetch OAuth2 token from Google', [
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                return null;
            }

            return $response->json('access_token');
        });
    }

    /**
     * Resolve Google Service Account credentials.
     */
    public function getCredentials(): ?array
    {
        // 1. Direct raw JSON in config/env
        $json = config('services.fcm.credentials_json');
        if (! empty($json)) {
            $decoded = json_decode($json, true);
            if (is_array($decoded) && ! empty($decoded['client_email']) && ! empty($decoded['private_key'])) {
                return $decoded;
            }
        }

        // 2. Service Account JSON file path
        $filePath = $this->credentialsFilePath();
        if (! empty($filePath) && file_exists($filePath)) {
            $content = file_get_contents($filePath);
            $decoded = json_decode($content, true);
            if (is_array($decoded) && ! empty($decoded['client_email']) && ! empty($decoded['private_key'])) {
                return $decoded;
            }
        }

        // 3. Individual config keys (client_email, private_key, project_id)
        $clientEmail = config('services.fcm.client_email');
        $privateKey = config('services.fcm.private_key');
        $projectId = config('services.fcm.project_id');

        if (! empty($clientEmail) && ! empty($privateKey)) {
            return [
                'client_email' => $clientEmail,
                'private_key' => str_replace('\n', "\n", $privateKey),
                'project_id' => $projectId,
            ];
        }

        return null;
    }

    /**
     * URL-safe Base64 encode helper.
     */
    /**
     * Title/body from the admin-editable push template for $triggerKey; the given
     * text is only the fallback when the template is missing or switched off.
     *
     * @param  array<string, mixed>  $variables
     * @return array{title: string, body: string}
     */
    protected function renderPushTemplate(string $triggerKey, array $variables, string $fallbackTitle, string $fallbackBody): array
    {
        try {
            // Templates live on the central connection; during a booking the default
            // connection is the clinic's tenant database, which has no templates table.
            $templateConnection = (new \Modules\Notification\Models\PushNotificationTemplate)->getConnectionName();
            if (\Illuminate\Support\Facades\Schema::connection($templateConnection)->hasTable('push_notification_templates')) {
                \Modules\Notification\Models\PushNotificationTemplate::seedDefaultTemplates();
                $template = \Modules\Notification\Models\PushNotificationTemplate::query()
                    ->where('trigger_key', $triggerKey)
                    ->where('is_active', true)
                    ->first();

                // English recipients: the template's English text when the admin wrote one,
                // otherwise the built-in English text below (never the Arabic template).
                if ($template && app()->getLocale() === 'en') {
                    $template = filled($template->title_template_en) && filled($template->body_template_en)
                        ? $template->replicate()->fill(['title_template' => $template->title_template_en, 'body_template' => $template->body_template_en])
                        : null;
                }

                if ($template) {
                    $rendered = $template->render($variables);

                    return [
                        'title' => trim(preg_replace('/\s+/u', ' ', $rendered['title']) ?? $rendered['title']),
                        'body' => trim(preg_replace('/\s+/u', ' ', $rendered['body']) ?? $rendered['body']),
                    ];
                }
            }
        } catch (\Throwable) {
            // Keep the fallback text if the templates table is unavailable.
        }

        return ['title' => $fallbackTitle, 'body' => $fallbackBody];
    }

    /**
     * Common placeholders for appointment pushes.
     *
     * @return array<string, string>
     */
    protected function appointmentTemplateVariables(Appointment $appointment, ?string $reason = null): array
    {
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        return [
            'clinic_name' => (string) ($appointment->clinic?->localized('name') ?? ''),
            'branch_name' => (string) ($appointment->branch?->localized('name') ?? ''),
            'branch_address' => $appointment->branch?->localized('address') ? '('.$appointment->branch->localized('address').')' : '',
            'doctor_name' => (string) ($appointment->doctor?->name ?? $appointment->clinic?->doctor_name ?? ''),
            'patient_name' => (string) ($appointment->patient?->name ?? ''),
            'date' => (string) $date,
            'time' => $appointment->start_time ? date('H:i', strtotime((string) $appointment->start_time)) : '',
            'booking_code' => (string) $appointment->booking_code,
            'reason' => (string) ($reason ?? ''),
        ];
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Send notification to a specific user (Patient or ClinicStaff).
     */
    public function sendToUser(Model $user, string $title, string $body, array $data = []): bool
    {
        $tokens = $this->getUserTokens($user);

        return $this->send($tokens, $title, $body, $data);
    }

    /**
     * Send notification to multiple users.
     */
    public function sendToUsers(iterable $users, string $title, string $body, array $data = []): bool
    {
        $allTokens = [];
        foreach ($users as $user) {
            if ($user instanceof Model) {
                $allTokens = array_merge($allTokens, $this->getUserTokens($user));
            }
        }

        return $this->send($allTokens, $title, $body, $data);
    }

    // =========================================================================
    // 2. Token Helpers
    // =========================================================================

    /**
     * Get tokens for a given user model.
     *
     * @return string[]
     */
    public function getUserTokens(Model $user): array
    {
        $this->familyTokenOwners = [];
        return DeviceToken::where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->getKey())
            ->pluck('token')
            ->toArray();
    }

    /**
     * Get tokens for patient ID(s).
     *
     * @param  int|int[]  $patientIds
     * @return string[]
     */
    public function getPatientTokens(int|array $patientIds): array
    {
        $ids = is_array($patientIds) ? $patientIds : [$patientIds];
        $this->familyTokenOwners = [];

        $own = $this->patientTokenRows($ids);
        $tokens = $own->pluck('token')->all();

        // Family members: their guardians' phones too (who gets what is decided when sending).
        $owners = [];
        $memberFiles = Patient::withoutGlobalScopes()->whereIn('id', $ids)->whereNotNull('global_profile_id')->get(['id', 'global_profile_id', 'name']);
        foreach ($memberFiles as $file) {
            $links = \App\Support\Family\FamilyAccess::guardianLinksOf((int) $file->global_profile_id);
            if ($links->isEmpty()) {
                continue;
            }
            foreach ($own->where('tokenable_id', $file->id) as $row) {
                $owners[$row->token] = ['kind' => 'self', 'file' => (int) $file->id];
            }
            foreach ($links as $link) {
                $guardianFiles = Patient::withoutGlobalScopes()->where('global_profile_id', $link->guardian_profile_id)->pluck('id')->all();
                foreach ($this->patientTokenRows($guardianFiles) as $row) {
                    $owners[$row->token] ??= ['kind' => 'guardian', 'file' => (int) $file->id, 'guardian' => (int) $link->guardian_profile_id];
                    $tokens[] = $row->token;
                }
            }
        }
        $this->familyTokenOwners = $owners;

        return array_values(array_unique($tokens));
    }

    private function patientTokenRows(array $ids)
    {
        if (! $ids) {
            return collect();
        }

        return DeviceToken::whereIn('tokenable_type', [
                Patient::class,
                'App\\Models\\Patient',
                'Modules\\Patient\\Models\\Patient',
            ])
            ->whereIn('tokenable_id', $ids)
            ->get(['token', 'tokenable_id']);
    }

    /**
     * Get tokens for staff ID(s).
     *
     * @param  int|int[]  $staffIds
     * @return string[]
     */
    public function getStaffTokens(int|array $staffIds): array
    {
        $this->familyTokenOwners = [];
        $ids = is_array($staffIds) ? $staffIds : [$staffIds];

        return DeviceToken::whereIn('tokenable_type', [
                ClinicStaff::class,
                'App\\Models\\ClinicStaff',
                'Modules\\Clinic\\Models\\ClinicStaff',
            ])
            ->whereIn('tokenable_id', $ids)
            ->pluck('token')
            ->toArray();
    }

    /**
     * Active staff of a clinic, optionally only those with a permission.
     *
     * @return int[]
     */
    protected function staffIdsForClinic(int $clinicId, ?string $permission = null): array
    {
        $staffQuery = ClinicStaff::where('clinic_id', $clinicId)
            ->where('is_active', true);

        if ($permission) {
            $staffQuery->with('role.permissions');

            return $staffQuery->get()->filter(fn (ClinicStaff $s) => $s->hasPermission($permission))->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        }

        return $staffQuery->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Calls $send once per app language among these staff, with that language active.
     * $send gets the ids of the staff in that group.
     *
     * @param  int[]  $staffIds
     */
    protected function toStaffByLanguage(array $staffIds, callable $send): void
    {
        if ($staffIds === []) {
            return;
        }

        $multiLanguage = app(\Modules\Clinic\Services\ClinicFeatureService::class)->isMultiLanguageEnabled();
        try {
            $locales = $multiLanguage ? ClinicStaff::whereIn('id', $staffIds)->pluck('locale', 'id')->all() : [];
        } catch (\Throwable) {
            $locales = [];
        }

        $groups = [];
        foreach ($staffIds as $id) {
            $locale = in_array($locales[$id] ?? null, ['ar', 'en'], true) ? $locales[$id] : 'ar';
            $groups[$locale][] = $id;
        }

        foreach ($groups as $locale => $ids) {
            $localeGuard = new \App\Support\LocaleGuard($locale);
            $send($ids);
            unset($localeGuard);
        }
    }

    protected function staffLocale(int $staffId): string
    {
        $locale = 'ar';
        $this->toStaffByLanguage([$staffId], function () use (&$locale): void {
            $locale = app()->getLocale();
        });

        return $locale;
    }

    /**
     * Get tokens for clinic staff, optionally filtered by permission.
     *
     * @return string[]
     */
    public function getStaffTokensForClinic(int $clinicId, ?string $permission = null): array
    {
        $staffIds = $this->staffIdsForClinic($clinicId, $permission);

        if (empty($staffIds)) {
            return [];
        }

        return DeviceToken::whereIn('tokenable_type', [
            \App\Models\ClinicStaff::class,
            ClinicStaff::class,
        ])
            ->whereIn('tokenable_id', $staffIds)
            ->pluck('token')
            ->toArray();
    }

    // =========================================================================
    // 3. Operational Events
    // =========================================================================

    /**
     * New chat message notification.
     */
    public function notifyNewMessage(ChatConversation $conversation, ChatMessage $message): bool
    {
        // The text depends on the message type (text, voice note or attachment), in the recipient's language.
        $bodyFor = fn (): string => match ($message->type) {
            'voice' => __('أرسل تسجيلاً صوتياً 🎤'),
            'attachment' => __('أرسل ملفاً مرفقاً: ').($message->file_name ?? __('مستند طبي 📎')),
            default => ! empty($message->message) ? $this->truncate($message->message) : __('أرسل رسالة جديدة'),
        };
        // Not "message_type": FCM reserves that data key (like "from" and google./gcm. keys) and
        // rejects the whole push with INVALID_ARGUMENT.
        $data = [
            'type' => 'new_chat_message',
            'chat_message_type' => (string) ($message->type ?? 'text'),
            'conversation_id' => (string) $conversation->id,
            'clinic_id' => (string) $conversation->clinic_id,
        ];

        if ($message->sender_type === 'patient') {
            $sent = false;
            $this->toStaffByLanguage($this->staffIdsForClinic((int) $conversation->clinic_id, 'manage_chat'), function (array $ids) use ($conversation, $bodyFor, $data, &$sent): void {
                $tokens = $this->getStaffTokens($ids);
                if (empty($tokens)) {
                    return;
                }
                $patientName = $conversation->patient?->name ?? __('مريض');
                // Tapping the notification opens this conversation in the doctor's inbox.
                $staffData = $data + ['url' => '/mobile/doctor-admin/chat-inbox?conversation='.$conversation->id];
                $sent = $this->sendToAnyDevice($tokens, __('رسالة جديدة من :patient_name', ['patient_name' => $patientName]), $bodyFor(), $staffData) || $sent;
            });

            return $sent;
        } else {
            $localeGuard = $this->speakTo((int) $conversation->patient_id);
            $bodyText = $bodyFor();
            $tokens = $this->getPatientTokens($conversation->patient_id);
            $clinicName = $conversation->clinic?->localized('name') ?? __('العيادة');
            $title = __('رسالة جديدة من :clinic_name', ['clinic_name' => $clinicName]);
            $body = $bodyText;
        }

        if (empty($tokens)) {
            return false;
        }

        return $this->sendToAnyDevice($tokens, $title, $body, [
            'type' => 'new_chat_message',
            'chat_message_type' => (string) ($message->type ?? 'text'),
            'conversation_id' => (string) $conversation->id,
            'clinic_id' => (string) $conversation->clinic_id,
            'url' => '/mobile/telehealth/chat',
        ]);
    }

    /**
     * True once the message reached at least one of the person's devices. A chat push is
     * retried when this is false, and a retry goes to every device again, so failing because
     * one old phone is gone (while another got it) sent the same message twice.
     */
    private function sendToAnyDevice(array $tokens, string $title, string $body, array $data): bool
    {
        return ! empty($this->sendWithReport($tokens, $title, $body, $data)['succeeded_tokens'] ?? []);
    }

    private function maskToken(string $token): string
    {
        return strlen($token) > 10 ? substr($token, 0, 6).'...'.substr($token, -4) : '***';
    }

    /**
     * Entire day cancellation notification.
     */
    public function notifyDayCancelled(Branch $branch, string $date, iterable $affectedAppointments): void
    {
        $patientIds = [];
        foreach ($affectedAppointments as $appt) {
            if ($appt->patient_id) {
                $patientIds[] = $appt->patient_id;
            }
        }

        $patientIds = array_unique($patientIds);
        if (empty($patientIds)) {
            return;
        }

        // Each patient gets it in their own language.
        foreach ($patientIds as $patientId) {
            $this->notifyPatientDayCancelled($branch, $date, (int) $patientId);
        }
    }

    private function notifyPatientDayCancelled(Branch $branch, string $date, int $patientId): void
    {
        $localeGuard = $this->speakTo($patientId);
        $tokens = $this->getPatientTokens($patientId);
        if (empty($tokens)) {
            return;
        }

        $clinicName = $branch->clinic?->localized('name') ?? __('العيادة');
        $branchName = $branch->localized('name');

        $title = __('إلغاء المواعيد - :clinic_name', ['clinic_name' => $clinicName]);
        $body = __('نعتذر منكم، تم إلغاء جميع مواعيد يوم :date في فرع :branch_name. يرجى حجز موعد جديد أو التواصل معنا.', ['date' => $date, 'branch_name' => $branchName]);

        $this->send($tokens, $title, $body, [
            'type' => 'day_cancelled',
            'branch_id' => (string) $branch->id,
            'clinic_id' => (string) $branch->clinic_id,
            'date' => $date,
        ]);
    }

    /**
     * Use the language of whoever receives the next notification until the caller
     * returns. Patients get their saved app language; clinic staff get Arabic.
     */
    /**
     * For texts built outside this service: hold the returned guard while building and sending.
     */
    public function speakToUser(?Model $user): \App\Support\LocaleGuard
    {
        return $this->speakTo($user instanceof Patient ? (int) $user->getKey() : null);
    }

    protected function speakTo(?int $patientId): \App\Support\LocaleGuard
    {
        return new \App\Support\LocaleGuard($this->patientLocale($patientId));
    }

    protected function patientLocale(?int $patientId): string
    {
        if (! $patientId || ! app(\Modules\Clinic\Services\ClinicFeatureService::class)->isMultiLanguageEnabled()) {
            return 'ar';
        }

        try {
            // The shared profile holds the latest choice when the patient uses several clinics.
            $patient = Patient::withoutGlobalScopes()->find($patientId);
            $locale = (method_exists($patient, 'globalProfile') ? $patient?->globalProfile?->locale : null) ?? $patient?->locale;
        } catch (\Throwable) {
            $locale = null;
        }

        return in_array($locale, ['ar', 'en'], true) ? $locale : 'ar';
    }

    /**
     * Appointment confirmation notification.
     */
    /**
     * Keep a copy of a booking update in the patient's in-app notifications list, so it
     * is there even when the push was not delivered (no token, push turned off...).
     */
    protected function saveAppointmentCardForPatient(Appointment $appointment, string $type, string $title, string $body, string $icon, string $color): void
    {
        if (! $appointment->patient_id) {
            return;
        }

        try {
            $connection = (new \Modules\Notification\Models\MobilePatientNotification)->getConnectionName();
            if (! \Illuminate\Support\Facades\Schema::connection($connection)->hasTable('mobile_patient_notifications')) {
                return;
            }

            \Modules\Notification\Models\MobilePatientNotification::create([
                'clinic_id' => $appointment->clinic_id,
                'patient_id' => $appointment->patient_id,
                'type' => $type,
                'title' => $title,
                'message' => $body,
                'icon' => $icon,
                'color' => $color,
                'action_url' => '/mobile/booking/appointment-details?appointment_id='.$appointment->id,
                'action_label' => __('تفاصيل الحجز'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('[PushNotification] Failed saving in-app booking notification', [
                'type' => $type,
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * A doctor issued a prescription: keep a card in the patient's notifications list
     * and push it to their phone. The doctor can issue one at any time, not only during a visit.
     */
    public function notifyPrescriptionIssued(Model $prescription): void
    {
        $patientId = (int) ($prescription->patient_id ?? 0);
        if (! $patientId) {
            return;
        }

        $localeGuard = $this->speakTo($patientId);
        $doctorName = $prescription->doctor?->name;
        $title = __('روشتة جديدة من طبيبك 💊');
        $body = $doctorName
            ? __('أصدر :doctor روشتة جديدة لك: :title. افتحها من ملفك الطبي.', ['doctor' => $doctorName, 'title' => $prescription->title])
            : __('أصدر طبيبك روشتة جديدة لك: :title. افتحها من ملفك الطبي.', ['title' => $prescription->title]);
        $url = '/mobile/profile/prescriptions';

        try {
            $connection = (new \Modules\Notification\Models\MobilePatientNotification)->getConnectionName();
            if (\Illuminate\Support\Facades\Schema::connection($connection)->hasTable('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $prescription->clinic_id,
                    'patient_id' => $patientId,
                    'type' => 'prescription',
                    'reference_type' => 'prescription',
                    'reference_id' => $prescription->id,
                    'title' => $title,
                    'message' => $body,
                    'action_url' => $url,
                    'action_label' => __('عرض الروشتة'),
                    'icon' => 'prescriptions',
                    'color' => 'primary',
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[PushNotification] Failed saving in-app prescription notification', [
                'prescription_id' => $prescription->id,
                'error' => $e->getMessage(),
            ]);
        }

        $tokens = $this->getPatientTokens($patientId);
        if (empty($tokens)) {
            Log::info('[PushNotification] Patient has no registered phone', ['type' => 'prescription', 'patient_id' => $patientId]);

            return;
        }

        $this->send($tokens, $title, $body, [
            'type' => 'prescription',
            'prescription_id' => (string) $prescription->id,
            'clinic_id' => (string) $prescription->clinic_id,
            'url' => $url,
        ]);
    }

    public function notifyAppointmentConfirmed(Appointment $appointment): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);

        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $branchName = $appointment->branch?->localized('name') ?? __('الفرع الرئيسي');
        $branchAddress = $appointment->branch?->localized('address');

        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        $time = $appointment->start_time
            ? date('H:i', strtotime($appointment->start_time))
            : '';

        $title = __('تأكيد الحجز - :clinic_name', ['clinic_name' => $clinicName]);
        $locationText = $branchAddress ? " ({$branchAddress})" : '';
        $body = __('تم تأكيد حجز موعدك بنجاح! التاريخ: :date | الوقت: :time | الفرع: :branch_name:location_text. كود الحجز: :booking_code', ['date' => $date, 'time' => $time, 'branch_name' => $branchName, 'location_text' => $locationText, 'booking_code' => $appointment->booking_code]);
        ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_confirmed', $this->appointmentTemplateVariables($appointment), $title, $body);

        $this->saveAppointmentCardForPatient($appointment, 'appointment_confirmed', $title, $body, 'event_available', 'success');
        if (empty($tokens)) {
            Log::info('[PushNotification] Patient has no registered phone', ['type' => 'appointment_confirmed', 'patient_id' => $appointment->patient_id]);

            return;
        }

        $this->send($tokens, $title, $body, [
            'type' => 'appointment_confirmed',
            'appointment_id' => (string) $appointment->id,
            'booking_code' => (string) $appointment->booking_code,
            'appointment_date' => (string) $date,
            'start_time' => (string) $time,
            'branch_id' => (string) $appointment->branch_id,
            'branch_name' => (string) $branchName,
            'clinic_id' => (string) $appointment->clinic_id,
            // Opened by the Android shell when the patient taps the notification.
            'url' => '/mobile/booking/appointment-details?appointment_id='.$appointment->id,
        ]);
    }

    /**
     * Appointment approved pending online payment notification.
     */
    public function notifyAppointmentApprovedPendingPayment(Appointment $appointment, ?string $paymentUrl = null): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);

        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $title = __('تمت الموافقة على طلب الحجز - :clinic_name', ['clinic_name' => $clinicName]);
        $body = __('تمت مراجعة والموافقة على موعدك بنجاح! يرجى إتمام عملية الدفع الإلكتروني لتثبيت وتأكيد الحجز.');

        $this->saveAppointmentCardForPatient($appointment, 'appointment_approved_pending_payment', $title, $body, 'payments', 'warning');
        if (empty($tokens)) {
            return;
        }

        $this->send($tokens, $title, $body, [
            'type' => 'appointment_approved_pending_payment',
            'appointment_id' => (string) $appointment->id,
            'booking_code' => (string) $appointment->booking_code,
            'clinic_id' => (string) $appointment->clinic_id,
            'payment_url' => (string) ($paymentUrl ?? ''),
        ]);
    }

    /**
     * Payment deadline reminder notification (e.g. 2 hours left before expiration).
     */
    public function notifyPaymentDeadlineReminder(Appointment $appointment, int $remainingHours = 2): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }

        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $title = __('تنبيه قرب انتهاء مهلة السداد - :clinic_name', ['clinic_name' => $clinicName]);
        $body = __('تنبيه: متبقي أقل من :remaining_hours ساعات لإتمام سداد حجزك قبل إلغائه تلقائياً وإتاحته لمرضى آخرين.', ['remaining_hours' => $remainingHours]);

        // In-app card
        try {
            if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $appointment->clinic_id,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'payment_deadline_reminder',
                    'title' => $title,
                    'message' => $body,
                    'icon' => 'schedule',
                    'color' => 'warning',
                    'action_url' => route('mobile.booking.payment', ['booking_code' => $appointment->booking_code]),
                    'action_label' => __('سداد الآن'),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[PaymentReminder] Failed saving in-app notification: ' . $e->getMessage());
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);
        if (! empty($tokens)) {
            $this->send($tokens, $title, $body, [
                'type' => 'payment_deadline_reminder',
                'appointment_id' => (string) $appointment->id,
                'booking_code' => (string) $appointment->booking_code,
                'clinic_id' => (string) $appointment->clinic_id,
                'remaining_hours' => (string) $remainingHours,
            ]);
        }
    }

    /**
     * Smart attendance reminder notification for upcoming appointment (e.g. 24 hours or 2 hours ahead).
     */
    public function notifyUpcomingAppointmentReminder(Appointment $appointment, int $hoursAhead = 24): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }

        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $branchName = $appointment->branch?->localized('name') ?? __('الفرع الرئيسي');
        $doctorName = $appointment->doctor?->name ?? $appointment->clinic?->doctor_name ?? __('طبيب العيادة');
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '';
        $timeArabic = str_replace(['AM', 'PM'], [__('ص'), __('م')], $time);

        if ($hoursAhead <= 3) {
            $title = __('تذكير: موعد كشفك بعد ساعتين - :clinic_name', ['clinic_name' => $clinicName]);
            $body = __('نذكرك بموعد كشفك اليوم الساعة :time_arabic مع :doctor_name بفرع :branch_name. نرجو الحضور قبل الموعد بـ 15 دقيقة.', ['time_arabic' => $timeArabic, 'doctor_name' => $doctorName, 'branch_name' => $branchName]);
        } else {
            $title = __('تذكير بموعد الكشف غداً - :clinic_name', ['clinic_name' => $clinicName]);
            $body = __('نذكرك بموعدك غداً (:date) الساعة :time_arabic مع :doctor_name بفرع :branch_name. يرجى تأكيد حضورك أو إعادة الجدولة إن طرأ ظرف.', ['date' => $date, 'time_arabic' => $timeArabic, 'doctor_name' => $doctorName, 'branch_name' => $branchName]);
        }

        // An online consultation: no branch to go to; the room opens an hour before.
        $isOnline = (string) $appointment->consultation_type === 'video_call';
        if ($isOnline) {
            if ($hoursAhead <= 12) {
                $title = __('استشارتك الأونلاين النهارده - :clinic_name', ['clinic_name' => $clinicName]);
                $body = __('نذكرك باستشارتك الأونلاين النهارده الساعة :time_arabic مع :doctor_name. زرار دخول الغرفة هيظهرلك في «مواعيدي» قبل الميعاد بساعة، واتأكد من النت والكاميرا والمايك.', ['time_arabic' => $timeArabic, 'doctor_name' => $doctorName]);
            } else {
                $title = __('استشارتك الأونلاين بكرة - :clinic_name', ['clinic_name' => $clinicName]);
                $body = __('نذكرك باستشارتك الأونلاين بكرة (:date) الساعة :time_arabic مع :doctor_name. زرار دخول الغرفة هيظهرلك في «مواعيدي» قبل الميعاد بساعة.', ['date' => $date, 'time_arabic' => $timeArabic, 'doctor_name' => $doctorName]);
            }
        }

        // The admin's template when there is one, in the patient's language
        // (an English patient gets the English template, or the text above).
        if (! $isOnline) ['title' => $title, 'body' => $body] = $this->renderPushTemplate(
            $hoursAhead <= 3 ? 'appointment_reminder_2h' : 'appointment_reminder_24h',
            [
                'clinic_name'  => $clinicName,
                'doctor_name'  => $doctorName,
                'branch_name'  => $branchName,
                'patient_name' => $appointment->patient?->name ?? __('عزيزي المريض'),
                'date'         => $date,
                'time'         => $timeArabic,
            ],
            $title,
            $body
        );

        // In-app card
        try {
            if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $appointment->clinic_id,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'appointment_attendance_reminder',
                    'title' => $title,
                    'message' => $body,
                    'icon' => 'alarm',
                    'color' => 'primary',
                    'action_url' => "/mobile/booking/appointment-details?appointment_id={$appointment->id}",
                    'action_label' => __('تفاصيل الموعد'),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[AttendanceReminder] Failed saving in-app notification: ' . $e->getMessage());
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);
        $payload = [
            'type' => 'appointment_attendance_reminder',
            'appointment_id' => (string) $appointment->id,
            'booking_code' => (string) $appointment->booking_code,
            'clinic_id' => (string) $appointment->clinic_id,
            'hours_ahead' => (string) $hoursAhead,
            'action_url' => "/mobile/booking/appointment-details?appointment_id={$appointment->id}",
            'reschedule_url' => "/mobile/booking/reschedule-cancel?appointment_id={$appointment->id}",
        ];

        if (! empty($tokens)) {
            $this->send($tokens, $title, $body, $payload);
        } else {
            \Illuminate\Support\Facades\Log::info('[AttendanceReminder] No device tokens for patient, reminder notification logged:', [
                'patient_id' => $appointment->patient_id,
                'appointment_id' => $appointment->id,
                'title' => $title,
                'body' => $body,
            ]);
        }
    }

    /**
     * Store order status change notification for purchasing patient.
     */
    public function notifyStoreOrderStatusChanged($order, string $newStatus): void
    {
        $localeGuard = $this->speakTo((int) ($order?->patient_id ?? 0));
        if (! $order || ! $order->patient_id) {
            return;
        }

        $clinicName = $order->clinic?->localized('name') ?? __('العيادة');
        $statusLabels = [
            'confirmed' => __('تم تأكيد طلبك'),
            'preparing' => __('جاري تجهيز طلبك في الصيدلية'),
            'shipping'  => __('طلبك في الطريق إليك (جاري الشحن)'),
            'delivered' => __('تم تسليم طلبك بنجاح'),
            'cancelled' => __('تم إلغاء طلبك'),
        ];
        $statusText = $statusLabels[$newStatus] ?? __('تحديث حالة الطلب: :new_status', ['new_status' => $newStatus]);
        $title = __('تحديث طلب المتجر #:order_number - :clinic_name', ['order_number' => $order->order_number, 'clinic_name' => $clinicName]);
        $body = __(':status_text. يمكنك متابعة مسار الشحنة والتفاصيل مباشرة من التطبيق.', ['status_text' => $statusText]);

        // In-app card
        try {
            if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $order->clinic_id,
                    'patient_id' => $order->patient_id,
                    'type' => 'store_order_status_update',
                    'title' => $title,
                    'message' => $body,
                    'icon' => $newStatus === 'delivered' ? 'task_alt' : ($newStatus === 'cancelled' ? 'cancel' : 'local_shipping'),
                    'color' => $newStatus === 'delivered' ? 'success' : ($newStatus === 'cancelled' ? 'danger' : 'primary'),
                    'action_url' => "/mobile/store/tracking?order_id={$order->order_number}",
                    'action_label' => __('تتبع الطلب'),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[StoreOrderNotification] Failed saving in-app notification: ' . $e->getMessage());
        }

        // FCM Push
        $tokens = $this->getPatientTokens($order->patient_id);
        if (! empty($tokens)) {
            $this->send($tokens, $title, $body, [
                'type' => 'store_order_status_update',
                'order_id' => (string) $order->id,
                'order_number' => (string) $order->order_number,
                'clinic_id' => (string) $order->clinic_id,
                'status' => (string) $newStatus,
                'action_url' => "/mobile/store/tracking?order_id={$order->order_number}",
            ]);
        }
    }

    /**
     * Notify clinic staff/doctor when a new store order is placed.
     */
    public function notifyNewStoreOrder($order): void
    {
        if (! $order) {
            return;
        }

        $clinicId = (int) $order->clinic_id;
        $staffIds = $this->staffIdsForClinic($clinicId);

        $this->toStaffByLanguage($staffIds, function (array $ids) use ($order, $clinicId): void {
            $title = __('طلب شراء جديد في متجر العيادة #:order_number', ['order_number' => $order->order_number]);
            $body = __('قام العميل :customer_name بطلب منتجات بقيمة :total ج.م.', ['customer_name' => $order->customer_name, 'total' => $order->total]);

            foreach (ClinicStaff::whereIn('id', $ids)->get() as $staff) {
                try {
                    if (\Illuminate\Support\Facades\Schema::connection((new \App\Models\CentralDatabaseNotification)->getConnectionName())->hasTable('notifications')) {
                        $staff->notifications()->create([
                            'id' => \Illuminate\Support\Str::uuid()->toString(),
                            'type' => 'App\Notifications\Staff\NewStoreOrderNotification',
                            'data' => [
                                'order_id' => $order->id,
                                'order_number' => $order->order_number,
                                'customer_name' => $order->customer_name,
                                'total' => $order->total,
                                'message' => $body,
                                'action_url' => '/mobile/doctor-admin/overview',
                            ],
                            'read_at' => null,
                        ]);
                    }
                } catch (\Throwable) {
                }
            }

            $staffTokens = $this->getStaffTokens($ids);
            if (! empty($staffTokens)) {
                $this->send($staffTokens, $title, $body, [
                    'type' => 'new_store_order',
                    'order_id' => (string) $order->id,
                    'order_number' => (string) $order->order_number,
                    'clinic_id' => (string) $clinicId,
                ]);
            }
        });
    }

    /**
     * Notify patient of live queue turn progression.
     */
    public function notifyQueueTurnProgress(Appointment $appointment, int $queueTurn, int $remainingAhead = 1): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }

        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $title = __('اقترب دورك في العيادة! - :clinic_name', ['clinic_name' => $clinicName]);
        $body = $remainingAhead <= 1
            ? __('عزيزي المريض، دورك الآن هو التالي (رقم #:queue_turn). يرجى الاستعداد للدخول لغرفة الكشف.', ['queue_turn' => $queueTurn])
            : __('عزيزي المريض، متبقي :remaining_ahead مرضى قبل دورك (رقم #:queue_turn). يرجى التواجد في صالة الانتظار.', ['remaining_ahead' => $remainingAhead, 'queue_turn' => $queueTurn]);

        // The admin's template when there is one, in the patient's language.
        ['title' => $title, 'body' => $body] = $this->renderPushTemplate('queue_turn_progress', [
            'clinic_name'  => $clinicName,
            'patient_name' => $appointment->patient?->name ?? __('عزيزي المريض'),
            'queue_turn'   => $queueTurn,
        ], $title, $body);

        // In-app card
        try {
            if (\App\Support\TableCheck::exists('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $appointment->clinic_id,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'queue_turn_progress',
                    'title' => $title,
                    'message' => $body,
                    'icon' => 'notifications_active',
                    'color' => 'primary',
                    'action_url' => '/mobile/booking/queue-tracker',
                    'action_label' => __('شاشة الانتظار'),
                ]);
            }
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[QueueProgressNotification] Failed saving in-app notification: ' . $e->getMessage());
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);
        if (! empty($tokens)) {
            $this->send($tokens, $title, $body, [
                'type' => 'queue_turn_progress',
                'appointment_id' => (string) $appointment->id,
                'queue_number' => (string) $queueTurn,
                'remaining_ahead' => (string) $remainingAhead,
                'clinic_id' => (string) $appointment->clinic_id,
                'action_url' => '/mobile/booking/queue-tracker',
            ]);
        }
    }

    /**
     * New appointment request notification.
     */
    /**
     * A booking became real after its online payment succeeded: tell the clinic team
     * once and send the patient a confirmation.
     */
    public function notifyPaidAppointment(Appointment $appointment): void
    {
        $this->notifyNewAppointment($appointment);
        $this->notifyAppointmentConfirmed($appointment);
    }

    /**
     * @param  int[]|null  $onlyStaffIds  limit to these staff (one language group)
     */
    protected function saveNewAppointmentForStaff(Appointment $appointment, string $title, string $body, ?array $onlyStaffIds = null): void
    {
        try {
            $notificationModel = new \App\Models\CentralDatabaseNotification;
            if (! \Illuminate\Support\Facades\Schema::connection($notificationModel->getConnectionName())->hasTable('notifications')) {
                return;
            }

            $staffMembers = ClinicStaff::where('clinic_id', (int) $appointment->clinic_id)
                ->where('is_active', true)
                ->when($onlyStaffIds !== null, fn ($q) => $q->whereIn('id', $onlyStaffIds))
                ->with('role.permissions')
                ->get()
                ->filter(fn (ClinicStaff $s) => $s->hasPermission('manage_appointments'));

            $isPending = $appointment->status === 'pending';
            $actionUrl = $isPending
                ? route('mobile.doctor-admin.pending-approvals', [], false)
                : route('mobile.doctor-admin.calendar', [], false);

            foreach ($staffMembers as $staffMember) {
                $staffMember->notifications()->create([
                    'id' => (string) \Illuminate\Support\Str::uuid(),
                    'type' => 'App\\Notifications\\Staff\\NewAppointmentNotification',
                    'data' => [
                        'type' => 'new_appointment',
                        'title' => $title,
                        'message' => $body,
                        'icon' => $isPending ? 'pending_actions' : 'event_available',
                        'color' => $isPending ? 'amber' : 'emerald',
                        'clinic_id' => (int) $appointment->clinic_id,
                        'appointment_id' => (int) $appointment->id,
                        'booking_code' => (string) $appointment->booking_code,
                        'action_url' => $actionUrl,
                        'action_label' => $isPending ? __('مراجعة الطلب') : __('عرض المواعيد'),
                    ],
                    'read_at' => null,
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('[PushNotification] Failed saving new appointment for staff.', [
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function notifyNewAppointment(Appointment $appointment, $actingUser = null): void
    {
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient || $actingUser === null) {
            $staffIds = $this->staffIdsForClinic((int) $appointment->clinic_id, 'manage_appointments');
            $sentToAnyPhone = false;

            $this->toStaffByLanguage($staffIds, function (array $ids) use ($appointment, $date, $time, &$sentToAnyPhone): void {
                $branchName = $appointment->branch?->localized('name') ?? __('الفرع الرئيسي');
                $patientName = $appointment->patient?->name ?? __('مريض جديد');
                $title = __('طلب حجز موعد جديد');
                $statusText = $appointment->status === 'confirmed' ? __('حجز جديد مؤكد') : __('حجز جديد قيد المراجعة');
                $body = __(':status_text من :patient_name ليوم :date الساعة :time في فرع :branch_name.', ['status_text' => $statusText, 'patient_name' => $patientName, 'date' => $date, 'time' => $time, 'branch_name' => $branchName]);
                ['title' => $title, 'body' => $body] = $this->renderPushTemplate('doctor_new_booking', $this->appointmentTemplateVariables($appointment), $title, $body);

                // Keep a copy in the staff notifications screen, not only the phone push.
                $this->saveNewAppointmentForStaff($appointment, $title, $body, $ids);

                $tokens = $this->getStaffTokens($ids);
                if (empty($tokens)) {
                    return;
                }
                $sentToAnyPhone = true;

                $this->send($tokens, $title, $body, [
                    'type' => 'new_appointment',
                    'appointment_id' => (string) $appointment->id,
                    'booking_code' => (string) $appointment->booking_code,
                    'clinic_id' => (string) $appointment->clinic_id,
                ]);
            });

            if (! $sentToAnyPhone) {
                Log::info('[PushNotification] No clinic staff phone registered for booking alerts', ['clinic_id' => $appointment->clinic_id]);
            }
        } else {
            $localeGuard = $this->speakTo((int) $appointment->patient_id);
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);

            $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
            $branchName = $appointment->branch?->localized('name') ?? __('الفرع الرئيسي');
            $title = __('حجز موعد جديد - :clinic_name', ['clinic_name' => $clinicName]);
            $body = __('تم تسجيل طلب حجز جديد لك ليوم :date الساعة :time في فرع :branch_name.', ['date' => $date, 'time' => $time, 'branch_name' => $branchName]);

            // Keep a copy in the patient's notifications screen, not only the phone push.
            $this->saveAppointmentCardForPatient($appointment, 'new_appointment', $title, $body, 'event_available', 'info');
            if (empty($tokens)) {
                return;
            }

            $this->send($tokens, $title, $body, [
                'type' => 'new_appointment',
                'appointment_id' => (string) $appointment->id,
                'booking_code' => (string) $appointment->booking_code,
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        }
    }

    /**
     * The clinic declined the patient's move: the booking is back at its old time.
     */
    public function notifyMoveDeclined(Appointment $appointment, ?string $reason = null): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }
        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? str_replace(['AM', 'PM'], [__('ص'), __('م')], date('h:i A', strtotime((string) $appointment->start_time))) : '';

        $title = __('تحديث بشأن تغيير ميعادك - :clinic_name', ['clinic_name' => $clinicName]);
        $body = __('العيادة اعتذرت عن تغيير الميعاد:reason، وحجزك رجع لميعاده القديم يوم :date الساعة :time.', [
            'reason' => $reason ? " ({$reason})" : '',
            'date' => $date,
            'time' => $time,
        ]);

        $this->saveAppointmentCardForPatient($appointment, 'appointment_move_declined', $title, $body, 'event_repeat', 'warning');
        $tokens = $this->getPatientTokens($appointment->patient_id);
        if (! empty($tokens)) {
            $this->send($tokens, $title, $body, [
                'type' => 'appointment_move_declined',
                'appointment_id' => (string) $appointment->id,
                'booking_code' => (string) $appointment->booking_code,
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        }
    }

    /**
     * Appointment rejected notification.
     */
    public function notifyAppointmentRejected(Appointment $appointment, ?string $reason = null): void
    {
        $localeGuard = $this->speakTo((int) $appointment->patient_id);
        if (! $appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);

        $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        $title = __('تحديث بشأن حجزك - :clinic_name', ['clinic_name' => $clinicName]);
        $reasonText = $reason ? ": {$reason}" : __(' من قِبل العيادة.');
        $body = __('نعتذر، تم رفض طلب حجزك ليوم :date:reason_text', ['date' => $date, 'reason_text' => $reasonText]);
        ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_rejected', $this->appointmentTemplateVariables($appointment, $reason), $title, $body);

        $this->saveAppointmentCardForPatient($appointment, 'appointment_rejected', $title, $body, 'event_busy', 'danger');
        if (empty($tokens)) {
            return;
        }

        $this->send($tokens, $title, $body, [
            'type' => 'appointment_rejected',
            'appointment_id' => (string) $appointment->id,
            'clinic_id' => (string) $appointment->clinic_id,
            'reason' => (string) ($reason ?? ''),
        ]);
    }

    /**
     * Appointment cancelled notification.
     */
    public function notifyAppointmentCancelled(
        Appointment $appointment,
        $actingUser = null,
        ?string $reason = null
    ): void {
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient) {
            $staffIds = $this->staffIdsForClinic((int) $appointment->clinic_id, 'manage_appointments');
            $this->toStaffByLanguage($staffIds, function (array $ids) use ($appointment, $date, $time, $reason): void {
                $tokens = $this->getStaffTokens($ids);
                if (empty($tokens)) {
                    return;
                }

                $patientName = $appointment->patient?->name ?? __('المريض');
                $title = __('إلغاء موعد كشف');
                $body = __('قام :patient_name بإلغاء موعده المقبول ليوم :date الساعة :time.', ['patient_name' => $patientName, 'date' => $date, 'time' => $time]).($reason ? __(' السبب: :reason', ['reason' => $reason]) : '');
                ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_cancelled_staff', $this->appointmentTemplateVariables($appointment, $reason ? __('السبب: :reason', ['reason' => $reason]) : null), $title, $body);

                $this->send($tokens, $title, $body, [
                    'type' => 'appointment_cancelled',
                    'appointment_id' => (string) $appointment->id,
                    'cancelled_by' => 'patient',
                    'clinic_id' => (string) $appointment->clinic_id,
                ]);
            });
        } else {
            $localeGuard = $this->speakTo((int) $appointment->patient_id);
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);

            $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
            $title = __('إلغاء الموعد - :clinic_name', ['clinic_name' => $clinicName]);
            $body = __('تم إلغاء موعدك ليوم :date الساعة :time.', ['date' => $date, 'time' => $time]).($reason ? __(' السبب: :reason', ['reason' => $reason]) : '');
            ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_cancelled_patient', $this->appointmentTemplateVariables($appointment, $reason ? __('السبب: :reason', ['reason' => $reason]) : null), $title, $body);

            $this->saveAppointmentCardForPatient($appointment, 'appointment_cancelled', $title, $body, 'event_busy', 'danger');
            if (empty($tokens)) {
                return;
            }

            $this->send($tokens, $title, $body, [
                'type' => 'appointment_cancelled',
                'appointment_id' => (string) $appointment->id,
                'cancelled_by' => 'clinic',
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        }
    }

    /**
     * Appointment rescheduled notification.
     */
    public function notifyAppointmentRescheduled(Appointment $appointment, $actingUser = null): void
    {
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient) {
            $staffIds = $this->staffIdsForClinic((int) $appointment->clinic_id, 'manage_appointments');
            $this->toStaffByLanguage($staffIds, function (array $ids) use ($appointment, $date, $time): void {
                $tokens = $this->getStaffTokens($ids);
                if (empty($tokens)) {
                    return;
                }

                $branchName = $appointment->branch?->localized('name') ?? __('الفرع');
                $patientName = $appointment->patient?->name ?? __('المريض');
                $title = __('تعديل موعد كشف');
                $body = __('قام المريض :patient_name بتعديل موعده ليصبح يوم :date الساعة :time في فرع :branch_name.', ['patient_name' => $patientName, 'date' => $date, 'time' => $time, 'branch_name' => $branchName]);
                ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_rescheduled_staff', $this->appointmentTemplateVariables($appointment), $title, $body);

                $this->send($tokens, $title, $body, [
                    'type' => 'appointment_rescheduled',
                    'appointment_id' => (string) $appointment->id,
                    'clinic_id' => (string) $appointment->clinic_id,
                ]);
            });
        } else {
            $localeGuard = $this->speakTo((int) $appointment->patient_id);
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);
            $clinicName = $appointment->clinic?->localized('name') ?? __('العيادة');
            $branchName = $appointment->branch?->localized('name') ?? __('الفرع');

            $title = __('تعديل موعد الحجز - :clinic_name', ['clinic_name' => $clinicName]);
            $body = __('تم تعديل موعد كشفك ليصبح يوم :date الساعة :time في فرع :branch_name.', ['date' => $date, 'time' => $time, 'branch_name' => $branchName]);
            ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_rescheduled_patient', $this->appointmentTemplateVariables($appointment), $title, $body);

            $this->saveAppointmentCardForPatient($appointment, 'appointment_rescheduled', $title, $body, 'edit_calendar', 'info');
            if (empty($tokens)) {
                return;
            }

            $this->send($tokens, $title, $body, [
                'type' => 'appointment_rescheduled',
                'appointment_id' => (string) $appointment->id,
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        }
    }

    // =========================================================================
    // 3.5 Video Call Telehealth Notifications
    // =========================================================================

    public function notifyVideoCallRequested($videoCall): void
    {
        if ($videoCall->clinic_staff_id) {
            $localeGuard = new \App\Support\LocaleGuard($this->staffLocale((int) $videoCall->clinic_staff_id));
            $tokens = $this->getStaffTokens((int) $videoCall->clinic_staff_id);
            $this->send($tokens, __('طلب استشارة فيديو جديدة'), __('طلب المريض :patient_name حجز استشارة فيديو يوم :call_date الساعة :start_time.', ['patient_name' => $videoCall->patient_name, 'call_date' => $videoCall->call_date, 'start_time' => $videoCall->start_time]), [
                'type' => 'video_call_requested',
                'call_id' => (string) $videoCall->id,
                'room_id' => (string) $videoCall->room_id,
            ]);
        }
    }

    public function notifyVideoCallApproved($videoCall): void
    {
        $localeGuard = $this->speakTo((int) $videoCall->patient_id);
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, __('تمت الموافقة على طلب استشارة الفيديو'), __('تمت الموافقة على موعدك. يرجى إتمام السداد خلال 3 ساعات لتأكيد الحجز وتفعيل رابط المكالمة.'), [
                'type' => 'video_call_approved',
                'call_id' => (string) $videoCall->id,
                'room_id' => (string) $videoCall->room_id,
                'deadline_at' => (string) $videoCall->payment_deadline_at,
            ]);
        }
    }

    public function notifyVideoCallRejected($videoCall, string $reason): void
    {
        $localeGuard = $this->speakTo((int) $videoCall->patient_id);
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, __('اعتذار عن موعد استشارة الفيديو'), __('نعتذر عن عدم إمكانية تأكيد الموعد للسبب التالي: :reason', ['reason' => $reason]), [
                'type' => 'video_call_rejected',
                'call_id' => (string) $videoCall->id,
                'reason' => $reason,
            ]);
        }
    }

    public function notifyVideoCallRescheduled($videoCall): void
    {
        $localeGuard = $this->speakTo((int) $videoCall->patient_id);
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, __('اقتراح موعد بديل لاستشارة الفيديو'), __('اقترحت العيادة موعداً بديلاً يوم :rescheduled_to_date الساعة :rescheduled_to_start_time. يرجى تأكيد قبولك أو رفضك للموعد.', ['rescheduled_to_date' => $videoCall->rescheduled_to_date, 'rescheduled_to_start_time' => $videoCall->rescheduled_to_start_time]), [
                'type' => 'video_call_rescheduled',
                'call_id' => (string) $videoCall->id,
                'new_date' => (string) $videoCall->rescheduled_to_date,
                'new_time' => (string) $videoCall->rescheduled_to_start_time,
            ]);
        }
    }

    public function notifyVideoCallConfirmed($videoCall): void
    {
        $localeGuard = $this->speakTo((int) $videoCall->patient_id);
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, __('تم تأكيد استشارة الفيديو بنجاح'), __('تم تأكيد موعدك يوم :call_date الساعة :start_time. يمكنك الانضمام للغرفة مباشرة في الموعد المحدد.', ['call_date' => $videoCall->call_date, 'start_time' => $videoCall->start_time]), [
                'type' => 'video_call_confirmed',
                'call_id' => (string) $videoCall->id,
                'room_id' => (string) $videoCall->room_id,
                'call_token' => (string) $videoCall->call_token,
            ]);
        }
    }

    public function notifyVideoCallCancelled($videoCall, string $reason, bool $hasRefund = false): void
    {
        $localeGuard = $this->speakTo((int) $videoCall->patient_id);
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $refundMsg = $hasRefund ? __(' وتم تسجيل طلب استرداد المبلغ كمعلق للمراجعة.') : '';
            $this->send($tokens, __('تم إلغاء استشارة الفيديو'), __('تم إلغاء موعد استشارة الفيديو: :reason:refund_msg', ['reason' => $reason, 'refund_msg' => $refundMsg]), [
                'type' => 'video_call_cancelled',
                'call_id' => (string) $videoCall->id,
                'has_refund' => $hasRefund ? '1' : '0',
            ]);
        }
    }

    // =========================================================================
    // 4. Token Management & Registration
    // =========================================================================

    /**
     * Register or update a device token for an authenticated user.
     */
    public function registerDeviceToken(Model $user, string $token, string $platform = 'android'): DeviceToken
    {
        return DeviceToken::updateOrCreate(
            ['token' => $token],
            [
                'tokenable_type' => $user->getMorphClass(),
                'tokenable_id' => $user->getKey(),
                'platform' => $platform ?: 'android',
            ]
        );
    }

    /**
     * Remove a device token for a user.
     */
    public function removeDeviceToken(Model $user, string $token): bool
    {
        return (bool) DeviceToken::where('token', $token)
            ->where('tokenable_type', $user->getMorphClass())
            ->where('tokenable_id', $user->getKey())
            ->delete();
    }

    // =========================================================================
    // 5. Helper Utilities
    // =========================================================================

    /**
     * Truncate long strings for notification preview.
     */
    private function truncate(string $text, int $limit = 100): string
    {
        return mb_strlen($text) > $limit
            ? mb_substr($text, 0, $limit - 3).'...'
            : $text;
    }
}
