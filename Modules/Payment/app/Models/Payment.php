<?php

namespace Modules\Payment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Modules\Appointment\Models\Appointment;
use Modules\Patient\Models\Patient;

class Payment extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Payment\Database\Factories\PaymentFactory::new();
    }

    use BelongsToTenant, HasFactory;

    protected $table = 'payments';

    protected $fillable = [
        'clinic_id',
        'appointment_id',
        'patient_id',
        'amount',
        'refunded_amount',
        'refund_reason',
        'refund_type',
        'currency',
        'payment_method',
        'gateway_name',
        'paymob_order_id',
        'transaction_id',
        'idempotency_token',
        'checkout_url',
        'payment_token',
        'status',
        'paid_at',
        'refunded_at',
        'gateway_response',
        'collected_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'refunded_amount' => 'decimal:2',
        'paid_at' => 'datetime',
        'refunded_at' => 'datetime',
        'gateway_response' => 'array',
        'attempt_expires_at' => 'datetime',
    ];

    protected $hidden = [
        'checkout_url',
        'payment_token',
        'attempt_reference',
        'doctor_gateway_id',
        'credential_generation',
        'attempt_integration_id',
        'attempt_amount_minor_units',
        'attempt_expires_at',
    ];

    public function isPaid(): bool
    {
        return $this->status === 'paid';
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isRefunded(): bool
    {
        return in_array($this->status, ['refunded', 'partially_refunded'], true);
    }

    protected static function booted(): void
    {
        static::creating(function (Payment $payment) {
            if (empty($payment->clinic_id)) {
                if ($payment->appointment_id) {
                    $payment->clinic_id = Appointment::withoutGlobalScopes()
                        ->where('id', $payment->appointment_id)
                        ->value('clinic_id');
                } elseif ($payment->patient_id) {
                    $payment->clinic_id = Patient::withoutGlobalScopes()
                        ->where('id', $payment->patient_id)
                        ->value('clinic_id');
                }
            }
        });
    }

    /**
     * Relationship: Payment belongs to Appointment.
     */
    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    /**
     * Relationship: Payment belongs to Patient.
     */
    public function patient()
    {
        return $this->belongsTo(Patient::class)->withTrashed();
    }

    public function refundAttempts()
    {
        return $this->hasMany(PaymentRefundAttempt::class);
    }
}
