<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PreviewPackageChangeRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['package_id' => ['required', 'exists:packages,id']]; }
}
