<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveWorkspaceQrRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => ['required_without_all:code,short_code', 'nullable', 'string', 'max:64', 'regex:/^[A-Za-z0-9]+$/'],
            'code' => ['required_without_all:token,short_code', 'nullable', 'string', 'max:50', 'regex:/^[\p{L}\p{N}\s#\-]+$/u'],
            'short_code' => ['required_without_all:token,code', 'nullable', 'string', 'max:50', 'regex:/^[\p{L}\p{N}\s#\-]+$/u'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required_without_all' => 'يرجى إرسال رمز الـ QR أو كود العيادة.',
            'token.string' => 'رمز الـ QR يجب أن يكون نصاً.',
            'token.max' => 'رمز الـ QR يجب ألا يتجاوز 64 حرفاً.',
            'token.regex' => 'رمز الـ QR غير صالح.',
            'code.required_without_all' => 'يرجى إرسال رمز الـ QR أو كود العيادة.',
            'code.string' => 'كود العيادة القصير يجب أن يكون نصاً.',
            'code.max' => 'كود العيادة القصير يجب ألا يتجاوز 50 حرفاً.',
            'code.regex' => 'كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.',
            'short_code.required_without_all' => 'يرجى إرسال رمز الـ QR أو كود العيادة.',
            'short_code.string' => 'كود العيادة القصير يجب أن يكون نصاً.',
            'short_code.max' => 'كود العيادة القصير يجب ألا يتجاوز 50 حرفاً.',
            'short_code.regex' => 'كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.',
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => 'رمز الـ QR',
            'code' => 'كود العيادة',
            'short_code' => 'كود العيادة القصير',
        ];
    }
}
