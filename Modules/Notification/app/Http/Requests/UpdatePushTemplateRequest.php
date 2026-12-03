<?php

declare(strict_types=1);

namespace Modules\Notification\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePushTemplateRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'title_template' => ['required', 'string', 'max:255'],
            'title_template_en' => ['nullable', 'string', 'max:255'],
            'body_template' => ['required', 'string', 'max:1000'],
            'body_template_en' => ['nullable', 'string', 'max:1000'],
            'target_audience' => ['required', 'in:patient,doctor,all'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
