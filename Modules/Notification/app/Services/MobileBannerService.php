<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Modules\Notification\Models\InAppBanner;

class MobileBannerService
{
    /** Bumped whenever a banner is saved or deleted (InAppBanner::booted), so edits show at once. */
    public const VERSION_KEY = 'mobile_banners_version';

    public function activeForClinic(?int $clinicId): Collection
    {
        // Every patient's home screen asks for the banners: cache them for a few minutes
        // (short, so a banner's start and end dates still take effect on time).
        $version = (int) Cache::get(self::VERSION_KEY, 0);

        return Cache::remember(
            'mobile_banners_v'.$version.'_c'.($clinicId ?? 0),
            now()->addMinutes(5),
            fn () => InAppBanner::active()->forClinic($clinicId)->ordered()->get()
        );
    }

    public static function forgetAll(): void
    {
        Cache::forever(self::VERSION_KEY, (int) Cache::get(self::VERSION_KEY, 0) + 1);
    }
}
