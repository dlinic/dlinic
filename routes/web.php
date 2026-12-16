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
use App\Http\Controllers\Admin\TwoFactorChallengeController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Mcamara\LaravelLocalization\Facades\LaravelLocalization;

require __DIR__.'/clinic_web.php';

Route::get('/', [\App\Http\Controllers\LandingController::class, 'index'])
    ->name('landing.home');
Route::get('/landing', [\App\Http\Controllers\LandingController::class, 'preview'])
    ->name('landing.preview');
Route::get('/landing/locale/{locale}', [\App\Http\Controllers\LandingController::class, 'switchLocale'])
    ->whereIn('locale', ['ar', 'en'])
    ->name('landing.locale');
Route::post('/landing/contact', [\App\Http\Controllers\LandingController::class, 'submitContact'])
    ->middleware('throttle:3,5')
    ->name('landing.contact');

// Self-service 7-day free trial clinic signup ("انضم لنا") with phone OTP verification
Route::get('/join', [\App\Http\Controllers\LandingTrialSignupController::class, 'show'])
    ->name('landing.join');
Route::post('/join/send-otp', [\App\Http\Controllers\LandingTrialSignupController::class, 'sendOtp'])
    ->middleware('throttle:20,15')
    ->name('landing.join.send-otp');
Route::post('/join', [\App\Http\Controllers\LandingTrialSignupController::class, 'store'])
    ->middleware('throttle:20,15')
    ->name('landing.join.store');

// The platform's public legal pages (the store listings link here).
// Browsers post Content-Security-Policy violations here (see SecurityHeaders).
Route::post('/csp-report', \App\Http\Controllers\CspReportController::class)
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class])
    ->middleware('throttle:60,1')
    ->name('csp.report');

// A clinic QR scanned with the phone camera opens the app at /join-workspace?code=…
Route::get('/join-workspace', function (\Illuminate\Http\Request $request) {
    $code = mb_substr(trim((string) $request->query('code', '')), 0, 50);

    return redirect()->route('mobile.scan-qr', $code !== '' ? ['code' => $code] : []);
})->name('join-workspace');

Route::get('/privacy-policy', [\App\Http\Controllers\LegalPageController::class, 'privacy'])->name('legal.privacy');
Route::get('/terms', [\App\Http\Controllers\LegalPageController::class, 'terms'])->name('legal.terms');
Route::get('/refund-policy', [\App\Http\Controllers\LegalPageController::class, 'refund'])->name('legal.refund');
Route::get('/account-deletion', [\App\Http\Controllers\LegalPageController::class, 'accountDeletion'])->name('legal.account-deletion');

Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)
    ->middleware(['auth', 'auth.session', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'auth.session'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';

// --- Localized Admin Routes ---
Route::group([
    'prefix' => LaravelLocalization::setLocale(),
    'middleware' => ['central.only', 'localeSessionRedirect', 'localizationRedirect', 'localeViewPath'],
], function () {

    Route::prefix('admin')
        ->as('admin.')
        ->middleware('guest:web')
        ->group(function () {
            Route::get('/login', [LoginController::class, 'login'])->name('login');
            Route::post('/login', [LoginController::class, 'postLogin'])
                ->middleware('throttle:admin-login')
                ->name('post.login');
            Route::get('/two-factor-challenge', [TwoFactorChallengeController::class, 'show'])->name('two-factor.challenge');
            Route::post('/two-factor-challenge', [TwoFactorChallengeController::class, 'verify'])
                ->middleware('throttle:admin-login')
                ->name('two-factor.verify');
        });

    Route::prefix('admin')
        ->as('admin.')
        ->middleware(['auth:web', 'auth.session', 'super.admin', 'admin.permission'])
        ->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'index'])
                ->name('dashboard');
            Route::view('/access', 'admin.access')->name('access');
            Route::resource('roles', \App\Http\Controllers\Admin\AdminRoleController::class)->only(['index', 'create', 'edit']);
            Route::resource('roles', \App\Http\Controllers\Admin\AdminRoleController::class)->only(['store', 'update', 'destroy'])->middleware('throttle:sensitive-action');
            // auth
            Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

            // profile & personal two-factor security
            Route::get('/sessions', [\App\Http\Controllers\Admin\SessionController::class, 'index'])->name('sessions.index');
            Route::post('/sessions/end-others', [\App\Http\Controllers\Admin\SessionController::class, 'others'])->middleware('throttle:6,1')->name('sessions.others');
            Route::delete('/sessions/{session}', [\App\Http\Controllers\Admin\SessionController::class, 'destroy'])->middleware('throttle:6,1')->whereUuid('session')->name('sessions.destroy');
            Route::get('/profile', [AdminProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [AdminProfileController::class, 'update'])->middleware('throttle:sensitive-action')->name('profile.update');
            Route::post('/profile/two-factor/prepare', [AdminProfileController::class, 'prepareTwoFactor'])->name('profile.two-factor.prepare');
            Route::post('/profile/two-factor/confirm', [AdminProfileController::class, 'confirmTwoFactor'])->middleware('throttle:sensitive-action')->name('profile.two-factor.confirm');
            Route::post('/profile/two-factor/recovery-codes', [AdminProfileController::class, 'regenerateRecoveryCodes'])->middleware('throttle:sensitive-action')->name('profile.two-factor.recovery-codes');
            Route::delete('/profile/two-factor', [AdminProfileController::class, 'disableTwoFactor'])->middleware('throttle:sensitive-action')->name('profile.two-factor.disable');

            // Panel administrators and roles are managed by the protected root role.
            Route::resource('admins', AdminController::class)
                ->only(['index', 'create', 'edit']);
            Route::resource('admins', AdminController::class)
                ->only(['store', 'update', 'destroy'])
                ->middleware('throttle:sensitive-action');

            // specialties
            Route::group([], function () {
                Route::resource('specialties', SpecialtyController::class);
                Route::post('specialties/toggle-status/{specialty}', [SpecialtyController::class, 'toggleStatus'])->name('specialties.toggle-status');
            });

            // features catalog
            Route::get('features', [FeatureController::class, 'index'])
                ->name('features.index');
            Route::group([], function () {
                Route::get('features/create', [FeatureController::class, 'create'])->name('features.create');
                Route::post('features', [FeatureController::class, 'store'])->name('features.store');
                Route::get('features/{feature}/edit', [FeatureController::class, 'edit'])->name('features.edit');
                Route::match(['put', 'patch'], 'features/{feature}', [FeatureController::class, 'update'])->name('features.update');
                Route::delete('features/{feature}', [FeatureController::class, 'destroy'])->name('features.destroy');
                Route::post('features/toggle-status/{feature}', [FeatureController::class, 'toggleStatus'])->name('features.toggle-status');
            });
            Route::get('features/{feature}', [FeatureController::class, 'show'])
                ->name('features.show');

            // packages management
            Route::get('packages', [PackageController::class, 'index'])
                ->name('packages.index');
            Route::group([], function () {
                Route::get('packages/create', [PackageController::class, 'create'])->name('packages.create');
                Route::post('packages', [PackageController::class, 'store'])->name('packages.store');
                Route::get('packages/{package}/edit', [PackageController::class, 'edit'])->name('packages.edit');
                Route::match(['put', 'patch'], 'packages/{package}', [PackageController::class, 'update'])->name('packages.update');
                Route::delete('packages/{package}', [PackageController::class, 'destroy'])->name('packages.destroy');
                Route::post('packages/toggle-status/{package}', [PackageController::class, 'toggleStatus'])->name('packages.toggle-status');
            });
            Route::get('packages/{package}', [PackageController::class, 'show'])
                ->name('packages.show');

            // system permissions catalog (read, edit metadata, and toggle status only; keys are defined in code/seeder)
            Route::group([], function () {
                Route::resource('permissions', PermissionController::class)->only(['index', 'show', 'edit', 'update']);
                Route::post('permissions/toggle-status/{permission}', [PermissionController::class, 'toggleStatus'])->name('permissions.toggle-status');
            });

            // clinics & doctor owner management
            Route::get('clinics', [ClinicController::class, 'index'])
                ->name('clinics.index');
            Route::get('clinics/search', [ClinicController::class, 'search'])
                ->name('clinics.search');
            Route::group([], function () {
                Route::get('clinics/create', [ClinicController::class, 'create'])->name('clinics.create');
                Route::post('clinics', [ClinicController::class, 'store'])->name('clinics.store');
                Route::get('clinics/{clinic}/edit', [ClinicController::class, 'edit'])->name('clinics.edit');
                Route::match(['put', 'patch'], 'clinics/{clinic}', [ClinicController::class, 'update'])->name('clinics.update');
                Route::delete('clinics/{clinic}', [ClinicController::class, 'destroy'])->middleware('throttle:sensitive-action')->name('clinics.destroy');
                Route::post('clinics/toggle-status/{clinic}', [ClinicController::class, 'toggleStatus'])->name('clinics.toggle-status');
                Route::post('clinics/archive/{clinic}', [ClinicController::class, 'archive'])->middleware('throttle:sensitive-action')->name('clinics.archive');
                Route::post('clinics/{clinic}/toggle-feature/{feature}', [ClinicController::class, 'toggleFeature'])->name('clinics.toggle-feature');
                Route::post('clinics/{clinic}/preview-package-change', [ClinicController::class, 'previewPackageChange'])->name('clinics.preview-package-change');
                Route::post('clinics/{clinic}/change-package', [ClinicController::class, 'changePackage'])->middleware('throttle:sensitive-action')->name('clinics.change-package');
                Route::post('clinics/{clinic}/change-app-type', [ClinicController::class, 'changeAppType'])->middleware('throttle:sensitive-action')->name('clinics.change-app-type');
                Route::post('clinics/{clinic}/regenerate-qr-token', [ClinicController::class, 'regenerateQrToken'])->name('clinics.regenerate-qr-token');
                Route::post('clinics/{clinic}/update-short-code', [ClinicController::class, 'updateShortCode'])->name('clinics.update-short-code');
                Route::post('clinics/{clinic}/reset-doctor-password', [ClinicController::class, 'resetDoctorPassword'])->middleware('throttle:sensitive-action')->name('clinics.reset-doctor-password');
            });
            Route::get('clinics/{clinic}', [ClinicController::class, 'show'])
                ->name('clinics.show');
            Route::group([], function () {
                Route::post('clinics/{clinic}/payment-gateway', [\App\Http\Controllers\Admin\ClinicPaymentGatewayController::class, 'update'])->middleware('throttle:sensitive-action')->name('clinics.payment-gateway.update');
                Route::post('clinics/{clinic}/payment-gateway/test', [\App\Http\Controllers\Admin\ClinicPaymentGatewayController::class, 'testConnection'])->middleware('throttle:sensitive-action')->name('clinics.payment-gateway.test');
            });

            // clinic branches management
            Route::get('branches', [BranchController::class, 'index'])
                ->name('branches.index');
            Route::group([], function () {
                Route::get('branches/create', [BranchController::class, 'create'])->name('branches.create');
                Route::post('branches', [BranchController::class, 'store'])->name('branches.store');
                Route::get('branches/{branch}/edit', [BranchController::class, 'edit'])->name('branches.edit');
                Route::match(['put', 'patch'], 'branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
                Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
                Route::post('branches/toggle-status/{branch}', [BranchController::class, 'toggleStatus'])->name('branches.toggle-status');
            });
            Route::get('branches/{branch}', [BranchController::class, 'show'])
                ->name('branches.show');

            // Doctor Verification & KYC Queue
            Route::group([], function () {
                Route::get('doctor-kyc', [\App\Http\Controllers\Admin\DoctorKycController::class, 'index'])->name('doctor-kyc.index');
                Route::get('doctor-kyc/{doctor}', [\App\Http\Controllers\Admin\DoctorKycController::class, 'show'])->name('doctor-kyc.show');
                Route::get('doctor-kyc/{doctor}/document/{type}', [\App\Http\Controllers\Admin\DoctorKycController::class, 'document'])
                    ->whereNumber('doctor')
                    ->whereIn('type', ['syndicate', 'license', 'facility'])
                    ->name('doctor-kyc.document');
                Route::post('doctor-kyc/{doctor}/approve', [\App\Http\Controllers\Admin\DoctorKycController::class, 'approve'])->name('doctor-kyc.approve');
                Route::post('doctor-kyc/{doctor}/reject', [\App\Http\Controllers\Admin\DoctorKycController::class, 'reject'])->name('doctor-kyc.reject');
            });

            // clinic subscriptions, invoices, and patient payment reconciliation
            Route::group([], function () {
                Route::get('subscriptions/clinic-package-details/{clinic:id}', [BillingController::class, 'getClinicPackageDetails'])->name('subscriptions.clinic-package-details');
                Route::post('subscriptions/renew/{subscription}', [BillingController::class, 'renew'])->middleware('throttle:sensitive-action')->name('subscriptions.renew');
                Route::post('subscriptions/update-status/{subscription}', [BillingController::class, 'updateStatus'])->middleware('throttle:sensitive-action')->name('subscriptions.update-status');
                Route::post('subscriptions/{subscription}/refund', [BillingController::class, 'refundSubscription'])->middleware('throttle:sensitive-action')->name('subscriptions.refund');
                Route::get('subscriptions/{subscription}/invoice', [BillingController::class, 'invoice'])->name('subscriptions.invoice');
                Route::resource('subscriptions', BillingController::class)->except(['show', 'destroy']);
                Route::delete('subscriptions/{subscription}', [BillingController::class, 'destroy'])->middleware('throttle:sensitive-action')->name('subscriptions.destroy');

                Route::get('patient-payments', [BillingController::class, 'patientPayments'])->name('patient-payments.index');
                Route::post('patient-payments/{payment}/refund', [BillingController::class, 'refundPatientPayment'])->middleware('throttle:sensitive-action')->name('patient-payments.refund');
            });

            // platform subscription payment gateway settings (SaaS Owner Paymob)
            Route::group([], function () {
                Route::get('platform-payment', [\App\Http\Controllers\Admin\PlatformPaymentGatewayController::class, 'index'])->name('platform-payment.index');
                Route::post('platform-payment', [\App\Http\Controllers\Admin\PlatformPaymentGatewayController::class, 'update'])->middleware('throttle:sensitive-action')->name('platform-payment.update');
                Route::post('platform-payment/test', [\App\Http\Controllers\Admin\PlatformPaymentGatewayController::class, 'testConnection'])->middleware('throttle:sensitive-action')->name('platform-payment.test');
            });

            // clinic payment gateways overview (Paymob & Moyasar Sub-Accounts)
            Route::get('clinic-payment-gateways', [\App\Http\Controllers\Admin\ClinicPaymentGatewayOverviewController::class, 'index'])
                ->name('clinic-payment-gateways.index');

            // clinic feature flags management
            Route::group([], function () {
                Route::get('clinic-features', [ClinicFeatureController::class, 'index'])->name('clinic-features.index');
                Route::get('clinic-features/get-by-clinic/{clinic:id}', [ClinicFeatureController::class, 'getByClinic'])->name('clinic-features.get-by-clinic');
                Route::post('clinic-features/toggle', [ClinicFeatureController::class, 'toggleFeature'])->name('clinic-features.toggle');
            });

            // clinic mobile apps management & crash telemetry
            Route::group([], function () {
                Route::get('clinic-apps/telemetry/overview', [ClinicAppController::class, 'telemetryOverview'])->name('clinic-apps.telemetry');
                Route::get('clinic-apps/telemetry/{id}/details', [ClinicAppController::class, 'crashDetails'])->whereNumber('id')->name('clinic-apps.telemetry.details');
                Route::post('clinic-apps/telemetry/{id}/status', [ClinicAppController::class, 'updateCrashStatus'])->name('clinic-apps.telemetry.status');
            });
            Route::post('clinic-apps/telemetry/purge', [ClinicAppController::class, 'purgeTelemetry'])
                ->middleware('throttle:sensitive-action')
                ->name('clinic-apps.telemetry.purge');
            Route::get('clinic-apps', [ClinicAppController::class, 'index'])
                ->name('clinic-apps.index');
            Route::group([], function () {
                Route::get('clinic-apps/create', [ClinicAppController::class, 'create'])->name('clinic-apps.create');
                Route::post('clinic-apps', [ClinicAppController::class, 'store'])->name('clinic-apps.store');
                Route::get('clinic-apps/{clinic_app}/edit', [ClinicAppController::class, 'edit'])->name('clinic-apps.edit');
                Route::match(['put', 'patch'], 'clinic-apps/{clinic_app}', [ClinicAppController::class, 'update'])->name('clinic-apps.update');
                Route::post('clinic-apps/{clinic_app}/trigger-build', [ClinicAppController::class, 'triggerBuild'])->middleware('throttle:sensitive-action')->name('clinic-apps.trigger-build');
                Route::post('clinic-apps/{clinic_app}/update-publishing-status', [ClinicAppController::class, 'updatePublishingStatus'])->name('clinic-apps.update-publishing-status');
                Route::get('clinic-apps/{clinic_app}/download/{type}', [ClinicAppController::class, 'downloadArtifact'])->whereIn('type', ['aab', 'ipa', 'json'])->name('clinic-apps.download-artifact');
            });
            Route::get('clinic-apps/{clinic_app}', [ClinicAppController::class, 'show'])
                ->name('clinic-apps.show');

            // Mobile Active Sessions Guard
            Route::group([], function () {
                Route::get('mobile-sessions', [\App\Http\Controllers\Admin\MobileSessionController::class, 'index'])->name('mobile-sessions.index');
                Route::delete('mobile-sessions/{id}', [\App\Http\Controllers\Admin\MobileSessionController::class, 'revoke'])->whereNumber('id')->middleware('throttle:sensitive-action')->name('mobile-sessions.destroy');
                Route::post('mobile-sessions/revoke-all', [\App\Http\Controllers\Admin\MobileSessionController::class, 'revokeAllForUser'])->middleware('throttle:sensitive-action')->name('mobile-sessions.revoke-all');
            });

            // personal admin notifications management
            Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('notifications/unread-count', [NotificationController::class, 'unreadCount'])->name('notifications.unread-count');
            Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.mark-read');
            Route::post('notifications/mark-all-read', [NotificationController::class, 'markAllRead'])->name('notifications.mark-all-read');
            Route::post('notifications/clear-read', [NotificationController::class, 'clearRead'])->name('notifications.clear-read');
            Route::delete('notifications/{id}', [NotificationController::class, 'destroy'])->name('notifications.destroy');

            // Platform Push Broadcast & Triggers
            Route::group([], function () {
                Route::resource('platform-broadcasts', PlatformBroadcastController::class)->only(['index', 'create', 'show']);
                Route::post('platform-broadcasts', [PlatformBroadcastController::class, 'store'])->middleware('throttle:sensitive-action')->name('platform-broadcasts.store');
                Route::post('push-templates/{push_template}/toggle-status', [\App\Http\Controllers\Admin\PushTemplateController::class, 'toggleStatus'])->name('push-templates.toggle-status');
                Route::resource('push-templates', \App\Http\Controllers\Admin\PushTemplateController::class)->only(['index', 'edit', 'update']);
            });

            Route::group([], function () {
                Route::get('account-deletion-requests', [\App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'index'])->name('account-deletion-requests.index');
                Route::post('account-deletion-requests/{id}', [\App\Http\Controllers\Admin\AccountDeletionRequestController::class, 'update'])->whereNumber('id')->middleware('throttle:sensitive-action')->name('account-deletion-requests.update');
            });

            Route::group([], function () {
                Route::get('platform-monitor/telehealth', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'telehealth'])->name('platform-monitor.telehealth');
                Route::get('platform-monitor/devices', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'devices'])->name('platform-monitor.devices');
                Route::get('turn-usage', [\App\Http\Controllers\Admin\TurnUsageController::class, 'index'])->name('turn-usage.index');
            });
            Route::group([], function () {
                Route::get('platform-monitor/app-modes', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'modes'])->name('platform-monitor.modes');
                Route::post('platform-monitor/app-modes/{clinicApp}', [\App\Http\Controllers\Admin\PlatformMonitorController::class, 'updateMode'])->name('platform-monitor.app-modes.update');
            });

            // SMS & OTP Monitor and Anti-Spam Guard
            Route::get('sms-monitor', [\App\Http\Controllers\Admin\SmsMonitorController::class, 'index'])
                ->name('sms-monitor.index');
            Route::group([], function () {
                Route::post('sms-monitor/block', [\App\Http\Controllers\Admin\SmsMonitorController::class, 'blockPhone'])->middleware('throttle:sensitive-action')->name('sms-monitor.block');
                Route::delete('sms-monitor/unblock/{id}', [\App\Http\Controllers\Admin\SmsMonitorController::class, 'unblockPhone'])->whereNumber('id')->middleware('throttle:sensitive-action')->name('sms-monitor.unblock');
            });

            // Mobile App Versioning & Force Update Engine
            Route::group([], function () {
                Route::post('app-versions/{app_version}/toggle-force', [\App\Http\Controllers\Admin\AppVersionController::class, 'toggleForce'])->name('app-versions.toggle-force');
                Route::post('app-versions/{app_version}/toggle-active', [\App\Http\Controllers\Admin\AppVersionController::class, 'toggleActive'])->name('app-versions.toggle-active');
                Route::resource('app-versions', \App\Http\Controllers\Admin\AppVersionController::class)->except(['show']);
            });

            // In-App Hero Banners Manager
            Route::group([], function () {
                Route::post('banners/{banner}/toggle-status', [\App\Http\Controllers\Admin\InAppBannerController::class, 'toggleStatus'])->name('banners.toggle-status');
                Route::resource('banners', \App\Http\Controllers\Admin\InAppBannerController::class)->except(['show']);
            });

            // Global Mobile Maintenance Mode
            Route::group([], function () {
                Route::get('maintenance', [\App\Http\Controllers\Admin\MaintenanceModeController::class, 'index'])->name('maintenance.index');
                Route::post('maintenance', [\App\Http\Controllers\Admin\MaintenanceModeController::class, 'update'])->middleware('throttle:sensitive-action')->name('maintenance.update');
                Route::post('maintenance/telescope-retention', [\App\Http\Controllers\Admin\MaintenanceModeController::class, 'updateTelescopeRetention'])->middleware('throttle:sensitive-action')->name('maintenance.telescope-retention.update');
            });

            // Cloudflare R2, Media Compression & Ephemeral Chat Storage Settings
            Route::group([], function () {
                Route::get('storage', [\App\Http\Controllers\Admin\MediaStorageController::class, 'index'])->name('storage.index');
                Route::post('storage', [\App\Http\Controllers\Admin\MediaStorageController::class, 'update'])->middleware('throttle:sensitive-action')->name('storage.update');
                Route::post('storage/test', [\App\Http\Controllers\Admin\MediaStorageController::class, 'testConnection'])->middleware('throttle:sensitive-action')->name('storage.test');
                Route::post('storage/cleanup', [\App\Http\Controllers\Admin\MediaStorageController::class, 'runCleanup'])->middleware('throttle:sensitive-action')->name('storage.cleanup');
            });

            // Medical Content Moderation Queue
            Route::group([], function () {
                Route::get('moderation', [\App\Http\Controllers\Admin\ContentModerationController::class, 'index'])->name('moderation.index');
                Route::post('moderation/{type}/{id}/status', [\App\Http\Controllers\Admin\ContentModerationController::class, 'updateStatus'])->name('moderation.update-status');
            });

            // Public Landing Page CMS & Contact Messages
            Route::group([], function () {
                Route::get('app-content', [\App\Http\Controllers\Admin\AppContentController::class, 'index'])->name('app-content.index');
                Route::post('app-content', [\App\Http\Controllers\Admin\AppContentController::class, 'update'])->middleware('throttle:sensitive-action')->name('app-content.update');
                Route::get('landing-page', [\App\Http\Controllers\Admin\LandingPageController::class, 'index'])->name('landing-page.index');
                Route::post('landing-page/settings', [\App\Http\Controllers\Admin\LandingPageController::class, 'updateSettings'])->name('landing-page.update-settings');
                Route::post('landing-page/items', [\App\Http\Controllers\Admin\LandingPageController::class, 'storeItem'])->name('landing-page.items.store');
                Route::put('landing-page/items/{item}', [\App\Http\Controllers\Admin\LandingPageController::class, 'updateItem'])->name('landing-page.items.update');
                Route::post('landing-page/items/{item}/toggle', [\App\Http\Controllers\Admin\LandingPageController::class, 'toggleItem'])->name('landing-page.items.toggle');
                Route::delete('landing-page/items/{item}', [\App\Http\Controllers\Admin\LandingPageController::class, 'destroyItem'])->name('landing-page.items.destroy');
                Route::post('landing-page/reset-defaults', [\App\Http\Controllers\Admin\LandingPageController::class, 'resetDefaults'])->middleware('throttle:sensitive-action')->name('landing-page.reset-defaults');

                Route::get('landing-messages', [\App\Http\Controllers\Admin\LandingContactMessageController::class, 'index'])->name('landing-messages.index');
                Route::get('landing-messages/{message}', [\App\Http\Controllers\Admin\LandingContactMessageController::class, 'show'])->name('landing-messages.show');
                Route::put('landing-messages/{message}', [\App\Http\Controllers\Admin\LandingContactMessageController::class, 'update'])->name('landing-messages.update');
                Route::delete('landing-messages/{message}', [\App\Http\Controllers\Admin\LandingContactMessageController::class, 'destroy'])->name('landing-messages.destroy');
            });
        });

});

// Public pages for search engines (robots.txt points here).
Route::get('/sitemap.xml', function () {
    $pages = [
        ['url' => route('landing.home'), 'priority' => '1.0'],
        ['url' => route('legal.privacy'), 'priority' => '0.3'],
        ['url' => route('legal.terms'), 'priority' => '0.3'],
        ['url' => route('legal.refund'), 'priority' => '0.3'],
        ['url' => route('legal.account-deletion'), 'priority' => '0.3'],
    ];
    $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
    foreach ($pages as $page) {
        $xml .= '<url><loc>'.e($page['url']).'</loc><priority>'.$page['priority'].'</priority></url>';
    }

    return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml', 'Cache-Control' => 'public, max-age=86400']);
})->name('sitemap');
