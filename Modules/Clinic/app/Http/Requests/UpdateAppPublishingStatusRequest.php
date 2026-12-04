<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Clinic\Services\ClinicAppService;

class UpdateAppPublishingStatusRequest extends FormRequest
{
    public function authorize(): bool { return true; }
    public function rules(): array
    {
        return [
            // "building" is owned by the build pipeline and can never be set manually.
            'status' => ['required', 'in:'.implode(',', ClinicAppService::MANUAL_PUBLISHING_STATUSES)],
            'google_play_url' => ['nullable', 'url:http,https', 'max:500'],
            'app_store_url' => ['nullable', 'url:http,https', 'max:500'],
            'rejection_reason' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
