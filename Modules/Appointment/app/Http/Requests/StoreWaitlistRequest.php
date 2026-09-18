<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWaitlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id'      => ['required', 'integer', 'exists:branches,id'],
            'service_id'     => ['nullable', 'integer', 'exists:services,id'],
            'patient_id'     => ['nullable', 'integer', 'exists:patients,id'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required'     => 'حقل الفرع مطلوب.',
            'branch_id.exists'       => 'الفرع المحدد غير موجود.',
            'preferred_date.after_or_equal' => 'التاريخ المفضل يجب أن يكون اليوم أو في المستقبل.',
        ];
    }
}
