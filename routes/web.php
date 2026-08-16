<?php

use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\ClinicAppController;
use App\Http\Controllers\Admin\ClinicController;
use App\Http\Controllers\Admin\ClinicFeatureController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\FeatureController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\SpecialtyController;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// --- Localized Admin Routes ---
Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    'middleware' => [ 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath' ]
], function() {

    Route::prefix('admin')->as('admin.')->group(function () {
        Route::get('/login', [LoginController::class, 'login'])->name('login');
        Route::post('/login', [LoginController::class, 'postLogin'])->name('post.login');
    });

    Route::prefix('admin')
        ->as('admin.')
        ->middleware(['auth:web'])
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            //auth
            Route::get('/logout', [LoginController::class, 'logout'])->name('logout');

            // admins
            Route::resource('admins', AdminController::class);

            // specialties
            Route::resource('specialties', SpecialtyController::class);
            Route::post('specialties/toggle-status/{specialty}', [SpecialtyController::class, 'toggleStatus'])->name('specialties.toggle-status');

            // features catalog
            Route::resource('features', FeatureController::class);
            Route::post('features/toggle-status/{feature}', [FeatureController::class, 'toggleStatus'])->name('features.toggle-status');

            // packages management
            Route::resource('packages', PackageController::class);
            Route::post('packages/toggle-status/{package}', [PackageController::class, 'toggleStatus'])->name('packages.toggle-status');

            // system permissions catalog
            Route::resource('permissions', PermissionController::class);
            Route::post('permissions/toggle-status/{permission}', [PermissionController::class, 'toggleStatus'])->name('permissions.toggle-status');

            // clinics & doctor owner management
            Route::resource('clinics', ClinicController::class);
            Route::post('clinics/toggle-status/{clinic}', [ClinicController::class, 'toggleStatus'])->name('clinics.toggle-status');
            Route::post('clinics/{clinic}/toggle-feature/{feature}', [ClinicController::class, 'toggleFeature'])->name('clinics.toggle-feature');
            Route::post('clinics/{clinic}/preview-package-change', [ClinicController::class, 'previewPackageChange'])->name('clinics.preview-package-change');
            Route::post('clinics/{clinic}/change-package', [ClinicController::class, 'changePackage'])->name('clinics.change-package');

            // clinic branches management
            Route::resource('branches', BranchController::class);
            Route::post('branches/toggle-status/{branch}', [BranchController::class, 'toggleStatus'])->name('branches.toggle-status');

            // clinic subscriptions & invoices management
            Route::get('subscriptions/clinic-package-details/{clinic:id}', [BillingController::class, 'getClinicPackageDetails'])->name('subscriptions.clinic-package-details');
            Route::post('subscriptions/renew/{subscription}', [BillingController::class, 'renew'])->name('subscriptions.renew');
            Route::post('subscriptions/update-status/{subscription}', [BillingController::class, 'updateStatus'])->name('subscriptions.update-status');
            Route::get('subscriptions/{subscription}/invoice', [BillingController::class, 'invoice'])->name('subscriptions.invoice');
            Route::resource('subscriptions', BillingController::class);

            // patient payments (read-only)
            Route::get('patient-payments', [BillingController::class, 'patientPayments'])->name('patient-payments.index');

            // clinic feature flags management (1.5)
            Route::get('clinic-features', [ClinicFeatureController::class, 'index'])->name('clinic-features.index');
            Route::get('clinic-features/get-by-clinic/{clinic:id}', [ClinicFeatureController::class, 'getByClinic'])->name('clinic-features.get-by-clinic');
            Route::post('clinic-features/toggle', [ClinicFeatureController::class, 'toggleFeature'])->name('clinic-features.toggle');

            // clinic mobile apps management
            Route::post('clinic-apps/{clinic_app}/trigger-build', [ClinicAppController::class, 'triggerBuild'])->name('clinic-apps.trigger-build');
            Route::post('clinic-apps/{clinic_app}/update-publishing-status', [ClinicAppController::class, 'updatePublishingStatus'])->name('clinic-apps.update-publishing-status');
            Route::get('clinic-apps/{clinic_app}/download/{type}', [ClinicAppController::class, 'downloadArtifact'])->name('clinic-apps.download-artifact');
            Route::resource('clinic-apps', ClinicAppController::class);
        });

});

// --- UNIFIED CLINIC MOBILE APP INTERFACE PREVIEW (PART 2) ---
Route::get('/clinic-app', function () {
    return view('clinic_app.unified_app');
})->name('clinic-app.preview');


//=======================================================================================================
// --- Mobile Clinic Client Routes (Frontend Demo & Stitch Showcase) ---
Route::get('/home', function () {
    return view('mobile.home');
})->name('mobile.home');

Route::get('/booking', function () {
    return view('pages.booking');
})->name('mobile.booking');

Route::get('/booking/payment', function () {
    return view('pages.payment');
})->name('mobile.booking.payment');

Route::get('/booking/success', function () {
    return view('pages.booking-success');
})->name('mobile.booking.success');

Route::get('/appointments', function () {
    return view('pages.appointments');
})->name('mobile.appointments');

Route::get('/chat', function () {
    return view('pages.chat');
})->name('mobile.chat');

Route::get('/waitlist', function () {
    return view('pages.waitlist');
})->name('mobile.waitlist');

Route::get('/video-consultation', function () {
    return view('pages.video-consultation');
})->name('mobile.video.consultation');

Route::get('/login-otp', function () {
    return view('pages.login-otp');
})->name('mobile.login');

Route::get('/profile', function () {
    return view('pages.profile');
})->name('mobile.profile');
