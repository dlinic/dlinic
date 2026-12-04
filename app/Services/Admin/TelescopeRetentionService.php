<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Models\PlatformSetting;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TelescopeRetentionService
{
    public const SETTING_KEY = 'telescope_retention_policy';
    public const DEFAULT_DAYS = 30;
    public const MAX_DAYS = 3650;

    /** @return array{enabled: bool, days: int} */
    public function configuration(bool $fresh = false): array
    {
        // Read the central database on every run: a stale shared cache must not
        // permit deletion after an administrator disables the policy.
        $raw = $fresh
            ? PlatformSetting::query()->where('key', self::SETTING_KEY)->value('value')
            : PlatformSetting::get(self::SETTING_KEY);
        return $this->parsePolicy($raw);
    }

    /** @return array{enabled: bool, days: int} */
    private function parsePolicy(mixed $raw): array
    {
        $policy = is_string($raw) ? json_decode($raw, true) : null;
        if (! is_array($policy) || ! is_bool($policy['enabled'] ?? null)
            || ! is_int($policy['days'] ?? null) || $policy['days'] < 1 || $policy['days'] > self::MAX_DAYS) {
            return ['enabled' => false, 'days' => self::DEFAULT_DAYS];
        }

        return ['enabled' => $policy['enabled'], 'days' => $policy['days']];
    }

    public function revision(array $policy): string
    {
        return hash('sha256', json_encode($policy, JSON_THROW_ON_ERROR));
    }

    public function update(bool $enabled, int $days, ?string $expectedRevision = null): void
    {
        if ($days < 1 || $days > self::MAX_DAYS) {
            throw new \InvalidArgumentException('Invalid Telescope retention period.');
        }
        $after = ['enabled' => $enabled, 'days' => $days];
        $connection = (new PlatformSetting())->getConnectionName();
        $before = DB::connection($connection)->transaction(function () use ($after, $expectedRevision): array {
            $raw = PlatformSetting::query()->where('key', self::SETTING_KEY)->lockForUpdate()->value('value');
            $previous = $this->parsePolicy($raw);
            if ($expectedRevision !== null && ! hash_equals($this->revision($previous), $expectedRevision)) {
                throw ValidationException::withMessages([
                    'telescope_retention_revision' => __('admin.maintenance.telescope_changed'),
                ]);
            }
            PlatformSetting::set(self::SETTING_KEY, json_encode($after, JSON_THROW_ON_ERROR));

            return $previous;
        }, 3);
        // set() invalidates during the transaction; invalidate again after the
        // commit so other settings are not left cached from a concurrent read.
        try {
            PlatformSetting::forgetCache();
        } catch (\Throwable $exception) {
            // The policy has already committed. Report cache failure without
            // telling the administrator that the saved change was rejected.
            try {
                Log::warning('telescope.retention.cache_invalidation_failed', ['exception' => get_class($exception)]);
            } catch (\Throwable) {
                // Logging is secondary to the already committed policy.
            }
        }

        try {
            Log::channel(config('logging.audit_channel', 'audit'))->info('telescope.retention.updated', [
                'actor_id' => auth('web')->id(),
                'before' => $before,
                'after' => $after,
            ]);
        } catch (\Throwable) {
            // An unavailable secondary audit sink must not undo saved settings.
        }
    }

    public function pruneIfEnabled(): void
    {
        $policy = $this->configuration(true);
        if (! $policy['enabled']) {
            return;
        }

        // Do not delete while the platform's migration write lock is active.
        // Bypass cached settings so a lock set by another worker is observed.
        if ((bool) config('app.migration_write_lock', false)
            || PlatformSetting::query()->where('key', 'platform_write_lock')->value('value') === '1') {
            return;
        }

        $exitCode = Artisan::call('telescope:prune', ['--hours' => $policy['days'] * 24]);
        if ($exitCode !== 0) {
            throw new \RuntimeException('Telescope retention cleanup failed.');
        }
    }
}
