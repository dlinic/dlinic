<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CancelAppointmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'reason'                => ['nullable', 'string', 'max:500'],
            'cancellation_reason'   => ['nullable', 'string', 'max:500'],
            'cancellation_category' => ['nullable', 'string', 'max:50', 'in:emergency,schedule_conflict,health_improved,financial,distance_traffic,other'],
            'custom_notes'          => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.max'                => 'سبب الإلغاء يجب ألا يتجاوز 500 حرفاً.',
            'cancellation_reason.max'   => 'سبب الإلغاء يجب ألا يتجاوز 500 حرفاً.',
            'cancellation_category.in'  => 'تصنيف سبب الإلغاء غير صالح.',
            'custom_notes.max'          => 'ملاحظات الإلغاء يجب ألا تتجاوز 500 حرفاً.',
        ];
    }

    public function attributes(): array
    {
        return [
            'reason'                => 'سبب الإلغاء',
            'cancellation_reason'   => 'سبب الإلغاء',
            'cancellation_category' => 'تصنيف الإلغاء',
            'custom_notes'          => 'ملاحظات إضافية',
        ];
    }
}
