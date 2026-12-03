<?php

namespace Modules\Clinic\Http\Requests;

use App\Traits\NormalizesActiveStatus;
use Illuminate\Foundation\Http\FormRequest;

class SpecialtyRequest extends FormRequest
{
    use NormalizesActiveStatus;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string','max:1000'],
            'description_en' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'اسم التخصص مطلوب.',
            'name.string' => 'اسم التخصص يجب أن يكون نصاً.',
            'name.max' => 'اسم التخصص يجب ألا يتجاوز 255 حرفاً.',
            'description.string' => 'الوصف يجب أن يكون نصاً.',
            'description.max' => 'الوصف يجب ألا يتجاوز 1000 حرف.',
        ];
    }
}
