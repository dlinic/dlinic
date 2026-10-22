<?php

namespace App\Http\Resources\Api\Auth;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CheckPhoneResource extends JsonResource
{
    public static $wrap = null;
    /**
     * Transform the check phone response resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'user_type' => $this->resource['user_type'],
            'requires_password' => $this->resource['requires_password'] ?? false,
            'requires_otp' => $this->resource['requires_otp'] ?? false,
            'requires_register' => $this->resource['requires_register'] ?? false,
            'requires_authentication' => $this->resource['requires_authentication'] ?? false,
            'phone' => $this->resource['phone'],
            'clinic_id' => $this->resource['clinic_id'] ?? null,
            'expires_in_seconds' => $this->resource['expires_in_seconds'] ?? null,
            'resend_available_in_seconds' => $this->resource['resend_available_in_seconds'] ?? null,
            'otp_debug_code' => $this->resource['otp_debug_code'] ?? null,
            'message' => $this->resource['message'],
        ];
    }
}
