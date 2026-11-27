<?php

declare(strict_types=1);

namespace App\Http\Resources\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class HealthCheckResource extends JsonResource
{
    public static $wrap = null;

    public function toArray(Request $request): array
    {
        return [
            'status' => $this->resource['status'] ?? 'healthy',
            'timestamp' => $this->resource['timestamp'] ?? now()->toIso8601String(),
        ];
    }
}
