<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SpecialtyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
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
            'name.required' => 'اسم التخصص مطلوب.',
            'name.string' => 'اسم التخصص يجب أن يكون نصاً.',
            'name.max' => 'اسم التخصص يجب ألا يتجاوز 255 حرفاً.',
            'description.string' => 'الوصف يجب أن يكون نصاً.',
        ];
    }
}
