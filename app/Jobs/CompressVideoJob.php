<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Services\Storage\MediaCompressionService;
use App\Services\Storage\MediaStorageLedgerService;
use App\Services\Storage\StorageConfigService;
use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * CompressVideoJob
 * ----------------
 * Optional low-CPU-priority background FFmpeg transcoder (720p H.264 + faststart)
 * safe for single-core VPS environments when explicitly enabled by the Super Admin.
 */
class CompressVideoJob implements ShouldQueue, ShouldBeUnique
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 300;

    public function __construct(
        public string $modelClass,
        public int $modelId,
        public string $pathColumn,
        public string $disk,
        public string $path,
        public string $category,
        public ?int $clinicId = null,
        public ?string $diskColumn = 'storage_disk',
        public ?string $sizeColumn = 'file_size_bytes',
    ) {
        $this->onQueue(\App\Support\Queues::BACKGROUND);
    }

    public function uniqueId(): string
    {
        return md5($this->modelClass.'|'.$this->modelId.'|'.$this->path);
    }

    public function handle(
        StorageConfigService $storageConfig,
        MediaCompressionService $compression,
        MediaStorageLedgerService $ledger,
        TenantManager $tenantManager
    ): void {
        if (! $storageConfig->isFfmpegEnabled() || ! $compression->isFfmpegAvailable()) {
            return;
        }

        if (! in_array($this->disk, ['public', 'local', 'r2_public', 'r2_private'], true)
            || $this->path === ''
            || str_contains($this->path, '..')
            || str_contains($this->path, "\0")
            || str_starts_with($this->path, '/')) {
            return;
        }

        $storageConfig->applyRuntimeConfig();

        $previousTenant = $tenantManager->getTenant();
        $previousCentralBypass = $tenantManager->isCentralBypass();
        $switchedTenant = false;
        if ($this->clinicId) {
            $clinic = \App\Models\Clinic::find($this->clinicId);
            if ($clinic) {
                $tenantManager->disableCentralBypass();
                $tenantManager->setTenant($clinic);
                $switchedTenant = true;
            }
        }

        $tmpInput = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mc_vin_'.Str::random(12).'.mp4';
        $tmpOutput = sys_get_temp_dir().DIRECTORY_SEPARATOR.'mc_vout_'.Str::random(12).'.mp4';

        try {
            if (! class_exists($this->modelClass)) {
                return;
            }

            /** @var \Illuminate\Database\Eloquent\Model|null $model */
            $model = $this->modelClass::find($this->modelId);
            if (! $model || (string) $model->getAttribute($this->pathColumn) !== $this->path) {
                return;
            }

            if ($model->getAttribute('attachment_purged_at') !== null) {
                return;
            }

            $storage = Storage::disk($this->disk);
            if (! $storage->exists($this->path)) {
                return;
            }

            $stream = $storage->readStream($this->path);
            if (! is_resource($stream)) {
                return;
            }
            $outHandle = fopen($tmpInput, 'wb');
            if (! $outHandle) {
                fclose($stream);

                return;
            }
            stream_copy_to_stream($stream, $outHandle);
            fclose($stream);
            fclose($outHandle);

            $originalSize = @filesize($tmpInput) ?: 0;
            if ($originalSize === 0) {
                return;
            }

            $prefix = PHP_OS_FAMILY === 'Windows' ? '' : 'nice -n 19 ';
            $cmd = sprintf(
                '%sffmpeg -nostdin -y -i %s -c:v libx264 -preset veryfast -crf 25 -pix_fmt yuv420p -vf %s -c:a aac -b:a 96k -movflags +faststart -max_muxing_queue_size 1024 -threads 1 %s 2>&1',
                $prefix,
                escapeshellarg($tmpInput),
                escapeshellarg("scale='min(1280,iw)':-2"),
                escapeshellarg($tmpOutput)
            );

            $output = [];
            $exitCode = 1;
            @exec($cmd, $output, $exitCode);

            if ($exitCode !== 0 || ! is_file($tmpOutput)) {
                Log::warning('CompressVideoJob failed: '.implode("\n", array_slice($output, -5)));

                return;
            }

            $compressedSize = @filesize($tmpOutput) ?: 0;
            if ($compressedSize <= 0 || $compressedSize >= $originalSize) {
                return;
            }

            $dir = pathinfo($this->path, PATHINFO_DIRNAME);
            $newPath = ($dir && $dir !== '.' ? $dir.'/' : '').Str::random(40).'.mp4';

            $readCompressed = fopen($tmpOutput, 'rb');
            if (! $readCompressed) {
                return;
            }
            $writeOptions = [
                'visibility' => in_array($this->disk, ['r2_public', 'public'], true) ? 'public' : 'private',
                'ContentType' => 'video/mp4',
            ];
            if ($this->disk === 'r2_public') {
                $writeOptions['CacheControl'] = 'public, max-age=86400';
            }
            $stored = $storage->writeStream($newPath, $readCompressed, $writeOptions);
            fclose($readCompressed);

            if (! $stored) {
                return;
            }

            // Re-verify model state under row lock before swapping paths to prevent races with deletion/purge.
            $conn = $model->getConnectionName();
            $swapped = \Illuminate\Support\Facades\DB::connection($conn)->transaction(function () use ($newPath, $compressedSize): bool {
                $fresh = $this->modelClass::query()->whereKey($this->modelId)->lockForUpdate()->first();
                if (! $fresh || (string) $fresh->getAttribute($this->pathColumn) !== $this->path) {
                    return false;
                }
                if ($fresh->getAttribute('attachment_purged_at') !== null) {
                    return false;
                }

                $updates = [$this->pathColumn => $newPath];
                if ($this->diskColumn && \Illuminate\Support\Facades\Schema::connection($fresh->getConnectionName())->hasColumn($fresh->getTable(), $this->diskColumn)) {
                    $updates[$this->diskColumn] = $this->disk;
                }
                if ($this->sizeColumn && \Illuminate\Support\Facades\Schema::connection($fresh->getConnectionName())->hasColumn($fresh->getTable(), $this->sizeColumn)) {
                    $updates[$this->sizeColumn] = $compressedSize;
                }
                $fresh->forceFill($updates)->save();

                return true;
            });

            if (! $swapped) {
                $storage->delete($newPath);

                return;
            }

            $storage->delete($this->path);
            $ledger->markPurged($this->disk, $this->path);
            $ledger->recordUpload(
                category: $this->category,
                disk: $this->disk,
                path: $newPath,
                storedSizeBytes: $compressedSize,
                originalSizeBytes: $originalSize,
                clinicId: $this->clinicId,
                mimeType: 'video/mp4',
                entityType: $this->modelClass,
                entityId: $this->modelId
            );
        } finally {
            @unlink($tmpInput);
            @unlink($tmpOutput);
            if ($switchedTenant) {
                $tenantManager->forget();
                if ($previousTenant) {
                    $tenantManager->setTenant($previousTenant);
                }
                if ($previousCentralBypass) {
                    $tenantManager->enableCentralBypass();
                }
            }
        }
    }
}
