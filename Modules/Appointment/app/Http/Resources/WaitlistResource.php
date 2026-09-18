<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WaitlistResource extends JsonResource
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
            'id'             => $this->id,
            'clinic_id'      => $this->clinic_id,
            'branch_id'      => $this->branch_id,
            'patient_id'     => $this->patient_id,
            'service_id'     => $this->service_id,
            'preferred_date' => $this->preferred_date ? (is_string($this->preferred_date) ? $this->preferred_date : $this->preferred_date->format('Y-m-d')) : null,
            'status'         => $this->status,
            'patient'        => $this->whenLoaded('patient', function () {
                return $this->patient ? [
                    'id'    => $this->patient->id,
                    'name'  => $this->patient->name,
                    'phone' => $this->patient->phone,
                ] : null;
            }),
            'branch'         => $this->whenLoaded('branch', function () {
                return $this->branch ? [
                    'id'   => $this->branch->id,
                    'name' => $this->branch->name,
                ] : null;
            }),
            'service'        => $this->whenLoaded('service', function () {
                return $this->service ? [
                    'id'    => $this->service->id,
                    'title' => $this->service->title,
                    'price' => $this->service->price,
                ] : null;
            }),
            'created_at'     => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'     => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
