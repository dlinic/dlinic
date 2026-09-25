<?php

declare(strict_types=1);

namespace Modules\Appointment\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicAppointmentSetting extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_appointment_settings';

    protected $fillable = [
        'clinic_id',
        'is_time_slot_enabled',
        'booking_window_days',
        'requires_approval',
        'payment_timeout_hours',
        'followup_window_days',
        'followup_fee',
        'deposit_type',
        'deposit_amount',
    ];

    protected $casts = [
        'is_time_slot_enabled'  => 'boolean',
        'booking_window_days'   => 'integer',
        'requires_approval'     => 'boolean',
        'payment_timeout_hours' => 'integer',
        'followup_window_days'  => 'integer',
        'followup_fee'          => 'decimal:2',
        'deposit_type'          => 'string',
        'deposit_amount'        => 'decimal:2',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
