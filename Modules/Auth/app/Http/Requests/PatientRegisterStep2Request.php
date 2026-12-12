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
            'locale' => ['nullable', 'in:ar,en'],
            'theme_mode' => ['nullable', 'in:light,dark'],
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    public function messages(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : __('رقم الهاتف مطلوب.'),
            'phone.string' => $isEn ? 'Phone number must be a string.' : __('رقم الهاتف يجب أن يكون نصاً.'),
            'otp_code.required' => $isEn ? 'Verification code is required.' : __('كود التحقق مطلوب.'),
            'otp_code.size' => $isEn ? 'Verification code must be 6 digits.' : __('كود التحقق يجب أن يتكون من 6 أرقام.'),
            'otp_code.string' => $isEn ? 'Verification code must be a string.' : __('كود التحقق يجب أن يكون نصاً.'),
            'platform.in' => $isEn ? 'Unsupported platform type.' : __('نوع المنصة غير مدعوم.'),
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : __('معرف العيادة يجب أن يكون رقماً صحيحاً.'),
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : __('العيادة المحددة غير موجودة.'),
            'remember_me.boolean' => $isEn ? 'Remember me must be true or false.' : __('قيمة تذكرني يجب أن تكون صواباً أو خطأ.'),
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : __('رقم الهاتف'),
            'otp_code' => $isEn ? 'Verification Code' : __('كود التحقق'),
            'platform' => $isEn ? 'Platform' : __('نوع المنصة'),
            'clinic_id' => $isEn ? 'Clinic ID' : __('معرف العيادة'),
            'remember_me' => $isEn ? 'Remember Me' : __('تذكرني'),
        ];
    }
}
