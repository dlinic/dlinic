<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResendOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => 'required|string',
            'purpose' => 'nullable|string|in:registration,password_reset',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'purpose.in' => 'الغرض المحدد غير صالح.',
            'purpose.string' => 'الغرض يجب أن يكون نصاً.',
        ];
    }
}
