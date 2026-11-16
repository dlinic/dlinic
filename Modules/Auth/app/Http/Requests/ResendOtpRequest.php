<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;

class ResendOtpRequest extends FormRequest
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
            'purpose' => 'nullable|string|in:registration',
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    public function messages(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
            'purpose.in' => $isEn ? 'Resending verification code is only available for registration. For password recovery, please use forgot password.' : 'إعادة إرسال كود التحقق متاح فقط للتسجيل. لاستعادة كلمة المرور يرجى استخدام نسيت كلمة المرور.',
            'purpose.string' => $isEn ? 'Purpose must be a string.' : 'الغرض يجب أن يكون نصاً.',
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : 'رقم الهاتف',
            'purpose' => $isEn ? 'Purpose' : 'الغرض',
            'clinic_id' => $isEn ? 'Clinic ID' : 'معرف العيادة',
        ];
    }
}
