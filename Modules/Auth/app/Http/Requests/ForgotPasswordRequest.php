<?php

namespace Modules\Auth\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Auth\Http\Requests\Concerns\HasClinicIdRule;

class ForgotPasswordRequest extends FormRequest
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
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    public function messages(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : __('رقم الهاتف مطلوب.'),
            'phone.string' => $isEn ? 'Phone number must be a string.' : __('رقم الهاتف يجب أن يكون نصاً.'),
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : __('معرف العيادة يجب أن يكون رقماً صحيحاً.'),
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : __('العيادة المحددة غير موجودة.'),
        ];
    }

    public function attributes(): array
    {
        $isEn = \Modules\Auth\Services\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : __('رقم الهاتف'),
            'clinic_id' => $isEn ? 'Clinic ID' : __('معرف العيادة'),
        ];
    }
}
