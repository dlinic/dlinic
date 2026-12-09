<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicAppCrashResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'message' => __('تم تسجيل تقرير الخطأ بنجاح وربطه بسجل البناء.'),
            'crash_id' => $this->resource['crash_id'],
        ];
    }
}
