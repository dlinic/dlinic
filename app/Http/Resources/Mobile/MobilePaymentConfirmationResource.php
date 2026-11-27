<?php

declare(strict_types=1);

namespace App\Http\Resources\Mobile;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MobilePaymentConfirmationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'status' => 'success',
            'payment_method' => $this->resource['payment_method'],
            'total' => $this->resource['total'],
            'coupon_discount' => $this->resource['coupon_discount'],
            'message' => $this->resource['message'],
            'redirect_url' => $this->resource['redirect_url'],
        ];
    }
}
