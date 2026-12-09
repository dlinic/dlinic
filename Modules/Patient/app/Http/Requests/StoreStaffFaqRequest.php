<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

class StoreStaffFaqRequest extends PatientApiRequest
{
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:500'],
            'question_en' => ['nullable', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:2000'],
            'answer_en' => ['nullable', 'string', 'max:2000'],
            'details_en' => ['nullable', 'string', 'max:2000'],
            'doctor_note_en' => ['nullable', 'string', 'max:2000'],
            'tags_en' => ['nullable'],
            'category_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'question.required' => __('صيغة السؤال الطبي مطلوبة.'),
            'answer.required' => __('الإجابة والتوصية الطبية مطلوبة.'),
        ];
    }
}
