<?php

namespace Modules\Auth\Http\Requests;

use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;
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
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : __('رقم الهاتف مطلوب.'),
            'password.required' => $isEn ? 'Password is required.' : __('كلمة المرور مطلوبة.'),
            'platform.in' => $isEn ? 'Invalid device platform.' : __('نوع منصة الجهاز غير صالح.'),
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : __('رقم الهاتف'),
            'password' => $isEn ? 'Password' : __('كلمة المرور'),
            'clinic_id' => $isEn ? 'Clinic ID' : __('معرف العيادة'),
            'platform' => $isEn ? 'Platform' : __('نوع منصة الجهاز'),
        ];
    }
}
