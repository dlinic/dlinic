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
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'videos_count' => $this->whenCounted('videos', fn() => (int) $this->videos_count, fn() => $this->videos?->count() ?? 0),
            'videos'       => ClinicVideoResource::collection($this->whenLoaded('videos')),
        ];
    }
}
