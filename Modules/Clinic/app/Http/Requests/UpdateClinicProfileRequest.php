<?php

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClinicProfileRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        if (!$user) {
            return false;
        }

        // Doctor always authorized
        if ($user->staff_type === 'doctor') {
            return true;
        }

        // Check if staff has manage_clinic_settings permission
        if ($user->role && $user->role->permissions()->where('key', 'manage_clinic_settings')->where('is_active', true)->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        return [
            'name'            => ['required', 'string', 'max:255'],
            'name_en'         => ['nullable', 'string', 'max:255'],
            'doctor_name_en'  => ['nullable', 'string', 'max:255'],
            'description'     => ['nullable', 'string', 'max:1500'],
            'description_en'  => ['nullable', 'string', 'max:1500'],
            'primary_color'   => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'logo'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
        ];
    }

    /**
     * Custom validation messages in Arabic.
     */
    public function messages(): array
    {
        return [
            'name.required'         => __('اسم العيادة مطلوب.'),
            'name.max'              => __('اسم العيادة لا يجب أن يتجاوز 255 حرفاً.'),
            'primary_color.required'=> __('اللون الأساسي مطلوب.'),
            'primary_color.regex'   => __('صيغة اللون الأساسي غير صحيحة (يجب أن تكون كود HEX صالح، مثال: #1E6BFF).'),
            'secondary_color.regex' => __('صيغة اللون الثانوي غير صحيحة (يجب أن تكون كود HEX صالح).'),
            'logo.image'            => __('الملف المرفوع كشعار يجب أن يكون صورة صالحة.'),
            'logo.mimes'            => __('الشعار يجب أن يكون بأحد الصيغ: jpeg, png, jpg, webp, svg.'),
            'logo.max'              => __('حجم الشعار يجب ألا يتجاوز 2 ميجابايت.'),
        ];
    }
}
