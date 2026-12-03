<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ServiceResource extends JsonResource
{
    public static $wrap = null;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'clinic_id'          => $this->clinic_id,
            'branch_id'          => $this->branch_id,
            'category_id'        => $this->category_id,
            'title'              => $this->localized('title'),
            'title_en'           => $this->title_en,
            'price'              => (float) $this->price,
            'price_formatted'    => number_format((float) $this->price, 2) . ' ج.م',
            'estimated_duration' => $this->localized('estimated_duration'),
            'estimated_duration_en' => $this->estimated_duration_en,
            'description'        => $this->localized('description'),
            'description_en'     => $this->description_en,
            'instructions'       => $this->localized('instructions'),
            'instructions_en'    => $this->instructions_en,
            'is_active'          => (bool) $this->is_active,
            'category'           => $this->whenLoaded('category', function () {
                return $this->category ? [
                    'id'   => $this->category->id,
                    'name' => method_exists($this->category, 'localized') ? $this->category->localized('name') : $this->category->name,
                    'name_en' => $this->category->name_en ?? null,
                ] : null;
            }),
            'branch'             => $this->whenLoaded('branch', function () {
                return $this->branch ? [
                    'id'   => $this->branch->id,
                    'name' => method_exists($this->branch, 'localized') ? $this->branch->localized('name') : $this->branch->name,
                    'name_en' => $this->branch->name_en ?? null,
                ] : null;
            }),
        ];
    }
}
