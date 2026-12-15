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

    protected $description = 'Delete expired OTP codes, past slot holds and old video-call signals in every clinic database';

    /** Rows removed per statement, so no table is locked for long. */
    private const BATCH = 1000;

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
            ];
        });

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
