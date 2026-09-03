<?php

namespace App\Http\Requests\Api\Auth;

use Illuminate\Foundation\Http\FormRequest;

class JoinWorkspaceClinicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required_without:short_code', 'nullable', 'string'],
            'short_code' => ['required_without:token', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required_without' => 'رمز الـ QR أو الكود القصير مطلوب.',
            'token.string' => 'رمز الـ QR يجب أن يكون نصاً.',
            'short_code.required_without' => 'رمز الـ QR أو الكود القصير مطلوب.',
            'short_code.string' => 'الكود القصير يجب أن يكون نصاً.',
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => 'رمز الـ QR',
            'short_code' => 'الكود القصير للعيادة',
        ];
    }
}
