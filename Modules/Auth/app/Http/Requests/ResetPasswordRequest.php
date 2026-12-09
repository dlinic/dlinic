<?php

namespace Modules\Auth\Http\Requests;

use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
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
            'otp_code' => ['nullable', 'string', 'regex:/^[0-9]{6}$/', 'required_without:reset_token'],
            'reset_token' => ['nullable', 'string', 'max:128', 'required_without:otp_code'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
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
            'otp_code.regex' => __('كود التحقق يجب أن يتكون من 6 أرقام.'),
            'otp_code.string' => $isEn ? 'Verification code must be a string.' : __('كود التحقق يجب أن يكون نصاً.'),
            'password.required' => $isEn ? 'New password is required.' : __('كلمة المرور الجديدة مطلوبة.'),
            'password.min' => $isEn ? 'Password must be at least 6 characters.' : __('يجب ألا تقل كلمة المرور عن 6 أحرف.'),
            'password.confirmed' => $isEn ? 'Password confirmation does not match.' : __('تأكيد كلمة المرور غير متطابق.'),
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : __('معرف العيادة يجب أن يكون رقماً صحيحاً.'),
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : __('العيادة المحددة غير موجودة.'),
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : __('رقم الهاتف'),
            'otp_code' => $isEn ? 'Verification Code' : __('كود التحقق'),
            'password' => $isEn ? 'Password' : __('كلمة المرور'),
            'password_confirmation' => $isEn ? 'Password Confirmation' : __('تأكيد كلمة المرور'),
            'clinic_id' => $isEn ? 'Clinic ID' : __('معرف العيادة'),
        ];
    }
}
