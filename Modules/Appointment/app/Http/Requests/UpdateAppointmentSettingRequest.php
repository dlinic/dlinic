<?php

declare(strict_types=1);

namespace Modules\Appointment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Appointment\Enums\DepositType;

class UpdateAppointmentSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'is_time_slot_enabled'  => ['sometimes', 'required', 'boolean'],
            'booking_window_days'   => ['nullable', 'integer', 'min:1', 'max:365'],
            'requires_approval'     => ['sometimes', 'required', 'boolean'],
            'payment_timeout_hours' => ['sometimes', 'required', 'integer', 'min:1', 'max:168'],
            'followup_window_days'  => ['nullable', 'integer', 'min:1', 'max:365'],
            'followup_fee'          => ['nullable', 'numeric', 'min:0'],
            'deposit_type'              => ['nullable', Rule::enum(DepositType::class)],
            'deposit_amount'            => ['nullable', 'numeric', 'min:0'],
            'cancellation_refund_days'  => ['nullable', 'integer', 'min:0', 'max:365'],
            'cancellation_refund_hours' => ['nullable', 'integer', 'min:0', 'max:23'],
            'preparation_instructions'  => ['nullable'],
            'preparation_instructions_en' => ['nullable'],
            'vacation_message' => ['nullable', 'string', 'max:500'],
            'vacation_message_en' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'is_time_slot_enabled.required'     => __('حقل نوع الحجز مطلوب.'),
            'is_time_slot_enabled.boolean'      => __('قيمة نوع الحجز يجب أن تكون صحيحة أو خاطئة (true/false).'),
            'booking_window_days.integer'       => __('عدد أيام نافذة الحجز يجب أن يكون رقماً صحيحاً.'),
            'booking_window_days.min'           => __('عدد أيام نافذة الحجز يجب أن يكون يوماً واحداً على الأقل.'),
            'booking_window_days.max'           => __('أقصى عدد لأيام نافذة الحجز هو 365 يوماً.'),
            'requires_approval.boolean'         => __('قيمة شرط الموافقة المسبقة يجب أن تكون صحيحة أو خاطئة (true/false).'),
            'payment_timeout_hours.integer'     => __('مهلة سداد الحجز بالساعات يجب أن تكون رقماً صحيحاً.'),
            'payment_timeout_hours.min'         => __('أقل مهلة لسداد الحجز هي ساعة واحدة.'),
            'payment_timeout_hours.max'         => __('أقصى مهلة لسداد الحجز هي 168 ساعة (7 أيام).'),
            'followup_window_days.integer'      => __('مدة نافذة الاستشارة يجب أن تكون رقماً صحيحاً بالأيام.'),
            'followup_fee.numeric'              => __('سعر الاستشارة يجب أن يكون رقماً.'),
            'deposit_type.Illuminate\Validation\Rules\Enum' => __('نوع العربون يجب أن يكون none أو fixed أو percentage.'),
            'deposit_type.in'                   => __('نوع العربون يجب أن يكون none أو fixed أو percentage.'),
            'deposit_amount.numeric'            => __('قيمة العربون يجب أن تكون رقماً.'),
            'cancellation_refund_days.integer'  => __('مهلة استرداد الإلغاء بالأيام يجب أن تكون رقماً صحيحاً.'),
            'cancellation_refund_days.min'      => __('أقل قيمة لمهلة استرداد الإلغاء بالأيام هي 0.'),
            'cancellation_refund_hours.integer' => __('مهلة استرداد الإلغاء بالساعات يجب أن تكون رقماً صحيحاً.'),
            'cancellation_refund_hours.min'     => __('أقل قيمة لمهلة استرداد الإلغاء بالساعات هي 0.'),
            'cancellation_refund_hours.max'     => __('أقصى قيمة لمهلة استرداد الإلغاء بالساعات هي 23 ساعة.'),
        ];
    }
}
