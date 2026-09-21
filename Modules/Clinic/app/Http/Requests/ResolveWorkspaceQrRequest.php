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
            'token'      => ['required_without_all:code,short_code', 'nullable', 'string'],
            'code'       => ['required_without_all:token,short_code', 'nullable', 'string'],
            'short_code' => ['required_without_all:token,code', 'nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required_without_all'      => 'يرجى إرسال رمز الـ QR أو كود العيادة.',
            'code.required_without_all'       => 'يرجى إرسال رمز الـ QR أو كود العيادة.',
            'short_code.required_without_all' => 'يرجى إرسال رمز الـ QR أو كود العيادة.',
        ];
    }
}
