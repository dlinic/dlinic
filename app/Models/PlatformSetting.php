<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Traits\BelongsToCentral;

class PlatformSetting extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'platform_settings';

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Retrieve a setting by its key.
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        try {
            $record = self::where('key', $key)->first();
            return $record ? $record->value : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * Set a setting value by its key.
     */
    public static function set(string $key, mixed $value): void
    {
        self::updateOrCreate(
            ['key' => $key],
            ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value]
        );
    }

    /**
     * Check if global mobile maintenance mode is active (respecting scheduled end time).
     */
    public static function isMaintenanceMode(): bool
    {
        if (self::get('mobile_maintenance_mode', '0') !== '1') {
            return false;
        }

        $endsAt = self::getMaintenanceEndsAt();
        if ($endsAt !== null && now()->greaterThanOrEqualTo($endsAt)) {
            return false;
        }

        return true;
    }

    /**
     * Resolve the explicit or parseable scheduled maintenance end timestamp.
     */
    public static function getMaintenanceEndsAt(): ?Carbon
    {
        $explicit = trim((string) self::get('mobile_maintenance_ends_at', ''));
        if ($explicit !== '') {
            try {
                return Carbon::parse($explicit);
            } catch (\Throwable) {
                return null;
            }
        }

        $displayEndTime = trim((string) self::get('mobile_maintenance_end_time', ''));
        if ($displayEndTime !== '' && preg_match('/\d{4}-\d{2}-\d{2}/', $displayEndTime) === 1) {
            try {
                return Carbon::parse($displayEndTime);
            } catch (\Throwable) {
                return null;
            }
        }

        return null;
    }

    /**
     * Check whether the separate migration/operational write-lock is active.
     */
    public static function isWriteLocked(): bool
    {
        if ((bool) config('app.migration_write_lock', false)) {
            return true;
        }

        return self::get('platform_write_lock', '0') === '1';
    }

    /**
     * Retrieve the active write-lock reason.
     */
    public static function getWriteLockReason(): string
    {
        return (string) self::get('platform_write_lock_reason', 'migration');
    }

    /**
     * Atomically toggle the migration/operational write-lock.
     */
    public static function setWriteLock(bool $locked, string $reason = 'migration'): void
    {
        $conn = (new self())->getConnectionName();
        DB::connection($conn)->transaction(function () use ($locked, $reason): void {
            self::set('platform_write_lock', $locked);
            self::set('platform_write_lock_reason', $locked ? $reason : '');
            self::set('platform_write_lock_updated_at', now()->toIso8601String());
        });
    }

    /**
     * Retrieve current maintenance notice text.
     */
    public static function getMaintenanceMessage(): string
    {
        return self::get(
            'mobile_maintenance_message',
            'التطبيق تحت أعمال الصيانة والتحديثات المجدولة حالياً لتقديم أفضل رعاية طبية لكم. سنعود للعمل قريباً!'
        );
    }

    /**
     * Check if the incoming request is whitelisted to bypass maintenance mode.
     */
    public static function isBypassed(Request $request): bool
    {
        // 1. Secret bypass key via HTTP header only (never accept query string parameters)
        $rawBypassKey = self::get('mobile_maintenance_bypass_key');
        $bypassKey = is_string($rawBypassKey) ? trim($rawBypassKey) : '';
        $providedKey = $request->header('X-Maintenance-Bypass');

        if ($bypassKey !== '' && $bypassKey !== 'clinic-ops-team' && is_string($providedKey) && $providedKey !== '') {
            if (hash_equals($bypassKey, $providedKey)) {
                return true;
            }
        }

        // 2. Client IP whitelist
        $bypassIps = self::get('mobile_maintenance_bypass_ips', '');
        $clientIp = $request->ip();
        if (! empty($bypassIps) && is_string($clientIp) && $clientIp !== '') {
            $ips = array_filter(array_map('trim', explode(',', (string) $bypassIps)));
            if (in_array($clientIp, $ips, true)) {
                return true;
            }
        }

        // 3. Authenticated, active Super Admin bypass only
        try {
            $webUser = auth('web')->user();
        } catch (\Throwable) {
            $webUser = null;
        }

        if ($webUser instanceof User && $webUser->isSuperAdmin() && ! $webUser->is_suspended) {
            return true;
        }

        return false;
    }
}
