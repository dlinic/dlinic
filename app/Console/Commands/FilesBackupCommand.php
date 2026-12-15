<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Nightly copy of uploaded files (R2 buckets and local disks) into BACKUP_FILES_PATH/<disk>/,
 * fetching only files that are new or changed size, plus the secret key files into
 * BACKUP_KEYS_PATH. Files deleted from storage are kept in the copy (a deletion by
 * mistake can be undone). The laptop pulls both folders.
 */
class FilesBackupCommand extends Command
{
    protected $signature = 'files:backup';

    protected $description = 'Copy uploaded files and the app key files to the backup folder';

    /** Folders inside the local disks that are not uploads. */
    private const SKIP_PREFIXES = ['backups/', 'mpdf-tmp/', 'livewire-tmp/', 'tmp/', 'firebase/', 'builds/', 'build-toolchain/', 'legacy-build-quarantine/'];

    public function handle(): int
    {
        $root = rtrim((string) config('backup.files_path'), '/');
        File::ensureDirectoryExists($root, 0700);
        $failed = 0;

        foreach ((array) config('backup.file_disks', []) as $disk) {
            if (! config("filesystems.disks.{$disk}")) {
                continue;
            }
            try {
                [$copied, $total] = $this->mirrorDisk((string) $disk, $root.'/'.$disk);
                $this->info("OK {$disk}: {$copied} new of {$total}");
            } catch (\Throwable $e) {
                $failed++;
                $this->error("FAILED {$disk}: ".$e->getMessage());
                Log::error('[files:backup] disk failed', ['disk' => $disk, 'error' => $e->getMessage()]);
            }
        }

        if (! $this->copyKeys()) {
            $failed++;
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    /** @return array{0:int,1:int} copied, total */
    private function mirrorDisk(string $disk, string $target): array
    {
        $fs = Storage::disk($disk);
        $copied = 0;
        $total = 0;
        // One listing gives every file with its size (on R2: a few list calls, not one request per file).
        foreach ($fs->getDriver()->listContents('', true) as $item) {
            if (! $item instanceof \League\Flysystem\FileAttributes) {
                continue;
            }
            $path = $item->path();
            if ($this->skipped($path)) {
                continue;
            }
            $total++;
            $dest = $target.'/'.$path;
            $size = $item->fileSize() ?? $fs->size($path);
            if (is_file($dest) && filesize($dest) === $size) {
                continue;
            }
            File::ensureDirectoryExists(dirname($dest), 0700);
            $in = $fs->readStream($path);
            if (! is_resource($in)) {
                throw new \RuntimeException("cannot read {$path}");
            }
            $out = fopen($dest.'.part', 'wb');
            if (! is_resource($out)) {
                fclose($in);
                throw new \RuntimeException("cannot write {$dest}");
            }
            $written = stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);
            if ($written === false || ($size !== null && $written !== $size)) {
                @unlink($dest.'.part');
                throw new \RuntimeException("incomplete copy of {$path}");
            }
            rename($dest.'.part', $dest);
            @chmod($dest, 0600);
            $copied++;
        }

        return [$copied, $total];
    }

    private function skipped(string $path): bool
    {
        $name = basename($path);
        if ($name === '.gitignore' || $name === '.htaccess' || str_ends_with($name, '.lock')) {
            return true;
        }
        foreach (self::SKIP_PREFIXES as $prefix) {
            if (str_starts_with($path, $prefix)) {
                return true;
            }
        }

        // The QR key is saved with the keys, not with the uploads.
        return $path === 'booking-qr-key.pem';
    }

    private function copyKeys(): bool
    {
        $dir = rtrim((string) config('backup.keys_path'), '/');
        File::ensureDirectoryExists($dir, 0700);
        $ok = true;
        foreach ((array) config('backup.key_files', []) as $relative) {
            $source = base_path($relative);
            if (! is_file($source)) {
                continue;
            }
            $dest = $dir.'/'.basename($relative);
            if (! @copy($source, $dest)) {
                $ok = false;
                $this->error('FAILED key '.basename($relative));
                Log::error('[files:backup] key copy failed', ['file' => basename($relative)]);

                continue;
            }
            @chmod($dest, 0600);
        }
        if ($ok) {
            $this->info('OK keys');
        }

        return $ok;
    }
}
