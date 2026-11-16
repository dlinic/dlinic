<?php

declare(strict_types=1);

namespace Modules\Notification\Services;

use Illuminate\Support\Collection;
use Modules\Notification\Models\InAppBanner;

class MobileBannerService
{
    public function activeForClinic(?int $clinicId): Collection
    {
        return InAppBanner::active()
            ->forClinic($clinicId)
            ->ordered()
            ->get();
    }
}
