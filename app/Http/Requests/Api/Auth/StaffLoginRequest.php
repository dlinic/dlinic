<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StaffLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'password' => 'required|string',
            'clinic_id' => 'nullable|integer|exists:clinics,id',
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:android,ios',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.required' => 'رقم الهاتف مطلوب.',
            'password.required' => 'كلمة المرور مطلوبة.',
            'platform.in' => 'نوع منصة الجهاز غير صالح.',
        ];
    }
}
