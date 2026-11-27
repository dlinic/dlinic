<?php

declare(strict_types=1);

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobileLocaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $payload = [
            'success' => (bool) ($this->resource['success'] ?? true),
            'status' => $this->resource['status'] ?? 'success',
            'locale' => $this->resource['locale'] ?? 'ar',
            'direction' => $this->resource['direction'] ?? 'rtl',
        ];

        if (isset($this->resource['message'])) {
            $payload['message'] = $this->resource['message'];
        }

        return $payload;
    }
}
