<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class VideoCategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $videosCount = $this->videos_count;
        if ($videosCount === null) {
            $videosCount = $this->relationLoaded('videos') ? $this->videos->count() : $this->videos()->count();
        }

        return [
            'id'           => $this->id,
            'clinic_id'    => $this->clinic_id,
            'name'         => $this->name,
            'videos_count' => (int) $videosCount,
            'videos'       => ClinicVideoResource::collection($this->whenLoaded('videos')),
            'created_at'   => $this->created_at?->toIso8601String(),
            'updated_at'   => $this->updated_at?->toIso8601String(),
        ];
    }
}
