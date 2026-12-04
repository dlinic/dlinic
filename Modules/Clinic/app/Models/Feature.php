<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;
use App\Models\Clinic;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Feature extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\FeatureFactory::new();
    }

    use HasFactory, BelongsToCentral, HasLocalizedAttributes;

    protected $table = 'features';

    protected $fillable = [
        'name',
        'name_en',
        'key',
        'description',
        'description_en',
        'price',
        'price_type',
        'is_active',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['name', 'description'];

    protected $casts = [
        'price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Get the route key for the model (uses key slug instead of ID).
     */
    public function getRouteKeyName(): string
    {
        return 'key';
    }

    /**
     * Scope to return only system-active features.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if feature is currently in use by packages or clinics.
     */
    public function inUse(): bool
    {
        if ($this->packages()->exists()) {
            return true;
        }

        $results = app(\App\Services\Tenancy\TenantManager::class)->forEachDatabase(
            fn () => ClinicFeature::withoutGlobalScopes()->where('feature_id', $this->getKey())->exists(),
            continueOnError: false,
        );

        return in_array(true, $results, true);
    }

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
            ->withPivot(['is_enabled', 'is_active', 'price', 'enabled_at', 'disabled_at'])
            ->withTimestamps();
    }

    /**
     * Relationship: Feature has many ClinicFeatures records.
     */
    public function clinicFeatures()
    {
        return $this->hasMany(ClinicFeature::class);
    }

    /**
     * Relationship: Feature has many ClinicBilling add-on invoices.
     */
    public function billings()
    {
        return $this->hasMany(\Modules\Payment\Models\ClinicBilling::class, 'feature_id');
    }
}
