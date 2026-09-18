<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RejectCallRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'يجب كتابة سبب الرفض لتوضيحه للمريض.',
            'reason.min'      => 'سبب الرفض يجب أن يكون 3 أحرف على الأقل.',
            'reason.max'      => 'سبب الرفض يجب ألا يتجاوز 1000 حرف.',
        ];
    }
}
