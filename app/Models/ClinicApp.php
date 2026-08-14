<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicApp extends Model
{
    use HasFactory;

    protected $table = 'clinic_apps';

    protected $fillable = [
        'clinic_id',
        'app_name',
        'icon',
        'splash_screen',
        'primary_color',
        'secondary_color',
        'android_package_name',
        'ios_bundle_id',
        'version',
        'build_number',
        'store_description',
        'store_keywords',
        'status',
    ];

    protected $casts = [
        'build_number' => 'integer',
    ];

    /**
     * Relationship: ClinicApp belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }
}
