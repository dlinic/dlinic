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
    ];

    protected $casts = [
        'is_time_slot_enabled' => 'boolean',
        'booking_window_days'  => 'integer',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
