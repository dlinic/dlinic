<?php

namespace Modules\Auth\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterDeviceTokenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'device_token' => 'required|string|max:512',
            'platform' => 'nullable|in:android,ios,web',
        ];
    }

    public function messages(): array
    {
        return [
            'device_token.required' => __('توكن الجهاز مطلوب.'),
            'platform.in' => __('نوع منصة الجهاز غير صالح.'),
        ];
    }
}
