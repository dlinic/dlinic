<?php

declare(strict_types=1);

namespace Modules\VideoCall\Models;

use App\Models\Clinic;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicVideoSetting extends Model
{
    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_video_settings';

    protected $fillable = [
        'clinic_id',
        'booking_mode',
        'consultation_fee',
        'duration_minutes',
        'payment_window_hours',
        'is_enabled',
    ];

    protected $casts = [
        'consultation_fee'     => 'decimal:2',
        'duration_minutes'     => 'integer',
        'payment_window_hours' => 'integer',
        'is_enabled'           => 'boolean',
    ];

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
