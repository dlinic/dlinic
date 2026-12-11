<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * StorageConfigService
 * --------------------
 * Centralized runtime configuration and disk resolution for Cloudflare R2 and local fallback storage.
 * Reads Super Admin preferences from central platform_settings with short-lived caching.
 */
class StorageConfigService
{
    public const CACHE_KEY = 'platform_media_storage_settings_v1';

    /**
     * In-memory request-level memoized settings (already secret-decrypted) to avoid repeated cache/DB hits.
     *
     * @var array<string, mixed>|null
     */
    private static ?array $memoizedSettings = null;

    private static ?float $memoizedExpiresAt = null;

    /**
     * Request-level memoized disk existence checks to avoid repeated filesystem/S3 probes.
     *
     * @var array<string, bool>
     */
    private static array $diskExistsMemo = [];

    public const DEFAULT_SETTINGS = [
        'media_r2_enabled' => '0',
        'media_r2_account_id' => '',
        'media_r2_access_key_id' => '',
        'media_r2_secret_access_key' => '',
        'media_r2_public_bucket' => '',
        'media_r2_public_url' => '',
        'media_r2_private_bucket' => '',
        'media_quota_limit_gb' => '10',
        'media_quota_alert_percent' => '75',
        'media_chat_ephemeral_enabled' => '1',
        'media_chat_retention_days' => '7',
        'media_signed_url_ttl_minutes' => '15',
        'media_compress_images' => '1',
        'media_standard_image_quality' => '80',
        'media_standard_image_max_px' => '1600',
        'media_avatar_image_max_px' => '512',
        'media_medical_image_quality' => '88',
        'media_medical_image_max_px' => '2200',
        'media_video_max_mb' => '20',
        'media_pdf_max_mb' => '10',
        'media_ffmpeg_enabled' => '0',
        'media_story_expiration_hours' => '24',
        'media_video_expiration_days' => '7',
    ];

    /**
     * Load all storage settings from cache/central database with safe defaults.
     * The secret key remains encrypted inside the cache store and is only decrypted in memory.
     *
     * @return array<string, mixed>
     */
    public function getSettings(): array
    {
        if (self::$memoizedSettings !== null
            && self::$memoizedExpiresAt !== null
            && microtime(true) < self::$memoizedExpiresAt) {
            return self::$memoizedSettings;
        }

        $cached = Cache::get(self::CACHE_KEY);
        $loadedFromDb = false;

        if (! is_array($cached)) {
            $settings = self::DEFAULT_SETTINGS;

            try {
                $keys = array_keys(self::DEFAULT_SETTINGS);
                $rows = PlatformSetting::whereIn('key', $keys)->pluck('value', 'key');
                foreach ($rows as $key => $value) {
                    $settings[$key] = (string) ($value ?? self::DEFAULT_SETTINGS[$key]);
                }
                $loadedFromDb = true;
            } catch (\Throwable) {
                // Keep defaults when central table is unavailable (e.g. fresh bootstrap/tests).
            }

            // Fall back to environment values when DB settings have not been populated yet.
            $envMap = [
                'media_r2_account_id' => 'services.r2.account_id',
                'media_r2_access_key_id' => 'services.r2.access_key_id',
                'media_r2_public_bucket' => 'services.r2.public_bucket',
                'media_r2_public_url' => 'services.r2.public_url',
                'media_r2_private_bucket' => 'services.r2.private_bucket',
            ];

            foreach ($envMap as $settingKey => $configKey) {
                if (($settings[$settingKey] ?? '') === '' && ($envVal = (string) config($configKey, '')) !== '') {
                    $settings[$settingKey] = $envVal;
                }
            }

            $cached = $settings;

            if ($loadedFromDb) {
                Cache::put(self::CACHE_KEY, $cached, 60);
            }
        } else {
            $loadedFromDb = true;
        }

        $rawSecret = (string) ($cached['media_r2_secret_access_key'] ?? '');
        if ($rawSecret !== '') {
            $cached['media_r2_secret_access_key'] = $this->decryptSecret($rawSecret);
        } elseif (($envSecret = (string) config('services.r2.secret_access_key', '')) !== '') {
            $cached['media_r2_secret_access_key'] = $envSecret;
        }

        if ($loadedFromDb) {
            self::$memoizedSettings = $cached;
            self::$memoizedExpiresAt = microtime(true) + 60.0;
        }

        return $cached;
    }

    /**
     * Return settings safe to pass into Blade views (never includes plaintext R2 secret).
     *
     * @return array<string, mixed>
     */
    public function getSafeSettingsForView(): array
    {
        $settings = $this->getSettings();
        $settings['media_r2_secret_access_key'] = '';

        return $settings;
    }

    /**
     * Persist updated storage settings from Super Admin panel.
     * Preserves encrypted R2 secret key when left blank.
     *
     * @param  array<string, mixed>  $input
     */
    public function updateSettings(array $input): void
    {
        $booleanKeys = [
            'media_r2_enabled',
            'media_chat_ephemeral_enabled',
            'media_compress_images',
            'media_ffmpeg_enabled',
        ];

        foreach (array_keys(self::DEFAULT_SETTINGS) as $key) {
            if ($key === 'media_r2_secret_access_key') {
                $rawSecret = trim((string) ($input[$key] ?? ''));
                if ($rawSecret !== '') {
                    PlatformSetting::set($key, Crypt::encryptString($rawSecret));
                }
                continue;
            }

            if (in_array($key, $booleanKeys, true)) {
                if (array_key_exists($key, $input)) {
                    $boolVal = ! empty($input[$key]) && (string) $input[$key] !== '0';
                    PlatformSetting::set($key, $boolVal ? '1' : '0');
                }
                continue;
            }

            if (array_key_exists($key, $input)) {
                PlatformSetting::set($key, trim((string) ($input[$key] ?? '')));
            }
        }

        $this->forgetCache();
        $this->applyRuntimeConfig(true);
    }

    public static function resetInMemoryCache(): void
    {
        self::$memoizedSettings = null;
        self::$memoizedExpiresAt = null;
        self::$diskExistsMemo = [];
    }

    public static function forgetPublicExistsCache(?string $disk = null, ?string $path = null): void
    {
        if ($disk === null || $path === null) {
            self::$diskExistsMemo = [];

            return;
        }

        unset(self::$diskExistsMemo[$disk.':'.ltrim($path, '/')]);
    }

    public function publicFileExists(string $path, string $disk = 'public'): bool
    {
        $cleanPath = ltrim($path, '/');
        if ($cleanPath === '') {
            return false;
        }

        $key = $disk.':'.$cleanPath;
        if (array_key_exists($key, self::$diskExistsMemo)) {
            return self::$diskExistsMemo[$key];
        }

        try {
            $exists = Storage::disk($disk)->exists($cleanPath);
        } catch (\Throwable) {
            $exists = false;
        }

        self::$diskExistsMemo[$key] = $exists;

        return $exists;
    }

    public function forgetCache(): void
    {
        self::resetInMemoryCache();
        Cache::forget(self::CACHE_KEY);
    }

    public function hasSecretKey(): bool
    {
        $settings = $this->getSettings();

        return trim((string) ($settings['media_r2_secret_access_key'] ?? '')) !== '';
    }

    public function maskedSecretKey(): string
    {
        $secret = trim((string) ($this->getSettings()['media_r2_secret_access_key'] ?? ''));
        if ($secret === '') {
            return '';
        }

        if (strlen($secret) <= 6) {
            return str_repeat('•', strlen($secret));
        }

        return str_repeat('•', 16).substr($secret, -4);
    }

    /**
     * Dynamically bind Cloudflare R2 configuration onto Laravel's filesystems config.
     */
    public function applyRuntimeConfig(bool $forceReset = false): void
    {
        $settings = $this->getSettings();
        $accountId = trim((string) ($settings['media_r2_account_id'] ?? ''));
        $accessKey = trim((string) ($settings['media_r2_access_key_id'] ?? ''));
        $secretKey = trim((string) ($settings['media_r2_secret_access_key'] ?? ''));
        $publicBucket = trim((string) ($settings['media_r2_public_bucket'] ?? ''));
        $publicUrl = rtrim(trim((string) ($settings['media_r2_public_url'] ?? '')), '/');
        $privateBucket = trim((string) ($settings['media_r2_private_bucket'] ?? ''));

        $safeAccountId = preg_match('/^[a-zA-Z0-9_-]{6,64}$/', $accountId) === 1 ? $accountId : '';
        $endpoint = $safeAccountId !== ''
            ? "https://{$safeAccountId}.r2.cloudflarestorage.com"
            : (string) config('services.r2.endpoint', '');

        $isTesting = app()->runningUnitTests();
        $publicIsFaked = $this->isFakedLocalDisk('r2_public');
        $privateIsFaked = $this->isFakedLocalDisk('r2_private');

        if (! $publicIsFaked) {
            config([
                'filesystems.disks.r2_public' => [
                    'driver' => 's3',
                    'key' => $accessKey,
                    'secret' => $secretKey,
                    'region' => 'auto',
                    'bucket' => $publicBucket,
                    'url' => $publicUrl !== '' ? $publicUrl : null,
                    'endpoint' => $endpoint,
                    'use_path_style_endpoint' => false,
                    'visibility' => 'public',
                    'throw' => false,
                    'report' => false,
                ],
            ]);
        }

        if (! $privateIsFaked) {
            config([
                'filesystems.disks.r2_private' => [
                    'driver' => 's3',
                    'key' => $accessKey,
                    'secret' => $secretKey,
                    'region' => 'auto',
                    'bucket' => $privateBucket,
                    'endpoint' => $endpoint,
                    'use_path_style_endpoint' => false,
                    'visibility' => 'private',
                    'throw' => false,
                    'report' => false,
                ],
            ]);
        }

        if ($forceReset) {
            if (! $publicIsFaked) {
                Storage::forgetDisk('r2_public');
            }
            if (! $privateIsFaked) {
                Storage::forgetDisk('r2_private');
            }
        }
    }

    public function isR2Enabled(): bool
    {
        $settings = $this->getSettings();

        return ($settings['media_r2_enabled'] ?? '0') === '1'
            && trim((string) ($settings['media_r2_account_id'] ?? '')) !== ''
            && trim((string) ($settings['media_r2_access_key_id'] ?? '')) !== ''
            && trim((string) ($settings['media_r2_secret_access_key'] ?? '')) !== '';
    }

    public function publicDisk(): string
    {
        if (! $this->isR2Enabled()) {
            return 'public';
        }

        $bucket = trim((string) ($this->getSettings()['media_r2_public_bucket'] ?? ''));

        return $bucket !== '' ? 'r2_public' : 'public';
    }

    public function privateDisk(): string
    {
        if (! $this->isR2Enabled()) {
            return 'local';
        }

        $bucket = trim((string) ($this->getSettings()['media_r2_private_bucket'] ?? ''));

        return $bucket !== '' ? 'r2_private' : 'local';
    }

    /**
     * Resolve which disk actually holds an existing path (supports legacy local/public files).
     */
    public function resolveDiskForPath(?string $storedDisk, string $path, bool $isPrivate = false): string
    {
        if ($path === '') {
            return $storedDisk ?: ($isPrivate ? $this->privateDisk() : $this->publicDisk());
        }

        $candidates = array_values(array_unique(array_filter([
            $storedDisk,
            $isPrivate ? $this->privateDisk() : $this->publicDisk(),
            $isPrivate ? 'local' : 'public',
            $isPrivate ? 'public' : 'local',
        ])));

        foreach ($candidates as $disk) {
            if (in_array($disk, ['r2_public', 'r2_private'], true) && ! $this->isDiskConfigured($disk)) {
                continue;
            }

            try {
                if (Storage::disk($disk)->exists($path)) {
                    return $disk;
                }
            } catch (\Throwable $e) {
                Log::debug("StorageConfigService: probe failed on disk [{$disk}] for [{$path}]: ".$e->getMessage());
            }
        }

        return $storedDisk ?: ($isPrivate ? 'local' : 'public');
    }

    /**
     * Resolve a public asset URL supporting both local public storage and Cloudflare R2,
     * falling back to local public storage for legacy files uploaded prior to R2.
     */
    public function resolvePublicAssetUrl(?string $path, bool $useAssetHelper = true): ?string
    {
        if (! $path) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || str_contains($trimmed, '..') || str_contains($trimmed, '\\') || str_starts_with($trimmed, '//')) {
            return null;
        }

        if (str_contains($trimmed, ':')) {
            $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) && filter_var($trimmed, FILTER_VALIDATE_URL) !== false
                ? $trimmed
                : null;
        }

        $cleanPath = ltrim($trimmed, '/');
        if ($this->publicDisk() === 'r2_public' && ! $this->publicFileExists($cleanPath, 'public')) {
            return $this->publicUrl($cleanPath, 'r2_public');
        }

        return $useAssetHelper ? asset('storage/'.$cleanPath) : '/storage/'.$cleanPath;
    }

    /**
     * Resolve the WebP thumbnail URL for a public raster asset, falling back to the
     * full-size asset URL when no thumbnail is present (e.g. legacy uploads).
     */
    public function resolvePublicThumbnailUrl(?string $path, bool $useAssetHelper = true): ?string
    {
        if (! $path) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '' || str_contains($trimmed, '..') || str_contains($trimmed, '\\') || str_starts_with($trimmed, '//')) {
            return null;
        }

        if (str_contains($trimmed, ':')) {
            return $this->resolvePublicAssetUrl($trimmed, $useAssetHelper);
        }

        $cleanPath = ltrim($trimmed, '/');
        $thumbPath = MediaCompressionService::thumbnailPathFor($cleanPath);

        if ($thumbPath === null) {
            return $this->resolvePublicAssetUrl($cleanPath, $useAssetHelper);
        }

        if ($this->publicDisk() === 'r2_public' && ! $this->publicFileExists($cleanPath, 'public')) {
            if ($this->isFakedLocalDisk('r2_public') && ! $this->publicFileExists($thumbPath, 'r2_public')) {
                return $this->publicUrl($cleanPath, 'r2_public');
            }

            return $this->publicUrl($thumbPath, 'r2_public');
        }

        if ($this->publicFileExists($thumbPath, 'public')) {
            return $useAssetHelper ? asset('storage/'.$thumbPath) : '/storage/'.$thumbPath;
        }

        return $this->resolvePublicAssetUrl($cleanPath, $useAssetHelper);
    }

    /**
     * Build a public URL for public assets (R2 CDN URL or local /storage/... URL).
     */
    public function publicUrl(?string $path, ?string $storedDisk = null): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $cleanPath = ltrim($path, '/');
        $disk = $storedDisk ?: $this->publicDisk();

        if ($disk === 'r2_public') {
            $customUrl = rtrim(trim((string) ($this->getSettings()['media_r2_public_url'] ?? '')), '/');
            $scheme = strtolower((string) parse_url($customUrl, PHP_URL_SCHEME));
            if ($customUrl !== '' && in_array($scheme, ['https', 'http'], true)) {
                return $customUrl.'/'.$cleanPath;
            }

            try {
                return Storage::disk('r2_public')->url($cleanPath);
            } catch (\Throwable) {
                return '/storage/'.$cleanPath;
            }
        }

        return '/storage/'.$cleanPath;
    }

    /**
     * Generate a short-lived signed URL for private R2 files.
     */
    public function temporaryPrivateUrl(string $disk, string $path, ?string $downloadName = null, bool $inline = false): ?string
    {
        if ($disk !== 'r2_private' || ! $this->isDiskConfigured('r2_private')) {
            return null;
        }

        $ttlMinutes = max(1, min(120, (int) ($this->getSettings()['media_signed_url_ttl_minutes'] ?? 15)));
        $options = [];
        if ($downloadName !== null && $downloadName !== '') {
            $disposition = $inline ? 'inline' : 'attachment';
            $safeName = str_replace(['"', "\r", "\n"], '', basename($downloadName));
            $options['ResponseContentDisposition'] = "{$disposition}; filename=\"{$safeName}\"";
        }

        try {
            return Storage::disk('r2_private')->temporaryUrl($path, now()->addMinutes($ttlMinutes), $options);
        } catch (\Throwable $e) {
            Log::warning('StorageConfigService: Unable to sign private R2 URL: '.$e->getMessage());

            return null;
        }
    }

    public function isChatEphemeralEnabled(): bool
    {
        return ($this->getSettings()['media_chat_ephemeral_enabled'] ?? '1') === '1';
    }

    public function chatRetentionDays(): int
    {
        return max(1, min(90, (int) ($this->getSettings()['media_chat_retention_days'] ?? 7)));
    }

    public function signedUrlTtlMinutes(): int
    {
        return max(1, min(120, (int) ($this->getSettings()['media_signed_url_ttl_minutes'] ?? 15)));
    }

    public function quotaLimitBytes(): int
    {
        $gb = max(1, (float) ($this->getSettings()['media_quota_limit_gb'] ?? 10));

        return (int) round($gb * 1024 * 1024 * 1024);
    }

    public function quotaAlertPercent(): int
    {
        return max(10, min(99, (int) ($this->getSettings()['media_quota_alert_percent'] ?? 75)));
    }

    public function isImageCompressionEnabled(): bool
    {
        return ($this->getSettings()['media_compress_images'] ?? '1') === '1';
    }

    public function isFfmpegEnabled(): bool
    {
        return ($this->getSettings()['media_ffmpeg_enabled'] ?? '0') === '1';
    }

    public function storyExpirationHours(): int
    {
        return max(1, min(168, (int) ($this->getSettings()['media_story_expiration_hours'] ?? 24)));
    }

    public function videoExpirationDays(): int
    {
        return max(1, min(90, (int) ($this->getSettings()['media_video_expiration_days'] ?? 7)));
    }

    public function maxVideoBytes(): int
    {
        $mb = max(1, min(100, (int) ($this->getSettings()['media_video_max_mb'] ?? 20)));

        return $mb * 1024 * 1024;
    }

    public function maxPdfBytes(): int
    {
        $mb = max(1, min(50, (int) ($this->getSettings()['media_pdf_max_mb'] ?? 10)));

        return $mb * 1024 * 1024;
    }

    /**
     * @return array{quality: int, max_px: int}
     */
    public function compressionProfile(string $profile): array
    {
        $settings = $this->getSettings();

        return match ($profile) {
            'store_asset' => [
                'quality' => 95,
                'max_px' => 4096,
            ],
            'avatar' => [
                'quality' => max(40, min(95, (int) ($settings['media_standard_image_quality'] ?? 80))),
                'max_px' => max(128, min(1024, (int) ($settings['media_avatar_image_max_px'] ?? 512))),
            ],
            'medical' => [
                'quality' => max(60, min(98, (int) ($settings['media_medical_image_quality'] ?? 88))),
                'max_px' => max(800, min(4000, (int) ($settings['media_medical_image_max_px'] ?? 2200))),
            ],
            default => [
                'quality' => max(40, min(95, (int) ($settings['media_standard_image_quality'] ?? 80))),
                'max_px' => max(400, min(3000, (int) ($settings['media_standard_image_max_px'] ?? 1600))),
            ],
        };
    }

    /**
     * Test connectivity and read/write/delete permissions for both R2 buckets.
     *
     * @return array{success: bool, message: string, buckets: array<string, array<string, mixed>>}
     */
    public function testR2Connection(): array
    {
        $this->applyRuntimeConfig(true);
        $settings = $this->getSettings();

        if (trim((string) ($settings['media_r2_account_id'] ?? '')) === ''
            || trim((string) ($settings['media_r2_access_key_id'] ?? '')) === ''
            || trim((string) ($settings['media_r2_secret_access_key'] ?? '')) === '') {
            return [
                'success' => false,
                'message' => __('بيانات الربط غير مكتملة (Account ID / Access Key / Secret Key).'),
                'buckets' => [],
            ];
        }

        $results = [];
        $allSuccess = true;
        $hasAnyBucket = false;

        foreach (['r2_public' => 'media_r2_public_bucket', 'r2_private' => 'media_r2_private_bucket'] as $disk => $bucketKey) {
            $bucketName = trim((string) ($settings[$bucketKey] ?? ''));
            if ($bucketName === '') {
                $results[$disk] = [
                    'configured' => false,
                    'ok' => false,
                    'bucket' => '',
                    'message' => __('اسم الـ Bucket غير مُدخل.'),
                ];
                continue;
            }

            $hasAnyBucket = true;
            $probePath = '_r2_healthcheck/ping_'.bin2hex(random_bytes(6)).'.txt';
            $startedAt = microtime(true);

            try {
                // Force throw=true temporarily during connection testing so S3 errors surface cleanly.
                config(["filesystems.disks.{$disk}.throw" => true]);
                Storage::forgetDisk($disk);

                $storage = Storage::disk($disk);
                $storage->put($probePath, 'my_clinic_r2_ok');
                $exists = $storage->exists($probePath);
                $content = $exists ? $storage->get($probePath) : null;
                $storage->delete($probePath);

                $latencyMs = (int) round((microtime(true) - $startedAt) * 1000);
                $ok = $exists && $content === 'my_clinic_r2_ok';
                if (! $ok) {
                    $allSuccess = false;
                }

                $results[$disk] = [
                    'configured' => true,
                    'ok' => $ok,
                    'bucket' => $bucketName,
                    'latency_ms' => $latencyMs,
                    'message' => $ok
                        ? __('تم الاتصال والرفع والحذف بنجاح (:ms ms).', ['ms' => $latencyMs])
                        : __('تم الرفع لكن تعذر التحقق من قراءة الملف.'),
                ];
            } catch (\Throwable $e) {
                $allSuccess = false;
                Log::warning("R2 connection probe failed for disk [{$disk}] bucket [{$bucketName}]: ".$e->getMessage());
                $safeError = mb_substr(preg_replace('/[\r\n]+/', ' ', $e->getMessage()) ?? '', 0, 180);
                $results[$disk] = [
                    'configured' => true,
                    'ok' => false,
                    'bucket' => $bucketName,
                    'message' => __('فشل الاتصال: :error', ['error' => $safeError]),
                ];
            } finally {
                config(["filesystems.disks.{$disk}.throw" => false]);
                Storage::forgetDisk($disk);
            }
        }

        if (! $hasAnyBucket) {
            return [
                'success' => false,
                'message' => __('يرجى إدخال اسم Public Bucket أو Private Bucket على الأقل قبل الاختبار.'),
                'buckets' => $results,
            ];
        }

        return [
            'success' => $allSuccess,
            'message' => $allSuccess
                ? __('تم اختبار الاتصال بـ Cloudflare R2 بنجاح تام.')
                : __('تعذر الاتصال بأحد الـ Buckets. راجع التفاصيل أدناه.'),
            'buckets' => $results,
        ];
    }

    private function isDiskConfigured(string $disk): bool
    {
        if ($this->isFakedLocalDisk($disk)) {
            return true;
        }

        return $this->isR2Enabled()
            && trim((string) config("filesystems.disks.{$disk}.bucket", '')) !== '';
    }

    private function isFakedLocalDisk(string $disk): bool
    {
        if (! app()->runningUnitTests()) {
            return false;
        }

        if (config("filesystems.disks.{$disk}.driver") === 'local') {
            return true;
        }

        try {
            $disks = (fn () => $this->disks)->call(Storage::getFacadeRoot());

            return isset($disks[$disk])
                && $disks[$disk]->getAdapter() instanceof \League\Flysystem\Local\LocalFilesystemAdapter;
        } catch (\Throwable) {
            return false;
        }
    }

    private function decryptSecret(string $stored): string
    {
        if ($stored === '') {
            return '';
        }

        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return $stored;
        }
    }
}
