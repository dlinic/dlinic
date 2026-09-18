<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes (Root Platform)
|--------------------------------------------------------------------------
|
| Business domain APIs are modularized and registered automatically via:
| - Modules/Clinic/routes/api.php
| - Modules/Auth/routes/api.php
| - Modules/Appointment/routes/api.php
| - Modules/Payment/routes/api.php
| - Modules/Chat/routes/api.php
| - Modules/VideoCall/routes/api.php
| - Modules/ClinicVideo/routes/api.php
| - Modules/Patient/routes/api.php
| - Modules/Notification/routes/api.php
|
*/

Route::get('/health', function () {
    return response()->json(['status' => 'healthy', 'timestamp' => now()->toIso8601String()]);
});
