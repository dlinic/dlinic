<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClinicDatabaseMigration extends Model
{
    use BelongsToCentral;

    public const STATUS_PENDING = 'pending';
    public const STATUS_FREEZING = 'freezing';
    public const STATUS_PROVISIONING = 'provisioning';
    public const STATUS_BACKING_UP = 'backing_up';
    public const STATUS_COPYING = 'copying';
    public const STATUS_VERIFYING = 'verifying';
    public const STATUS_CUTTING_OVER = 'cutting_over';
    public const STATUS_CLEANING_SOURCE = 'cleaning_source';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_FAILED = 'failed';
    public const STATUS_CLEANUP_FAILED = 'cleanup_failed';
    public const STATUS_ROLLED_BACK = 'rolled_back';

    protected $table = 'clinic_database_migrations';

    protected $guarded = ['id'];

    protected $casts = [
        'completed_tables' => 'array',
        'verification_summary' => 'array',
        'backup_verified_at' => 'datetime',
        'started_at' => 'datetime',
        'frozen_at' => 'datetime',
        'cutover_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function isCutoverCompleted(): bool
    {
        return $this->cutover_at !== null
            || in_array($this->status, [
                self::STATUS_CLEANING_SOURCE,
                self::STATUS_CLEANUP_FAILED,
                self::STATUS_COMPLETED,
            ], true);
    }

    public function isTerminal(): bool
    {
        return in_array($this->status, [
            self::STATUS_COMPLETED,
            self::STATUS_ROLLED_BACK,
        ], true);
    }

    public function canResume(): bool
    {
        return ! $this->isTerminal();
    }
}
