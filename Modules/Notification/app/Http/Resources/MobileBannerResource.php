<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobileBannerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'clinic_id'        => $this->clinic_id,
            'title'            => $this->localized('title'),
            'subtitle'         => $this->localized('subtitle'),
            'badge_text'       => $this->localized('badge_text'),
            'image_url'        => $this->image_url,
            'link_type'        => $this->link_type,
            'link_action'      => $this->link_action,
            'background_color' => $this->background_color,
            'display_order'    => (int) $this->display_order,
        ];
    }
}
