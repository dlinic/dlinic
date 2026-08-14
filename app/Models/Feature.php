<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    use HasFactory;

    protected $table = 'features';

    protected $fillable = [
        'name',
        'key',
        'description',
        'price',
        'price_type',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relationship: Feature belongs to many Packages.
     */
    public function packages()
    {
        return $this->belongsToMany(Package::class, 'package_feature')->withTimestamps();
    }

    /**
     * Relationship: Feature belongs to many Clinics via clinic_features pivot.
     */
    public function clinics()
    {
        return $this->belongsToMany(Clinic::class, 'clinic_features')
            ->withPivot(['is_enabled', 'price', 'enabled_at', 'disabled_at'])
            ->withTimestamps();
    }

    /**
     * Relationship: Feature has many ClinicFeatures records.
     */
    public function clinicFeatures()
    {
        return $this->hasMany(ClinicFeature::class);
    }
}
