<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;

class RemoveDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_token' => 'required|string|max:512',
        ];
    }

    public function messages(): array
    {
        return [
            'device_token.required' => 'توكن الجهاز مطلوب لحذفه.',
        ];
    }
}
