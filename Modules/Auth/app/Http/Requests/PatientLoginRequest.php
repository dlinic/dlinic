<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;

class PatientLoginRequest extends FormRequest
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
            'password' => ['required', 'string'],
            'clinic_id' => $this->clinicIdRule(),
            'device_token' => ['nullable', 'string'],
            'platform' => ['nullable', 'string', 'in:android,ios'],
            'remember_me' => ['nullable', 'boolean'],
            'locale' => ['nullable', 'string', 'in:ar,en'],
            'theme_mode' => ['nullable', 'string', 'in:light,dark'],
        ];
    }

    public function messages(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
            'phone.string' => $isEn ? 'Phone number must be a string.' : 'رقم الهاتف يجب أن يكون نصاً.',
            'password.required' => $isEn ? 'Password is required.' : 'كلمة المرور مطلوبة.',
            'password.string' => $isEn ? 'Password must be a string.' : 'كلمة المرور يجب أن تكون نصاً.',
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : 'العيادة المحددة غير موجودة.',
            'platform.in' => $isEn ? 'Invalid device platform.' : 'نوع منصة الجهاز غير صالح.',
            'remember_me.boolean' => $isEn ? 'Remember me must be true or false.' : 'قيمة تذكرني يجب أن تكون صواباً أو خطأ.',
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : 'رقم الهاتف',
            'password' => $isEn ? 'Password' : 'كلمة المرور',
            'clinic_id' => $isEn ? 'Clinic ID' : 'معرف العيادة',
            'remember_me' => $isEn ? 'Remember Me' : 'تذكرني',
        ];
    }
}
