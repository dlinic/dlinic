<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use App\Http\Requests\Api\Auth\Concerns\HasClinicIdRule;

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
        $isEn = \App\Services\Auth\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
            'phone.string' => $isEn ? 'Phone number must be a string.' : 'رقم الهاتف يجب أن يكون نصاً.',
            'clinic_id.integer' => $isEn ? 'Clinic ID must be an integer.' : 'معرف العيادة يجب أن يكون رقماً صحيحاً.',
            'clinic_id.exists' => $isEn ? 'The specified clinic does not exist.' : 'العيادة المحددة غير موجودة.',
        ];
    }

    public function attributes(): array
    {
        $isEn = \App\Services\Auth\UnifiedAuthService::isEnglish();

        return [
            'phone' => $isEn ? 'Phone' : 'رقم الهاتف',
            'clinic_id' => $isEn ? 'Clinic ID' : 'معرف العيادة',
        ];
    }
}
