<?php

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClinicFeatureRequest extends FormRequest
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
            'clinic_id'  => ['required', 'exists:clinics,id'],
            'feature_id' => ['required', 'exists:features,id'],
            'is_enabled' => ['required', 'boolean'],
            'price'      => ['nullable', 'numeric', 'min:0'],
            'notes'      => [
                !filter_var($this->input('is_enabled'), FILTER_VALIDATE_BOOLEAN) ? 'required' : 'nullable',
                'string',
                'max:1000'
            ],
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'clinic_id.required'  => 'اختيار العيادة إجباري.',
            'clinic_id.exists'    => 'العيادة المختارة غير موجودة بالنظام.',
            'feature_id.required' => 'اختيار الميزة إجباري.',
            'feature_id.exists'   => 'الميزة المختارة غير موجودة بالنظام.',
            'is_enabled.required' => 'تحديد حالة الميزة إجباري.',
            'price.numeric'       => 'السعر المخصص يجب أن يكون رقماً صحيحاً أو عشرياً.',
            'price.min'           => 'السعر المخصص لا يمكن أن يكون أقل من 0.',
            'notes.required'      => 'يجب تسجيل سبب تعطيل الميزة للعيادة في الملاحظات.',
            'notes.max'           => 'الملاحظات لا يمكن أن تتجاوز 1000 حرف.',
        ];
    }
}
