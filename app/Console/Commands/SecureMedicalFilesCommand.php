<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Modules\Chat\Models\ChatMessage;
use Modules\Patient\Models\LabReport;
use Modules\Patient\Models\Prescription;

class SecureMedicalFilesCommand extends Command
{
    protected $signature = 'medical:secure-files
                            {--apply : Copy files to private storage, verify the copy, then remove the public copy}
                            {--clinic= : Limit work to a clinic ID}';

    protected $description = 'Move existing prescription, lab report, and chat attachment files from public to private storage.';

    public function handle(TenantManager $tenantManager): int
    {
        $apply = (bool) $this->option('apply');
        $clinicFilter = $this->option('clinic');
        $clinics = Clinic::query()
            ->when($clinicFilter, fn ($query) => $query->whereKey((int) $clinicFilter))
            ->get();

        if ($clinics->isEmpty()) {
            $this->warn('No clinic records found.');
            return self::SUCCESS;
        }

        $counts = ['found' => 0, 'moved' => 0, 'skipped' => 0, 'failed' => 0];
        $multiDatabase = (bool) config('tenancy.multi_database') && config('database.default') !== 'sqlite';

        foreach ($clinics as $clinic) {
            try {
                if ($multiDatabase) {
                    $tenantManager->switchDatabase($clinic->getDatabaseName());
                }
                $tenantManager->setTenant($clinic);
                $this->line("Clinic {$clinic->id}: {$clinic->name}");

                foreach ([
                    Prescription::query()->where('clinic_id', $clinic->id)->pluck('file_path'),
                    LabReport::query()->where('clinic_id', $clinic->id)->pluck('file_path'),
                    ChatMessage::query()
                        ->whereHas('conversation', fn ($query) => $query->where('clinic_id', $clinic->id))
                        ->pluck('attachment_path'),
                ] as $paths) {
                    foreach ($paths as $path) {
                        $this->securePath((string) $path, $apply, $counts);
                    }
                }
            } catch (\Throwable $exception) {
                $counts['failed']++;
                $this->error("Clinic {$clinic->id}: {$exception->getMessage()}");
            }
        }

        $tenantManager->enableCentralBypass();
        $this->table(['Found', 'Moved', 'Skipped', 'Failed'], [[
            $counts['found'], $counts['moved'], $counts['skipped'], $counts['failed'],
        ]]);
        if (! $apply) {
            $this->comment('Dry run only. Review the list, then rerun with --apply to move files.');
        }

        return $counts['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }

    /**
     * @param array{found:int,moved:int,skipped:int,failed:int} $counts
     */
    private function securePath(string $path, bool $apply, array &$counts): void
    {
        if ($path === '' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')
            || str_contains($path, '..') || str_starts_with($path, '/')) {
            $counts['skipped']++;
            return;
        }

        $public = Storage::disk('public');
        $private = Storage::disk('local');
        if (! $public->exists($path)) {
            $counts['skipped']++;
            return;
        }
        $counts['found']++;
        $publicSize = $public->size($path);

        if ($private->exists($path)) {
            if ($private->size($path) !== $publicSize) {
                $counts['failed']++;
                $this->error("Size mismatch; kept both copies: {$path}");
                return;
            }
            if ($apply && ! $public->delete($path)) {
                $counts['failed']++;
                $this->error("Could not remove verified public copy: {$path}");
                return;
            }
            $counts['moved']++;
            return;
        }

        if (! $apply) {
            $this->line("Would move: {$path}");
            return;
        }

        $stream = $public->readStream($path);
        if (! is_resource($stream)) {
            $counts['failed']++;
            $this->error("Could not read public file: {$path}");
            return;
        }
        try {
            $written = $private->writeStream($path, $stream);
        } finally {
            fclose($stream);
        }

        if (! $written || ! $private->exists($path) || $private->size($path) !== $publicSize) {
            $counts['failed']++;
            $this->error("Private copy verification failed; kept public copy: {$path}");
            return;
        }
        if (! $public->delete($path)) {
            $counts['failed']++;
            $this->error("Copied privately but could not remove public copy: {$path}");
            return;
        }

        $counts['moved']++;
        $this->info("Secured: {$path}");
    }
}
