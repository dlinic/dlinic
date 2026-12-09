<?php

namespace Modules\Auth\Http\Requests;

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
            'token' => ['required_without:short_code', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9]+$/'],
            'short_code' => ['required_without:token', 'nullable', 'string', 'max:50', 'regex:/^[\p{L}\p{N}\s#\-]+$/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required_without' => __('رمز الـ QR أو الكود القصير مطلوب.'),
            'token.string' => __('رمز الـ QR يجب أن يكون نصاً.'),
            'token.max' => __('رمز الـ QR يجب ألا يتجاوز 64 حرفاً.'),
            'token.regex' => __('رمز الـ QR غير صالح.'),
            'short_code.required_without' => __('رمز الـ QR أو الكود القصير مطلوب.'),
            'short_code.string' => __('الكود القصير يجب أن يكون نصاً.'),
            'short_code.max' => __('كود العيادة القصير يجب ألا يتجاوز 50 حرفاً.'),
            'short_code.regex' => __('كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => __('رمز الـ QR'),
            'short_code' => __('الكود القصير للعيادة'),
        ];
    }
}
