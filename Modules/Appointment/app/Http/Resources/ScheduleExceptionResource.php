<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ScheduleExceptionResource extends JsonResource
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
            'id'              => $this->id,
            'branch_id'       => $this->branch_id,
            'clinic_staff_id' => $this->clinic_staff_id,
            'date'            => $this->date ? (is_string($this->date) ? $this->date : $this->date->format('Y-m-d')) : null,
            'is_closed'       => (bool) $this->is_closed,
            'start_time'      => $this->start_time,
            'end_time'        => $this->end_time,
            'capacity'        => $this->capacity !== null ? (int) $this->capacity : null,
            'reason'          => $this->reason,
            'created_at'      => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at'      => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
