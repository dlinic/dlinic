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
            'title'              => $this->title,
            'price'              => (float) $this->price,
            'price_formatted'    => number_format((float) $this->price, 2) . ' ج.م',
            'estimated_duration' => $this->estimated_duration,
            'description'        => $this->description,
            'instructions'       => $this->instructions,
            'is_active'          => (bool) $this->is_active,
            'category'           => $this->whenLoaded('category', function () {
                return $this->category ? [
                    'id'   => $this->category->id,
                    'name' => $this->category->name,
                ] : null;
            }),
            'branch'             => $this->whenLoaded('branch', function () {
                return $this->branch ? [
                    'id'   => $this->branch->id,
                    'name' => $this->branch->name,
                ] : null;
            }),
            'created_at'         => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'         => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
