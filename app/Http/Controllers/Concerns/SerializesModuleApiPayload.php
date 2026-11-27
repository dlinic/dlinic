<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use ReflectionClass;

trait SerializesModuleApiPayload
{
    private const MODULE_API_RESOURCES = [
        'Appointment' => \Modules\Appointment\Http\Resources\AppointmentPayloadResource::class,
        'Auth' => \Modules\Auth\Http\Resources\AuthApiPayloadResource::class,
        'Chat' => \Modules\Chat\Http\Resources\ChatApiPayloadResource::class,
        'Clinic' => \Modules\Clinic\Http\Resources\ClinicApiPayloadResource::class,
        'ClinicVideo' => \Modules\ClinicVideo\Http\Resources\ApiPayloadResource::class,
        'Notification' => \Modules\Notification\Http\Resources\NotificationApiPayloadResource::class,
        'Patient' => \Modules\Patient\Http\Resources\ApiPayloadResource::class,
        'Payment' => \Modules\Payment\Http\Resources\PaymentApiPayloadResource::class,
        'VideoCall' => \Modules\VideoCall\Http\Resources\ApiPayloadResource::class,
    ];

    protected function moduleApiResponse(mixed $payload, int $status = 200): JsonResponse
    {
        if ($payload instanceof JsonResource) {
            $serialized = $payload->resolve(request());
        } else {
            $resourceClass = $this->moduleApiResourceClass();
            $serialized = (new $resourceClass($payload))->resolve(request());
        }

        return response()->json($serialized, $status);
    }

    private function moduleApiResourceClass(): string
    {
        $reflection = new ReflectionClass($this);

        do {
            $namespace = $reflection->getNamespaceName();
            if (preg_match('/^Modules\\\\([^\\\\]+)\\\\Http\\\\Controllers(?:\\\\|$)/', $namespace, $matches)) {
                return self::MODULE_API_RESOURCES[$matches[1]]
                    ?? throw new \LogicException("No API payload resource is configured for module {$matches[1]}.");
            }
            $reflection = $reflection->getParentClass();
        } while ($reflection !== false);

        throw new \LogicException('Module API response serialization was used outside a module controller.');
    }
}
