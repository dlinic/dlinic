<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClinicRequest extends FormRequest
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
        $clinic = $this->route('clinic');
        $clinicId = $clinic ? $clinic->id : null;

        $rules = [
            'doctor_name'     => ['required', 'string', 'max:255'],
            'doctor_phone'    => ['required', 'string', 'max:20', Rule::unique('clinics', 'doctor_phone')->ignore($clinicId)],
            'doctor_email'    => ['nullable', 'email', 'max:255'],
            'name'            => ['required', 'string', 'max:255'],
            'specialty_id'     => ['required', 'exists:specialties,id'],
            'description'     => ['nullable', 'string', 'max:2000'],
            'logo'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'primary_color'   => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'status'          => ['required', 'in:active,suspended'],
            'package_id'      => ['required', 'exists:packages,id'],
            'starts_at'       => ['nullable', 'date'],
            'ends_at'         => ['nullable', 'date', 'after_or_equal:starts_at'],
        ];

        if ($this->isMethod('post')) {
            $rules['app_type'] = ['required', 'string', 'in:white_label,workspace'];
        }

        return $rules;
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'doctor_name.required'     => 'اسم الطبيب إجباري.',
            'doctor_phone.required'    => 'رقم جوال الطبيب إجباري.',
            'doctor_phone.unique'      => 'رقم جوال الطبيب مستخدم مسبقاً لعقد عيادة أخرى.',
            'doctor_email.email'       => 'البريد الإلكتروني غير صحيح.',
            'name.required'            => 'اسم العيادة إجباري.',
            'specialty_id.required'    => 'يرجى اختيار التخصص الطبي.',
            'specialty_id.exists'      => 'التخصص الطبي المحدد غير موجود بالنظام.',
            'logo.image'               => 'شعار العيادة يجب أن يكون صورة.',
            'logo.mimes'               => 'صيغ الشعار المسموح بها هي: PNG, JPG, JPEG, WebP.',
            'logo.max'                 => 'حجم الشعار يجب ألا يتجاوز 2 ميجابايت.',
            'primary_color.required'   => 'اللون الأساسي للهوية البصرية إجباري.',
            'primary_color.regex'      => 'اللون الأساسي يجب أن يكون بكود HEX صحيح (مثل #009688).',
            'secondary_color.regex'    => 'اللون الثانوي يجب أن يكون بكود HEX صحيح.',
            'status.required'          => 'حالة العيادة إجبارية.',
            'status.in'                => 'حالة العيادة غير صحيحة.',
            'package_id.required'      => 'يرجى اختيار الباقة التجارية.',
            'package_id.exists'        => 'الباقة التجارية المحددة غير موجودة.',
            'starts_at.required'       => 'تاريخ بداية الاشتراك إجباري.',
            'starts_at.date'           => 'تاريخ بداية الاشتراك غير صحيح.',
            'ends_at.after_or_equal'   => 'تاريخ نهاية الاشتراك لا يمكن أن يسبق تاريخ البداية.',
        ];
    }
}
