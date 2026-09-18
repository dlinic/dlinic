<?php

declare(strict_types=1);

namespace Modules\Chat\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ChatMessageResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                   => $this->id,
            'chat_conversation_id' => $this->chat_conversation_id,
            'sender_type'          => $this->sender_type,
            'sender_id'            => $this->sender_id,
            'message'              => $this->message,
            'is_read'              => (bool) $this->is_read,
            'created_at'           => $this->created_at?->toIso8601String(),
        ];
    }
}
