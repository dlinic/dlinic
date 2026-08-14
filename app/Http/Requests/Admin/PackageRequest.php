<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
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
            'name'          => ['required', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'price'         => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'is_active'     => ['nullable', 'boolean'],
            'features'      => ['required', 'array', 'min:1'],
            'features.*'    => ['exists:features,id'],
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? true : false,
        ]);
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'name.required'          => 'اسم الباقة مطلوب.',
            'name.string'            => 'اسم الباقة يجب أن يكون نصاً.',
            'name.max'               => 'اسم الباقة يجب ألا يتجاوز 255 حرفاً.',

            'description.string'     => 'الوصف يجب أن يكون نصاً.',
            'description.max'        => 'الوصف يجب ألا يتجاوز 1000 حرفاً.',

            'price.required'         => 'سعر الباقة مطلوب.',
            'price.numeric'          => 'سعر الباقة يجب أن يكون رقماً.',
            'price.min'              => 'سعر الباقة يجب ألا يقل عن 0.',

            'billing_cycle.required' => 'دورة الفوترة مطلوبة.',
            'billing_cycle.in'       => 'دورة الفوترة باطلة، اختيارات مسموحة (شهري / سنوي).',

            'features.required'      => 'يجب اختيار ميزة واحدة على الأقل للباقة.',
            'features.array'         => 'الميزات يجب أن تكون قائمة.',
            'features.min'           => 'يجب اختيار ميزة واحدة على الأقل للباقة.',
            'features.*.exists'      => 'إحدى الميزات المختارة غير موجودة بالنظام.',
        ];
    }
}
