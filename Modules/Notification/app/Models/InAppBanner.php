<?php

declare(strict_types=1);

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Clinic;
use App\Traits\BelongsToCentral;

class InAppBanner extends Model
{
    use BelongsToCentral, HasFactory;

    protected $table = 'in_app_banners';

    protected $fillable = [
        'clinic_id',
        'title',
        'subtitle',
        'badge_text',
        'image_path',
        'link_type',
        'link_action',
        'background_color',
        'display_order',
        'is_active',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'is_active'   => 'boolean',
        'display_order' => 'integer',
        'start_date'  => 'datetime',
        'end_date'    => 'datetime',
    ];

    /**
     * Relationship to Clinic.
     */
    public function clinic(): BelongsTo
    {
        return $this->belongsTo(Clinic::class);
    }

    /**
     * Scope for active banners within date bounds.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', now());
            });
    }

    /**
     * Scope for clinic-specific or platform-wide (null clinic) banners.
     */
    public function scopeForClinic(Builder $query, ?int $clinicId): Builder
    {
        return $query->where(function ($q) use ($clinicId) {
            $q->whereNull('clinic_id');
            if ($clinicId) {
                $q->orWhere('clinic_id', $clinicId);
            }
        });
    }

    /**
     * Scope for ordered banners.
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('display_order', 'asc')->orderBy('id', 'desc');
    }

    /**
     * Resolve full image URL.
     */
    public function getImageUrlAttribute(): string
    {
        if (empty($this->image_path)) {
            return asset('images/default-banner.png');
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return asset('storage/' . ltrim($this->image_path, '/'));
    }
}
