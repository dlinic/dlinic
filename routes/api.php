<?php

use App\Http\Resources\Api\HealthCheckResource;
use Illuminate\Support\Facades\Route;

// Platform-level liveness endpoint. Feature APIs belong to their owning modules.

Route::get('/health', function () {
    return HealthCheckResource::make([
        'status' => 'healthy',
        'timestamp' => now()->toIso8601String(),
    ]);
});

