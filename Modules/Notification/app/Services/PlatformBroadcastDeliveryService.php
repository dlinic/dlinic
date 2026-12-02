<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Modules\Notification\Models\PlatformBroadcastDelivery;

final class PlatformBroadcastDeliveryService
{
    public function plan(int $broadcastId, string $batchId, array $tokens): void
    {
        $knownSent = Cache::get("platform_broadcast:{$broadcastId}:batch:{$batchId}:sent_tokens", []);
        $knownSent = is_array($knownSent) ? $knownSent : [];
        $broadcast = \Modules\Notification\Models\PlatformBroadcast::find($broadcastId);
        $legacyBatch = ! $this->batch($broadcastId, $batchId)->exists()
            && ($knownSent !== [] || isset($broadcast?->metadata['dispatched_batch_ids'][$batchId]));
        $rows = [];
        foreach (array_unique($tokens) as $token) {
            $token = trim((string) $token);
            if ($token !== '') {
                $rows[] = [
                    'platform_broadcast_id' => $broadcastId, 'token_hash' => hash('sha256', $token),
                    'encrypted_token' => Crypt::encryptString($token), 'batch_id' => $batchId,
                    'status' => isset($knownSent[md5($token)]) ? 'sent' : ($legacyBatch ? 'unknown' : 'pending'),
                    'created_at' => now(), 'updated_at' => now(),
                ];
            }
        }
        if ($rows !== []) {
            PlatformBroadcastDelivery::query()->insertOrIgnore($rows);
        }
    }

    /** Persist the sending claim before contacting FCM. A lost response never causes an automatic resend. */
    public function claim(int $broadcastId, string $batchId): ?array
    {
        return DB::connection((new PlatformBroadcastDelivery)->getConnectionName())->transaction(function () use ($broadcastId, $batchId): ?array {
            $rows = $this->batch($broadcastId, $batchId)->orderBy('id')->lockForUpdate()->get();
            if ($rows->contains(fn ($row) => $row->status === 'sending' && $row->claimed_at?->gt(now()->subMinutes(3)))) {
                return null;
            }
            $tokens = [];
            foreach ($rows as $row) {
                if ($row->status === 'sending') {
                    $row->update(['status' => 'unknown']);
                } elseif (in_array($row->status, ['pending', 'failed'], true)) {
                    $tokens[] = Crypt::decryptString($row->encrypted_token);
                    $row->update(['status' => 'sending', 'claimed_at' => now()]);
                }
            }

            return $tokens;
        });
    }

    public function complete(int $broadcastId, string $batchId, array $claimedTokens, array $report): void
    {
        $successes = array_fill_keys($report['succeeded_tokens'] ?? [], true);
        $failures = array_fill_keys($report['failed_tokens'] ?? [], true);
        DB::connection((new PlatformBroadcastDelivery)->getConnectionName())->transaction(function () use ($broadcastId, $batchId, $claimedTokens, $successes, $failures): void {
            foreach ($claimedTokens as $token) {
                $status = isset($successes[$token]) ? 'sent' : (isset($failures[$token]) ? 'failed' : 'unknown');
                $this->batch($broadcastId, $batchId)->where('token_hash', hash('sha256', $token))
                    ->whereIn('status', ['sending', 'unknown'])->update(['status' => $status, 'updated_at' => now()]);
            }
        });
    }

    public function counts(int $broadcastId, string $batchId): array
    {
        $counts = $this->batch($broadcastId, $batchId)->selectRaw('status, COUNT(*) AS aggregate')->groupBy('status')->pluck('aggregate', 'status');

        return [
            'sent' => (int) ($counts['sent'] ?? 0),
            'failed' => (int) ($counts['failed'] ?? 0),
            'unknown' => (int) ($counts['unknown'] ?? 0) + (int) ($counts['sending'] ?? 0),
        ];
    }

    public function abandon(int $broadcastId, string $batchId): void
    {
        $this->batch($broadcastId, $batchId)->where('status', 'sending')->update(['status' => 'unknown']);
    }

    private function batch(int $broadcastId, string $batchId): \Illuminate\Database\Eloquent\Builder
    {
        return PlatformBroadcastDelivery::query()->where('platform_broadcast_id', $broadcastId)->where('batch_id', $batchId);
    }
}
