<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Http\Resources\Mobile\MobileApiPayloadResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

trait SerializesMobileApiPayload
{
    /**
     * Serialize a mobile API payload through a Laravel JsonResource while preserving top-level keys and HTTP status.
     */
    protected function mobileApiResponse(mixed $payload, int $status = 200): JsonResponse
    {
        $resource = $payload instanceof JsonResource
            ? $payload
            : new MobileApiPayloadResource($payload);

        return response()->json($resource->resolve(request()), $status);
    }
}
