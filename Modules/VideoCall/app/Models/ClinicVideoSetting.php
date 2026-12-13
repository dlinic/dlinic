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
        'change_window_days',
        'on_time_up',
        'extension_minutes',
        'is_enabled',
    ];

    protected $casts = [
        'consultation_fee'     => 'decimal:2',
        'duration_minutes'     => 'integer',
        'payment_window_hours' => 'integer',
        'change_window_days'   => 'integer',
        'extension_minutes'    => 'integer',
        'is_enabled'           => 'boolean',
    ];

    protected static function booted(): void
    {
        // The online consultation length set here is the length of every online
        // appointment: changing it updates the clinic's online hours too.
        static::saved(function (self $setting): void {
            $minutes = (int) $setting->duration_minutes;
            if ($minutes > 0 && ($setting->wasRecentlyCreated || $setting->wasChanged('duration_minutes'))) {
                VideoCallSchedule::where('clinic_id', $setting->clinic_id)
                    ->where('slot_duration', '!=', $minutes)
                    ->update(['slot_duration' => $minutes]);
            }
        });
    }

    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
