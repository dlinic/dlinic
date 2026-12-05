<?php

declare(strict_types=1);

namespace App\Services\Storage;

use App\Models\MediaStorageEntry;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Modules\Notification\Services\AdminNotificationService;

/**
 * MediaStorageLedgerService
 * -------------------------
 * Tracks active media objects across central and tenant modules so the Super Admin
 * can monitor usage against the 10 GB Cloudflare R2 Free Tier in real time.
 */
class MediaStorageLedgerService
{
    public const USED_BYTES_CACHE_KEY = 'media_storage_used_bytes_v1';

    public const QUOTA_ALERT_SENT_CACHE_KEY = 'media_storage_quota_alert_sent';

    public const CATEGORY_LABELS = [
        'chat' => 'مرفقات الشات المؤقتة',
        'story' => 'ستوريز العيادات (24 ساعة)',
        'clinic_video' => 'فيديوهات العيادات',
        'medical' => 'السجلات الطبية (روشتات وتحاليل)',
        'clinic_photo' => 'صور وشعارات العيادات والأطباء',
        'banner' => 'البنرات الإعلانية',
    ];

    /**
     * In-process cache of table existence checks per connection to avoid extra SHOW TABLES queries.
     *
     * @var array<string, bool>
     */
    private static array $tableExistsCache = [];

    public function __construct(
        protected StorageConfigService $storageConfig
    ) {}

    private function hasLedgerTable(?string $connection): bool
    {
        if (app()->runningUnitTests()) {
            return Schema::connection($connection)->hasTable('media_storage_entries');
        }

        $key = $connection ?: 'default';
        if (! array_key_exists($key, self::$tableExistsCache)) {
            self::$tableExistsCache[$key] = Schema::connection($connection)->hasTable('media_storage_entries');
        }

        return self::$tableExistsCache[$key];
    }

    public function recordUpload(
        string $category,
        string $disk,
        string $path,
        int $storedSizeBytes,
        ?int $originalSizeBytes = null,
        ?int $clinicId = null,
        ?string $mimeType = null,
        ?string $entityType = null,
        ?int $entityId = null
    ): void {
        if ($path === '') {
            return;
        }

        try {
            $connection = (new MediaStorageEntry())->getConnectionName();
            if (! $this->hasLedgerTable($connection)) {
                return;
            }

            $cleanPath = ltrim($path, '/');
            $hash = MediaStorageEntry::hashPath($disk, $cleanPath);
            $newStoredBytes = max(0, $storedSizeBytes);

            $existing = MediaStorageEntry::where('path_hash', $hash)
                ->first(['stored_size_bytes', 'purged_at']);
            $previousBytes = ($existing && $existing->purged_at === null)
                ? (int) $existing->stored_size_bytes
                : 0;

            MediaStorageEntry::updateOrCreate(
                ['path_hash' => $hash],
                [
                    'clinic_id' => $clinicId,
                    'category' => $category,
                    'disk' => $disk,
                    'path' => $cleanPath,
                    'original_size_bytes' => max(0, $originalSizeBytes ?? $storedSizeBytes),
                    'stored_size_bytes' => $newStoredBytes,
                    'mime_type' => $mimeType ? mb_substr($mimeType, 0, 100) : null,
                    'entity_type' => $entityType ? mb_substr($entityType, 0, 80) : null,
                    'entity_id' => $entityId,
                    'purged_at' => null,
                ]
            );

            $cachedUsed = Cache::get(self::USED_BYTES_CACHE_KEY);
            if ($cachedUsed !== null) {
                $delta = $newStoredBytes - $previousBytes;
                Cache::put(self::USED_BYTES_CACHE_KEY, max(0, (int) $cachedUsed + $delta), 300);
            }

            $this->checkQuotaAlert();
        } catch (\Throwable $e) {
            Log::debug('MediaStorageLedgerService::recordUpload skipped: '.$e->getMessage());
        }
    }

    public function markPurged(string $disk, ?string $path): void
    {
        if (! $path) {
            return;
        }

        try {
            $connection = (new MediaStorageEntry())->getConnectionName();
            if (! $this->hasLedgerTable($connection)) {
                return;
            }

            $cleanPath = ltrim($path, '/');
            $hash = MediaStorageEntry::hashPath($disk, $cleanPath);

            $entry = MediaStorageEntry::where('path_hash', $hash)
                ->whereNull('purged_at')
                ->first(['id', 'stored_size_bytes']);

            if ($entry) {
                MediaStorageEntry::whereKey($entry->id)
                    ->whereNull('purged_at')
                    ->update(['purged_at' => now()]);

                $cachedUsed = Cache::get(self::USED_BYTES_CACHE_KEY);
                if ($cachedUsed !== null) {
                    Cache::put(
                        self::USED_BYTES_CACHE_KEY,
                        max(0, (int) $cachedUsed - (int) $entry->stored_size_bytes),
                        300
                    );
                }
            }
        } catch (\Throwable $e) {
            Log::debug('MediaStorageLedgerService::markPurged skipped: '.$e->getMessage());
        }
    }

    /**
     * Build quota dashboard summary for Super Admin.
     *
     * @return array<string, mixed>
     */
    public function getQuotaSummary(): array
    {
        $limitBytes = $this->storageConfig->quotaLimitBytes();
        $alertPercent = $this->storageConfig->quotaAlertPercent();

        $emptyCategories = [];
        foreach (self::CATEGORY_LABELS as $key => $label) {
            $emptyCategories[$key] = [
                'key' => $key,
                'label' => $label,
                'files_count' => 0,
                'stored_bytes' => 0,
                'original_bytes' => 0,
                'saved_bytes' => 0,
                'formatted_size' => '0 B',
            ];
        }

        try {
            $connection = (new MediaStorageEntry())->getConnectionName();
            if (! $this->hasLedgerTable($connection)) {
                return $this->formatSummary(0, 0, 0, 0, $limitBytes, $alertPercent, $emptyCategories);
            }

            $rows = MediaStorageEntry::query()
                ->whereNull('purged_at')
                ->selectRaw('category, COUNT(*) as files_count, COALESCE(SUM(stored_size_bytes), 0) as stored_bytes, COALESCE(SUM(original_size_bytes), 0) as original_bytes')
                ->groupBy('category')
                ->get();

            $totalStored = 0;
            $totalOriginal = 0;
            $totalFiles = 0;

            foreach ($rows as $row) {
                $cat = (string) $row->category;
                $stored = (int) $row->stored_bytes;
                $original = (int) $row->original_bytes;
                $count = (int) $row->files_count;

                $totalStored += $stored;
                $totalOriginal += $original;
                $totalFiles += $count;

                if (! isset($emptyCategories[$cat])) {
                    $emptyCategories[$cat] = [
                        'key' => $cat,
                        'label' => $cat,
                        'files_count' => 0,
                        'stored_bytes' => 0,
                        'original_bytes' => 0,
                        'saved_bytes' => 0,
                        'formatted_size' => '0 B',
                    ];
                }

                $emptyCategories[$cat]['files_count'] = $count;
                $emptyCategories[$cat]['stored_bytes'] = $stored;
                $emptyCategories[$cat]['original_bytes'] = $original;
                $emptyCategories[$cat]['saved_bytes'] = max(0, $original - $stored);
                $emptyCategories[$cat]['formatted_size'] = $this->formatBytes($stored);
            }

            $purgedCount = (int) MediaStorageEntry::whereNotNull('purged_at')->count();

            return $this->formatSummary(
                $totalStored,
                $totalOriginal,
                $totalFiles,
                $purgedCount,
                $limitBytes,
                $alertPercent,
                $emptyCategories
            );
        } catch (\Throwable) {
            return $this->formatSummary(0, 0, 0, 0, $limitBytes, $alertPercent, $emptyCategories);
        }
    }

    public function formatBytes(int $bytes): string
    {
        $bytes = max(0, $bytes);
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $pow = $bytes > 0 ? (int) floor(log($bytes) / log(1024)) : 0;
        $pow = min($pow, count($units) - 1);

        return round($bytes / (1024 ** $pow), 2).' '.$units[$pow];
    }

    private function formatSummary(
        int $totalStored,
        int $totalOriginal,
        int $totalFiles,
        int $purgedCount,
        int $limitBytes,
        int $alertPercent,
        array $categories
    ): array {
        $usagePercent = $limitBytes > 0 ? min(100, round(($totalStored / $limitBytes) * 100, 2)) : 0.0;
        $savedBytes = max(0, $totalOriginal - $totalStored);
        $savedPercent = $totalOriginal > 0 ? round(($savedBytes / $totalOriginal) * 100, 1) : 0.0;

        return [
            'total_stored_bytes' => $totalStored,
            'total_original_bytes' => $totalOriginal,
            'saved_bytes' => $savedBytes,
            'saved_percent' => $savedPercent,
            'total_files' => $totalFiles,
            'purged_files' => $purgedCount,
            'limit_bytes' => $limitBytes,
            'usage_percent' => $usagePercent,
            'alert_percent' => $alertPercent,
            'is_alert' => $usagePercent >= $alertPercent,
            'formatted_used' => $this->formatBytes($totalStored),
            'formatted_limit' => $this->formatBytes($limitBytes),
            'formatted_saved' => $this->formatBytes($savedBytes),
            'categories' => array_values($categories),
        ];
    }

    public function getCachedUsedBytes(): int
    {
        $connection = (new MediaStorageEntry())->getConnectionName();

        return (int) Cache::remember(self::USED_BYTES_CACHE_KEY, 300, static function () use ($connection): int {
            return (int) MediaStorageEntry::on($connection)
                ->whereNull('purged_at')
                ->sum('stored_size_bytes');
        });
    }

    private function checkQuotaAlert(): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        if (Cache::has(self::QUOTA_ALERT_SENT_CACHE_KEY)) {
            return;
        }

        $limitBytes = $this->storageConfig->quotaLimitBytes();
        $alertPercent = $this->storageConfig->quotaAlertPercent();

        if ($limitBytes <= 0) {
            return;
        }

        $usedBytes = $this->getCachedUsedBytes();
        $currentPercent = ($usedBytes / $limitBytes) * 100;
        if ($currentPercent < $alertPercent) {
            return;
        }

        Cache::put(self::QUOTA_ALERT_SENT_CACHE_KEY, true, now()->addHours(24));

        try {
            app(AdminNotificationService::class)->sendToAdmins(
                title: 'تنبيه مساحة التخزين السحابي (Cloudflare R2)',
                message: sprintf(
                    'وصل استهلاك التخزين إلى %s من إجمالي %s (%.1f%%). يُنصح بمراجعة الملفات أو تشغيل التنظيف.',
                    $this->formatBytes($usedBytes),
                    $this->formatBytes($limitBytes),
                    $currentPercent
                ),
                url: route('admin.storage.index'),
                icon: 'cloud_queue',
                color: 'warning',
                type: 'general',
                extra: ['required_permission' => 'admin.storage.view']
            );
        } catch (\Throwable) {
            // Non-blocking alert.
        }
    }
}
