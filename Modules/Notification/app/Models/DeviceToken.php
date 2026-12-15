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
        'clinic_id',
        'tokenable_type',
        'tokenable_id',
        'token',
        'platform',
    ];

    /**
     * device_tokens lives in the clinic (tenant) database. Without this the table was read
     * from whatever connection was the default, which after a Paymob callback is the
     * central database: the booking alert then failed with "table not found".
     * Same rules as App\Traits\BelongsToTenant (no clinic scope: the table has no clinic_id).
     */
    public function getConnectionName(): ?string
    {
        if ($this->connection !== null) {
            return $this->connection;
        }

        if (config('tenancy.simulate_multi_database_in_tests', false)) {
            return config('tenancy.tenant_connection', 'tenant');
        }

        if (app()->runningUnitTests() || config('database.default') === 'sqlite' || ! config('tenancy.multi_database', true)) {
            return null;
        }

        return config('tenancy.tenant_connection', 'tenant');
    }

    /** Whether this database has device_tokens.clinic_id yet (it is added by a migration). */
    private static array $hasClinicColumn = [];

    protected static function booted(): void
    {
        // A token records the clinic of its owner (patient file or staff member), also when it moves to another owner.
        static::saving(static function (self $token): void {
            if (($token->clinic_id && ! $token->isDirty(['tokenable_type', 'tokenable_id'])) || ! $token->tokenable_id) {
                return;
            }
            $connection = $token->getConnectionName() ?? config('database.default');
            $hasColumn = self::$hasClinicColumn[$connection] ??= \Illuminate\Support\Facades\Schema::connection($connection)->hasColumn('device_tokens', 'clinic_id');
            if (! $hasColumn) {
                return;
            }
            $ownerTable = str_contains((string) $token->tokenable_type, 'ClinicStaff') ? 'clinic_staff'
                : (str_contains((string) $token->tokenable_type, 'Patient') ? 'patients' : null);
            if ($ownerTable !== null) {
                $token->clinic_id = \Illuminate\Support\Facades\DB::connection($connection)->table($ownerTable)->where('id', $token->tokenable_id)->value('clinic_id');
            }
        });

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
