<?php

namespace Modules\Clinic\Http\Requests;

use App\Traits\NormalizesActiveStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PermissionRequest extends FormRequest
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
        $permissionKey = $this->route('permission') ? $this->route('permission')->key : null;

        return [
            'key'         => $permissionKey
                                ? ['nullable', 'string', 'max:255']
                                : ['required', 'string', 'max:255', 'alpha_dash', 'unique:permissions,key'],
            'name'        => ['required', 'string', 'max:255'],
            'name_en'     => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'feature_id'  => ['nullable', 'integer', 'exists:features,id'],
            'is_active'   => ['nullable', 'boolean'],
        ];
    }

    /**
     * Custom messages for validation errors.
     */
    public function messages(): array
    {
        return [
            'key.required'        => 'المفتاح التقني (Key) مطلوب.',
            'key.string'          => 'المفتاح التقني يجب أن يكون نصاً.',
            'key.max'             => 'المفتاح التقني يجب ألا يتجاوز 255 حرفاً.',
            'key.alpha_dash'      => 'المفتاح التقني يجب أن يحتوي فقط على حروف وأرقام وشُرط (_-).',
            'key.unique'          => 'هذا المفتاح التقني مستخدم مسبقاً بالنظام.',

            'name.required'       => 'اسم الصلاحية مطلوب.',
            'name.string'         => 'اسم الصلاحية يجب أن يكون نصاً.',
            'name.max'            => 'اسم الصلاحية يجب ألا يتجاوز 255 حرفاً.',

            'description.string'  => 'الوصف الوظيفي يجب أن يكون نصاً.',
            'description.max'     => 'الوصف الوظيفي يجب ألا يتجاوز 1000 حرفاً.',

            'feature_id.integer'  => 'الميزة المرتبطة غير صالحة.',
            'feature_id.exists'   => 'الميزة المحددة غير موجودة في كتالوج الميزات.',
        ];
    }
}
