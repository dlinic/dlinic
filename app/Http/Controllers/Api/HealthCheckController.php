<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\HealthCheckResource;

class HealthCheckController extends Controller
{
    public function __invoke(): HealthCheckResource
    {
        return HealthCheckResource::make([
            'status' => 'healthy',
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
