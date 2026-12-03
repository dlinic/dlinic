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
            'is_time_slot_enabled.required'     => 'حقل نوع الحجز مطلوب.',
            'is_time_slot_enabled.boolean'      => 'قيمة نوع الحجز يجب أن تكون صحيحة أو خاطئة (true/false).',
            'booking_window_days.integer'       => 'عدد أيام نافذة الحجز يجب أن يكون رقماً صحيحاً.',
            'booking_window_days.min'           => 'عدد أيام نافذة الحجز يجب أن يكون يوماً واحداً على الأقل.',
            'booking_window_days.max'           => 'أقصى عدد لأيام نافذة الحجز هو 365 يوماً.',
            'requires_approval.boolean'         => 'قيمة شرط الموافقة المسبقة يجب أن تكون صحيحة أو خاطئة (true/false).',
            'payment_timeout_hours.integer'     => 'مهلة سداد الحجز بالساعات يجب أن تكون رقماً صحيحاً.',
            'payment_timeout_hours.min'         => 'أقل مهلة لسداد الحجز هي ساعة واحدة.',
            'payment_timeout_hours.max'         => 'أقصى مهلة لسداد الحجز هي 168 ساعة (7 أيام).',
            'followup_window_days.integer'      => 'مدة نافذة الاستشارة يجب أن تكون رقماً صحيحاً بالأيام.',
            'followup_fee.numeric'              => 'سعر الاستشارة يجب أن يكون رقماً.',
            'deposit_type.Illuminate\Validation\Rules\Enum' => 'نوع العربون يجب أن يكون none أو fixed أو percentage.',
            'deposit_type.in'                   => 'نوع العربون يجب أن يكون none أو fixed أو percentage.',
            'deposit_amount.numeric'            => 'قيمة العربون يجب أن تكون رقماً.',
            'cancellation_refund_days.integer'  => 'مهلة استرداد الإلغاء بالأيام يجب أن تكون رقماً صحيحاً.',
            'cancellation_refund_days.min'      => 'أقل قيمة لمهلة استرداد الإلغاء بالأيام هي 0.',
            'cancellation_refund_hours.integer' => 'مهلة استرداد الإلغاء بالساعات يجب أن تكون رقماً صحيحاً.',
            'cancellation_refund_hours.min'     => 'أقل قيمة لمهلة استرداد الإلغاء بالساعات هي 0.',
            'cancellation_refund_hours.max'     => 'أقصى قيمة لمهلة استرداد الإلغاء بالساعات هي 23 ساعة.',
        ];
    }
}
