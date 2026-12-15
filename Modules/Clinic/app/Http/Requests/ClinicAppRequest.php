<?php

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClinicAppRequest extends FormRequest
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
            'clinic_id'            => ['required', 'exists:clinics,id'],
            'app_name'             => ['required', 'string', 'max:30'],
            'primary_color'        => ['required', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'secondary_color'      => ['nullable', 'string', 'regex:/^#[a-fA-F0-9]{6}$/'],
            'android_package_name' => ['required', 'string', 'max:255', 'regex:/^[a-z][a-z0-9_]*(\.[a-z][a-z0-9_]*)+$/', function ($attribute, $value, $fail) {
                $reserved = ['abstract','assert','boolean','break','byte','case','catch','char','class','const','continue','default','do','double','else','enum','extends','final','finally','float','for','goto','if','implements','import','instanceof','int','interface','long','native','new','package','private','protected','public','return','short','static','strictfp','super','switch','synchronized','this','throw','throws','transient','try','void','volatile','while','true','false','null'];
                if (preg_match('/^com\.(android|example)(\.|$)/', $value) || array_intersect(explode('.', $value), $reserved)) $fail(__('اسم حزمة Android يحتوي على جزء محجوز.'));
            }],
            'ios_bundle_id'        => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9-]+(\.[A-Za-z0-9-]+)+$/'],
            'version'              => ['required', 'string', 'max:50', 'regex:/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/'],
            // Installs older than this are asked to update before they continue (empty: none).
            'min_supported_version' => ['nullable', 'string', 'max:50', 'regex:/^(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)\.(0|[1-9][0-9]*)$/', function ($attribute, $value, $fail) {
                $version = (string) $this->input('version');
                if ($value && preg_match('/^\d+\.\d+\.\d+$/', $version) && version_compare((string) $value, $version, '>')) {
                    $fail(__('apps.min_version_above_version'));
                }
            }],
            // ملحوظة: لا يوجد build_number هنا عمدًا. هذا الحقل يُدار حصريًا من
            // السيرفر عبر ClinicAppService::triggerBuild()، ولا يُقبل أبدًا من أي
            // Request خارجي (Create/Update) — راجع 1.6، قاعدة "Build Number Read-only".
            'store_description'    => ['required', 'string', 'max:4000'],
            'store_keywords'       => ['nullable', 'string', 'max:1000'],
            // الأيقونة والـ Splash إجباريان فقط عند الإنشاء الأول (POST). عند التعديل
            // (PUT) يظلان اختياريين لأن العيادة غالبًا لديها ملفات مرفوعة بالفعل،
            // ورفع ملف جديد يستبدل القديم فقط عند اختياره صراحة.
            'icon'                 => [$this->isMethod('POST') ? 'required' : 'nullable', 'image', 'mimes:png,jpeg,jpg', 'max:2048', 'dimensions:width=1024,height=1024'],
            'splash_screen'        => [$this->isMethod('POST') ? 'required' : 'nullable', 'image', 'mimes:png,jpeg,jpg', 'max:4096', 'dimensions:width=2732,height=2732'],
            // ملحوظة أمنية: status وروابط المتاجر وسبب الرفض لا تُقبل هنا. تُدار حصريًا عبر
            // updatePublishingStatus (صلاحية مستقلة وانتقالات حالة مسموحة) أو عبر خط البناء.
        ];
    }

    /**
     * Custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'clinic_id.required' => __('apps.clinic_required'),
            'clinic_id.exists' => __('apps.clinic_exists'),
            'app_name.required' => __('apps.app_name_required'),
            'primary_color.required' => __('apps.primary_color_required'),
            'primary_color.regex' => __('apps.primary_color_regex'),
            'secondary_color.regex' => __('apps.secondary_color_regex'),
            'android_package_name.required' => __('apps.android_package_required'),
            'android_package_name.regex'    => __('apps.android_package_regex'),
            'ios_bundle_id.required'        => __('apps.ios_bundle_required'),
            'ios_bundle_id.regex'           => __('apps.ios_bundle_regex'),
            'version.required'              => __('apps.version_required'),
            'store_description.required'    => __('apps.store_description_required'),
            'icon.required'                 => __('apps.icon_required'),
            'icon.image'                    => __('apps.icon_image'),
            'splash_screen.required'        => __('apps.splash_required'),
            'splash_screen.image'           => __('apps.splash_image'),
        ];
    }
}
