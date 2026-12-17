<?php

use App\Http\Controllers\ClinicWeb\AdministrationController;
use App\Http\Controllers\ClinicWeb\AuthController;
use App\Http\Controllers\ClinicWeb\DashboardController;
use App\Http\Controllers\ClinicWeb\FinanceAndCatalogController;
use App\Http\Controllers\ClinicWeb\MediaController;
use App\Http\Controllers\ClinicWeb\OperationsController;
use App\Http\Controllers\ClinicWeb\PatientsController;
use App\Http\Controllers\ClinicWeb\SubscriptionController;
use App\Http\Controllers\ClinicWeb\TelehealthController;
use Illuminate\Support\Facades\Route;

Route::domain('{clinic_slug}.'.config('tenancy.web_portal_domain', 'localhost'))
    ->where(['clinic_slug' => '[A-Za-z0-9_-]+'])
    ->name('clinic.')
    // Trial clinics may look around the web dashboard but change only what config/trial.php allows,
    // the same rule as in the app.
    ->middleware(['clinic.subdomain', \App\Http\Middleware\EnforceTrialRestrictions::class])
    ->group(function () {
        // Public clinic subdomain entry & auth
        Route::get('/', [AuthController::class, 'index'])->name('index');
        Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:clinic-web-login')->name('login.submit');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/locale/{locale}', [AuthController::class, 'switchLocale'])
            ->whereIn('locale', ['ar', 'en'])
            ->name('locale');

        // Authenticated clinic staff routes
        Route::middleware(['clinic.web.auth'])->group(function () {
            Route::get('/force-password-change', [AuthController::class, 'showForcePasswordChange'])->name('password.force');
            Route::post('/force-password-change', [AuthController::class, 'updateForcePasswordChange'])->name('password.force.update');

            // 1. Dashboard & Daily Operations
            Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

            Route::middleware(['clinic.feature:smart-queue'])->group(function () {
                Route::get('/queue-manager', [OperationsController::class, 'queueManager'])->name('queue-manager');
                Route::post('/queue/next', [OperationsController::class, 'queueCallNext'])->name('queue.next');
                Route::post('/queue/{id}/call', [OperationsController::class, 'queueCallPatient'])->whereNumber('id')->name('queue.call');
                Route::post('/queue/{id}/alert', [OperationsController::class, 'queueAlertPatient'])->whereNumber('id')->name('queue.alert');
                Route::post('/queue/scan', [OperationsController::class, 'queueScanCheckIn'])->name('queue.scan');
                Route::post('/queue/{id}/check-in', [OperationsController::class, 'queueCheckIn'])->whereNumber('id')->name('queue.check-in');
                Route::post('/queue/{id}/finish', [OperationsController::class, 'queueFinishPatient'])->whereNumber('id')->name('queue.finish');
                Route::post('/queue/{id}/cash-received', [OperationsController::class, 'queueCashReceived'])->whereNumber('id')->name('queue.cash-received');
                Route::get('/queue/walk-in/patients', [OperationsController::class, 'walkInPatientSearch'])->name('queue.walk-in-patients');
            });

            Route::get('/pending-approvals', [OperationsController::class, 'pendingApprovals'])->name('pending-approvals');
            Route::post('/appointments/{id}/approve', [OperationsController::class, 'approveAppointment'])->whereNumber('id')->name('appointments.approve');
            Route::post('/appointments/{id}/reject', [OperationsController::class, 'rejectAppointment'])->whereNumber('id')->name('appointments.reject');

            Route::get('/calendar', [OperationsController::class, 'calendar'])->name('calendar');
            Route::get('/calendar/events', [OperationsController::class, 'calendarEvents'])->name('calendar.events');
            Route::post('/calendar/cancel-day', [OperationsController::class, 'cancelDay'])->name('calendar.cancel-day');

            Route::post('/appointments/walk-in', [OperationsController::class, 'storeWalkInAppointment'])->name('appointments.walk-in');
            Route::post('/appointments/{id}/no-show', [OperationsController::class, 'markAppointmentNoShow'])->whereNumber('id')->name('appointments.no-show');
            Route::post('/appointments/{id}/cancel', [OperationsController::class, 'cancelAppointment'])->whereNumber('id')->name('appointments.cancel');
            Route::post('/appointments/{id}/reschedule', [OperationsController::class, 'rescheduleAppointment'])->whereNumber('id')->name('appointments.reschedule');

            Route::get('/schedules', [OperationsController::class, 'schedules'])->name('schedules');

            // 2. Patients, EMR, Labs, Diet & Prescriptions
            Route::get('/patients', [PatientsController::class, 'patients'])->name('patients');
            Route::get('/patients/{id}', [PatientsController::class, 'patientDetails'])->whereNumber('id')->name('patients.show');
            Route::post('/patients/{patient}/family-confirm', [PatientsController::class, 'confirmFamilyFile'])->whereNumber('patient')->name('patients.family-confirm');
            Route::get('/patients/{id}/emr', [PatientsController::class, 'patientEmr'])->whereNumber('id')->middleware('medical.access:view,emr')->name('patients.emr');
            Route::get('/patients/{id}/emr/quick', [PatientsController::class, 'patientEmrQuick'])->whereNumber('id')->middleware('medical.access:view,emr')->name('patients.emr.quick');

            Route::get('/lab-reports', [PatientsController::class, 'incomingLabReports'])->name('lab-reports');
            Route::post('/lab-reports/{id}/review', [PatientsController::class, 'reviewLabReport'])->whereNumber('id')->name('lab-reports.review');

            Route::get('/patients/{id}/diet-instructions', [PatientsController::class, 'patientDietInstructions'])->whereNumber('id')->name('patients.diet-instructions');
            Route::post('/patients/{id}/diet-instructions', [PatientsController::class, 'storePatientDietInstruction'])->whereNumber('id')->name('patients.diet-instructions.store');
            Route::delete('/patients/{id}/diet-instructions/{instructionId}', [PatientsController::class, 'destroyPatientDietInstruction'])->whereNumber('id')->name('patients.diet-instructions.destroy');

            Route::get('/prescriptions', [PatientsController::class, 'prescriptions'])->name('prescriptions');
            Route::get('/prescriptions/create', [PatientsController::class, 'createPrescription'])->name('prescriptions.create');
            Route::post('/prescriptions', [PatientsController::class, 'storePrescription'])->name('prescriptions.store');

            // 3. Telehealth: Medical Chat, Video Calls & Q&A
            Route::middleware(['clinic.feature:medical-chat'])->group(function () {
                Route::get('/chat-inbox', [TelehealthController::class, 'chatInbox'])->name('chat-inbox');
                Route::get('/chat/conversations/{conversationId}', [TelehealthController::class, 'chatMessages'])->whereNumber('conversationId')->name('chat.messages');
                Route::post('/chat/send', [TelehealthController::class, 'sendChatMessage'])->name('chat.send');
                Route::post('/chat/conversations/{conversationId}/read', [TelehealthController::class, 'markChatRead'])->whereNumber('conversationId')->name('chat.read');
                Route::post('/chat/conversations/{conversationId}/archive', [TelehealthController::class, 'setChatArchived'])->whereNumber('conversationId')->name('chat.archive');
                Route::get('/chat/conversations/{conversationId}/attachments/{messageId}', [TelehealthController::class, 'downloadChatAttachment'])->whereNumber(['conversationId', 'messageId'])->middleware('medical.access:download,chat_attachment')->name('chat.attachment');
                Route::post('/chat/conversations/{conversationId}/attachments/{messageId}/confirm-download', [TelehealthController::class, 'confirmChatAttachmentDownload'])->whereNumber(['conversationId', 'messageId'])->name('chat.confirm-download');
                Route::post('/chat/conversations/{conversationId}/attachments/{messageId}/save-medical', [TelehealthController::class, 'saveChatAttachmentToMedical'])->whereNumber(['conversationId', 'messageId'])->name('chat.save-medical');
            });

            Route::middleware(['clinic.feature:video-consultations'])->group(function () {
                Route::get('/video-calls', [TelehealthController::class, 'videoCalls'])->name('video-calls');
                Route::post('/video-calls/{id}/prescription', [TelehealthController::class, 'storeConsultationPrescription'])->whereNumber('id')->name('video-calls.prescription');
                Route::get('/telehealth/pre-call-check', [TelehealthController::class, 'preCallCheck'])->name('telehealth.pre-call-check');
                Route::get('/telehealth/video-call/{roomId?}', [TelehealthController::class, 'videoCall'])->name('telehealth.video-call');
            });

            Route::get('/qa-management', [TelehealthController::class, 'qaManagement'])->name('qa-management');
            Route::post('/qa', [TelehealthController::class, 'storeQA'])->name('qa.store');
            Route::post('/qa/{id}/reply', [TelehealthController::class, 'replyQA'])->name('qa.reply');
            Route::post('/qa/{id}/toggle-publish', [TelehealthController::class, 'togglePublishQA'])->name('qa.toggle-publish');
            Route::post('/qa/{id}/update-answer', [TelehealthController::class, 'updateAnswer'])->name('qa.update-answer');
            Route::post('/qa/{id}/reject', [TelehealthController::class, 'rejectQA'])->name('qa.reject');
            Route::delete('/qa/{id}', [TelehealthController::class, 'deleteQA'])->name('qa.delete');
            Route::post('/qa-categories', [TelehealthController::class, 'storeQaCategory'])->name('qa-categories.store');
            Route::post('/qa-categories/{id}', [TelehealthController::class, 'updateQaCategory'])->whereNumber('id')->name('qa-categories.update');
            Route::delete('/qa-categories/{id}', [TelehealthController::class, 'deleteQaCategory'])->whereNumber('id')->name('qa-categories.delete');

            // 4. Clinic Media (Videos & Stories)
            Route::middleware(['clinic.feature:clinic-stories-video'])->group(function () {
                Route::get('/videos-upload', [MediaController::class, 'videosUpload'])->name('videos-upload');
                Route::post('/videos-upload', [MediaController::class, 'storeVideo'])->name('videos-upload.store');
                Route::delete('/videos-upload/{id}', [MediaController::class, 'deleteVideo'])->whereNumber('id')->name('videos-upload.delete');
                Route::get('/video-categories', [MediaController::class, 'videoCategories'])->name('video-categories');
                Route::get('/stories', [MediaController::class, 'stories'])->name('stories');
                Route::post('/stories', [MediaController::class, 'storeStory'])->name('stories.store');
                Route::delete('/stories/{id}', [MediaController::class, 'deleteStory'])->whereNumber('id')->name('stories.delete');
                Route::get('/media-likers/{type}/{id}', [MediaController::class, 'mediaLikers'])->whereIn('type', ['story', 'video'])->whereNumber('id')->name('media-likers');
            });

            // 5. Finance, Analytics, Services & Coupons
            Route::get('/payments', [FinanceAndCatalogController::class, 'payments'])->name('payments');
            Route::post('/payments/{id}/refund', [FinanceAndCatalogController::class, 'refundPayment'])->whereNumber('id')->name('payments.refund');
            Route::get('/revenue-report', [FinanceAndCatalogController::class, 'revenueReport'])->name('revenue-report');
            Route::get('/finance', [FinanceAndCatalogController::class, 'revenueReport'])->name('finance');
            Route::get('/analytics', [FinanceAndCatalogController::class, 'analytics'])->name('analytics');
            Route::get('/payment-methods', [FinanceAndCatalogController::class, 'paymentMethods'])->name('payment-methods');
            Route::post('/payment-methods', [FinanceAndCatalogController::class, 'savePaymentMethods'])->name('payment-methods.save');

            Route::get('/services-pricing', [FinanceAndCatalogController::class, 'servicesPricing'])->name('services-pricing');
            Route::post('/services', [FinanceAndCatalogController::class, 'storeService'])->name('services.store');
            Route::put('/services/{id}', [FinanceAndCatalogController::class, 'updateService'])->whereNumber('id')->name('services.update');
            Route::delete('/services/{id}', [FinanceAndCatalogController::class, 'deleteService'])->whereNumber('id')->name('services.delete');
            Route::patch('/services/{id}/toggle-status', [FinanceAndCatalogController::class, 'toggleServiceStatus'])->whereNumber('id')->name('services.toggle-status');

            Route::get('/service-categories', [FinanceAndCatalogController::class, 'serviceCategories'])->name('service-categories');
            Route::post('/service-categories', [FinanceAndCatalogController::class, 'storeServiceCategory'])->name('service-categories.store');
            Route::match(['put', 'patch', 'post'], '/service-categories/{id}', [FinanceAndCatalogController::class, 'updateServiceCategory'])->whereNumber('id')->name('service-categories.update');
            Route::delete('/service-categories/{id}', [FinanceAndCatalogController::class, 'deleteServiceCategory'])->whereNumber('id')->name('service-categories.delete');

            Route::get('/coupons', [FinanceAndCatalogController::class, 'coupons'])->name('coupons');
            Route::post('/coupons', [FinanceAndCatalogController::class, 'storeCoupon'])->name('coupons.store');
            Route::put('/coupons/{id}', [FinanceAndCatalogController::class, 'updateCoupon'])->whereNumber('id')->name('coupons.update');
            Route::delete('/coupons/{id}', [FinanceAndCatalogController::class, 'deleteCoupon'])->whereNumber('id')->name('coupons.delete');
            Route::patch('/coupons/{id}/toggle-status', [FinanceAndCatalogController::class, 'toggleCouponStatus'])->whereNumber('id')->name('coupons.toggle-status');

            // 6. Staff, Roles, Settings, Credentials, Broadcasts, Notifications & Policies
            Route::get('/staff', [AdministrationController::class, 'staff'])->name('staff');
            Route::post('/staff', [AdministrationController::class, 'storeStaff'])->name('staff.store');
            Route::post('/staff/{id}/toggle-status', [AdministrationController::class, 'toggleStaffStatus'])->whereNumber('id')->name('staff.toggle-status');

            Route::get('/roles', [AdministrationController::class, 'roles'])->name('roles');
            Route::post('/roles', [AdministrationController::class, 'storeRole'])->name('roles.store');
            Route::post('/roles/{id}', [AdministrationController::class, 'updateRole'])->whereNumber('id')->name('roles.update');

            Route::get('/settings', [AdministrationController::class, 'settings'])->name('settings');
            Route::post('/settings', [AdministrationController::class, 'updateSettings'])->name('settings.update');

            Route::get('/clinic-profile', [AdministrationController::class, 'clinicProfile'])->name('clinic-profile');
            Route::post('/clinic-profile', [AdministrationController::class, 'updateClinicProfile'])->name('clinic-profile.update');

            Route::get('/branding', [AdministrationController::class, 'branding'])->name('branding');
            Route::post('/branding', [AdministrationController::class, 'saveBranding'])->name('branding.save');

            Route::get('/features-toggle', [AdministrationController::class, 'featuresToggle'])->name('features-toggle');
            Route::post('/features-toggle', [AdministrationController::class, 'saveFeaturesToggle'])->name('features-toggle.save');

            Route::get('/doctor-certificates', [AdministrationController::class, 'doctorCertificates'])->name('doctor-certificates');
            Route::post('/doctor-certificates/credentials', [AdministrationController::class, 'updateDoctorCredentials'])->name('doctor-certificates.credentials');
            Route::post('/doctor-certificates', [AdministrationController::class, 'storeDoctorCertificate'])->name('doctor-certificates.store');
            Route::delete('/doctor-certificates/{id}', [AdministrationController::class, 'destroyDoctorCertificate'])->whereNumber('id')->name('doctor-certificates.destroy');
            Route::post('/doctor-awards', [AdministrationController::class, 'storeDoctorAward'])->name('doctor-awards.store');
            Route::delete('/doctor-awards/{id}', [AdministrationController::class, 'destroyDoctorAward'])->whereNumber('id')->name('doctor-awards.destroy');

            Route::get('/broadcast', [AdministrationController::class, 'broadcast'])->name('broadcast');
            Route::post('/broadcast', [AdministrationController::class, 'sendBroadcast'])->name('broadcast.send');

            Route::get('/notifications', [AdministrationController::class, 'notifications'])->name('notifications');
            Route::get('/notifications/unread-count', [AdministrationController::class, 'notificationsUnreadCount'])->name('notifications.unread-count');
            Route::post('/notifications/{id}/read', [AdministrationController::class, 'markNotificationRead'])->name('notifications.read');
            Route::post('/notifications/read-all', [AdministrationController::class, 'markAllNotificationsRead'])->name('notifications.read-all');
            Route::delete('/notifications/{id}', [AdministrationController::class, 'deleteNotification'])->name('notifications.destroy');

            Route::get('/terms', [AdministrationController::class, 'terms'])->name('terms');
            Route::match(['put', 'post'], '/terms', [AdministrationController::class, 'updateTerms'])->name('terms.update');

            Route::get('/refund-policy', [AdministrationController::class, 'refundPolicy'])->name('refund-policy');
            Route::match(['put', 'post'], '/refund-policy', [AdministrationController::class, 'updateRefundPolicy'])->name('refund-policy.update');

            Route::get('/privacy-policy', [AdministrationController::class, 'privacyPolicy'])->name('privacy-policy');
            Route::match(['put', 'post'], '/privacy-policy', [AdministrationController::class, 'updatePrivacyPolicy'])->name('privacy-policy.update');

            Route::get('/contact-us', [AdministrationController::class, 'contactUs'])->name('contact-us');
            Route::match(['put', 'post'], '/contact-us', [AdministrationController::class, 'updateContactUs'])->name('contact-us.update');

            Route::get('/about-us', [AdministrationController::class, 'aboutUs'])->name('about-us');
            Route::match(['put', 'post'], '/about-us', [AdministrationController::class, 'updateAboutUs'])->name('about-us.update');

            // 7. Clinic Subscription & Billing
            Route::get('/subscription', [SubscriptionController::class, 'index'])->name('subscription');
            Route::get('/subscription/renew', [SubscriptionController::class, 'renewForm'])->name('subscription.renew');
            Route::post('/subscription/renew/pay', [SubscriptionController::class, 'initiateRenewalPay'])->name('subscription.renew.pay');
            Route::get('/subscription/plans', [SubscriptionController::class, 'plans'])->name('subscription.plans');
            Route::post('/subscription/plans/checkout', [SubscriptionController::class, 'initiatePlanOrFeaturePay'])->name('subscription.plans.checkout');
            Route::get('/subscription/payment-return', [SubscriptionController::class, 'paymentReturn'])->name('subscription.payment-return');
            Route::get('/subscription/invoices/{billing}', [SubscriptionController::class, 'showInvoice'])->whereNumber('billing')->name('subscription.invoice');
            Route::get('/subscription/invoices/{billing}/pdf', [SubscriptionController::class, 'invoicePdf'])->whereNumber('billing')->middleware('throttle:20,1')->name('subscription.invoice.pdf');
        });
    });
