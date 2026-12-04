<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;
use Modules\Payment\Models\ClinicBilling;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\PackageFactory::new();
    }

    use HasFactory, BelongsToCentral, HasLocalizedAttributes, \App\Traits\GeneratesUniqueSlug;

    protected function slugFallback(): string { return 'package'; }

    protected $table = 'packages';

    protected $fillable = [
        'name',
        'name_en',
        'slug',
        'description',
        'description_en',
        'price',
        'billing_cycle',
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
     * Get the route key for the model (uses slug instead of ID).
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Scope to return active packages.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Check if package is used in active clinic subscriptions.
     */
    public function inUse(): bool
    {
        $results = app(\App\Services\Tenancy\TenantManager::class)->forEachDatabase(
            fn () => ClinicBilling::withoutGlobalScopes()->where('package_id', $this->getKey())->exists(),
            continueOnError: false,
        );

        return in_array(true, $results, true);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($package) {
            if (empty($package->slug)) {
                $package->generateSlug('package');
            }
        });

        static::updating(function ($package) {
            if ($package->isDirty('name') && empty($package->slug)) {
                $package->generateSlug('package');
            }
        });
    }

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
