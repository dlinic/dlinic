<?php

namespace Modules\Clinic\Http\Requests;

use App\Traits\NormalizesActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PackageRequest extends FormRequest
{
    use NormalizesActiveStatus;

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
            'name_en'       => ['nullable', 'string', 'max:255'],
            'description'   => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'price'         => ['required', 'numeric', 'min:0'],
            'billing_cycle' => ['required', Rule::in(['monthly', 'yearly'])],
            'is_active'     => ['nullable', 'boolean'],
            'features'      => ['required', 'array', 'min:1'],
            'features.*'    => ['exists:features,id'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'name.required'          => __('اسم الباقة مطلوب.'),
            'name.string'            => __('اسم الباقة يجب أن يكون نصاً.'),
            'name.max'               => __('اسم الباقة يجب ألا يتجاوز 255 حرفاً.'),

            'description.string'     => __('الوصف يجب أن يكون نصاً.'),
            'description.max'        => __('الوصف يجب ألا يتجاوز 1000 حرفاً.'),

            'price.required'         => __('سعر الباقة مطلوب.'),
            'price.numeric'          => __('سعر الباقة يجب أن يكون رقماً.'),
            'price.min'              => __('سعر الباقة يجب ألا يقل عن 0.'),

            'billing_cycle.required' => __('دورة الفوترة مطلوبة.'),
            'billing_cycle.in'       => __('دورة الفوترة باطلة، اختيارات مسموحة (شهري / سنوي).'),

            'features.required'      => __('يجب اختيار ميزة واحدة على الأقل للباقة.'),
            'features.array'         => __('الميزات يجب أن تكون قائمة.'),
            'features.min'           => __('يجب اختيار ميزة واحدة على الأقل للباقة.'),
            'features.*.exists'      => __('إحدى الميزات المختارة غير موجودة بالنظام.'),
        ];
    }
}
