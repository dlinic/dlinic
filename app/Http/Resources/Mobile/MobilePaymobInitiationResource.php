<?php

declare(strict_types=1);

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobilePaymobInitiationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'status' => 'success',
            'success' => true,
            'is_live' => (bool) ($this->resource['is_live'] ?? false),
            'is_sandbox' => (bool) ($this->resource['is_sandbox'] ?? false),
            'is_sandbox_mock' => (bool) ($this->resource['is_sandbox_mock'] ?? false),
            'mode' => $this->resource['mode'],
            'gateway' => $this->resource['gateway'] ?? 'paymob',
            'order_id' => $this->resource['order_id'],
            'iframe_url' => $this->resource['iframe_url'] ?? null,
            'redirect_url' => $this->resource['redirect_url'] ?? null,
            'payment_token' => $this->resource['payment_token'] ?? null,
            'method' => $this->resource['method'],
            'message' => $this->resource['message'],
        ];
    }
}
