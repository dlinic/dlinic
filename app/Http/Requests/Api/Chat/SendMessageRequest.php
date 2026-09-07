<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\Chat;

use Illuminate\Foundation\Http\FormRequest;

class SendMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:2000'],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => 'نص الرسالة مطلوب.',
            'message.max'      => 'الرسالة يجب ألا تتجاوز 2000 حرف.',
        ];
    }

    public function attributes(): array
    {
        return [
            'message' => 'الرسالة',
        ];
    }
}
