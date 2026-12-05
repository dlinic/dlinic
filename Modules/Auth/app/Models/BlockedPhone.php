<?php

declare(strict_types=1);

namespace Modules\Auth\Models;

use App\Support\PhoneNormalizer;
use App\Support\SchemaCache;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Traits\BelongsToCentral;

class BlockedPhone extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'blocked_phones';

    protected $fillable = [
        'phone',
        'reason',
        'blocked_by',
        'expires_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \Modules\Auth\Services\Admin\SmsMonitorService::forgetMetricsCache();
        });

        static::deleted(static function (): void {
            \Modules\Auth\Services\Admin\SmsMonitorService::forgetMetricsCache();
        });
    }

    /**
     * Whether the blocked_phones table exists on THIS model's connection (the central DB).
     * Checking the default connection is wrong once a request has switched it to a tenant
     * database, which silently disabled the block list.
     */
    public static function tableExists(): bool
    {
        $instance = new static();

        try {
            return SchemaCache::hasTable($instance->getTable(), $instance->getConnectionName());
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Every stored representation a phone number may have been blocked under.
     *
     * @return array<int, string>
     */
    public static function lookupVariants(string $phone): array
    {
        return array_values(array_unique(array_filter([
            $phone,
            trim($phone),
            PhoneNormalizer::normalize($phone),
            (string) preg_replace('/[^\d+]/', '', $phone),
        ], static fn ($value): bool => is_string($value) && $value !== '')));
    }

    /**
     * Determine if a given phone number is currently blocked.
     */
    public static function isBlocked(string $phone): bool
    {
        $variants = self::lookupVariants($phone);
        if ($variants === [] || ! self::tableExists()) {
            return false;
        }

        return self::query()
            ->whereIn('phone', $variants)
            ->where(function ($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
            })
            ->exists();
    }
}
