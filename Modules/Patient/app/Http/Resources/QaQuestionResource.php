<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class QaQuestionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'clinic_id'    => $this->clinic_id,
            'doctor_id'    => $this->doctor_id,
            'patient_id'   => $this->patient_id,
            'category_id'  => $this->category_id,
            'question'     => $this->question,
            'details'      => $this->details,
            'answer'       => $this->answer,
            'doctor_note'  => $this->doctor_note,
            'tags'         => $this->tags ?? [],
            'status'       => $this->status,
            'is_published' => (bool) $this->is_published,
            'is_anonymous' => (bool) $this->is_anonymous,
            'views_count'  => (int) ($this->views_count ?? 0),
            'likes_count'  => (int) ($this->likes_count ?? 0),
            'shares_count' => (int) ($this->shares_count ?? 0),
            'published_at' => $this->published_at?->toIso8601String(),
            'category'     => $this->whenLoaded('category', fn () => $this->category ? [
                'id'   => $this->category->id,
                'slug' => $this->category->slug,
                'name' => $this->category->name,
                'icon' => $this->category->icon,
            ] : null),
            'patient'      => $this->whenLoaded('patient', fn () => $this->patient ? [
                'id'   => $this->patient->id,
                'name' => $this->patient->name,
            ] : null),
        ];
    }
}
