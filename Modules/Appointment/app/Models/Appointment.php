<?php

namespace Modules\Appointment\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Clinic\Models\Branch;
use Modules\Clinic\Models\ClinicStaff;
use Modules\Clinic\Models\Review;
use Modules\Patient\Models\Patient;
use Modules\Payment\Models\Payment;
use Modules\VideoCall\Models\VideoCall;

class Appointment extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Appointment\Database\Factories\AppointmentFactory::new();
    }

    use BelongsToTenant, HasFactory;

    protected static function booted(): void
    {
        // Keep the day's queue numbers in visiting order whenever a booking is added, moved or cancelled.
        static::saved(fn (self $appointment) => \Modules\Appointment\Services\QueueNumbering::syncFor($appointment));

        // A cancelled, rejected or missed (no-show) online booking ends its call too, so the doctor's call list
        // no longer shows it and its time can be booked again.
        static::updated(function (self $appointment): void {
            if (! $appointment->wasChanged('status') || ! in_array($appointment->status, ['cancelled', 'rejected', 'no_show'], true)) {
                return;
            }
            if ((string) $appointment->consultation_type !== 'video_call' || ! \App\Support\TableCheck::exists('video_calls')) {
                return;
            }
            VideoCall::where('appointment_id', $appointment->id)
                ->activeSlotLocks()
                ->update(['call_status' => $appointment->status]);
        });

        // The call carries a copy of the booking's payment status: keep it in step whichever
        // way the booking was paid (cash at the clinic, card, transfer) or refunded.
        static::updated(function (self $appointment): void {
            if (! $appointment->wasChanged('payment_status') || (string) $appointment->consultation_type !== 'video_call') {
                return;
            }
            $callPayment = match ((string) $appointment->payment_status) {
                'paid' => 'paid',
                'refunded' => 'refunded',
                'unpaid', 'pending' => 'unpaid',
                default => null,
            };
            if ($callPayment === null || ! \App\Support\TableCheck::exists('video_calls')) {
                return;
            }
            VideoCall::where('appointment_id', $appointment->id)
                ->where('payment_status', '!=', $callPayment)
                ->update(['payment_status' => $callPayment]);
        });
    }

    protected $table = 'appointments';

    protected $fillable = [
        'clinic_id',
        'branch_id',
        'patient_id',
        'booked_by_patient_id',
        'clinic_staff_id',
        'service_id',
        'consultation_type',
        'visit_address',
        'visit_latitude',
        'visit_longitude',
        'appointment_date',
        'start_time',
        'end_time',
        'status',
        'payment_method',
        'payment_status',
        'paid_amount',
        'deposit_amount',
        'remaining_amount',
        'is_followup',
        'payment_deadline_at',
        'payment_reminder_sent_at',
        'reschedule_requested_at',
        'previous_appointment_date',
        'previous_start_time',
        'previous_end_time',
        'notes',
        'rejection_reason',
        'cancellation_category',
        'cancellation_reason',
        'cancelled_at',
        'attendance_reminder_24h_sent_at',
        'attendance_reminder_2h_sent_at',
        'confirmed_by_patient_at',
        'queue_number',
        'queue_status',
        'checked_in_at',
        'called_in_at',
        'served_at',
        'idempotency_key',
        'idempotency_fingerprint',
        'coupon_id',
        'coupon_code',
        'coupon_discount',
        'coupon_used_at',
    ];

    protected $casts = [
        'appointment_date' => 'date:Y-m-d',
        'notes' => \App\Casts\EncryptedText::class,
        'queue_number' => 'integer',
        'checked_in_at' => 'datetime',
        'called_in_at' => 'datetime',
        'served_at' => 'datetime',
        'paid_amount' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'remaining_amount' => 'decimal:2',
        'is_followup' => 'boolean',
        'payment_deadline_at' => 'datetime',
        'reschedule_requested_at' => 'datetime',
        'payment_reminder_sent_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'attendance_reminder_24h_sent_at' => 'datetime',
        'attendance_reminder_2h_sent_at' => 'datetime',
        'confirmed_by_patient_at' => 'datetime',
        'visit_latitude' => 'decimal:7',
        'visit_longitude' => 'decimal:7',
        'coupon_discount' => 'decimal:2',
        'coupon_used_at' => 'datetime',
    ];

    protected $appends = [
        'booking_code',
    ];

    /**
     * Accessor: Format standard human-friendly booking code.
     */
    public function getBookingCodeAttribute(): string
    {
        $year = $this->appointment_date ? Carbon::parse($this->appointment_date)->format('Y') : date('Y');

        return sprintf('APT-%s-%04d', $year, $this->id ?? 0);
    }

    /**
     * Relationship: Appointment belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: Appointment belongs to Branch.
     */
    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    /**
     * Relationship: Appointment belongs to Patient.
     */
    /**
     * Normalize the stored date to Y-m-d for every write path.
     *
     * Eloquent's default date serialization ("Y-m-d H:i:s") leaks a time part
     * into DATE-only columns: MySQL truncates it silently, but other drivers
     * (SQLite) keep the full string, so exact-date comparisons miss rows.
     * Normalizing on set keeps the stored representation identical everywhere
     * and lets day filters use the index-friendly `where(col, date)` form.
     */
    protected function setAppointmentDateAttribute($value): void
    {
        $this->attributes['appointment_date'] = $value instanceof \Carbon\CarbonInterface
            ? $value->toDateString()
            : \Carbon\Carbon::parse($value)->toDateString();
    }

    public function patient()
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    /**
     * Relationship: Appointment belongs to ClinicStaff (doctor).
     */
    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    /**
     * Relationship: Appointment belongs to Service.
     */
    public function service()
    {
        return $this->belongsTo(Service::class);
    }

    /**
     * Relationship: Appointment has many Payments.
     */
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * Relationship: Appointment has one VideoCall.
     */
    /**
     * Visits at the clinic only. Online consultations share this table but never take a
     * clinic queue number, a reception check-in or a place in a shift's capacity.
     */
    public function scopeInClinic($query)
    {
        return $query->where(fn ($q) => $q->whereNull($q->qualifyColumn('consultation_type'))
            ->orWhere($q->qualifyColumn('consultation_type'), '!=', 'video_call'));
    }

    public function videoCall()
    {
        return $this->hasOne(VideoCall::class);
    }

    /**
     * Relationship: Appointment has one Review.
     */
    public function review()
    {
        return $this->hasOne(Review::class);
    }

    public function slotReservation()
    {
        return $this->hasOne(\Modules\Appointment\Models\SlotReservation::class);
    }

    public function histories()
    {
        return $this->hasMany(\Modules\Appointment\Models\AppointmentHistory::class);
    }
}
