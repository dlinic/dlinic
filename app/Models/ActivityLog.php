<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    use HasFactory;

    protected $table = 'activity_logs';

    protected $fillable = [
        'user_id',
        'causer_type',
        'causer_id',
        'clinic_id',
        'action',
        'description',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
    ];

    /**
     * Relationship: User who performed the action.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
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
