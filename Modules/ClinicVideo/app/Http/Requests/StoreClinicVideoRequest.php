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
            'video.required'             => 'ملف الفيديو إجباري ومطلوب.',
            'video.file'                 => 'يجب أن يكون الملف المرفوع ملفاً صالحاً.',
            'video.mimetypes'            => 'صيغة الفيديو غير مدعومة. الصيغ المسموحة: MP4, MOV, WebM.',
            'video.max'                  => 'حجم ملف الفيديو يجب ألا يتجاوز 50 ميجابايت.',
            'branch_id.integer'          => 'معرّف الفرع يجب أن يكون رقماً صحيحاً.',
            'branch_id.exists'           => 'الفرع المحدد غير موجود في النظام.',
            'video_category_id.integer'  => 'معرف تصنيف الفيديو يجب أن يكون رقماً صحيحاً.',
            'video_category_id.exists'   => 'تصنيف الفيديو المحدد غير موجود.',
            'title.string'               => 'عنوان الفيديو يجب أن يكون نصاً.',
            'title.max'                  => 'عنوان الفيديو يجب ألا يتجاوز 255 حرفاً.',
            'description.max'            => 'وصف الفيديو يجب ألا يتجاوز 1000 حرف.',            'duration_seconds.integer'   => 'مدة الفيديو يجب أن تكون رقماً صحيحاً بالثواني.',
            'duration_seconds.min'       => 'مدة الفيديو يجب ألا تقل عن ثانية واحدة.',
            'duration_seconds.max'       => 'مدة الفيديو يجب ألا تتجاوز 60 ثانية.',
        ];
    }

    public function attributes(): array
    {
        return [
            'video'             => 'ملف الفيديو',
            'branch_id'         => 'الفرع',
            'video_category_id' => 'تصنيف الفيديو',
            'title'             => 'عنوان الفيديو',
            'title_en'          => 'عنوان الفيديو بالإنجليزية',
            'hashtags'          => 'الهاشتاجات',
            'hashtags_en'       => 'الهاشتاجات بالإنجليزية',
            'description'       => 'الوصف',
            'description_en'    => 'الوصف بالإنجليزية',
            'duration_seconds'  => 'مدة الفيديو',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(response()->json([
            'success' => false,
            'message' => 'بيانات الفيديو غير صالحة.',
            'errors'  => $validator->errors(),
        ], 422));
    }
}
