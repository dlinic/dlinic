<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * FileService
 * -----------
 * Unified file storage service supporting Cloudflare R2 (public/private),
 * automatic WebP image compression, quota ledger tracking, and legacy local fallback.
 */
class FileService
{
    public function __construct(
        protected ?StorageConfigService $storageConfig = null,
        protected ?MediaCompressionService $compression = null,
        protected ?MediaStorageLedgerService $ledger = null
    ) {
        $this->storageConfig ??= app(StorageConfigService::class);
        $this->compression ??= app(MediaCompressionService::class);
        $this->ledger ??= app(MediaStorageLedgerService::class);
    }

    /**
     * Upload a file to the target directory/disk with optional image compression and quota tracking.
     *
     * @return array<string, mixed>
     */
    public function upload(
        UploadedFile $file,
        string $directory = 'uploads',
        string $disk = 'public',
        string $compressionProfile = 'standard',
        ?string $ledgerCategory = null,
        ?int $clinicId = null,
        ?int $thumbnailMaxPx = null
    ): array {
        $this->storageConfig->applyRuntimeConfig();

        $targetDisk = $this->resolveTargetDisk($disk);
        $processed = $this->compression->processUploadedFile($file, $compressionProfile);
        // Content-sniff the stored bytes: reject active content and use the detected type as ContentType.
        $detectedMime = $this->compression->assertSafeUploadAndDetectMime($file, $processed['bytes'], (string) $processed['mime_type']);

        $safeName = Str::random(24).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');
        $cleanDir = trim($directory, '/');
        $path = $cleanDir !== '' ? $cleanDir.'/'.$safeName : $safeName;

        $options = in_array($targetDisk, ['r2_public', 'public'], true)
            ? ['visibility' => 'public']
            : ['visibility' => 'private'];

        if (in_array($targetDisk, ['r2_public', 'r2_private'], true)) {
            $options['ContentType'] = $detectedMime ?: 'application/octet-stream';
        }
        if ($targetDisk === 'r2_public') {
            $options['CacheControl'] = 'public, max-age=31536000';
        }

        if ($processed['bytes'] === null || (! $processed['compressed'] && strlen($processed['bytes']) === 0 && (int) $file->getSize() > 0)) {
            $realPath = $file->getRealPath();
            $streamed = false;
            if ($realPath && is_file($realPath) && (@filesize($realPath) ?: 0) > 0) {
                $stream = @fopen($realPath, 'rb');
                if (is_resource($stream)) {
                    try {
                        $streamed = (bool) Storage::disk($targetDisk)->writeStream($path, $stream, $options);
                    } finally {
                        fclose($stream);
                    }
                }
            }

            if ($streamed) {
                $storedOk = true;
            } else {
                $stored = $file->storeAs($cleanDir, $safeName, ['disk' => $targetDisk] + $options);
                $storedOk = is_string($stored) && $stored !== '';
                if ($storedOk) {
                    $path = $stored;
                }
            }
        } else {
            $storedOk = Storage::disk($targetDisk)->put($path, $processed['bytes'], $options);
        }

        if (! $storedOk) {
            throw new \RuntimeException('Unable to store uploaded file.');
        }

        StorageConfigService::forgetPublicExistsCache($targetDisk, $path);

        if ($ledgerCategory !== null) {
            $this->ledger->recordUpload(
                category: $ledgerCategory,
                disk: $targetDisk,
                path: $path,
                storedSizeBytes: $processed['stored_size'],
                originalSizeBytes: $processed['original_size'],
                clinicId: $clinicId,
                mimeType: $processed['mime_type']
            );
        }

        if ($thumbnailMaxPx !== null
            && $thumbnailMaxPx > 0
            && in_array($targetDisk, ['r2_public', 'public'], true)
            && is_string($processed['bytes'])
            && $processed['bytes'] !== ''
            && $this->compression->isSupportedRasterImage((string) $processed['extension'], (string) $processed['mime_type'])) {
            $this->storeThumbnail(
                sourceBytes: $processed['bytes'],
                originalPath: $path,
                targetDisk: $targetDisk,
                maxPx: $thumbnailMaxPx,
                ledgerCategory: $ledgerCategory,
                clinicId: $clinicId
            );
        }

        $resolvedUrl = $targetDisk === 'r2_public'
            ? $this->storageConfig->publicUrl($path, $targetDisk)
            : Storage::disk($targetDisk)->url($path);

        return [
            'file_path' => $path,
            'file_name' => $processed['file_name'],
            'file_type' => $processed['extension'] ?: 'bin',
            'mime_type' => $processed['mime_type'],
            'file_size' => $processed['stored_size'],
            'original_file_size' => $processed['original_size'],
            'file_size_human' => $this->formatFileSize($processed['stored_size']),
            'url' => $resolvedUrl,
            'disk' => $targetDisk,
            'compressed' => $processed['compressed'],
        ];
    }

    /**
     * Stream a stored file from R2 or legacy local/public storage.
     */
    public function download(string $filePath, ?string $downloadName = null, string $disk = 'local'): StreamedResponse
    {
        if (! $this->isSafeRelativePath($filePath)) {
            abort(404, __('الملف المطلوب غير موجود في وحدة التخزين.'));
        }

        $this->storageConfig->applyRuntimeConfig();
        $isPrivate = in_array($disk, ['local', 'r2_private'], true);
        $targetDisk = $this->storageConfig->resolveDiskForPath($disk, $filePath, $isPrivate);

        if (! Storage::disk($targetDisk)->exists($filePath)) {
            abort(404, __('الملف المطلوب غير موجود في وحدة التخزين.'));
        }

        return Storage::disk($targetDisk)->download($filePath, $downloadName, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Delete a file across configured disks and update the storage ledger.
     */
    public function delete(?string $filePath, string $disk = 'local'): bool
    {
        if (! $this->isSafeRelativePath($filePath)) {
            return false;
        }

        $this->storageConfig->applyRuntimeConfig();
        StorageConfigService::forgetPublicExistsCache();
        $deleted = false;

        $candidates = array_values(array_unique(array_filter([
            $disk,
            $this->storageConfig->privateDisk(),
            $this->storageConfig->publicDisk(),
            'local',
            'public',
        ])));

        foreach ($candidates as $candidate) {
            try {
                if (Storage::disk($candidate)->exists($filePath) && Storage::disk($candidate)->delete($filePath)) {
                    $this->ledger->markPurged($candidate, $filePath);
                    $deleted = true;
                }
            } catch (\Throwable) {
                // Continue trying remaining fallback disks.
            }

            $thumbPath = MediaCompressionService::thumbnailPathFor($filePath);
            if ($thumbPath !== null) {
                try {
                    if (Storage::disk($candidate)->exists($thumbPath) && Storage::disk($candidate)->delete($thumbPath)) {
                        $this->ledger->markPurged($candidate, $thumbPath);
                    }
                } catch (\Throwable) {
                    // Continue trying remaining fallback disks.
                }
            }
        }

        return $deleted;
    }

    /**
     * Resolve the public URL for a file path.
     */
    public function url(?string $filePath, string $disk = 'public'): ?string
    {
        if (! $filePath) {
            return null;
        }

        if ($disk === 'r2_public') {
            return $this->storageConfig->publicUrl($filePath, $disk);
        }

        return Storage::disk($disk)->url($filePath);
    }

    /**
     * Format byte counts into human-readable units.
     */
    public function formatFileSize(int $bytes, int $precision = 1): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min((int) $pow, count($units) - 1);
        $bytes /= (1024 ** $pow);

        return round($bytes, $precision).' '.$units[$pow];
    }

    private function resolveTargetDisk(string $requestedDisk): string
    {
        if ($requestedDisk === 'public') {
            return $this->storageConfig->publicDisk();
        }

        if ($requestedDisk === 'local') {
            return $this->storageConfig->privateDisk();
        }

        return $requestedDisk;
    }

    private function isSafeRelativePath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        return ! str_contains($path, "\0")
            && ! str_contains($path, '..')
            && ! str_starts_with($path, '/')
            && ! str_starts_with($path, '\\')
            && ! str_starts_with($path, 'http://')
            && ! str_starts_with($path, 'https://');
    }

    private function storeThumbnail(
        string $sourceBytes,
        string $originalPath,
        string $targetDisk,
        int $maxPx,
        ?string $ledgerCategory,
        ?int $clinicId
    ): void {
        $thumbPath = MediaCompressionService::thumbnailPathFor($originalPath);
        if ($thumbPath === null) {
            return;
        }

        $thumbBytes = $this->compression->generateThumbnail($sourceBytes, $maxPx);
        if (! is_string($thumbBytes) || $thumbBytes === '') {
            return;
        }

        $options = ['visibility' => 'public'];
        if ($targetDisk === 'r2_public') {
            $options['ContentType'] = 'image/webp';
            $options['CacheControl'] = 'public, max-age=31536000';
        }

        try {
            if (Storage::disk($targetDisk)->put($thumbPath, $thumbBytes, $options) && $ledgerCategory !== null) {
                $this->ledger->recordUpload(
                    category: $ledgerCategory,
                    disk: $targetDisk,
                    path: $thumbPath,
                    storedSizeBytes: strlen($thumbBytes),
                    originalSizeBytes: strlen($thumbBytes),
                    clinicId: $clinicId,
                    mimeType: 'image/webp'
                );
            }
        } catch (\Throwable) {
            // Non-blocking: original image remains stored and fallback resolves to it.
        }
    }
}
