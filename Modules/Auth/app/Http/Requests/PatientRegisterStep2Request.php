<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;

class PatientRegisterStep2Request extends FormRequest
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
            'otp_code' => ['required', 'string', 'size:6'],
            'device_token' => ['nullable', 'string'],
            'platform' => ['nullable', 'in:android,ios'],
            'remember_me' => ['nullable', 'boolean'],
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    public function messages(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
            'phone.string' => $isEn ? 'Phone number must be a string.' : 'رقم الهاتف يجب أن يكون نصاً.',
            'otp_code.required' => $isEn ? 'Verification code is required.' : 'كود التحقق مطلوب.',
            'otp_code.size' => $isEn ? 'Verification code must be 6 digits.' : 'كود التحقق يجب أن يتكون من 6 أرقام.',
            'otp_code.string' => $isEn ? 'Verification code must be a string.' : 'كود التحقق يجب أن يكون نصاً.',
            'platform.in' => $isEn ? 'Unsupported platform type.' : 'نوع المنصة غير مدعوم.',
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : 'العيادة المحددة غير موجودة.',
            'remember_me.boolean' => $isEn ? 'Remember me must be true or false.' : 'قيمة تذكرني يجب أن تكون صواباً أو خطأ.',
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : 'رقم الهاتف',
            'otp_code' => $isEn ? 'Verification Code' : 'كود التحقق',
            'platform' => $isEn ? 'Platform' : 'نوع المنصة',
            'clinic_id' => $isEn ? 'Clinic ID' : 'معرف العيادة',
            'remember_me' => $isEn ? 'Remember Me' : 'تذكرني',
        ];
    }
}
