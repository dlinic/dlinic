<?php

declare(strict_types=1);

namespace Modules\Notification\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\Clinic;
use App\Traits\BelongsToCentral;
use App\Traits\HasLocalizedAttributes;

class InAppBanner extends Model
{
    use BelongsToCentral, HasFactory, HasLocalizedAttributes;

    protected $table = 'in_app_banners';

    protected static function booted(): void
    {
        // Patients' home screens cache the banners; an edit or removal shows right away.
        static::saved(fn () => \Modules\Notification\Services\MobileBannerService::forgetAll());
        static::deleted(fn () => \Modules\Notification\Services\MobileBannerService::forgetAll());
    }

    protected $fillable = [
        'clinic_id',
        'title',
        'title_en',
        'subtitle',
        'subtitle_en',
        'badge_text',
        'badge_text_en',
        'image_path',
        'link_type',
        'link_action',
        'background_color',
        'display_order',
        'is_active',
        'start_date',
        'end_date',
    ];

    /**
     * Base attributes with nullable English sibling columns.
     *
     * @var array<int, string>
     */
    protected array $localizable = ['title', 'subtitle', 'badge_text'];

    protected $casts = [
        'is_active'   => 'boolean',
        'display_order' => 'integer',
        'start_date'  => 'datetime',
        'end_date'    => 'datetime',
    ];

    public const DEFAULT_BACKGROUND_COLOR = '#10b981';

    /**
     * background_color is printed inside inline style="" attributes (admin list, mobile home)
     * and returned to apps. Any stored value that is not a strict hex colour (legacy rows
     * written before validation was tightened) is replaced with the default on read.
     */
    public function getBackgroundColorAttribute($value): string
    {
        $value = is_string($value) ? trim($value) : '';

        return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $value) === 1
            ? $value
            : self::DEFAULT_BACKGROUND_COLOR;
    }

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

        $path = trim((string) $this->image_path);
        if (str_contains($path, '..') || str_contains($path, '\\') || str_starts_with($path, '//')) {
            return asset('images/default-banner.png');
        }

        if (str_contains($path, ':')) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) && filter_var($path, FILTER_VALIDATE_URL) !== false
                ? $path
                : asset('images/default-banner.png');
        }

        $cleanPath = ltrim($path, '/');
        $storageConfig = app(\App\Services\Storage\StorageConfigService::class);
        if ($storageConfig->publicDisk() === 'r2_public' && ! \Illuminate\Support\Facades\Storage::disk('public')->exists($cleanPath)) {
            return (string) $storageConfig->publicUrl($cleanPath, 'r2_public');
        }

        return asset('storage/' . $cleanPath);
    }

    /**
     * Resolve lightweight WebP thumbnail URL (falling back to full image URL when absent).
     */
    public function getImageThumbnailUrlAttribute(): string
    {
        if (empty($this->image_path)) {
            return asset('images/default-banner.png');
        }

        $resolved = app(\App\Services\Storage\StorageConfigService::class)
            ->resolvePublicThumbnailUrl((string) $this->image_path);

        return $resolved ?: asset('images/default-banner.png');
    }

    /**
     * Resolve a safe action URL for rendering in mobile web views.
     */
    public function getSafeLinkUrlAttribute(): ?string
    {
        $type = (string) ($this->link_type ?? 'none');
        $action = trim((string) ($this->link_action ?? ''));

        if ($type === 'none' || $action === '' || preg_match('/[\x00-\x1F\x7F\'"<>`]/', $action) === 1) {
            return null;
        }

        if ($type === 'route') {
            if (\Illuminate\Support\Facades\Route::has($action)) {
                return route($action);
            }

            if (preg_match('/^[A-Za-z0-9._\-\/]+$/', $action) === 1 && ! str_contains($action, '..') && ! str_starts_with($action, '//')) {
                return '/' . ltrim($action, '/');
            }

            return null;
        }

        if ($type === 'url') {
            $scheme = strtolower((string) parse_url($action, PHP_URL_SCHEME));
            $host = (string) parse_url($action, PHP_URL_HOST);

            return in_array($scheme, ['http', 'https'], true)
                && $host !== ''
                && filter_var($action, FILTER_VALIDATE_URL) !== false
                ? $action
                : null;
        }

        return null;
    }
}
