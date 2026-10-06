<?php

namespace App\Http\Requests\Api\Auth;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class CheckPhoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', new ValidPhoneNumber],
            'clinic_id' => 'nullable|integer|exists:clinics,id',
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
