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

        $isTrial = $this->isMethod('post')
            && ($this->input('account_type') === 'trial' || $this->boolean('is_trial'));

        $rules = [
            'account_type'    => ['nullable', 'string', 'in:live,trial'],
            'is_trial'        => ['nullable', 'boolean'],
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
            'status'          => [$isTrial ? 'nullable' : 'required', 'in:active,suspended'],
            'starts_at'       => ['required', 'date'],
            'ends_at'         => [$isTrial ? 'nullable' : 'required', 'date', 'after_or_equal:starts_at'],
            'medical_syndicate_number' => ['nullable', 'string', 'max:100'],
            'medical_license_number'   => ['nullable', 'string', 'max:100'],
            'syndicate_card'           => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'medical_license'          => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'facility_license'         => ['nullable', 'file', 'mimes:jpeg,png,jpg,pdf,webp', 'max:5120'],
            'kyc_status'               => ['nullable', 'string', 'in:pending,approved,rejected'],
        ];

        if ($this->isMethod('post')) {
            $rules['app_type'] = ['required', 'string', 'in:white_label,workspace'];
            $rules['package_id'] = [$isTrial ? 'nullable' : 'required', Rule::exists(Package::class, 'id')];
        }

        return $rules;
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'doctor_name.required'     => __('اسم الطبيب إجباري.'),
            'doctor_phone.required'    => __('رقم جوال الطبيب إجباري.'),
            'doctor_phone.unique'      => __('رقم جوال الطبيب مستخدم مسبقاً لعقد عيادة أخرى.'),
            'doctor_email.email'       => __('البريد الإلكتروني غير صحيح.'),
            'name.required'            => __('اسم العيادة إجباري.'),
            'specialty_id.required'    => __('يرجى اختيار التخصص الطبي.'),
            'specialty_id.exists'      => __('التخصص الطبي المحدد غير موجود بالنظام.'),
            'logo.image'               => __('شعار العيادة يجب أن يكون صورة.'),
            'logo.mimes'               => __('صيغ الشعار المسموح بها هي: PNG, JPG, JPEG, WebP.'),
            'logo.max'                 => __('حجم الشعار يجب ألا يتجاوز 2 ميجابايت.'),
            'logo.dimensions'          => __('أبعاد شعار العيادة يجب أن تكون بين 100x100 و 3000x3000 بكسل.'),
            'primary_color.required'   => __('اللون الأساسي للهوية البصرية إجباري.'),
            'primary_color.regex'      => __('اللون الأساسي يجب أن يكون بكود HEX صحيح (مثل #009688).'),
            'secondary_color.regex'    => __('اللون الثانوي يجب أن يكون بكود HEX صحيح.'),
            'status.required'          => __('حالة العيادة إجبارية.'),
            'status.in'                => __('حالة العيادة غير صحيحة.'),
            'package_id.required'      => __('يرجى اختيار الباقة التجارية.'),
            'package_id.exists'        => __('الباقة التجارية المحددة غير موجودة.'),
            'starts_at.required'       => __('تاريخ بداية العقد مع المنصة إجباري.'),
            'starts_at.date'           => __('تاريخ بداية العقد غير صحيح.'),
            'ends_at.required'         => __('تاريخ نهاية العقد مع المنصة إجباري.'),
            'ends_at.date'             => __('تاريخ نهاية العقد غير صحيح.'),
            'ends_at.after_or_equal'   => __('تاريخ نهاية العقد لا يمكن أن يسبق تاريخ بداية العقد.'),
        ];
    }
}
