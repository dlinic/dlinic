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
            'question'     => $this->localized('question'),
            'question_en'  => $this->question_en,
            'details'      => $this->localized('details'),
            'details_en'   => $this->details_en,
            'answer'       => $this->localized('answer'),
            'answer_en'    => $this->answer_en,
            'doctor_note'  => $this->localized('doctor_note'),
            'doctor_note_en' => $this->doctor_note_en,
            'tags'         => $this->localized('tags') ?? [],
            'tags_en'      => $this->tags_en ?? [],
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
                'name' => method_exists($this->category, 'localized') ? $this->category->localized('name') : $this->category->name,
                'icon' => $this->category->icon,
            ] : null),
            'patient'      => $this->whenLoaded('patient', fn () => $this->patient ? [
                'id'   => $this->patient->id,
                'name' => $this->patient->name,
            ] : null),
        ];
    }
}
