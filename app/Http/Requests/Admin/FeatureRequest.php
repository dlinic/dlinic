<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeatureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $feature = $this->route('feature');
        $featureId = $feature ? $feature->id : null;

        return [
            'name'        => ['required', 'string', 'max:255'],
            'key'         => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('features', 'key')->ignore($featureId)],
            'description' => ['nullable', 'string','max:1000'],
            'price'       => ['required', 'numeric', 'min:0'],
            'price_type'  => ['required', Rule::in(['monthly', 'one_time'])],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'is_active' => $this->has('is_active') ? 1 : 0,
        ]);
    }

    public function messages(): array
    {
        return [
            'name.required'       => 'اسم الميزة مطلوب.',
            'name.string'         => 'اسم الميزة يجب أن يكون نصاً.',
            'name.max'            => 'اسم الميزة يجب ألا يتجاوز 255 حرفاً.',

            'description.string'  => 'الوصف يجب أن يكون نصاً.',
            'description.max'     => 'الوصف يجب ألا يتجاوز 1000 حرفاً.',    

            'key.required'        => 'الـ Key التقني مطلوب.',
            'key.string'          => 'الـ Key التقني يجب أن يكون نصاً.',
            'key.alpha_dash'      => 'الـ Key التقني يجب أن يحتوي على أحرف أو أرقام أو شرائح فقط.',
            'key.unique'          => 'الـ Key التقني مستخدم بالفعل، يجب أن يكون فريداً.',

            'price.required'      => 'السعر مطلوب.',
            'price.numeric'       => 'السعر يجب أن يكون رقماً.',
            'price.min'           => 'السعر لا يمكن أن يكون بالسالب.',

            'price_type.required' => 'نوع التسعير مطلوب.',
            'price_type.in'       => 'نوع التسعير يجب أن يكون (شهري متكرر) أو (دفعة واحدة).',
        ];
    }
}
