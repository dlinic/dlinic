<?php

namespace Modules\Clinic\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Specialty extends Model
{
    protected static function newFactory(): \Illuminate\Database\Eloquent\Factories\Factory
    {
        return \Modules\Clinic\Database\Factories\SpecialtyFactory::new();
    }

    use HasFactory, BelongsToCentral;

    protected $table = 'specialties';

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected $casts = [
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
     * Scope a query to only include active specialties.
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($specialty) {
            if (empty($specialty->slug)) {
                $baseSlug = \Illuminate\Support\Str::slug($specialty->name) ?: 'specialty';
                $slug = $baseSlug;
                $count = 1;
                while (static::where('slug', $slug)->exists()) {
                    $slug = $baseSlug . '-' . $count++;
                }
                $specialty->slug = $slug;
            }
        });

        static::updating(function ($specialty) {
            if ($specialty->isDirty('name') && empty($specialty->slug)) {
                $baseSlug = \Illuminate\Support\Str::slug($specialty->name) ?: 'specialty';
                $slug = $baseSlug;
                $count = 1;
                while (static::where('slug', $slug)->where('id', '!=', $specialty->id)->exists()) {
                    $slug = $baseSlug . '-' . $count++;
                }
                $specialty->slug = $slug;
            }
        });
    }

    /**
     * Relationship: A specialty has many clinics.
     */
    public function clinics()
    {
        return $this->hasMany(Clinic::class);
    }
}
