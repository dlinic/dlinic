<?php

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeviceToken extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Notification\Database\Factories\DeviceTokenFactory::new();
    }

    use HasFactory;

    protected $table = 'device_tokens';

    protected $fillable = [
        'tokenable_type',
        'tokenable_id',
        'token',
        'platform',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \App\Services\Admin\PlatformMonitorService::forgetDeviceStatsCache();
        });

        static::deleted(static function (): void {
            \App\Services\Admin\PlatformMonitorService::forgetDeviceStatsCache();
        });
    }

    /**
     * Relationship: Polymorphic relation to tokenable (Patient or ClinicStaff).
     */
    public function tokenable()
    {
        return $this->morphTo();
    }

    /**
     * Scope: Tokens for a specific model instance.
     */
    public function scopeForTokenable(Builder $query, Model $model): Builder
    {
        return $query->where('tokenable_type', $model->getMorphClass())
            ->where('tokenable_id', $model->getKey());
    }

    /**
     * Scope: Tokens for a model class and specific IDs.
     */
    public function scopeForType(Builder $query, string $type, array|int $ids): Builder
    {
        $idArray = is_array($ids) ? $ids : [$ids];

        return $query->where('tokenable_type', $type)
            ->whereIn('tokenable_id', $idArray);
    }
}
