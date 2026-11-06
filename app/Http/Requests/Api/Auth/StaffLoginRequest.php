<?php

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\Auth\Concerns\HasClinicIdRule;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StaffLoginRequest extends FormRequest
{
    use HasClinicIdRule;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'password' => 'required|string',
            'clinic_id' => $this->clinicIdRule(),
            'device_token' => 'nullable|string',
            'platform' => 'nullable|in:android,ios',
            'remember_me' => ['nullable', 'boolean'],
            'locale' => ['nullable', 'string', 'in:ar,en'],
            'theme_mode' => ['nullable', 'string', 'in:light,dark'],
        ];
    }

    public function messages(): array
    {
        $isEn = \App\Services\Auth\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
            'password.required' => $isEn ? 'Password is required.' : 'كلمة المرور مطلوبة.',
            'platform.in' => $isEn ? 'Invalid device platform.' : 'نوع منصة الجهاز غير صالح.',
        ];
    }

    public function attributes(): array
    {
        $isEn = \App\Services\Auth\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : 'رقم الهاتف',
            'password' => $isEn ? 'Password' : 'كلمة المرور',
            'clinic_id' => $isEn ? 'Clinic ID' : 'معرف العيادة',
            'platform' => $isEn ? 'Platform' : 'نوع منصة الجهاز',
        ];
    }
}
