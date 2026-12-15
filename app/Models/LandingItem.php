<?php

declare(strict_types=1);

namespace App\Models;

use App\Traits\BelongsToCentral;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class LandingItem extends Model
{
    use BelongsToCentral, HasFactory;

    public const CACHE_KEY = 'landing_page_items_v1';

    public const SECTIONS = [
        'stat',
        'feature_patient',
        'feature_doctor',
        'screenshot',
        'step',
        'faq',
        'social_link',
    ];

    protected $table = 'landing_items';

    protected $fillable = [
        'section',
        'title_ar',
        'title_en',
        'subtitle_ar',
        'subtitle_en',
        'description_ar',
        'description_en',
        'icon',
        'image_path',
        'image_path_dark',
        'link_url',
        'meta',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'meta' => 'array',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::saved(static fn () => self::forgetCache());
        static::deleted(static fn () => self::forgetCache());
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
        // The landing page reads its items from the page payload cache.
        Cache::forget(\App\Services\LandingPageService::CACHE_KEY_PAYLOAD);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function localizedTitle(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'en') {
            return (string) ($this->title_en ?: $this->title_ar ?: '');
        }

        return (string) ($this->title_ar ?: $this->title_en ?: '');
    }

    public function localizedSubtitle(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'en') {
            return (string) ($this->subtitle_en ?: $this->subtitle_ar ?: '');
        }

        return (string) ($this->subtitle_ar ?: $this->subtitle_en ?: '');
    }

    public function localizedDescription(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        if ($locale === 'en') {
            return (string) ($this->description_en ?: $this->description_ar ?: '');
        }

        return (string) ($this->description_ar ?: $this->description_en ?: '');
    }
}
