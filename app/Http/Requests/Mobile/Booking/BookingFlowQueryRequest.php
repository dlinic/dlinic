<?php

declare(strict_types=1);

namespace App\Http\Requests\Mobile\Booking;

use Illuminate\Foundation\Http\FormRequest;

class BookingFlowQueryRequest extends FormRequest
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
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'appointment_id' => ['nullable', 'integer', 'min:1'],
            'booking_code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'code' => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'action' => ['nullable', 'string', 'in:reschedule,cancel'],
            'payment_method' => ['nullable', 'string', 'max:50'],
        ];
    }

    /**
     * Custom validation messages in Arabic.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'appointment_id.integer' => __('معرف الموعد يجب أن يكون رقماً صحيحاً.'),
            'appointment_id.min' => __('معرف الموعد غير صالح.'),
            'booking_code.max' => __('كود الحجز يتجاوز الحد المسموح به.'),
            'booking_code.regex' => __('صيغة كود الحجز غير صالحة.'),
            'code.max' => __('كود الحجز يتجاوز الحد المسموح به.'),
            'code.regex' => __('صيغة كود الحجز غير صالحة.'),
            'action.in' => __('نوع الإجراء المحدد غير مدعوم.'),
        ];
    }

    /**
     * Custom attributes in Arabic.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'appointment_id' => __('معرف الموعد'),
            'booking_code' => __('كود الحجز'),
            'code' => __('كود الحجز'),
            'action' => __('نوع الإجراء'),
        ];
    }

    /**
     * Prepare inputs for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('appointment_id') && is_numeric($this->query('appointment_id'))) {
            $this->merge([
                'appointment_id' => (int) $this->query('appointment_id'),
            ]);
        }
    }
}
