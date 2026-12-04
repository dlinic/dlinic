<?php

namespace Modules\Clinic\Http\Requests;

use App\Models\Clinic;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Clinic\Models\Package;
use Modules\Clinic\Models\Specialty;

class ClinicRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('doctor_phone')) && preg_match('/^[+\p{Nd}\s().-]+$/u', $this->input('doctor_phone'))) {
            $this->merge(['doctor_phone' => \App\Support\PhoneNormalizer::normalize($this->input('doctor_phone'))]);
        }
    }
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
            'doctor_name_en'  => ['nullable', 'string', 'max:255'],
            'doctor_phone'    => ['required', 'string', 'max:20', Rule::unique(Clinic::class, 'doctor_phone')->ignore($clinicId)],
            'doctor_email'    => ['nullable', 'email', 'max:255'],
            'name'            => ['required', 'string', 'max:255'],
            'name_en'         => ['nullable', 'string', 'max:255'],
            'specialty_id'     => ['required', Rule::exists(Specialty::class, 'id')],
            'description'     => ['nullable', 'string', 'max:2000'],
            'description_en'  => ['nullable', 'string', 'max:2000'],
            'logo'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048', 'dimensions:min_width=100,min_height=100,max_width=3000,max_height=3000'],
            'primary_color'   => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'secondary_color' => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'status'          => ['required', 'in:active,suspended'],
            'starts_at'       => ['required', 'date'],
            'ends_at'         => ['required', 'date', 'after_or_equal:starts_at'],
            'medical_syndicate_number' => ['nullable', 'string', 'max:100'],
            'medical_license_number'   => ['nullable', 'string', 'max:100'],
            'syndicate_card'           => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'medical_license'          => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'facility_license'         => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'kyc_status'               => ['nullable', 'string', 'in:pending,approved,rejected'],
        ];

        if ($this->isMethod('post')) {
            $rules['app_type'] = ['required', 'string', 'in:white_label,workspace'];
            $rules['package_id'] = ['required', Rule::exists(Package::class, 'id')];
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
            'logo.dimensions'          => 'أبعاد شعار العيادة يجب أن تكون بين 100x100 و 3000x3000 بكسل.',
            'primary_color.required'   => 'اللون الأساسي للهوية البصرية إجباري.',
            'primary_color.regex'      => 'اللون الأساسي يجب أن يكون بكود HEX صحيح (مثل #009688).',
            'secondary_color.regex'    => 'اللون الثانوي يجب أن يكون بكود HEX صحيح.',
            'status.required'          => 'حالة العيادة إجبارية.',
            'status.in'                => 'حالة العيادة غير صحيحة.',
            'package_id.required'      => 'يرجى اختيار الباقة التجارية.',
            'package_id.exists'        => 'الباقة التجارية المحددة غير موجودة.',
            'starts_at.required'       => 'تاريخ بداية العقد مع المنصة إجباري.',
            'starts_at.date'           => 'تاريخ بداية العقد غير صحيح.',
            'ends_at.required'         => 'تاريخ نهاية العقد مع المنصة إجباري.',
            'ends_at.date'             => 'تاريخ نهاية العقد غير صحيح.',
            'ends_at.after_or_equal'   => 'تاريخ نهاية العقد لا يمكن أن يسبق تاريخ بداية العقد.',
        ];
    }
}
