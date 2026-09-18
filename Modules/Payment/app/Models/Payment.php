<?php

namespace Modules\Payment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use App\Models\Appointment;
use App\Models\Patient;

class Payment extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'payments';

    protected $fillable = [
        'clinic_id',
        'appointment_id',
        'patient_id',
        'amount',
        'currency',
        'paymob_order_id',
        'transaction_id',
        'status',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'paid_at' => 'datetime',
    ];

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
        return $this->belongsTo(Patient::class);
    }
}
