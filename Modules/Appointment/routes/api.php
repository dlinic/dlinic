<?php

use Illuminate\Support\Facades\Route;
use Modules\Appointment\Http\Controllers\ScheduleController;
use Modules\Appointment\Http\Controllers\AppointmentController;
use Modules\Appointment\Http\Controllers\AppointmentSettingController;
use Modules\Appointment\Http\Controllers\ServiceController;
use Modules\Appointment\Http\Controllers\CategoryController;
use Modules\Appointment\Http\Controllers\QueueController;
use Modules\Appointment\Http\Controllers\DoctorAdminCouponController;

Route::middleware(['web', \App\Http\Middleware\EnsureDoctorAdminAccess::class])
    ->prefix('v1/doctor-admin/coupons')
    ->name('api.v1.doctor-admin.coupons.')
    ->controller(DoctorAdminCouponController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::patch('/{id}/toggle-status', 'toggleStatus')->whereNumber('id')->name('toggle-status');
    });

Route::middleware(['auth:sanctum', 'ensure.clinic.token'])->group(function () {
    // Appointment Settings
    Route::get('/v1/appointment-settings', [AppointmentSettingController::class, 'show']);
    Route::middleware('staff.permission:manage_branch_schedule')->group(function () {
        Route::post('/v1/appointment-settings', [AppointmentSettingController::class, 'update']);
        Route::put('/v1/appointment-settings',  [AppointmentSettingController::class, 'update']);
    });

    // Patient Preparation Instructions (إرشادات التحضير للكشف للمريض)
    Route::get('/v1/patient/preparation-instructions', [AppointmentSettingController::class, 'preparationInstructions']);
    Route::get('/v1/patient/appointment-settings/preparation-instructions', [AppointmentSettingController::class, 'preparationInstructions']);
    Route::get('/v1/preparation-instructions', [AppointmentSettingController::class, 'preparationInstructions']);

    // Schedules & Exceptions — staff only (manage_branch_schedule)
    Route::middleware('staff.permission:manage_branch_schedule')->group(function () {
        Route::post('/v1/schedules', [ScheduleController::class, 'storeSchedule']);
        Route::post('/v1/schedules/exceptions', [ScheduleController::class, 'storeException']);
        Route::delete('/v1/schedules/exceptions/{id}', [ScheduleController::class, 'destroyException']);
    });

    Route::get('/v1/schedules',               [ScheduleController::class, 'getSchedule']);
    Route::get('/v1/schedules/exceptions',    [ScheduleController::class, 'listExceptions']);
    Route::get('/v1/schedules/slots',         [ScheduleController::class, 'generateSlots']);
    Route::get('/v1/schedules/calendar-days', [ScheduleController::class, 'getCalendarDays']);

    // Staff: book on behalf of a patient (manage_appointments)
    Route::middleware('staff.permission:manage_appointments')->group(function () {
        Route::post('/v1/staff/appointments',     [AppointmentController::class, 'store']);
        Route::get('/v1/staff/appointments',      [AppointmentController::class, 'index']);
        Route::get('/v1/staff/appointments/{id}', [AppointmentController::class, 'show']);
    });

    // Staff: confirm / reject (confirm_appointments)
    Route::middleware('staff.permission:confirm_appointments')->group(function () {
        Route::post('/v1/appointments/{id}/confirm', [AppointmentController::class, 'confirm']);
        Route::post('/v1/appointments/{id}/reject',  [AppointmentController::class, 'reject']);
        Route::post('/v1/appointments/{id}/refund',  [AppointmentController::class, 'refund']);
        Route::post('/v1/appointments/cancel-day',   [AppointmentController::class, 'cancelDay']);
    });

    // Staff: complete visit / no-show (manage_appointments)
    Route::middleware('staff.permission:manage_appointments')->group(function () {
        Route::post('/v1/appointments/{id}/complete', [AppointmentController::class, 'complete']);
        Route::post('/v1/appointments/{id}/no-show',  [AppointmentController::class, 'noShow']);

        // Smart Live Queue - Staff Operations (Doctor / Receptionist / Nurse) — Gated by smart-queue feature
        Route::middleware('clinic.feature:smart-queue')->group(function () {
            Route::get('/v1/staff/queue',                [QueueController::class, 'staffQueue']);
            Route::post('/v1/staff/queue/{id}/check-in', [QueueController::class, 'checkIn']);
            Route::post('/v1/staff/queue/next',          [QueueController::class, 'callNext']);
            Route::post('/v1/staff/queue/{id}/hold',     [QueueController::class, 'hold']);
            Route::post('/v1/staff/queue/{id}/recall',   [QueueController::class, 'recall']);
            Route::post('/v1/staff/queue/{id}/call',     [QueueController::class, 'callSpecific']);
        });
    });

    // Patient & Staff shared: book, list, cancel, reschedule, pay
    Route::post('/v1/appointments',                    [AppointmentController::class, 'store'])->middleware(['throttle:booking-create', \App\Http\Middleware\EnsureClinicFeatureEnabled::class.':online-booking']);
    Route::get('/v1/appointments',                     [AppointmentController::class, 'index']);
    Route::get('/v1/appointments/{id}',                [AppointmentController::class, 'show']);
    Route::get('/v1/patient/appointments',             [AppointmentController::class, 'patientAppointments']);
    Route::post('/v1/appointments/{id}/cancel',        [AppointmentController::class, 'cancel']);
    Route::post('/v1/appointments/{id}/confirm-attendance', [AppointmentController::class, 'confirmAttendance']);
    Route::post('/v1/appointments/{id}/reschedule',    [AppointmentController::class, 'reschedule']);
    // Card / wallet only: a clinic whose plan has no online payments cannot start one.
    Route::post('/v1/appointments/{id}/pay',           [AppointmentController::class, 'pay'])->middleware(['throttle:payment-init', 'clinic.feature:online-payments']);
    Route::get('/v1/appointments/{id}/payment-status',  [AppointmentController::class, 'paymentStatus']);

    // Patient Real-time Queue Tracking (Live from home) — Gated by smart-queue feature
    Route::middleware('clinic.feature:smart-queue')->group(function () {
        Route::get('/v1/patient/queue-tracker',            [QueueController::class, 'patientQueue']);
        Route::get('/v1/patient/queue',                    [QueueController::class, 'patientQueue']);
        Route::get('/v1/appointments/{id}/queue',          [QueueController::class, 'patientQueue']);
    });

    // Patient-facing Categories & Services (White Label / Workspace aware)
    Route::get('/v1/patient/categories',               [CategoryController::class, 'patientIndex']);
    Route::get('/v1/patient/categories/{id}',          [CategoryController::class, 'show']);
    Route::get('/v1/patient/services',                 [ServiceController::class, 'patientIndex']);
    Route::get('/v1/patient/services/{id}',            [ServiceController::class, 'show']);
});

// Categories & Services Management (Doctor & Authorized Staff with manage_services)
Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'staff.permission:manage_services'])->group(function () {
    // Categories Management
    Route::get('/v1/categories',                        [CategoryController::class, 'index']);
    Route::post('/v1/categories',                       [CategoryController::class, 'store']);
    Route::get('/v1/categories/{id}',                   [CategoryController::class, 'show']);
    Route::match(['put', 'patch'], '/v1/categories/{id}', [CategoryController::class, 'update']);
    Route::delete('/v1/categories/{id}',                [CategoryController::class, 'destroy']);

    // Services Management
    Route::get('/v1/services',                          [ServiceController::class, 'index']);
    Route::post('/v1/services',                         [ServiceController::class, 'store']);
    Route::get('/v1/services/{id}',                     [ServiceController::class, 'show']);
    Route::match(['put', 'patch'], '/v1/services/{id}', [ServiceController::class, 'update']);
    Route::delete('/v1/services/{id}',                  [ServiceController::class, 'destroy']);
    Route::patch('/v1/services/{id}/toggle-status',      [ServiceController::class, 'toggleStatus']);
});

// Clinic Service Categories (Direct / AJAX endpoints supporting X-Clinic-ID header & Tenancy)
Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'staff.permission:manage_services'])
    ->prefix('v1/clinic-service-categories')
    ->group(function () {
        Route::get('/',                                     [CategoryController::class, 'index']);
        Route::get('/{id}',                                 [CategoryController::class, 'show']);
        Route::post('/',                                    [CategoryController::class, 'store']);
        Route::match(['put', 'patch', 'post'], '/{id}',    [CategoryController::class, 'update']);
        Route::delete('/{id}',                              [CategoryController::class, 'destroy']);
    });

