<?php

namespace Modules\Patient\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Modules\Patient\Models\Patient;
use App\Models\Clinic;
use Modules\Appointment\Models\Appointment;
use App\Models\User;

class PatientDispute extends Model
{
    use HasFactory;

    protected $table = 'patient_disputes';

    protected $fillable = [
        'patient_id',
        'clinic_id',
        'appointment_id',
        'dispute_type',
        'subject',
        'description',
        'status',
        'priority',
        'admin_notes',
        'resolved_at',
        'resolved_by',
    ];

    protected $casts = [
        'resolved_at' => 'datetime',
    ];

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    public function appointment(): BelongsTo
    {
        return $this->belongsTo(Appointment::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'resolved'     => 'badge-success',
            'rejected'     => 'badge-danger',
            'under_review' => 'badge-warning',
            default        => 'badge-info',
        };
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'resolved'     => __('تم الحل والمعالجة'),
            'rejected'     => __('مرفوض'),
            'under_review' => __('قيد المراجعة والتحقيق'),
            default        => __('مفتوح جديد'),
        };
    }

    public function getPriorityBadgeAttribute(): string
    {
        return match ($this->priority) {
            'urgent' => 'badge-danger',
            'high'   => 'badge-warning',
            'low'    => 'badge-secondary',
            default  => 'badge-primary',
        };
    }
}
