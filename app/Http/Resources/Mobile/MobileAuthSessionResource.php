<?php

declare(strict_types=1);

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobileAuthSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => (bool) ($this->resource['success'] ?? true),
            'csrf_token' => $this->resource['csrf_token'] ?? null,
        ];
    }
}
