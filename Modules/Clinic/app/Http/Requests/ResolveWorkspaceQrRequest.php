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
            'token' => ['required', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'token.required' => 'رمز الاستجابة السريعة (QR Token) مطلوب.',
            'token.string'   => 'رمز الاستجابة السريعة يجب أن يكون نصاً صالحاً.',
        ];
    }
}
