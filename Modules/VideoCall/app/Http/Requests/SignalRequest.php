<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SignalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type'    => ['required', 'string', 'in:offer,answer,ice-candidate'],
            'payload' => ['required', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required'    => 'نوع إشارة WebRTC مطلوب.',
            'type.in'          => 'نوع الإشارة يجب أن يكون offer أو answer أو ice-candidate.',
            'payload.required' => 'حمولة الإشارة (payload) مطلوبة.',
            'payload.array'    => 'حمولة الإشارة يجب أن تكون مصفوفة بيانات صالحة.',
        ];
    }
}
