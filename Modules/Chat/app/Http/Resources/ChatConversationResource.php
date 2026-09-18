<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatConversationResource extends JsonResource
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
            'patient_id'        => $this->patient_id,
            'patient_name'      => $this->patient?->name,
            'clinic_staff_id'   => $this->clinic_staff_id,
            'staff_name'        => $this->staff?->name,
            'last_message_at'   => $this->last_message_at?->toIso8601String(),
            'last_message_text' => $this->last_message_text ?? null,
            'unread_count'      => (int) ($this->unread_count ?? 0),
            'created_at'        => $this->created_at?->toIso8601String(),
        ];
    }
}
