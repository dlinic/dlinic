<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RespondRescheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action' => ['required', 'string', 'in:accept,reject'],
        ];
    }

    public function messages(): array
    {
        return [
            'action.required' => __('يرجى تحديد الرد على الموعد المقترح.'),
            'action.in'       => __('الإجراء يجب أن يكون accept (قبول) أو reject (رفض).'),
        ];
    }
}
