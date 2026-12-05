<?php

use App\Http\Controllers\Api\HealthCheckController;
use Illuminate\Support\Facades\Route;

// Platform-level liveness endpoint. Feature APIs belong to their owning modules.

Route::get('/health', HealthCheckController::class);

