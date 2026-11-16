<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateAppBuildPlatformRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array { return ['platform' => ['sometimes', 'in:android,ios,both']]; }
}
