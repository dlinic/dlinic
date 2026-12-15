<?php

namespace App\Console\Commands;

use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

/**
 * Daily database backup: the central database and every clinic database, each as
 * a compressed mysqldump in BACKUP_PATH/<date>/, keeping BACKUP_KEEP_DAYS days.
 * With BACKUP_DISK set (a filesystems.php disk, e.g. a private bucket), each file
 * is also copied there so a lost server does not take the backups with it.
 * The password reaches mysqldump through its environment, never the command line.
 */
class DatabaseBackupCommand extends Command
{
    protected $signature = 'db:backup {--keep= : Days to keep (default BACKUP_KEEP_DAYS or 14)}';

    protected $description = 'Back up the central and clinic databases (mysqldump + gzip)';

    public function handle(TenantManager $tenants): int
    {
        $base = rtrim((string) (config('backup.path') ?: storage_path('app/backups')), '/');
        $dir = $base.'/'.now()->format('Y-m-d');
        File::ensureDirectoryExists($dir, 0700);

        // The central database is the one the Clinic model lives on (not necessarily named "mysql").
        $central = config('database.connections.'.((new \App\Models\Clinic)->getConnectionName() ?: config('database.default')));
        $tenantConfig = config('database.connections.tenant') ?: $central;
        $targets = [(string) $central['database'] => $central];
        foreach ($tenants->getDistinctDatabases() as $database) {
            $targets[(string) $database] = array_merge($tenantConfig, ['database' => $database]);
        }

        $failed = 0;
        foreach ($targets as $database => $connection) {
            if ($database === '' || ($connection['driver'] ?? 'mysql') !== 'mysql' && ($connection['driver'] ?? '') !== 'mariadb') {
                continue;
            }
            $file = $dir.'/'.$database.'_'.now()->format('His').'.sql.gz'.($this->passphrase() !== '' ? '.enc' : '');
            if ($this->dump($connection, $database, $file)) {
                $this->info("OK {$database} (".round(filesize($file) / 1024).' KB)');
                if (! $this->copyOffsite($file)) {
                    // The local copy exists, but a backup that never left the server does not count.
                    $failed++;
                    $this->error("OFFSITE COPY FAILED {$database}");
                }
            } else {
                $failed++;
                @unlink($file);
                $this->error("FAILED {$database}");
                Log::error('[db:backup] backup failed', ['database' => $database]);
            }
        }

        $this->prune($base, (int) ($this->option('keep') ?: config('backup.keep_days', 14)));

        if ($failed > 0) {
            $this->alertAdmins($failed);
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function dump(array $connection, string $database, string $file): bool
    {
        $args = [
            'mysqldump',
            '--host='.($connection['host'] ?? '127.0.0.1'),
            '--port='.($connection['port'] ?? 3306),
            '--user='.($connection['username'] ?? ''),
            '--single-transaction', '--quick', '--routines', '--triggers', '--no-tablespaces',
            '--default-character-set=utf8mb4',
            $database,
        ];
        $encrypt = $this->passphrase() !== '';
        $command = implode(' ', array_map('escapeshellarg', $args)).' | gzip -c'
            .($encrypt ? ' | '.self::OPENSSL.' -salt -pass env:DLINIC_BACKUP_KEY' : '')
            .' > '.escapeshellarg($file);
        $process = new Process(['bash', '-o', 'pipefail', '-c', $command], null, [
            'MYSQL_PWD' => (string) ($connection['password'] ?? ''),
            'DLINIC_BACKUP_KEY' => $this->passphrase(),
        ], null, 3600);
        $process->run();
        if (! $process->isSuccessful() || ! is_file($file) || filesize($file) < 100) {
            Log::error('[db:backup] mysqldump error', ['database' => $database, 'error' => mb_substr($process->getErrorOutput(), 0, 500)]);

            return false;
        }
        @chmod($file, 0600);

        // A finished dump ends with "-- Dump completed".
        $read = new Process(['bash', '-c', ($encrypt ? self::OPENSSL.' -d -pass env:DLINIC_BACKUP_KEY -in '.escapeshellarg($file).' | gzip -dc' : 'gzip -dc '.escapeshellarg($file)).' | tail -c 200'],
            null, ['DLINIC_BACKUP_KEY' => $this->passphrase()], null, 3600);
        $read->run();
        $tail = $read->getOutput();

        return str_contains($tail, 'Dump completed');
    }

    private const OPENSSL = 'openssl enc -aes-256-cbc -pbkdf2 -iter 200000';

    private function passphrase(): string
    {
        return (string) config('backup.encryption_key', '');
    }

    private function copyOffsite(string $file): bool
    {
        $disk = (string) config('backup.disk', '');
        if ($disk === '') {
            return true; // no offsite copy configured
        }
        try {
            $stream = fopen($file, 'r');
            Storage::disk($disk)->put('db-backups/'.basename(dirname($file)).'/'.basename($file), $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }

            return true;
        } catch (\Throwable $e) {
            Log::error('[db:backup] offsite copy failed', ['disk' => $disk, 'error' => $e->getMessage()]);

            return false;
        }
    }

    /** Tell the platform admins on their panel (once a day at most). */
    private function alertAdmins(int $failed): void
    {
        try {
            if (! \Illuminate\Support\Facades\Cache::add('admin-alert:db-backup-failed:'.now()->toDateString(), 1, 86400)) {
                return;
            }
            app(\Modules\Notification\Services\AdminNotificationService::class)->sendToAdmins(
                title: 'فشل النسخ الاحتياطي لقاعدة البيانات',
                message: "تعذر عمل أو رفع {$failed} نسخة احتياطية الليلة. راجع سجل السيرفر (db:backup).",
                url: null,
                icon: 'error',
                color: 'danger',
                type: 'general',
                extra: ['command' => 'db:backup', 'failed' => $failed]
            );
        } catch (\Throwable $e) {
            Log::warning('[db:backup] admin alert not sent: '.$e->getMessage());
        }
    }

    private function prune(string $base, int $keepDays): void
    {
        $cutoff = now()->subDays(max(1, $keepDays))->format('Y-m-d');
        foreach (glob($base.'/*', GLOB_ONLYDIR) ?: [] as $folder) {
            $name = basename($folder);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $name) && $name < $cutoff) {
                File::deleteDirectory($folder);
            }
        }
    }
}
