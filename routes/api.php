<?php

use Illuminate\Support\Facades\Route;

// Platform-level liveness endpoint. Feature APIs belong to their owning modules.

Route::get('/health', function () {
    return response()->json(['status' => 'healthy', 'timestamp' => now()->toIso8601String()]);
});

