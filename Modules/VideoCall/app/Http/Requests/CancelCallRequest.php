<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelCallRequest extends FormRequest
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
            'reason.required' => __('يرجى ذكر سبب إلغاء الموعد.'),
            'reason.min'      => __('سبب الإلغاء يجب ألا يقل عن 3 أحرف.'),
            'reason.max'      => __('سبب الإلغاء يجب ألا يتجاوز 1000 حرف.'),
        ];
    }
}
