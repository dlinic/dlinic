<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelDayAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'date'      => ['required', 'date_format:Y-m-d'],
            'confirmed' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'branch_id.required'    => 'حقل الفرع مطلوب.',
            'branch_id.exists'      => 'الفرع المحدد غير موجود.',
            'date.required'         => 'حقل التاريخ مطلوب.',
            'date.date_format'      => 'صيغة التاريخ غير صحيحة (Y-m-d).',
        ];
    }
}
