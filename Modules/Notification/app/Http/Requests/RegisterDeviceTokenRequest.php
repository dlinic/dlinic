<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return ['device_token' => ['required', 'string', 'max:500'], 'platform' => ['nullable', 'string', 'in:android,ios,web']];
    }
}
