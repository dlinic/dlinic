<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\VideoCategory;

use Illuminate\Foundation\Http\FormRequest;

class VideoCategoryRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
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
            'name.required' => 'اسم تصنيف الفيديو مطلوب.',
            'name.string'   => 'اسم تصنيف الفيديو يجب أن يكون نصاً صالحاً.',
            'name.max'      => 'اسم تصنيف الفيديو يجب ألا يتجاوز 255 حرفاً.',
        ];
    }
}
