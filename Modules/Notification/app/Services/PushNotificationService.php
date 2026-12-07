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
    public function sendWithReport(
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
            'clinic_name' => (string) ($appointment->clinic?->name ?? ''),
            'branch_name' => (string) ($appointment->branch?->name ?? ''),
            'branch_address' => $appointment->branch?->address ? '('.$appointment->branch->address.')' : '',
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

        return DeviceToken::whereIn('tokenable_type', [
                Patient::class,
                'App\\Models\\Patient',
                'Modules\\Patient\\Models\\Patient',
            ])
            ->whereIn('tokenable_id', $ids)
            ->pluck('token')
            ->toArray();
    }

    /**
     * Get tokens for staff ID(s).
     *
     * @param  int|int[]  $staffIds
     * @return string[]
     */
    public function getStaffTokens(int|array $staffIds): array
    {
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
     * Get tokens for clinic staff, optionally filtered by permission.
     *
     * @return string[]
     */
    public function getStaffTokensForClinic(int $clinicId, ?string $permission = null): array
    {
        $staffQuery = ClinicStaff::where('clinic_id', $clinicId)
            ->where('is_active', true);

        if ($permission) {
            $staffQuery->with('role.permissions');
            $staff = $staffQuery->get()->filter(fn (ClinicStaff $s) => $s->hasPermission($permission));
            $staffIds = $staff->pluck('id')->toArray();
        } else {
            $staffIds = $staffQuery->pluck('id')->toArray();
        }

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
        // تخصيص نص الإشعار بناءً على نوع الرسالة (نص، تسجيل صوتي، أو مرفق)
        $bodyText = match ($message->type) {
            'voice' => 'أرسل تسجيلاً صوتياً 🎤',
            'attachment' => 'أرسل ملفاً مرفقاً: '.($message->file_name ?? 'مستند طبي 📎'),
            default => ! empty($message->message) ? $this->truncate($message->message) : 'أرسل رسالة جديدة',
        };

        if ($message->sender_type === 'patient') {
            $tokens = $this->getStaffTokensForClinic($conversation->clinic_id, 'manage_chat');
            $patientName = $conversation->patient?->name ?? 'مريض';
            $title = "رسالة جديدة من {$patientName}";
            $body = $bodyText;
        } else {
            $tokens = $this->getPatientTokens($conversation->patient_id);
            $clinicName = $conversation->clinic?->name ?? 'العيادة';
            $title = "رسالة جديدة من {$clinicName}";
            $body = $bodyText;
        }

        if (empty($tokens)) {
            return false;
        }

        return $this->send($tokens, $title, $body, [
            'type' => 'new_chat_message',
            'message_type' => (string) ($message->type ?? 'text'),
            'conversation_id' => (string) $conversation->id,
            'clinic_id' => (string) $conversation->clinic_id,
        ]);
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

        $tokens = $this->getPatientTokens($patientIds);
        if (empty($tokens)) {
            return;
        }

        $clinicName = $branch->clinic?->name ?? 'العيادة';
        $branchName = $branch->name;

        $title = "إلغاء المواعيد - {$clinicName}";
        $body = "نعتذر منكم، تم إلغاء جميع مواعيد يوم {$date} في فرع {$branchName}. يرجى حجز موعد جديد أو التواصل معنا.";

        $this->send($tokens, $title, $body, [
            'type' => 'day_cancelled',
            'branch_id' => (string) $branch->id,
            'clinic_id' => (string) $branch->clinic_id,
            'date' => $date,
        ]);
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
                'action_label' => 'تفاصيل الحجز',
            ]);
        } catch (\Throwable $e) {
            Log::warning('[PushNotification] Failed saving in-app booking notification', [
                'type' => $type,
                'appointment_id' => $appointment->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function notifyAppointmentConfirmed(Appointment $appointment): void
    {
        if (! $appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع الرئيسي';
        $branchAddress = $appointment->branch?->address;

        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        $time = $appointment->start_time
            ? date('H:i', strtotime($appointment->start_time))
            : '';

        $title = "تأكيد الحجز - {$clinicName}";
        $locationText = $branchAddress ? " ({$branchAddress})" : '';
        $body = "تم تأكيد حجز موعدك بنجاح! التاريخ: {$date} | الوقت: {$time} | الفرع: {$branchName}{$locationText}. كود الحجز: {$appointment->booking_code}";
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
        if (! $appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $title = "تمت الموافقة على طلب الحجز - {$clinicName}";
        $body = 'تمت مراجعة والموافقة على موعدك بنجاح! يرجى إتمام عملية الدفع الإلكتروني لتثبيت وتأكيد الحجز.';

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
        if (! $appointment->patient_id) {
            return;
        }

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $title = "تنبيه قرب انتهاء مهلة السداد - {$clinicName}";
        $body = "تنبيه: متبقي أقل من {$remainingHours} ساعات لإتمام سداد حجزك قبل إلغائه تلقائياً وإتاحته لمرضى آخرين.";

        // In-app card
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $appointment->clinic_id,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'payment_deadline_reminder',
                    'title' => $title,
                    'message' => $body,
                    'icon' => 'schedule',
                    'color' => 'warning',
                    'action_url' => route('mobile.booking.payment', ['booking_code' => $appointment->booking_code]),
                    'action_label' => 'سداد الآن',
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
        if (! $appointment->patient_id) {
            return;
        }

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع الرئيسي';
        $doctorName = $appointment->doctor?->name ?? $appointment->clinic?->doctor_name ?? 'طبيب العيادة';
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('h:i A', strtotime($appointment->start_time)) : '';
        $timeArabic = str_replace(['AM', 'PM'], ['ص', 'م'], $time);

        if ($hoursAhead <= 3) {
            $title = "تذكير: موعد كشفك بعد ساعتين - {$clinicName}";
            $body = "نذكرك بموعد كشفك اليوم الساعة {$timeArabic} مع {$doctorName} بفرع {$branchName}. نرجو الحضور قبل الموعد بـ 15 دقيقة.";
        } else {
            $title = "تذكير بموعد الكشف غداً - {$clinicName}";
            $body = "نذكرك بموعدك غداً ({$date}) الساعة {$timeArabic} مع {$doctorName} بفرع {$branchName}. يرجى تأكيد حضورك أو إعادة الجدولة إن طرأ ظرف.";
        }

        // Dynamic template integration
        try {
            if (class_exists(\Modules\Notification\Models\PushNotificationTemplate::class) && \Illuminate\Support\Facades\Schema::connection((new \Modules\Notification\Models\PushNotificationTemplate)->getConnectionName())->hasTable('push_notification_templates')) {
                $triggerKey = $hoursAhead <= 3 ? 'appointment_reminder_2h' : 'appointment_reminder_24h';
                $template = \Modules\Notification\Models\PushNotificationTemplate::where('trigger_key', $triggerKey)->where('is_active', true)->first();
                if ($template) {
                    $rendered = $template->render([
                        'clinic_name'  => $clinicName,
                        'doctor_name'  => $doctorName,
                        'branch_name'  => $branchName,
                        'patient_name' => $appointment->patient?->name ?? 'عزيزي المريض',
                        'date'         => $date,
                        'time'         => $timeArabic,
                    ]);
                    $title = $rendered['title'];
                    $body = $rendered['body'];
                }
            }
        } catch (\Throwable) {
            // Graceful fallback to default strings
        }

        // In-app card
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $appointment->clinic_id,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'appointment_attendance_reminder',
                    'title' => $title,
                    'message' => $body,
                    'icon' => 'alarm',
                    'color' => 'primary',
                    'action_url' => "/mobile/booking/appointment-details?appointment_id={$appointment->id}",
                    'action_label' => 'تفاصيل الموعد',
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
            'confirm_url' => "/api/v1/appointments/{$appointment->id}/confirm-attendance",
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
        if (! $order || ! $order->patient_id) {
            return;
        }

        $clinicName = $order->clinic?->name ?? 'العيادة';
        $statusLabels = [
            'confirmed' => 'تم تأكيد طلبك',
            'preparing' => 'جاري تجهيز طلبك في الصيدلية',
            'shipping'  => 'طلبك في الطريق إليك (جاري الشحن)',
            'delivered' => 'تم تسليم طلبك بنجاح',
            'cancelled' => 'تم إلغاء طلبك',
        ];
        $statusText = $statusLabels[$newStatus] ?? "تحديث حالة الطلب: {$newStatus}";
        $title = "تحديث طلب المتجر #{$order->order_number} - {$clinicName}";
        $body = "{$statusText}. يمكنك متابعة مسار الشحنة والتفاصيل مباشرة من التطبيق.";

        // In-app card
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $order->clinic_id,
                    'patient_id' => $order->patient_id,
                    'type' => 'store_order_status_update',
                    'title' => $title,
                    'message' => $body,
                    'icon' => $newStatus === 'delivered' ? 'task_alt' : ($newStatus === 'cancelled' ? 'cancel' : 'local_shipping'),
                    'color' => $newStatus === 'delivered' ? 'success' : ($newStatus === 'cancelled' ? 'danger' : 'primary'),
                    'action_url' => "/mobile/store/tracking?order_id={$order->order_number}",
                    'action_label' => 'تتبع الطلب',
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
        $title = "طلب شراء جديد في متجر العيادة #{$order->order_number}";
        $body = "قام العميل {$order->customer_name} بطلب منتجات بقيمة {$order->total} ج.م.";

        $staffList = ClinicStaff::where('clinic_id', $clinicId)->where('is_active', true)->get();
        foreach ($staffList as $staff) {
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

        $staffTokens = DeviceToken::whereIn('tokenable_type', [ClinicStaff::class, \Modules\Clinic\Models\ClinicStaff::class])
            ->whereIn('tokenable_id', $staffList->pluck('id')->toArray())
            ->pluck('token')
            ->toArray();

        if (! empty($staffTokens)) {
            $this->send($staffTokens, $title, $body, [
                'type' => 'new_store_order',
                'order_id' => (string) $order->id,
                'order_number' => (string) $order->order_number,
                'clinic_id' => (string) $clinicId,
            ]);
        }
    }

    /**
     * Notify patient of live queue turn progression.
     */
    public function notifyQueueTurnProgress(Appointment $appointment, int $queueTurn, int $remainingAhead = 1): void
    {
        if (! $appointment->patient_id) {
            return;
        }

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $title = "اقترب دورك في العيادة! - {$clinicName}";
        $body = $remainingAhead <= 1
            ? "عزيزي المريض، دورك الآن هو التالي (رقم #{$queueTurn}). يرجى الاستعداد للدخول لغرفة الكشف."
            : "عزيزي المريض، متبقي {$remainingAhead} مرضى قبل دورك (رقم #{$queueTurn}). يرجى التواجد في صالة الانتظار.";

        // Dynamic template check
        try {
            if (class_exists(\Modules\Notification\Models\PushNotificationTemplate::class) && \Illuminate\Support\Facades\Schema::connection((new \Modules\Notification\Models\PushNotificationTemplate)->getConnectionName())->hasTable('push_notification_templates')) {
                $template = \Modules\Notification\Models\PushNotificationTemplate::where('trigger_key', 'queue_turn_progress')->where('is_active', true)->first();
                if ($template) {
                    $rendered = $template->render([
                        'clinic_name'  => $clinicName,
                        'patient_name' => $appointment->patient?->name ?? 'عزيزي المريض',
                        'queue_turn'   => $queueTurn,
                    ]);
                    $title = $rendered['title'];
                    $body = $rendered['body'];
                }
            }
        } catch (\Throwable) {
        }

        // In-app card
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('mobile_patient_notifications')) {
                \Modules\Notification\Models\MobilePatientNotification::create([
                    'clinic_id' => $appointment->clinic_id,
                    'patient_id' => $appointment->patient_id,
                    'type' => 'queue_turn_progress',
                    'title' => $title,
                    'message' => $body,
                    'icon' => 'notifications_active',
                    'color' => 'primary',
                    'action_url' => '/mobile/booking/queue-tracker',
                    'action_label' => 'شاشة الانتظار',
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

    protected function saveNewAppointmentForStaff(Appointment $appointment, string $title, string $body): void
    {
        try {
            $notificationModel = new \App\Models\CentralDatabaseNotification;
            if (! \Illuminate\Support\Facades\Schema::connection($notificationModel->getConnectionName())->hasTable('notifications')) {
                return;
            }

            $staffMembers = ClinicStaff::where('clinic_id', (int) $appointment->clinic_id)
                ->where('is_active', true)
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
                        'action_label' => $isPending ? 'مراجعة الطلب' : 'عرض المواعيد',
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
        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع الرئيسي';
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient || $actingUser === null) {
            $patientName = $appointment->patient?->name ?? 'مريض جديد';
            $title = 'طلب حجز موعد جديد';
            $statusText = $appointment->status === 'confirmed' ? 'حجز جديد مؤكد' : 'حجز جديد قيد المراجعة';
            $body = "{$statusText} من {$patientName} ليوم {$date} الساعة {$time} في فرع {$branchName}.";
            ['title' => $title, 'body' => $body] = $this->renderPushTemplate('doctor_new_booking', $this->appointmentTemplateVariables($appointment), $title, $body);

            // Keep a copy in the staff notifications screen, not only the phone push.
            $this->saveNewAppointmentForStaff($appointment, $title, $body);

            $tokens = $this->getStaffTokensForClinic((int) $appointment->clinic_id, 'manage_appointments');
            if (empty($tokens)) {
                Log::info('[PushNotification] No clinic staff phone registered for booking alerts', ['clinic_id' => $appointment->clinic_id]);

                return;
            }

            $this->send($tokens, $title, $body, [
                'type' => 'new_appointment',
                'appointment_id' => (string) $appointment->id,
                'booking_code' => (string) $appointment->booking_code,
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        } else {
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);
            if (empty($tokens)) {
                return;
            }

            $title = "حجز موعد جديد - {$clinicName}";
            $body = "تم تسجيل طلب حجز جديد لك ليوم {$date} الساعة {$time} في فرع {$branchName}.";

            $this->send($tokens, $title, $body, [
                'type' => 'new_appointment',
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
        if (! $appointment->patient_id) {
            return;
        }

        $tokens = $this->getPatientTokens($appointment->patient_id);

        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');

        $title = "تحديث بشأن حجزك - {$clinicName}";
        $reasonText = $reason ? ": {$reason}" : ' من قِبل العيادة.';
        $body = "نعتذر، تم رفض طلب حجزك ليوم {$date}{$reasonText}";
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
            $tokens = $this->getStaffTokensForClinic((int) $appointment->clinic_id, 'manage_appointments');
            if (empty($tokens)) {
                return;
            }

            $patientName = $appointment->patient?->name ?? 'المريض';
            $title = 'إلغاء موعد كشف';
            $body = "قام {$patientName} بإلغاء موعده المقبول ليوم {$date} الساعة {$time}.".($reason ? " السبب: {$reason}" : '');
            ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_cancelled_staff', $this->appointmentTemplateVariables($appointment, $reason ? "السبب: {$reason}" : null), $title, $body);

            $this->send($tokens, $title, $body, [
                'type' => 'appointment_cancelled',
                'appointment_id' => (string) $appointment->id,
                'cancelled_by' => 'patient',
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        } else {
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);

            $clinicName = $appointment->clinic?->name ?? 'العيادة';
            $title = "إلغاء الموعد - {$clinicName}";
            $body = "تم إلغاء موعدك ليوم {$date} الساعة {$time}.".($reason ? " السبب: {$reason}" : '');
            ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_cancelled_patient', $this->appointmentTemplateVariables($appointment, $reason ? "السبب: {$reason}" : null), $title, $body);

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
        $clinicName = $appointment->clinic?->name ?? 'العيادة';
        $branchName = $appointment->branch?->name ?? 'الفرع';
        $date = is_string($appointment->appointment_date)
            ? $appointment->appointment_date
            : $appointment->appointment_date?->format('Y-m-d');
        $time = $appointment->start_time ? date('H:i', strtotime($appointment->start_time)) : '';

        if ($actingUser instanceof Patient) {
            $tokens = $this->getStaffTokensForClinic((int) $appointment->clinic_id, 'manage_appointments');
            if (empty($tokens)) {
                return;
            }

            $patientName = $appointment->patient?->name ?? 'المريض';
            $title = 'تعديل موعد كشف';
            $body = "قام المريض {$patientName} بتعديل موعده ليصبح يوم {$date} الساعة {$time} في فرع {$branchName}.";
            ['title' => $title, 'body' => $body] = $this->renderPushTemplate('appointment_rescheduled_staff', $this->appointmentTemplateVariables($appointment), $title, $body);

            $this->send($tokens, $title, $body, [
                'type' => 'appointment_rescheduled',
                'appointment_id' => (string) $appointment->id,
                'clinic_id' => (string) $appointment->clinic_id,
            ]);
        } else {
            $tokens = $this->getPatientTokens((int) $appointment->patient_id);

            $title = "تعديل موعد الحجز - {$clinicName}";
            $body = "تم تعديل موعد كشفك ليصبح يوم {$date} الساعة {$time} في فرع {$branchName}.";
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
            $tokens = $this->getStaffTokens((int) $videoCall->clinic_staff_id);
            $this->send($tokens, 'طلب استشارة فيديو جديدة', "طلب المريض {$videoCall->patient_name} حجز استشارة فيديو يوم {$videoCall->call_date} الساعة {$videoCall->start_time}.", [
                'type' => 'video_call_requested',
                'call_id' => (string) $videoCall->id,
                'room_id' => (string) $videoCall->room_id,
            ]);
        }
    }

    public function notifyVideoCallApproved($videoCall): void
    {
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, 'تمت الموافقة على طلب استشارة الفيديو', 'تمت الموافقة على موعدك. يرجى إتمام السداد خلال 3 ساعات لتأكيد الحجز وتفعيل رابط المكالمة.', [
                'type' => 'video_call_approved',
                'call_id' => (string) $videoCall->id,
                'room_id' => (string) $videoCall->room_id,
                'deadline_at' => (string) $videoCall->payment_deadline_at,
            ]);
        }
    }

    public function notifyVideoCallRejected($videoCall, string $reason): void
    {
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, 'اعتذار عن موعد استشارة الفيديو', "نعتذر عن عدم إمكانية تأكيد الموعد للسبب التالي: {$reason}", [
                'type' => 'video_call_rejected',
                'call_id' => (string) $videoCall->id,
                'reason' => $reason,
            ]);
        }
    }

    public function notifyVideoCallRescheduled($videoCall): void
    {
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, 'اقتراح موعد بديل لاستشارة الفيديو', "اقترحت العيادة موعداً بديلاً يوم {$videoCall->rescheduled_to_date} الساعة {$videoCall->rescheduled_to_start_time}. يرجى تأكيد قبولك أو رفضك للموعد.", [
                'type' => 'video_call_rescheduled',
                'call_id' => (string) $videoCall->id,
                'new_date' => (string) $videoCall->rescheduled_to_date,
                'new_time' => (string) $videoCall->rescheduled_to_start_time,
            ]);
        }
    }

    public function notifyVideoCallConfirmed($videoCall): void
    {
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $this->send($tokens, 'تم تأكيد استشارة الفيديو بنجاح', "تم تأكيد موعدك يوم {$videoCall->call_date} الساعة {$videoCall->start_time}. يمكنك الانضمام للغرفة مباشرة في الموعد المحدد.", [
                'type' => 'video_call_confirmed',
                'call_id' => (string) $videoCall->id,
                'room_id' => (string) $videoCall->room_id,
                'call_token' => (string) $videoCall->call_token,
            ]);
        }
    }

    public function notifyVideoCallCancelled($videoCall, string $reason, bool $hasRefund = false): void
    {
        if ($videoCall->patient_id) {
            $tokens = $this->getPatientTokens((int) $videoCall->patient_id);
            $refundMsg = $hasRefund ? ' وتم تسجيل طلب استرداد المبلغ كمعلق للمراجعة.' : '';
            $this->send($tokens, 'تم إلغاء استشارة الفيديو', "تم إلغاء موعد استشارة الفيديو: {$reason}{$refundMsg}", [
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
