<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\BillingController;
use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\ClinicAppController;
use App\Http\Controllers\Admin\ClinicController;
use App\Http\Controllers\Admin\ClinicFeatureController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FeatureController;
use App\Http\Controllers\Admin\LoginController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\PlatformBroadcastController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\SpecialtyController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

Route::get('/', [\App\Http\Controllers\Mobile\WelcomeController::class, 'index']);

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
    'middleware' => ['localeSessionRedirect', 'localizationRedirect', 'localeViewPath'],
], function () {

    Route::prefix('admin')
        ->as('admin.')
        ->middleware('guest:web')
        ->group(function () {
            Route::get('/login', [LoginController::class, 'login'])->name('login');
            Route::post('/login', [LoginController::class, 'postLogin'])
                ->middleware('throttle:admin-login')
                ->name('post.login');
        });

    Route::prefix('admin')
        ->as('admin.')
        ->middleware(['auth:web', 'super.admin'])
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
            // auth
            Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

            // profile
            Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [AdminProfileController::class, 'update'])->name('profile.update');

            // admins
            Route::resource('admins', AdminController::class)->except(['show']);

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
            Route::post('clinics/{clinic}/change-app-type', [ClinicController::class, 'changeAppType'])->name('clinics.change-app-type');
            Route::post('clinics/{clinic}/regenerate-qr-token', [ClinicController::class, 'regenerateQrToken'])->name('clinics.regenerate-qr-token');
            Route::post('clinics/{clinic}/update-short-code', [ClinicController::class, 'updateShortCode'])->name('clinics.update-short-code');
            Route::post('clinics/{clinic}/reset-doctor-password', [ClinicController::class, 'resetDoctorPassword'])->name('clinics.reset-doctor-password');
            Route::post('clinics/{clinic}/payment-gateway', [\App\Http\Controllers\Admin\ClinicPaymentGatewayController::class, 'update'])->name('clinics.payment-gateway.update');
            Route::post('clinics/{clinic}/payment-gateway/test', [\App\Http\Controllers\Admin\ClinicPaymentGatewayController::class, 'testConnection'])->name('clinics.payment-gateway.test');

            // clinic branches management
            Route::resource('branches', BranchController::class);
            Route::post('branches/toggle-status/{branch}', [BranchController::class, 'toggleStatus'])->name('branches.toggle-status');

            // Doctor Verification & KYC Queue (مركز تدقيق واعتماد تراخيص مزاولة المهنة للأطباء)
            Route::get('doctor-kyc', [\App\Http\Controllers\Admin\DoctorKycController::class, 'index'])->name('doctor-kyc.index');
            Route::get('doctor-kyc/{doctor}', [\App\Http\Controllers\Admin\DoctorKycController::class, 'show'])->name('doctor-kyc.show');
            Route::get('doctor-kyc/{doctor}/document/{type}', [\App\Http\Controllers\Admin\DoctorKycController::class, 'document'])
                ->whereNumber('doctor')
                ->whereIn('type', ['syndicate', 'license', 'facility'])
                ->name('doctor-kyc.document');
            Route::post('doctor-kyc/{doctor}/approve', [\App\Http\Controllers\Admin\DoctorKycController::class, 'approve'])->name('doctor-kyc.approve');
            Route::post('doctor-kyc/{doctor}/reject', [\App\Http\Controllers\Admin\DoctorKycController::class, 'reject'])->name('doctor-kyc.reject');

            // clinic subscriptions & invoices management
            Route::get('subscriptions/clinic-package-details/{clinic:id}', [BillingController::class, 'getClinicPackageDetails'])->name('subscriptions.clinic-package-details');
            Route::post('subscriptions/renew/{subscription}', [BillingController::class, 'renew'])->name('subscriptions.renew');
            Route::post('subscriptions/update-status/{subscription}', [BillingController::class, 'updateStatus'])->name('subscriptions.update-status');
            Route::get('subscriptions/{subscription}/invoice', [BillingController::class, 'invoice'])->name('subscriptions.invoice');
            Route::resource('subscriptions', BillingController::class)->except(['show']);

            // patient payments & reconciliation refunds
            Route::get('patient-payments', [BillingController::class, 'patientPayments'])->name('patient-payments.index');
            Route::post('patient-payments/{payment}/refund', [BillingController::class, 'refundPatientPayment'])->name('patient-payments.refund');

            // platform subscription payment gateway settings (SaaS Owner Paymob)
            Route::get('platform-payment', [\App\Http\Controllers\Admin\PlatformPaymentGatewayController::class, 'index'])->name('platform-payment.index');
            Route::post('platform-payment', [\App\Http\Controllers\Admin\PlatformPaymentGatewayController::class, 'update'])->name('platform-payment.update');
            Route::post('platform-payment/test', [\App\Http\Controllers\Admin\PlatformPaymentGatewayController::class, 'testConnection'])->name('platform-payment.test');

            // clinic payment gateways overview (Paymob & Moyasar Sub-Accounts)
            Route::get('clinic-payment-gateways', [\App\Http\Controllers\Admin\ClinicPaymentGatewayOverviewController::class, 'index'])->name('clinic-payment-gateways.index');

            // clinic feature flags management (1.5)
            Route::get('clinic-features', [ClinicFeatureController::class, 'index'])->name('clinic-features.index');
            Route::get('clinic-features/get-by-clinic/{clinic:id}', [ClinicFeatureController::class, 'getByClinic'])->name('clinic-features.get-by-clinic');
            Route::post('clinic-features/toggle', [ClinicFeatureController::class, 'toggleFeature'])->name('clinic-features.toggle');

            // clinic mobile apps management
            Route::get('clinic-apps/telemetry/overview', [ClinicAppController::class, 'telemetryOverview'])->name('clinic-apps.telemetry');
            Route::post('clinic-apps/telemetry/purge', [ClinicAppController::class, 'purgeTelemetry'])->name('clinic-apps.telemetry.purge');
            Route::post('clinic-apps/telemetry/{id}/status', [ClinicAppController::class, 'updateCrashStatus'])->name('clinic-apps.telemetry.status');
            Route::post('clinic-apps/{clinic_app}/trigger-build', [ClinicAppController::class, 'triggerBuild'])->name('clinic-apps.trigger-build');
            Route::post('clinic-apps/{clinic_app}/update-publishing-status', [ClinicAppController::class, 'updatePublishingStatus'])->name('clinic-apps.update-publishing-status');
            Route::get('clinic-apps/{clinic_app}/download/{type}', [ClinicAppController::class, 'downloadArtifact'])->name('clinic-apps.download-artifact');
            Route::resource('clinic-apps', ClinicAppController::class)->except(['destroy']);

            // Mobile Active Sessions Guard (إدارة الجلسات والأجهزة المصرح لها بالموبايل)
            Route::get('mobile-sessions', [\App\Http\Controllers\Admin\MobileSessionController::class, 'index'])->name('mobile-sessions.index');
            Route::delete('mobile-sessions/{id}', [\App\Http\Controllers\Admin\MobileSessionController::class, 'revoke'])->name('mobile-sessions.destroy');
            Route::post('mobile-sessions/revoke-all', [\App\Http\Controllers\Admin\MobileSessionController::class, 'revokeAllForUser'])->name('mobile-sessions.revoke-all');

            // notifications management
            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
            Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
            Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
            Route::post('notifications/clear-read', [NotificationController::class, 'clearRead'])->name('notifications.clear-read');
            Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

            // 1. Platform Push Broadcast & Triggers (الإشعارات اللحظية الجماعية والقوالب التلقائية)
            Route::resource('platform-broadcasts', PlatformBroadcastController::class)->only(['index', 'create', 'store', 'show']);
            Route::post('push-templates/{push_template}/toggle-status', [\App\Http\Controllers\Admin\PushTemplateController::class, 'toggleStatus'])->name('push-templates.toggle-status');
            Route::resource('push-templates', \App\Http\Controllers\Admin\PushTemplateController::class)->only(['index', 'edit', 'update']);
            Route::get('account-deletion-requests', [\App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'index'])->name('account-deletion-requests.index');
            Route::post('account-deletion-requests/{deletionRequest}', [\App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'update'])->name('account-deletion-requests.update');
            Route::get('platform-monitor/telehealth', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'telehealth'])->name('platform-monitor.telehealth');
            Route::get('platform-monitor/devices', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'devices'])->name('platform-monitor.devices');
            Route::get('platform-monitor/app-modes', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'modes'])->name('platform-monitor.modes');
            Route::post('platform-monitor/app-modes/{clinicApp}', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'updateMode'])->name('platform-monitor.app-modes.update');

            // 1.2 SMS & OTP Monitor and Anti-Spam Guard (مراقبة استهلاك رسائل الـ SMS ومكافحة هجمات التخمين)
            Route::get('sms-monitor', [\App\Http\Controllers\Admin\SmsMonitorController::class, 'index'])->name('sms-monitor.index');
            Route::post('sms-monitor/block', [\App\Http\Controllers\Admin\SmsMonitorController::class, 'blockPhone'])->name('sms-monitor.block');
            Route::delete('sms-monitor/unblock/{id}', [\App\Http\Controllers\Admin\SmsMonitorController::class, 'unblockPhone'])->name('sms-monitor.unblock');

            // 2. Mobile App Versioning & Force Update Engine (إدارة إصدارات التطبيق والتحديث الإجباري)
            Route::post('app-versions/{app_version}/toggle-force', [\App\Http\Controllers\Admin\AppVersionController::class, 'toggleForce'])->name('app-versions.toggle-force');
            Route::post('app-versions/{app_version}/toggle-active', [\App\Http\Controllers\Admin\AppVersionController::class, 'toggleActive'])->name('app-versions.toggle-active');
            Route::resource('app-versions', \App\Http\Controllers\Admin\AppVersionController::class);

            // 2.1 In-App Hero Banners Manager (إدارة بنرات وإعلانات الصفحة الرئيسية لتطبيق الموبايل)
            Route::post('banners/{banner}/toggle-status', [\App\Http\Controllers\Admin\InAppBannerController::class, 'toggleStatus'])->name('banners.toggle-status');
            Route::resource('banners', \App\Http\Controllers\Admin\InAppBannerController::class);

            // 2.2 Global Mobile Maintenance Mode (نظام وضع الصيانة الشامل لتطبيق الموبايل)
            Route::get('maintenance', [\App\Http\Controllers\Admin\MaintenanceModeController::class, 'index'])->name('maintenance.index');
            Route::post('maintenance', [\App\Http\Controllers\Admin\MaintenanceModeController::class, 'update'])->name('maintenance.update');

            // 3. Medical Content Moderation Queue (مركز الرقابة على المحتوى والفيديوهات الطبية)
            Route::get('moderation', [\App\Http\Controllers\Admin\ContentModerationController::class, 'index'])->name('moderation.index');
            Route::post('moderation/{type}/{id}/status', [\App\Http\Controllers\Admin\ContentModerationController::class, 'updateStatus'])->name('moderation.update-status');
        });

});
