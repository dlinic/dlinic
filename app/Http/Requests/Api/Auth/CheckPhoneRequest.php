<?php

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\Auth\Concerns\HasClinicIdRule;
use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class CheckPhoneRequest extends FormRequest
{
    use HasClinicIdRule;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone'     => ['required', 'string', new ValidPhoneNumber],
            'clinic_id' => $this->clinicIdRule(),
        ];
    }

    public function messages(): array
    {
        $isEn = \App\Services\Auth\UnifiedAuthService::isEnglish();

        return [
            'phone.required' => $isEn ? 'Phone number is required.' : 'رقم الهاتف مطلوب.',
        ];
    }
}
