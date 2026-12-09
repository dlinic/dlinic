<?php

namespace Modules\Clinic\Http\Requests;

use App\Traits\NormalizesActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FeatureRequest extends FormRequest
{
    use NormalizesActiveStatus;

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
            'name_en'     => ['nullable', 'string', 'max:255'],
            'key'         => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('features', 'key')->ignore($featureId)],
            'description' => ['nullable', 'string','max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'price'       => ['required', 'numeric', 'min:0'],
            'price_type'  => ['required', Rule::in(['monthly', 'one_time'])],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'       => __('اسم الميزة مطلوب.'),
            'name.string'         => __('اسم الميزة يجب أن يكون نصاً.'),
            'name.max'            => __('اسم الميزة يجب ألا يتجاوز 255 حرفاً.'),

            'description.string'  => __('الوصف يجب أن يكون نصاً.'),
            'description.max'     => __('الوصف يجب ألا يتجاوز 1000 حرفاً.'),    

            'key.required'        => __('الـ Key التقني مطلوب.'),
            'key.string'          => __('الـ Key التقني يجب أن يكون نصاً.'),
            'key.alpha_dash'      => __('الـ Key التقني يجب أن يحتوي على أحرف أو أرقام أو شرائح فقط.'),
            'key.unique'          => __('الـ Key التقني مستخدم بالفعل، يجب أن يكون فريداً.'),

            'price.required'      => __('السعر مطلوب.'),
            'price.numeric'       => __('السعر يجب أن يكون رقماً.'),
            'price.min'           => __('السعر لا يمكن أن يكون بالسالب.'),

            'price_type.required' => __('نوع التسعير مطلوب.'),
            'price_type.in'       => __('نوع التسعير يجب أن يكون (شهري متكرر) أو (دفعة واحدة).'),
        ];
    }
}
