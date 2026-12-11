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
            'reason.max'                => __('سبب الإلغاء يجب ألا يتجاوز 500 حرفاً.'),
            'cancellation_reason.max'   => __('سبب الإلغاء يجب ألا يتجاوز 500 حرفاً.'),
            'cancellation_category.in'  => __('تصنيف سبب الإلغاء غير صالح.'),
            'custom_notes.max'          => __('ملاحظات الإلغاء يجب ألا تتجاوز 500 حرفاً.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'reason'                => __('سبب الإلغاء'),
            'cancellation_reason'   => __('سبب الإلغاء'),
            'cancellation_category' => __('تصنيف الإلغاء'),
            'custom_notes'          => __('ملاحظات إضافية'),
        ];
    }
}
