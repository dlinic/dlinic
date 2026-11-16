<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToTenant;
use App\Models\Clinic;
use Modules\Clinic\Models\Feature;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClinicFeature extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\ClinicFeatureFactory::new();
    }

    use HasFactory, BelongsToTenant;

    protected $table = 'clinic_features';

    protected $fillable = [
        'clinic_id',
        'feature_id',
        'is_enabled',
        'is_active',
        'price',
        'enabled_at',
        'disabled_at',
        'notes',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_active' => 'boolean',
        'price' => 'decimal:2',
        'enabled_at' => 'datetime',
        'disabled_at' => 'datetime',
    ];

    /**
     * Relationship: ClinicFeature belongs to Clinic.
     */
    public function clinic()
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Relationship: ClinicFeature belongs to Feature.
     */
    public function feature()
    {
        return $this->belongsTo(Feature::class);
    }
}
