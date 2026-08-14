<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory;

    protected $table = 'packages';

    protected $fillable = [
        'name',
        'description',
        'price',
        'billing_cycle',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relationship: Package has many Features.
     */
    public function features()
    {
        return $this->belongsToMany(Feature::class, 'package_feature')->withTimestamps();
    }

    /**
     * Relationship: Package has many ClinicBillings.
     */
    public function billings()
    {
        return $this->hasMany(ClinicBilling::class);
    }
}
