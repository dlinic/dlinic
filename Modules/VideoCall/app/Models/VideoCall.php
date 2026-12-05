<?php

declare(strict_types=1);

namespace Modules\VideoCall\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Appointment\Models\Appointment;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Patient\Models\Patient;

class VideoCall extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\VideoCall\Database\Factories\VideoCallFactory::new();
    }

    use BelongsToTenant, HasFactory;

    protected $table = 'video_calls';

    protected $fillable = [
        'appointment_id',
        'clinic_id',
        'clinic_staff_id',
        'patient_id',
        'patient_name',
        'patient_phone',
        'booked_by_type',
        'booked_by_id',
        'call_date',
        'start_time',
        'end_time',
        'room_id',
        'call_token',
        'status',
        'call_status',
        'payment_status',
        'refund_status',
        'payment_deadline_at',
        'payment_reference',
        'paid_amount',
        'rejection_reason',
        'cancellation_reason',
        'rescheduled_to_date',
        'rescheduled_to_start_time',
        'rescheduled_to_end_time',
        'rescheduled_by',
        'started_at',
        'ended_at',
    ];

    protected $casts = [
        'call_date' => 'date',
        'rescheduled_to_date' => 'date',
        'payment_deadline_at' => 'datetime',
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
        'paid_amount' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::saved(static function (): void {
            \App\Services\Admin\PlatformMonitorService::forgetTelehealthStatsCache();
        });

        static::deleted(static function (): void {
            \App\Services\Admin\PlatformMonitorService::forgetTelehealthStatsCache();
        });
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    public function staff()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    /**
     * Normalize the stored date to Y-m-d for every write path.
     *
     * MySQL truncates the time part silently on DATE columns, but SQLite
     * keeps the full "Y-m-d H:i:s" string and exact-date comparisons miss
     * rows. Normalizing on set keeps the stored representation identical on
     * every driver and lets day filters use the sargable where(col, date).
     */
    protected function setCallDateAttribute($value): void
    {
        $this->attributes['call_date'] = $value instanceof \Carbon\CarbonInterface
            ? $value->toDateString()
            : \Carbon\Carbon::parse($value)->toDateString();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class);
    }

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Relationship: VideoCall has one issued Prescription.
     */
    public function prescription()
    {
        return $this->hasOne(\Modules\Patient\Models\Prescription::class, 'video_call_id');
    }

    /**
     * Scope for active bookings that lock the slot.
     */
    public function scopeActiveSlotLocks($query)
    {
        return $query->whereIn('call_status', [
            'pending_approval',
            'pending_payment',
            'confirmed',
            'rescheduled',
        ]);
    }
}
