<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class StoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'clinic_id'         => $this->clinic_id,
            'branch_id'         => $this->branch_id,
            'branch_name'       => $this->branch && method_exists($this->branch, 'localized') ? $this->branch->localized('name') : $this->branch?->name,
            'title'             => $this->localized('title'),
            'title_en'          => $this->title_en,
            'duration_seconds'  => (int) $this->duration_seconds,
            'views_count'       => (int) ($this->views_count ?? 0),
            'likes_count'       => (int) ($this->likes_count ?? 0),
            'is_liked'          => (bool) ($this->is_liked ?? false),
            'is_viewed'         => (bool) ($this->is_viewed ?? false),
            'video_url'         => $this->video_url,
            'media_type'        => $this->media_type,
            'is_expired'        => (bool) $this->is_expired,
            'remaining_seconds' => (int) $this->remaining_seconds,
            'remaining_hours'   => (float) $this->remaining_hours,
            'uploaded_at'       => $this->uploaded_at?->toIso8601String(),
            'expires_at'        => $this->expires_at?->toIso8601String(),
        ];
    }
}
