<?php

namespace App\Console\Commands;

use App\Services\Tenancy\TenantManager;
use App\Support\TableCheck;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Deletes rows that are only useful for a short time, so these tables stop growing forever:
 * expired login codes, slot holds for days that have passed, and video-call signalling.
 * Medical, payment and audit records are never touched here.
 */
class PruneTransientRowsCommand extends Command
{
    protected $signature = 'db:prune-transient';

    protected $description = 'Delete expired OTP codes, past slot holds, old video-call signals and old log rows (activity 1 year, Paymob messages 6 months, app crashes 3 months)';

    /** Rows removed per statement, so no table is locked for long. */
    private const BATCH = 1000;

    /** Retention in days (the medical access log is never pruned here: it is the patients' audit trail). */
    private const ACTIVITY_DAYS = 365;

    private const WEBHOOK_DAYS = 180;

    private const CRASH_DAYS = 90;

    public function handle(TenantManager $tenants): int
    {
        $report = $tenants->forEachDatabase(function (): array {
            return [
                // Login codes: kept 2 days after they expire (rate limits look at recent ones).
                'patient_otps' => $this->prune('patient_otps', fn ($q) => $q->where('expires_at', '<', now()->subDays(2))),
                // A hold only guards a slot that is still ahead; past days are done.
                'slot_reservations' => $this->prune('slot_reservations', fn ($q) => $q->where('appointment_date', '<', now()->subDays(2)->toDateString())),
                // Call set-up messages are read within seconds of the call.
                'video_call_signals' => $this->prune('video_call_signals', fn ($q) => $q->where('created_at', '<', now()->subDays(2))),
                // The staff activity history screen: one year back is kept.
                'activity_logs' => $this->prune('activity_logs', fn ($q) => $q->where('created_at', '<', now()->subDays(self::ACTIVITY_DAYS))),
            ];
        });

        // Platform tables (one central database), each on its own model's connection.
        $central = [
            // Paymob's messages are evidence for payment disputes: kept six months.
            'payment_webhook_logs' => $this->pruneModel(\Modules\Payment\Models\PaymentWebhookLog::class, now()->subDays(self::WEBHOOK_DAYS)),
            // App crash reports are only useful while the version that crashed is in use.
            'clinic_app_crash_logs' => $this->pruneModel(\Modules\Clinic\Models\ClinicAppCrashLog::class, now()->subDays(self::CRASH_DAYS)),
        ];
        $this->info('central: '.collect($central)->map(fn ($n, $table) => "{$table}={$n}")->implode(' '));

        $failed = false;
        foreach ($report as $database => $counts) {
            if (! is_array($counts)) {
                $failed = true;
                continue;
            }
            $this->info($database.': '.collect($counts)->map(fn ($n, $table) => "{$table}={$n}")->implode(' '));
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /** @param  class-string<\Illuminate\Database\Eloquent\Model>  $model */
    private function pruneModel(string $model, \DateTimeInterface $before): int
    {
        $instance = new $model;
        $connection = DB::connection($instance->getConnectionName());
        $table = $instance->getTable();
        $total = 0;
        try {
            if (! $connection->getSchemaBuilder()->hasTable($table)) {
                return 0;
            }
            do {
                $ids = $connection->table($table)->where('created_at', '<', $before)->orderBy('id')->limit(self::BATCH)->pluck('id');
                if ($ids->isEmpty()) {
                    break;
                }
                $total += $connection->table($table)->whereIn('id', $ids->all())->delete();
            } while ($ids->count() === self::BATCH);
        } catch (\Throwable $e) {
            Log::warning('[db:prune-transient] '.$table.' not pruned: '.$e->getMessage());
        }

        return $total;
    }

    private function prune(string $table, callable $scope): int
    {
        if (! TableCheck::exists($table)) {
            return 0;
        }
        $total = 0;
        try {
            do {
                $ids = $scope(DB::table($table))->orderBy('id')->limit(self::BATCH)->pluck('id');
                if ($ids->isEmpty()) {
                    break;
                }
                $total += DB::table($table)->whereIn('id', $ids->all())->delete();
            } while ($ids->count() === self::BATCH);
        } catch (\Throwable $e) {
            Log::warning('[db:prune-transient] '.$table.' not pruned: '.$e->getMessage());
        }

        return $total;
    }
}
