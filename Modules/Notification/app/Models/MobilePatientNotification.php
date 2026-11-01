<?php

declare(strict_types=1);

namespace Modules\Notification\Models;

use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class MobilePatientNotification extends Model
{
    use BelongsToTenant;

    protected $table = 'mobile_patient_notifications';

    protected $fillable = [
        'clinic_id', 'patient_id', 'type', 'reference_type', 'reference_id',
        'title', 'message', 'action_url', 'action_label', 'icon', 'color', 'read_at',
    ];

    protected $casts = ['read_at' => 'datetime'];
}
