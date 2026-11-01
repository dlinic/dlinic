<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Appointment\Enums\DepositType;

class UpdateClinicAppointmentSettingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'is_time_slot_enabled'      => ['nullable', 'boolean'],
            'booking_window_days'       => ['nullable', 'integer', 'min:1', 'max:365'],
            'requires_approval'         => ['nullable', 'boolean'],
            'auto_confirm_booking'      => ['nullable', 'boolean'],
            'payment_timeout_hours'     => ['nullable', 'integer', 'min:1', 'max:168'],
            'followup_window_days'      => ['nullable', 'integer', 'min:1', 'max:365'],
            'followup_fee'              => ['nullable', 'numeric', 'min:0'],
            'deposit_type'              => ['nullable', Rule::enum(DepositType::class)],
            'deposit_amount'            => ['nullable', 'numeric', 'min:0'],
            'cancellation_refund_days'  => ['nullable', 'integer', 'min:0', 'max:365'],
            'cancellation_refund_hours' => ['nullable', 'integer', 'min:0', 'max:23'],
        ];
    }

    /**
     * Custom Arabic validation error messages.
     */
    public function messages(): array
    {
        return [
            'is_time_slot_enabled.boolean'                 => 'قيمة تفعيل خانات الوقت يجب أن تكون صحيحة أو خاطئة (true/false).',
            'booking_window_days.integer'                  => 'نافذة الحجز بالأيام يجب أن تكون رقماً صحيحاً.',
            'booking_window_days.min'                      => 'نافذة الحجز يجب أن تكون يوماً واحداً على الأقل.',
            'booking_window_days.max'                      => 'أقصى حد لنافذة الحجز هو 365 يوماً.',
            'requires_approval.boolean'                    => 'قيمة شرط الموافقة المسبقة يجب أن تكون صحيحة أو خاطئة (true/false).',
            'payment_timeout_hours.integer'                => 'مهلة سداد الحجز بالساعات يجب أن تكون رقماً صحيحاً.',
            'payment_timeout_hours.min'                    => 'أقل مهلة لسداد الحجز هي ساعة واحدة.',
            'payment_timeout_hours.max'                    => 'أقصى مهلة لسداد الحجز هي 168 ساعة.',
            'followup_window_days.integer'                 => 'مدة نافذة الاستشارة بالأيام يجب أن تكون رقماً صحيحاً.',
            'followup_fee.numeric'                         => 'رسوم الاستشارة يجب أن تكون رقماً.',
            'deposit_type.Illuminate\Validation\Rules\Enum' => 'نوع العربون يجب أن يكون أحد القيم: none أو fixed أو percentage.',
            'deposit_type.in'                              => 'نوع العربون يجب أن يكون أحد القيم: none أو fixed أو percentage.',
            'deposit_amount.numeric'                       => 'مبلغ العربون يجب أن يكون رقماً.',
            'cancellation_refund_days.integer'             => 'مهلة استرداد الإلغاء بالأيام يجب أن تكون رقماً صحيحاً.',
            'cancellation_refund_hours.integer'            => 'مهلة استرداد الإلغاء بالساعات يجب أن تكون رقماً صحيحاً.',
            'cancellation_refund_hours.max'                => 'أقصى مهلة استرداد بالساعات هي 23 ساعة.',
        ];
    }
}
