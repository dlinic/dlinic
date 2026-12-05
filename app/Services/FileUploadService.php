<?php

declare(strict_types=1);

namespace App\Services;

use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * FileUploadService
 * -----------------
 * Handles clinic asset and private document uploads with automatic WebP compression
 * and transparent routing to Cloudflare R2 when enabled.
 */
class FileUploadService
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
     * Upload the given file to the specified disk and folder.
     */
    public function upload(
        UploadedFile $file,
        string $folder = 'uploads',
        string $disk = 'public',
        string $compressionProfile = 'standard',
        ?string $ledgerCategory = 'clinic_photo',
        ?int $clinicId = null,
        ?int $thumbnailMaxPx = null
    ): string {
        $this->storageConfig->applyRuntimeConfig();

        $targetDisk = match ($disk) {
            'public' => $this->storageConfig->publicDisk(),
            'local' => $this->storageConfig->privateDisk(),
            default => $disk,
        };

        $processed = $this->compression->processUploadedFile($file, $compressionProfile);
        // Content-sniff the stored bytes: reject active content and use the detected type as ContentType.
        $detectedMime = $this->compression->assertSafeUploadAndDetectMime($file, $processed['bytes'], (string) $processed['mime_type']);
        $safeName = Str::random(32).($processed['extension'] !== '' ? '.'.$processed['extension'] : '');
        $path = 'dlinic/'.trim($folder, '/').'/'.$safeName;

        $options = in_array($targetDisk, ['r2_public', 'public'], true)
            ? ['visibility' => 'public']
            : ['visibility' => 'private'];

        if (in_array($targetDisk, ['r2_public', 'r2_private'], true)) {
            $options['ContentType'] = $detectedMime ?: 'application/octet-stream';
        }
        if ($targetDisk === 'r2_public') {
            $options['CacheControl'] = 'public, max-age=31536000';
        }

        if ($processed['bytes'] === null) {
            $realPath = $file->getRealPath();
            $stored = false;
            if ($realPath && is_file($realPath) && (@filesize($realPath) ?: 0) > 0) {
                $stream = @fopen($realPath, 'rb');
                if (is_resource($stream)) {
                    try {
                        $stored = (bool) Storage::disk($targetDisk)->writeStream($path, $stream, $options);
                    } finally {
                        fclose($stream);
                    }
                }
            }
            if (! $stored) {
                $storedPath = $file->storeAs('dlinic/'.trim($folder, '/'), $safeName, ['disk' => $targetDisk] + $options);
                $stored = is_string($storedPath) && $storedPath !== '';
                if ($stored) {
                    $path = $storedPath;
                }
            }
        } else {
            $stored = Storage::disk($targetDisk)->put($path, $processed['bytes'], $options);
        }

        if (! $stored) {
            throw new \RuntimeException('Failed to store uploaded file.');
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

        return $path;
    }

    /**
     * Upload a sensitive file to private storage.
     */
    public function uploadPrivate(UploadedFile $file, string $folder, ?int $clinicId = null): string
    {
        return $this->upload($file, $folder, 'local', 'medical', 'medical', $clinicId);
    }

    /**
     * Delete a file from public/R2 storage.
     */
    public function delete(?string $path, string $disk = 'public'): bool
    {
        if (! $this->isSafeRelativePath($path)) {
            return false;
        }

        $this->storageConfig->applyRuntimeConfig();
        StorageConfigService::forgetPublicExistsCache();
        $deleted = false;

        foreach (array_values(array_unique([$disk, $this->storageConfig->publicDisk(), 'public'])) as $candidate) {
            try {
                if (Storage::disk($candidate)->exists($path) && Storage::disk($candidate)->delete($path)) {
                    $this->ledger->markPurged($candidate, $path);
                    $deleted = true;
                }
            } catch (\Throwable) {
                // Continue across fallback disks.
            }

            $thumbPath = MediaCompressionService::thumbnailPathFor($path);
            if ($thumbPath !== null) {
                try {
                    if (Storage::disk($candidate)->exists($thumbPath) && Storage::disk($candidate)->delete($thumbPath)) {
                        $this->ledger->markPurged($candidate, $thumbPath);
                    }
                } catch (\Throwable) {
                    // Continue across fallback disks.
                }
            }
        }

        return $deleted;
    }

    /**
     * Delete a sensitive file from private storage, cleaning up any legacy public copy.
     */
    public function deletePrivate(?string $path): bool
    {
        if (! $this->isSafeRelativePath($path)) {
            return false;
        }

        $this->storageConfig->applyRuntimeConfig();
        StorageConfigService::forgetPublicExistsCache();
        $deleted = false;

        foreach (array_values(array_unique([$this->storageConfig->privateDisk(), 'local', 'public'])) as $disk) {
            try {
                if (Storage::disk($disk)->exists($path) && Storage::disk($disk)->delete($path)) {
                    $this->ledger->markPurged($disk, $path);
                    $deleted = true;
                }
            } catch (\Throwable) {
                // Continue across fallback disks.
            }
        }

        return $deleted;
    }

    /**
     * Verify that a stored relative path cannot traverse directories or reference external URLs.
     */
    public function isSafeRelativePath(?string $path): bool
    {
        if (! is_string($path) || $path === '') {
            return false;
        }

        if (str_contains($path, "\0")
            || str_contains($path, '..')
            || str_starts_with($path, '/')
            || str_starts_with($path, '\\')
            || str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')) {
            return false;
        }

        return true;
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
