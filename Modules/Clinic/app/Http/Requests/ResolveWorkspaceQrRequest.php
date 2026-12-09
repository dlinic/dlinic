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
            'token.required_without_all' => __('يرجى إرسال رمز الـ QR أو كود العيادة.'),
            'token.string' => __('رمز الـ QR يجب أن يكون نصاً.'),
            'token.max' => __('رمز الـ QR يجب ألا يتجاوز 64 حرفاً.'),
            'token.regex' => __('رمز الـ QR غير صالح.'),
            'code.required_without_all' => __('يرجى إرسال رمز الـ QR أو كود العيادة.'),
            'code.string' => __('كود العيادة القصير يجب أن يكون نصاً.'),
            'code.max' => __('كود العيادة القصير يجب ألا يتجاوز 50 حرفاً.'),
            'code.regex' => __('كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.'),
            'short_code.required_without_all' => __('يرجى إرسال رمز الـ QR أو كود العيادة.'),
            'short_code.string' => __('كود العيادة القصير يجب أن يكون نصاً.'),
            'short_code.max' => __('كود العيادة القصير يجب ألا يتجاوز 50 حرفاً.'),
            'short_code.regex' => __('كود العيادة القصير يجب أن يحتوي فقط على حروف، أرقام، مسافات، أو علامات - و #.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'token' => __('رمز الـ QR'),
            'code' => __('كود العيادة'),
            'short_code' => __('كود العيادة القصير'),
        ];
    }
}
