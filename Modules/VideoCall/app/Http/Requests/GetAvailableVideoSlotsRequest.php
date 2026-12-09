<?php

declare(strict_types=1);

namespace Modules\VideoCall\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class GetAvailableVideoSlotsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'date'            => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'clinic_staff_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'date.required'           => __('تاريخ الموعد مطلوب.'),
            'date.date_format'        => __('صيغة التاريخ غير صحيحة، يجب أن تكون Y-m-d.'),
            'date.after_or_equal'     => __('لا يمكن حجز موعد في تاريخ ماضٍ.'),
            'clinic_staff_id.integer' => __('معرف الطبيب يجب أن يكون رقماً صحيحاً.'),
        ];
    }
}
