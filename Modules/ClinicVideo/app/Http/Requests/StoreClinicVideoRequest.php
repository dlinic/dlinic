<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreClinicVideoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'video'             => [
                'required',
                'file',
                'mimetypes:video/mp4,video/quicktime,video/webm,video/x-msvideo,video/mpeg',
                'max:51200', // 50MB max file size
            ],
            'branch_id'         => ['nullable', 'integer', 'exists:branches,id'],
            'video_category_id' => ['nullable', 'integer', 'exists:video_categories,id'],
            'title'             => ['nullable', 'string', 'max:255'],
            'title_en'          => ['nullable', 'string', 'max:255'],
            'hashtags'          => ['nullable'],
            'hashtags_en'       => ['nullable'],
            'description'       => ['nullable', 'string', 'max:1000'],
            'description_en'    => ['nullable', 'string', 'max:1000'],
            'duration_seconds'  => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'video.required'             => __('ملف الفيديو إجباري ومطلوب.'),
            'video.file'                 => __('يجب أن يكون الملف المرفوع ملفاً صالحاً.'),
            'video.mimetypes'            => __('صيغة الفيديو غير مدعومة. الصيغ المسموحة: MP4, MOV, WebM.'),
            'video.max'                  => __('حجم ملف الفيديو يجب ألا يتجاوز 50 ميجابايت.'),
            'branch_id.integer'          => __('معرّف الفرع يجب أن يكون رقماً صحيحاً.'),
            'branch_id.exists'           => __('الفرع المحدد غير موجود في النظام.'),
            'video_category_id.integer'  => __('معرف تصنيف الفيديو يجب أن يكون رقماً صحيحاً.'),
            'video_category_id.exists'   => __('تصنيف الفيديو المحدد غير موجود.'),
            'title.string'               => __('عنوان الفيديو يجب أن يكون نصاً.'),
            'title.max'                  => __('عنوان الفيديو يجب ألا يتجاوز 255 حرفاً.'),
            'description.max'            => __('وصف الفيديو يجب ألا يتجاوز 1000 حرف.'),            'duration_seconds.integer'   => __('مدة الفيديو يجب أن تكون رقماً صحيحاً بالثواني.'),
            'duration_seconds.min'       => __('مدة الفيديو يجب ألا تقل عن ثانية واحدة.'),
            'duration_seconds.max'       => __('مدة الفيديو يجب ألا تتجاوز 60 ثانية.'),
        ];
    }

    public function attributes(): array
    {
        return [
            'video'             => __('ملف الفيديو'),
            'branch_id'         => __('الفرع'),
            'video_category_id' => __('تصنيف الفيديو'),
            'title'             => __('عنوان الفيديو'),
            'title_en'          => __('عنوان الفيديو بالإنجليزية'),
            'hashtags'          => __('الهاشتاجات'),
            'hashtags_en'       => __('الهاشتاجات بالإنجليزية'),
            'description'       => __('الوصف'),
            'description_en'    => __('الوصف بالإنجليزية'),
            'duration_seconds'  => __('مدة الفيديو'),
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => __('بيانات الفيديو غير صالحة.'),
            'errors'  => $validator->errors(),
        ], 422));
    }
}
