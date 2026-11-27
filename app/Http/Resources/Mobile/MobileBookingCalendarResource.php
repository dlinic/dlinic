<?php

declare(strict_types=1);

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobileBookingCalendarResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'status' => 'success',
            'data' => [
                'booking_window_days' => $this->resource['booking_window_days'] ?? null,
                'is_time_slot_enabled' => (bool) ($this->resource['is_time_slot_enabled'] ?? false),
                'days' => $this->resource['days'] ?? [],
            ],
        ];
    }
}
