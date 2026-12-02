<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicVideoResource extends JsonResource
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
            'video_category_id' => $this->video_category_id,
            'category_name'     => $this->category && method_exists($this->category, 'localized') ? $this->category->localized('name') : $this->category?->name,
            'category'          => $this->category ? [
                'id'   => $this->category->id,
                'name' => method_exists($this->category, 'localized') ? $this->category->localized('name') : $this->category->name,
            ] : null,
            'title'             => $this->localized('title'),
            'title_en'          => $this->title_en,
            'description'       => $this->localized('description'),
            'description_en'    => $this->description_en,
            'hashtags'          => $this->localized('hashtags') ?? [],
            'hashtags_en'       => $this->hashtags_en ?? [],
            'duration_seconds'  => (int) $this->duration_seconds,
            'views_count'       => (int) ($this->views_count ?? 0),
            'likes_count'       => (int) ($this->likes_count ?? 0),
            'saves_count'       => (int) ($this->saves_count ?? 0),
            'is_liked'          => (bool) ($this->is_liked ?? false),
            'is_saved'          => (bool) ($this->is_saved ?? false),
            'video_url'         => $this->video_url,
            'is_expired'        => $this->is_expired,
            'uploaded_at'       => $this->uploaded_at?->toIso8601String(),
            'expires_at'        => $this->expires_at?->toIso8601String(),
        ];
    }
}
