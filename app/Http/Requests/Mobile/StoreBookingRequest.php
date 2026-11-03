<?php

declare(strict_types=1);

namespace App\Http\Requests\Mobile;

use Illuminate\Foundation\Http\FormRequest;

class StoreBookingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('consultation_type') && in_array($this->input('consultation_type'), ['online', 'video'], true)) {
            $this->merge(['consultation_type' => 'video_call']);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'branch_id' => ['required', 'string'],
            'service_id' => ['required', 'string'],
            'appointment_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'appointment_time' => ['required', 'string'],
            'patient_name' => ['required', 'string', 'min:3', 'max:100'],
            'patient_phone' => ['required', 'string', 'regex:/^(01)[0-25][0-9]{8}$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'consultation_type' => ['nullable', 'in:in_clinic,video_call,online,video,home_visit'],
            'visit_address' => ['required_if:consultation_type,home_visit', 'nullable', 'string', 'max:1000'],
            'idempotency_key' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._:-]{8,100}$/'],
        ];
    }

    /**
     * Custom Arabic validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'يرجى اختيار فرع العيادة المناسب لك.',
            'service_id.required' => 'يرجى تحديد نوع الكشف أو الخدمة المطلوبة.',
            'appointment_date.required' => 'يرجى اختيار تاريخ الموعد.',
            'appointment_date.after_or_equal' => 'تاريخ الموعد يجب أن يكون اليوم أو تاريخاً قادماً.',
            'appointment_time.required' => 'يرجى اختيار التوقيت المناسب من المواعيد المتاحة.',
            'patient_name.required' => 'يرجى كتابة اسم المريض بالكامل.',
            'patient_name.min' => 'اسم المريض يجب أن يتكون من 3 أحرف على الأقل.',
            'patient_phone.required' => 'يرجى إدخال رقم هاتف المريض للتواصل وتأكيد الحجز.',
            'patient_phone.regex' => 'يرجى إدخال رقم هاتف مصري صحيح (مثال: 01012345678).',
            'notes.max' => 'الملاحظات يجب ألا تتجاوز 500 حرف.',
        ];
    }
}
