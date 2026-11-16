<?php

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Modules\Clinic\Models\ClinicStaff;

class SlotReservation extends Model
{
    use BelongsToTenant;

    protected $table = 'slot_reservations';

    protected $fillable = [
        'clinic_id', 'branch_id', 'clinic_staff_id', 'appointment_date',
        'start_time', 'appointment_id', 'state',
    ];

    protected $casts = [
        'appointment_date' => 'date',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function doctor()
    {
        return $this->belongsTo(ClinicStaff::class, 'clinic_staff_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('state', ['held', 'booked']);
    }
}
