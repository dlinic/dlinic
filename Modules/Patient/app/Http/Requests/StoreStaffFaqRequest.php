<?php

declare(strict_types=1);

namespace Modules\Patient\Http\Requests;

class StoreStaffFaqRequest extends PatientApiRequest
{
    public function rules(): array
    {
        return [
            'question' => ['required', 'string', 'max:500'],
            'answer' => ['required', 'string', 'max:2000'],
            'category_id' => ['nullable', 'integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'question.required' => 'صيغة السؤال الطبي مطلوبة.',
            'answer.required' => 'الإجابة والتوصية الطبية مطلوبة.',
        ];
    }
}
