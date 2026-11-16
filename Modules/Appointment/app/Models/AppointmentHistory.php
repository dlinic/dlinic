<?php

namespace Modules\Appointment\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AppointmentHistory extends Model
{
    use BelongsToTenant;

    protected $table = 'appointment_histories';

    protected $fillable = [
        'clinic_id', 'appointment_id', 'from_status', 'to_status', 'actor_type',
        'actor_id', 'reason', 'old_slot', 'new_slot',
    ];

    protected $casts = [
        'old_slot' => 'array',
        'new_slot' => 'array',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }
}
