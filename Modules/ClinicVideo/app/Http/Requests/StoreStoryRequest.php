<?php

declare(strict_types=1);

namespace Modules\ClinicVideo\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreStoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public const MAX_IMAGE_BYTES = 10 * 1024 * 1024;

    public function rules(): array
    {
        return [
            'video'            => [
                'required',
                'file',
                // A story is a short video or a photo.
                'mimetypes:video/mp4,video/quicktime,video/webm,video/x-msvideo,video/mpeg,image/jpeg,image/png,image/webp',
                'max:51200', // 50MB max file size
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value instanceof \Illuminate\Http\UploadedFile
                        && str_starts_with((string) $value->getMimeType(), 'image/')
                        && $value->getSize() > self::MAX_IMAGE_BYTES) {
                        $fail(__('حجم صورة الستوري يجب ألا يتجاوز 10 ميجابايت.'));
                    }
                },
            ],
            'branch_id'        => ['nullable', 'integer', 'exists:branches,id'],
            'title'            => ['nullable', 'string', 'max:255'],
            'title_en'         => ['nullable', 'string', 'max:255'],
            'duration_seconds' => ['nullable', 'integer', 'min:1', 'max:60'],
            'duration'        => ['nullable', 'integer', 'min:1', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'video.required'           => __('اختر فيديو أو صورة لنشر الستوري.'),
            'video.file'               => __('يجب أن يكون الملف المرفوع ملفاً صالحاً.'),
            'video.mimetypes'          => __('صيغة الملف غير مدعومة. المسموح: فيديو MP4, MOV, WebM أو صورة JPG, PNG, WebP.'),
            'video.max'                => __('حجم ملف الفيديو يجب ألا يتجاوز 50 ميجابايت.'),
            'branch_id.integer'        => __('معرّف الفرع يجب أن يكون رقماً صحيحاً.'),
            'branch_id.exists'         => __('الفرع المحدد غير موجود في النظام.'),
            'title.string'             => __('عنوان الستوري يجب أن يكون نصاً.'),
            'title.max'                => __('عنوان الستوري يجب ألا يتجاوز 255 حرفاً.'),
            'duration_seconds.integer' => __('مدة الستوري يجب أن تكون رقماً صحيحاً بالثواني.'),
            'duration_seconds.min'     => __('مدة الستوري يجب ألا تقل عن ثانية واحدة.'),
            'duration_seconds.max'     => __('مدة الستوري يجب ألا تتجاوز 60 ثانية.'),
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        if ($this->expectsJson() || $this->is('api/*')) {
            throw new HttpResponseException(response()->json([
                'success' => false,
                'message' => __('بيانات نشر الستوري غير صالحة.'),
                'errors'  => $validator->errors(),
            ], 422));
        }

        parent::failedValidation($validator);
    }
}
