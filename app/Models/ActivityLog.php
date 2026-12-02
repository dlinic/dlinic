<?php

namespace App\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'activity_logs';

    protected $fillable = [
        'causer_type',
        'causer_id',
        'clinic_id',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'metadata',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'metadata' => 'array',
    ];

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new \LogicException('Audit log records are immutable and cannot be modified.');
        });

        static::deleting(function (): void {
            throw new \LogicException('Audit log records are immutable and cannot be deleted.');
        });
    }

    /**
     * Relationship: Polymorphic causer of the action (User or ClinicStaff).
     */
    public function causer()
    {
        return $this->morphTo();
    }

    /**
     * Relationship: Polymorphic subject of the action.
     */
    public function subject()
    {
        return $this->morphTo();
    }

    /**
     * Relationship: ActivityLog belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
