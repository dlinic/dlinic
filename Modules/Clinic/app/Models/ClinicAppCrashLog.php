<?php

declare(strict_types=1);

namespace Modules\Clinic\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Clinic;
use Modules\Clinic\Models\ClinicApp;
use App\Traits\BelongsToCentral;

class ClinicAppCrashLog extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'clinic_app_crash_logs';

    protected $fillable = [
        'clinic_app_id',
        'clinic_id',
        'app_version',
        'build_id',
        'platform',
        'error_message',
        'stack_trace',
        'device_info',
        'status',
    ];

    protected $casts = [
        'device_info' => 'array',
    ];

    /**
     * Relationship: Crash log belongs to ClinicApp build.
     */
    public function clinicApp()
    {
        return $this->belongsTo(ClinicApp::class, 'clinic_app_id');
    }

    /**
     * Relationship: Crash log belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class, 'clinic_id');
    }
}
