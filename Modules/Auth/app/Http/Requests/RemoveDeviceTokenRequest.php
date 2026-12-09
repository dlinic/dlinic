<?php

namespace Modules\Auth\Http\Requests;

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
            'device_token.required' => __('توكن الجهاز مطلوب لحذفه.'),
        ];
    }
}
