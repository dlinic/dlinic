<?php

declare(strict_types=1);

namespace Modules\Auth\Jobs;

use App\Models\Clinic;
use App\Services\Tenancy\TenantManager;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Modules\Auth\Services\Admin\SmsMonitorService;

/**
 * Revokes Sanctum tokens for a blocked phone across tenant databases in background batches.
 */
class RevokeBlockedPhoneTokensJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    private const DATABASES_PER_BATCH = 25;

    public int $tries = 3;

    /** @var array<int, int> */
    public array $backoff = [10, 30, 60];

    /**
     * @param  array<int, string>|null  $databaseNames
     */
    public function __construct(
        public string $phone,
        public ?array $databaseNames = null,
    ) {}

    public function handle(TenantManager $tenantManager, SmsMonitorService $smsMonitorService): void
    {
        if (! config('tenancy.multi_database', true) || config('database.default') === 'sqlite') {
            $smsMonitorService->revokeTenantTokens($this->phone);

            return;
        }

        if ($this->databaseNames === null) {
            $distinctDatabases = [];

            Clinic::query()
                ->select(['id', 'database_name'])
                ->orderBy('id')
                ->chunkById(200, function ($clinics) use (&$distinctDatabases): void {
                    foreach ($clinics as $clinic) {
                        $dbName = $clinic->getDatabaseName();
                        if ($dbName !== '') {
                            $distinctDatabases[$dbName] = true;
                        }
                    }
                });

            $databaseList = array_keys($distinctDatabases);
            if ($databaseList === []) {
                return;
            }

            foreach (array_chunk($databaseList, self::DATABASES_PER_BATCH) as $batch) {
                self::dispatch($this->phone, $batch);
            }

            return;
        }

        foreach ($this->databaseNames as $databaseName) {
            try {
                $tenantManager->runInDatabase(
                    (string) $databaseName,
                    fn () => $smsMonitorService->revokeTenantTokens($this->phone)
                );
            } catch (\Throwable $exception) {
                Log::warning('Unable to revoke blocked phone tokens for tenant database.', [
                    'database' => $databaseName,
                    'exception' => $exception->getMessage(),
                ]);
            }
        }
    }
}
