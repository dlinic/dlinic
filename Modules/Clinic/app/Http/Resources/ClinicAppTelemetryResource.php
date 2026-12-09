<?php

declare(strict_types=1);

namespace Modules\Clinic\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ClinicAppTelemetryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'success' => true,
            'message' => __('تم استلام تقرير الإصدار بنجاح.'),
            'data' => [
                'app_version' => $this->resource['app_version'],
                'build_id' => $this->resource['build_id'],
                'recorded' => (bool) $this->resource['recorded'],
            ],
        ];
    }
}
