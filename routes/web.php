<?php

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
        });

});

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
