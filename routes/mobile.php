<?php

use App\Http\Controllers\Mobile\BookingController;
/*
|--------------------------------------------------------------------------
| Mobile Client & NativePHP Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web/preview routes for the mobile application.
| These routes are assigned to the "web" middleware group.
|
*/

use App\Http\Controllers\Mobile\LocaleController;
use App\Http\Middleware\SetMobileLocale;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->name('mobile.')->middleware([\App\Http\Middleware\EnsureNativeAppRequest::class, SetMobileLocale::class, \App\Http\Middleware\EnsureClinicIsActive::class])->group(function () {
    // Mobile Language Switcher Route
    Route::match(['get', 'post'], '/set-locale/{locale?}', [LocaleController::class, 'setLocale'])->name('set-locale');
    Route::match(['get', 'post'], '/locale/{locale?}', [LocaleController::class, 'setLocale'])->name('locale');

    // Default Mobile Gateway
    Route::get('/', [\App\Http\Controllers\Mobile\WelcomeController::class, 'index']);

    // Initial Preferences Selection Screen (Language & Theme Mode)
    Route::get('/preferences', [\App\Http\Controllers\Mobile\WelcomeController::class, 'preferences'])->name('preferences');

    // 01_OnboardingWelcomeScreen
    Route::get('/onboarding', [\App\Http\Controllers\Mobile\WelcomeController::class, 'onboarding'])->name('onboarding');

    // Active Doctor Screen (Current Doctor with Enter / Change buttons)
    Route::get('/active-doctor', [\App\Http\Controllers\Mobile\WelcomeController::class, 'activeDoctor'])->name('active-doctor');

    // 02_ChooseDoctorGatewayScreen
    Route::view('/choose-doctor', 'mobile.gateway.choose-doctor')->name('choose-doctor');

    // 03_WorkspaceSelectorScreen
    Route::view('/workspaces', 'mobile.workspace.selector')->name('workspaces');

    // 04_ScanWorkspaceQrScreen
    Route::view('/scan-qr', 'mobile.workspace.scan-qr')->name('scan-qr');

    // 05_AuthWelcomeScreen (Patient Entry & Auth Gateway)
    Route::get('/auth-welcome', [\App\Http\Controllers\Mobile\WelcomeController::class, 'authWelcome'])->name('auth-welcome');

    // Mobile Logout Handler
    Route::match(['get', 'post'], '/logout', function (\Illuminate\Http\Request $request) {
        try {
            app(\App\Services\Mobile\MobileBrowserSession::class)->revoke($request);

            if (auth()->guard('web')->check()) {
                auth()->guard('web')->logout();
            }

            // Sanctum guards (patient & staff) resolve to RequestGuard which does not have ->logout()
            if (auth()->guard('patient')->check()) {
                $patient = auth()->guard('patient')->user();
                if ($patient && method_exists($patient, 'currentAccessToken') && $patient->currentAccessToken()) {
                    $patient->currentAccessToken()->delete();
                }
                if (method_exists(auth()->guard('patient'), 'forgetUser')) {
                    auth()->guard('patient')->forgetUser();
                }
            }

            if (auth()->guard('staff')->check()) {
                $staff = auth()->guard('staff')->user();
                if ($staff && method_exists($staff, 'currentAccessToken') && $staff->currentAccessToken()) {
                    $staff->currentAccessToken()->delete();
                }
                if (method_exists(auth()->guard('staff'), 'forgetUser')) {
                    auth()->guard('staff')->forgetUser();
                }
            }

            $request->session()->invalidate();
            $request->session()->regenerateToken();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('[MobileLogout] Handled logout exception.');
        }

        $clinicId = $request->query('clinic_id');
        $params = ($clinicId && is_scalar($clinicId) && preg_match('/^[1-9][0-9]*$/', (string) $clinicId))
            ? ['clinic_id' => $clinicId]
            : [];

        return redirect()->route('mobile.login', $params);
    })->name('logout');

    // 06_LoginScreen (Direct Login)
    Route::get('/login', fn (\Illuminate\Http\Request $request) => view('mobile.auth.login', ['role' => in_array($request->query('role'), ['patient', 'doctor'], true) ? $request->query('role') : 'patient']))->name('login');
    Route::get('/patient-login', fn (\Illuminate\Http\Request $request) => redirect()->route('mobile.login', array_merge($request->query(), ['role' => 'patient'])))->name('patient-login');
    Route::get('/doctor-login', fn (\Illuminate\Http\Request $request) => redirect()->route('mobile.login', array_merge($request->query(), ['role' => 'doctor'])))->name('doctor-login');
    Route::post('/auth/session', [\App\Http\Controllers\Mobile\MobileAuthSessionController::class, 'establish'])
        ->middleware(['auth:sanctum', 'throttle:12,1'])
        ->name('auth.session');

    // Mobile Push Notification Device Token Sync (Automatic device registration on mobile)
    Route::post('/device-token', [\App\Http\Controllers\Mobile\MobileDeviceTokenController::class, 'store'])->name('device-token.store');
    Route::delete('/device-token', [\App\Http\Controllers\Mobile\MobileDeviceTokenController::class, 'destroy'])->name('device-token.destroy');

    // 07_LoginOtpScreen (OTP Verification)
    Route::view('/login-otp', 'mobile.auth.otp')->name('login-otp');

    // 08_RegisterScreen (New Patient Registration)
    Route::view('/register', 'mobile.auth.register')->name('register');

    // 09_ForgotPasswordScreen (Password Recovery)
    Route::view('/forgot-password', 'mobile.auth.forgot-password')->name('forgot-password');

    // 10_NewPasswordScreen (Set New Password)
    Route::view('/new-password', 'mobile.auth.new-password')->name('new-password');

    // 10b_ForceChangePasswordScreen (Mandatory First-Login Password Change)
    Route::view('/force-change-password', 'mobile.auth.force-change-password')->name('force-change-password');

    // 11_CompleteMedicalProfileScreen (Medical Profile Setup)
    Route::view('/complete-profile', 'mobile.auth.complete-profile')->name('complete-profile');

    // Mobile Home Screen
    Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)
        ->get('/home', [\App\Http\Controllers\Mobile\HomeController::class, 'index'])->name('home');

    // Doctor Profile, Bio & Branches Screen
    Route::get('/doctor-profile', function (\Illuminate\Http\Request $request, \App\Services\Mobile\BookingService $bookingService) {
        $patient = auth('patient')->user() ?? $request->user();
        $rawClinicId = $patient instanceof \App\Models\Patient
            ? $patient->clinic_id
            : ($request->query('clinic_id') ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id'));
        $rawDoctorId = $request->query('doctor_id');

        foreach (['clinic_id' => $rawClinicId, 'doctor_id' => $rawDoctorId] as $field => $value) {
            if ($value !== null && (! is_scalar($value) || ! preg_match('/^[1-9][0-9]*$/', (string) $value))) {
                throw \Illuminate\Validation\ValidationException::withMessages([$field => 'المعرف غير صالح.']);
            }
        }

        $clinic = $rawClinicId
            ? \App\Models\Clinic::whereKey((int) $rawClinicId)->where('status', 'active')->first()
            : null;
        $doctorQuery = \App\Models\ClinicStaff::query()
            ->where('staff_type', 'doctor')
            ->where('is_active', true);

        if ($clinic) {
            $doctorQuery->where('clinic_id', $clinic->id);
        }
        if ($rawDoctorId !== null) {
            $doctorQuery->whereKey((int) $rawDoctorId);
        }

        $doctor = ($clinic || $rawDoctorId !== null) ? $doctorQuery->first() : null;
        if ($doctor && ! $clinic) {
            $clinic = $doctor->clinic()->where('status', 'active')->first();
        }
        if ($clinic && $doctor && (int) $doctor->clinic_id !== (int) $clinic->id) {
            $doctor = null;
        }

        $branches = $clinic
            ? $clinic->branches()->where('status', 'active')->orderBy('name')->get()
            : collect();
        $coupons = $clinic ? $clinic->coupons()->where('is_active', true)
            ->where(fn ($query) => $query->whereNull('start_date')->orWhereDate('start_date', '<=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', now()->toDateString()))
            ->where(fn ($query) => $query->whereNull('max_uses')->orWhereColumn('used_count', '<', 'max_uses'))
            ->latest()->get() : collect();
        $services = $bookingService->getAvailableServices($clinic?->id);
        $services = array_values(array_filter($services, function ($service) {
            return ! isset($service['is_active']) || (bool) $service['is_active'] === true;
        }));

        foreach ($services as &$service) {
            $service['price'] = $service['price_formatted'] ?? (string) ($service['price'] ?? '');
            $service['instructions'] = $service['instructions'] ?? [];
            $service['booking_url'] = $clinic
                ? route('mobile.booking', ['clinic_id' => $clinic->id, 'doctor_id' => $doctor?->id, 'service_id' => $service['id']])
                : null;
            $service['button_text'] = __('mobile.booking.book_service_now');
        }
        unset($service);

        return view('mobile.doctor-profile', compact('doctor', 'clinic', 'branches', 'services', 'coupons'));
    })->name('doctor-profile');

    // Clinic services are scoped to the current workspace and sourced from its catalog.
    Route::get('/services', function (\Illuminate\Http\Request $request, \App\Services\Mobile\BookingService $bookingService) {
        $patient = auth('patient')->user() ?? $request->user();
        $rawClinicId = $patient instanceof \App\Models\Patient
            ? $patient->clinic_id
            : ($request->query('clinic_id') ?? session('active_clinic_id') ?? $request->cookie('active_clinic_id'));

        if ($rawClinicId !== null && (! is_scalar($rawClinicId) || ! preg_match('/^[1-9][0-9]*$/', (string) $rawClinicId))) {
            throw \Illuminate\Validation\ValidationException::withMessages(['clinic_id' => 'معرف العيادة غير صالح.']);
        }

        $clinic = $rawClinicId
            ? \App\Models\Clinic::whereKey((int) $rawClinicId)->where('status', 'active')->first()
            : null;

        // Fallback to active clinic in preview/simulator or single clinic mode
        if (! $clinic && (! app()->environment('production') || config('clinicapps.app_mode') === 'single_clinic')) {
            $clinic = \App\Models\Clinic::where('status', 'active')->first();
        }

        $services = $bookingService->getAvailableServices($clinic?->id);

        // التأكد التام من استبعاد أي خدمة غير مفعلة من العرض للمريض
        $services = array_values(array_filter($services, function ($service) {
            return ! isset($service['is_active']) || (bool) $service['is_active'] === true;
        }));

        foreach ($services as &$service) {
            $service['price'] = $service['price_formatted'] ?? (string) ($service['price'] ?? '');
            $service['instructions'] = $service['instructions'] ?? [];
            $service['booking_url'] = $clinic
                ? route('mobile.booking', ['clinic_id' => $clinic->id, 'service_id' => $service['id']])
                : null;
            $service['button_text'] = __('mobile.booking.book_service_now');
        }
        unset($service);

        return view('mobile.services.index', compact('clinic', 'services'));
    })->name('services');

    // 11_MyAppointmentsScreen (Patient Appointments & Consultations History)
    Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->get('/appointments', [\App\Http\Controllers\Mobile\AppointmentsController::class, 'index'])->name('appointments');

    // Doctor Credentials & Short Media (Public Information)
    Route::get('/booking/doctor-certificates', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'doctorCertificates'])->name('booking.doctor-certificates');
    Route::get('/booking/doctor-stories', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'doctorStories'])->name('booking.doctor-stories');

    // Clinic Legal Policies, Contact Us & About Us (Patient Read-Only Views)
    Route::get('/terms', [\App\Http\Controllers\Mobile\ClinicInfoController::class, 'terms'])->name('terms');
    Route::get('/refund-policy', [\App\Http\Controllers\Mobile\ClinicInfoController::class, 'refundPolicy'])->name('refund-policy');
    Route::get('/privacy-policy', [\App\Http\Controllers\Mobile\ClinicInfoController::class, 'privacyPolicy'])->name('privacy-policy');
    Route::get('/contact-us', [\App\Http\Controllers\Mobile\ClinicInfoController::class, 'contactUs'])->name('contact-us');
    Route::get('/about-us', [\App\Http\Controllers\Mobile\ClinicInfoController::class, 'aboutUs'])->name('about-us');

    // Appointment Tracking & Lifecycle (Accessible for existing appointments regardless of new booking toggle)
    Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->group(function () {
        Route::get('/booking/success', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'success'])->name('booking.success');
        Route::get('/booking/appointment-details', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'appointmentDetails'])->name('booking.appointment-details');
        Route::get('/booking/queue-tracker', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'queueTracker'])->name('booking.queue-tracker');
        Route::get('/booking/waitlist', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'waitlist'])->name('booking.waitlist');
        Route::post('/booking/waitlist', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'joinWaitlist'])->name('booking.waitlist.join');
        Route::post('/booking/waitlist/cancel', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'cancelWaitlist'])->name('booking.waitlist.cancel');
        Route::get('/booking/reschedule-cancel', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'rescheduleCancel'])->name('booking.reschedule-cancel');
    });

    // Appointment Booking Flow (Gated by online-booking feature)
    Route::middleware([\App\Http\Middleware\EnsureClinicFeatureEnabled::class.':online-booking'])->group(function () {
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)
            ->get('/booking', [BookingController::class, 'index'])->name('booking');
        Route::middleware([
            'auth:sanctum',
            \App\Http\Middleware\EnsureMobilePatientAccess::class,
            'throttle:booking-create',
        ])->post('/booking', [BookingController::class, 'store'])->name('booking.store');
        Route::get('/booking/slots', [BookingController::class, 'getSlots'])->name('booking.slots');
        Route::get('/booking/calendar-days', [BookingController::class, 'getCalendarDays'])->name('booking.calendar-days');
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->get('/booking/payment', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'payment'])->name('booking.payment');
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->post('/booking/payment/confirm', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'confirmPaymentMethod'])->name('booking.payment.confirm');
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->post('/booking/payment/coupon', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'validateCoupon'])->name('booking.payment.coupon');
        Route::middleware(['auth:sanctum', 'ensure.clinic.token', 'throttle:payment-init'])->post('/booking/paymob/initiate', [\App\Http\Controllers\Mobile\BookingFlowController::class, 'initiatePaymobPayment'])->name('booking.paymob.initiate');
    });

    // 01_PatientProfileMedicalHistory (Patient Profile & Records)
    Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->group(function () {
        Route::get('/profile', [\App\Http\Controllers\Mobile\PatientProfileController::class, 'index'])->name('profile');

        // Profile Sub-Screens & Flow Routes
        Route::get('/profile/edit', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'editProfile'])->name('profile.edit');
        Route::post('/profile/edit', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'updateProfile'])->name('profile.update');
        Route::get('/profile/medical-history', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'medicalHistory'])->name('profile.medical-history');
        Route::get('/profile/prescriptions', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'prescriptions'])->name('profile.prescriptions');
        Route::post('/profile/prescriptions/upload', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'uploadPrescription'])->name('profile.prescriptions.upload');
        Route::get('/profile/lab-reports', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'labReports'])->name('profile.lab-reports');
        Route::post('/profile/lab-reports/upload', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'uploadLabReport'])->name('profile.lab-reports.upload');
        Route::get('/profile/diet-instructions', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'dietInstructions'])->name('profile.diet-instructions');
        Route::get('/profile/family-members', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'familyMembers'])->name('profile.family-members');
        Route::post('/profile/family-members', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'addFamilyMember'])->name('profile.family-members.store');
        Route::delete('/profile/family-members/{id}', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'removeFamilyMember'])->whereNumber('id')->name('profile.family-members.destroy');
        Route::get('/profile/refill-request', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'refillRequest'])->name('profile.refill-request');
        Route::post('/profile/refill-request', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'submitRefillRequest'])->name('profile.refill-request.store');
        Route::get('/profile/payment-methods', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'paymentMethods'])->name('profile.payment-methods');
        Route::get('/profile/referral', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'referral'])->name('profile.referral');
        Route::get('/profile/terms', [\App\Http\Controllers\Mobile\PatientProfileController::class, 'terms'])->name('profile.terms');
        Route::middleware([\App\Http\Middleware\EnsureClinicFeatureEnabled::class.':health-tracker'])->group(function () {
            Route::get('/profile/blood-pressure', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'bloodPressure'])->name('profile.blood-pressure');
            Route::post('/profile/blood-pressure', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'storeBloodPressure'])->name('profile.blood-pressure.store');
        });
        Route::post('/profile/medical-history', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'addMedicalRecord'])->name('profile.medical-history.store');
    });

    // Medical Records Secure Downloads (Protected by Patient & Staff Ownership / Tenant Isolation)
    Route::get('/profile/prescriptions/{id}/download', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'downloadPrescription'])->whereNumber('id')->name('profile.prescriptions.download');
    Route::get('/profile/lab-reports/{id}/download', [\App\Http\Controllers\Mobile\PatientSubScreensController::class, 'downloadLabReport'])->whereNumber('id')->name('profile.lab-reports.download');

    // Section 4: Telehealth & Consultations Flow
    Route::middleware([\App\Http\Middleware\EnsureClinicFeatureEnabled::class.':video-consultations'])->group(function () {
        Route::get('/video-waiting-room', function () {
            return redirect()->route('mobile.telehealth.video-call');
        })->name('video-waiting-room');
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->group(function () {
            Route::get('/chat', [\App\Http\Controllers\Mobile\TelehealthController::class, 'chat'])->name('chat');
            Route::get('/telehealth/chat', [\App\Http\Controllers\Mobile\TelehealthController::class, 'chat'])->name('telehealth.chat');
            Route::get('/telehealth/chat/messages', [\App\Http\Controllers\Mobile\TelehealthController::class, 'fetchMessages'])->name('telehealth.chat.messages');
            Route::post('/telehealth/chat/send', [\App\Http\Controllers\Mobile\TelehealthController::class, 'sendMessage'])->name('telehealth.chat.send');
            Route::get('/telehealth/chat/attachments/{messageId}', [\App\Http\Controllers\Mobile\TelehealthController::class, 'downloadChatAttachment'])->whereNumber('messageId')->name('telehealth.chat.attachment');
            Route::post('/telehealth/chat/attachments/{messageId}/confirm-download', [\App\Http\Controllers\Mobile\TelehealthController::class, 'confirmChatAttachmentDownload'])->whereNumber('messageId')->name('telehealth.chat.confirm-download');
            Route::get('/telehealth/audio-call', [\App\Http\Controllers\Mobile\TelehealthController::class, 'audioCall'])->name('telehealth.audio-call');
            Route::get('/telehealth/pre-call-check', [\App\Http\Controllers\Mobile\TelehealthController::class, 'preCallCheck'])->name('telehealth.pre-call-check');
            Route::post('/telehealth/qa', [\App\Http\Controllers\Mobile\TelehealthController::class, 'submitQuestion'])->name('telehealth.qa.store');
            Route::post('/telehealth/qa/faqs/{id}/like', [\App\Http\Controllers\Mobile\TelehealthController::class, 'toggleLikeFaq'])->name('telehealth.qa.faqs.like');
            Route::post('/telehealth/qa/faqs/{id}/view', [\App\Http\Controllers\Mobile\TelehealthController::class, 'incrementFaqView'])->name('telehealth.qa.faqs.view');
        });
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)
            ->get('/telehealth/qa', [\App\Http\Controllers\Mobile\TelehealthController::class, 'qa'])
            ->name('telehealth.qa');

        // The same authorized room is accessible to its patient and assigned doctor.
        Route::middleware(\App\Http\Middleware\EnsureTelehealthParticipantAccess::class)->group(function () {
            Route::get('/telehealth/video-call/room/{roomId}', [\App\Http\Controllers\Mobile\TelehealthController::class, 'videoCall'])->name('telehealth.video-call.room');
            Route::get('/telehealth/video-call/{roomId?}', [\App\Http\Controllers\Mobile\TelehealthController::class, 'videoCall'])->name('telehealth.video-call');
        });
    });

    // Telehealth Aliases & Fallback Redirects (Guarantees zero 404s)
    Route::redirect('/telehealth/call', '/mobile/telehealth/video-call');
    Route::redirect('/telehealth/pre-call', '/mobile/telehealth/pre-call-check');
    Route::redirect('/doctor-admin/telehealth/call', '/mobile/telehealth/video-call');
    Route::redirect('/doctor-admin/telehealth/pre-call', '/mobile/telehealth/pre-call-check');

    // Section 4.5: Mobile Notifications Center
    Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->group(function () {
        Route::get('/notifications', [\App\Http\Controllers\Mobile\NotificationsController::class, 'index'])->name('notifications');
        Route::post('/notifications/{notificationId}/read', [\App\Http\Controllers\Mobile\NotificationsController::class, 'markRead'])->whereNumber('notificationId')->name('notifications.read');
        Route::post('/notifications/read-all', [\App\Http\Controllers\Mobile\NotificationsController::class, 'markAllRead'])->name('notifications.read-all');
        Route::delete('/notifications/{notificationId}', [\App\Http\Controllers\Mobile\NotificationsController::class, 'destroy'])->whereNumber('notificationId')->name('notifications.destroy');
    });

    // Navigation Shortcuts & Aliases (Prevents any 404 from deep links or drawer actions)
    Route::get('/waitlist', fn () => redirect()->route('mobile.booking.waitlist'))->name('waitlist');
    Route::get('/reports', fn () => redirect()->route('mobile.profile.lab-reports'))->name('reports');
    Route::middleware([\App\Http\Middleware\EnsureClinicFeatureEnabled::class.':health-tracker'])->get('/tracker', fn () => redirect()->route('mobile.profile.blood-pressure'))->name('tracker');
    Route::get('/nutrition', fn () => redirect()->route('mobile.profile.diet-instructions'))->name('nutrition');
    Route::get('/branches', fn () => redirect()->route('mobile.doctor-profile'))->name('branches');

    // Section 5: Clinic Store & Medical Supplies Flow
    Route::middleware([\App\Http\Middleware\EnsureClinicFeatureEnabled::class.':clinic-store'])->group(function () {
        Route::get('/store', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'index'])->name('store');
        Route::get('/store/product/{id?}', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'productDetails'])->name('store.product-details');
        Route::middleware(\App\Http\Middleware\EnsureMobilePatientAccess::class)->group(function () {
            Route::get('/store/cart', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'cart'])->name('store.cart');
            Route::post('/store/cart/items', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'addToCart'])->name('store.cart.add');
            Route::put('/store/cart/items', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'updateCartItem'])->name('store.cart.update');
            Route::post('/store/wishlist', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'toggleFavorite'])->name('store.wishlist.toggle');
            Route::post('/store/reviews', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'saveReview'])->name('store.reviews.store');
            Route::post('/store/checkout', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'checkout'])->name('store.checkout');
            Route::get('/store/order-tracking', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'orderTracking'])->name('store.order-tracking');
            Route::post('/store/orders/{orderId}/cancel', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'cancelOrder'])->name('store.order.cancel');
            Route::get('/store/orders-history', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'ordersHistory'])->name('store.orders-history');
            Route::get('/store/wishlist-reviews', [\App\Http\Controllers\Mobile\ClinicStoreController::class, 'wishlistReviews'])->name('store.wishlist-reviews');
        });
    });

    // Section 6: Doctor Admin Hub (24 Comprehensive Management Screens Protected by EnsureDoctorAdminAccess)
    Route::middleware([\App\Http\Middleware\EnsureDoctorAdminAccess::class])->group(function () {
        Route::get('/doctor-admin/dashboard', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'dashboard'])->name('doctor-admin.dashboard');
        Route::get('/doctor-admin/queue-manager', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'queueManager'])->name('doctor-admin.queue-manager');
        Route::post('/doctor-admin/queue/next', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'queueCallNext'])->name('doctor-admin.queue.next');
        Route::post('/doctor-admin/queue/{id}/call', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'queueCallPatient'])->name('doctor-admin.queue.call');
        Route::post('/doctor-admin/queue/{id}/finish', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'queueFinishPatient'])->name('doctor-admin.queue.finish');
        Route::post('/doctor-admin/queue/walk-in', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'queueRegisterWalkIn'])->name('doctor-admin.queue.walk-in');
        Route::get('/doctor-admin/settings', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'settings'])->name('doctor-admin.settings');
        Route::post('/doctor-admin/settings', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateSettings'])->name('doctor-admin.settings.update');
        Route::get('/doctor-admin/video-calls', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'videoCalls'])->name('doctor-admin.video-calls');
        Route::post('/doctor-admin/video-calls/{id}/prescription', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeConsultationPrescription'])->name('doctor-admin.video-calls.prescription');
        Route::get('/doctor-admin/telehealth/audio-call', [\App\Http\Controllers\Mobile\TelehealthController::class, 'audioCall'])->name('doctor-admin.telehealth.audio-call');
        Route::get('/doctor-admin/clinic-profile', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'clinicProfile'])->name('doctor-admin.clinic-profile');
        Route::post('/doctor-admin/clinic-profile', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateClinicProfile'])->name('doctor-admin.clinic-profile.update');
        Route::get('/doctor-admin/staff', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'staff'])->name('doctor-admin.staff');
        Route::post('/doctor-admin/staff', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeStaff'])->name('doctor-admin.staff.store');
        Route::post('/doctor-admin/staff/{id}/toggle-status', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'toggleStaffStatus'])->whereNumber('id')->name('doctor-admin.staff.toggle-status');
        Route::get('/doctor-admin/roles', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'roles'])->name('doctor-admin.roles');
        Route::post('/doctor-admin/roles', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeRole'])->name('doctor-admin.roles.store');
        Route::post('/doctor-admin/roles/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateRole'])->whereNumber('id')->name('doctor-admin.roles.update');
        Route::get('/doctor-admin/branding', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'branding'])->name('doctor-admin.branding');
        Route::post('/doctor-admin/branding', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'saveBranding'])->name('doctor-admin.branding.save');
        Route::get('/doctor-admin/features-toggle', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'featuresToggle'])->name('doctor-admin.features-toggle');
        Route::post('/doctor-admin/features-toggle', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'saveFeaturesToggle'])->name('doctor-admin.features-toggle.save');
        Route::get('/doctor-admin/schedules', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'schedules'])->name('doctor-admin.schedules');

        // Pending Appointment Approvals Screen & Actions
        Route::get('/doctor-admin/pending-approvals', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'pendingApprovals'])->name('doctor-admin.pending-approvals');
        Route::post('/doctor-admin/appointments/{id}/approve', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'approveAppointment'])->whereNumber('id')->name('doctor-admin.appointments.approve');
        Route::post('/doctor-admin/appointments/{id}/reject', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'rejectAppointment'])->whereNumber('id')->name('doctor-admin.appointments.reject');

        // Clinic Future Calendar & Schedule
        Route::get('/doctor-admin/calendar', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'calendar'])->name('doctor-admin.calendar');
        Route::get('/doctor-admin/calendar/events', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'calendarEvents'])->name('doctor-admin.calendar.events');
        Route::post('/doctor-admin/calendar/cancel-day', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'cancelDay'])->name('doctor-admin.calendar.cancel-day');

        // Appointment Lifecycle & Walk-in Actions (Walk-in, No-show, Emergency Cancel, Reschedule)
        Route::post('/doctor-admin/appointments/walk-in', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeWalkInAppointment'])->name('doctor-admin.appointments.walk-in');
        Route::post('/doctor-admin/appointments/{id}/no-show', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'markAppointmentNoShow'])->whereNumber('id')->name('doctor-admin.appointments.no-show');
        Route::post('/doctor-admin/appointments/{id}/cancel', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'cancelAppointment'])->whereNumber('id')->name('doctor-admin.appointments.cancel');
        Route::post('/doctor-admin/appointments/{id}/reschedule', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'rescheduleAppointment'])->whereNumber('id')->name('doctor-admin.appointments.reschedule');

        Route::get('/doctor-admin/services-pricing', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'servicesPricing'])->name('doctor-admin.services-pricing');
        Route::get('/doctor-admin/service-categories', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'serviceCategories'])->name('doctor-admin.service-categories');
        Route::post('/doctor-admin/service-categories', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeServiceCategory'])->name('doctor-admin.service-categories.store');
        Route::match(['put', 'patch', 'post'], '/doctor-admin/service-categories/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateServiceCategory'])->name('doctor-admin.service-categories.update');
        Route::delete('/doctor-admin/service-categories/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteServiceCategory'])->name('doctor-admin.service-categories.delete');
        Route::post('/doctor-admin/service-categories/{id}/delete', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteServiceCategory'])->name('doctor-admin.service-categories.delete-post');
        Route::post('/doctor-admin/services', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeService'])->name('doctor-admin.services.store');
        Route::put('/doctor-admin/services/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateService'])->name('doctor-admin.services.update');
        Route::delete('/doctor-admin/services/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteService'])->name('doctor-admin.services.delete');
        Route::patch('/doctor-admin/services/{id}/toggle-status', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'toggleServiceStatus'])->name('doctor-admin.services.toggle-status');
        Route::get('/doctor-admin/video-categories', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'videoCategories'])->name('doctor-admin.video-categories');
        Route::get('/doctor-admin/videos-upload', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'videosUpload'])->name('doctor-admin.videos-upload');
        Route::post('/doctor-admin/videos-upload', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeVideo'])->name('doctor-admin.videos-upload.store');
        Route::delete('/doctor-admin/videos-upload/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteVideo'])->name('doctor-admin.videos-upload.delete');
        Route::post('/doctor-admin/videos-upload/{id}/delete', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteVideo'])->name('doctor-admin.videos-upload.delete-post');

        // الحالات والفيديوهات القصيرة (Stories - 24 ساعة)
        Route::get('/doctor-admin/stories', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'stories'])->name('doctor-admin.stories');
        Route::post('/doctor-admin/stories', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeStory'])->name('doctor-admin.stories.store');
        Route::delete('/doctor-admin/stories/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteStory'])->name('doctor-admin.stories.delete');
        Route::post('/doctor-admin/stories/{id}/delete', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteStory'])->name('doctor-admin.stories.delete-post');

        // Aliases & Redirects for backward compatibility
        Route::get('/doctor-admin/stories-upload', function (\Illuminate\Http\Request $request) {
            // Keep the historical redirect for the video-module integration,
            // while the doctor admin alias renders a real 200 screen in the
            // normal session based section-6 navigation.
            if ($request->header('X-Clinic-ID')) {
                return redirect('/mobile/doctor-admin/videos-upload');
            }

            return app(\App\Http\Controllers\Mobile\DoctorAdminHubController::class)->stories();
        })->name('doctor-admin.stories-upload');
        Route::post('/doctor-admin/stories-upload', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeStory'])->name('doctor-admin.stories-upload.store');
        Route::get('/doctor-admin/payments', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'payments'])->name('doctor-admin.payments');
        Route::post('/doctor-admin/payments/{id}/refund', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'refundPayment'])->whereNumber('id')->name('doctor-admin.payments.refund');
        Route::get('/doctor-admin/revenue-report', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'revenueReport'])->name('doctor-admin.revenue-report');
        Route::get('/doctor-admin/finance', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'revenueReport'])->name('doctor-admin.finance');
        Route::get('/doctor-admin/analytics', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'analytics'])->name('doctor-admin.analytics');
        Route::get('/doctor-admin/broadcast', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'broadcast'])->name('doctor-admin.broadcast');
        Route::post('/doctor-admin/broadcast', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'sendBroadcast'])->name('doctor-admin.broadcast.send');
        Route::get('/doctor-admin/coupons', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'coupons'])->name('doctor-admin.coupons');
        Route::post('/doctor-admin/coupons', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeCoupon'])->name('doctor-admin.coupons.store');
        Route::get('/doctor-admin/store-products', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeProducts'])->name('doctor-admin.store-products');
        Route::post('/doctor-admin/store-products', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeProduct'])->name('doctor-admin.store-products.store');
        Route::post('/doctor-admin/store-products/toggle-visibility', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'toggleProductVisibility'])->name('doctor-admin.store-products.toggle');
        Route::post('/doctor-admin/store-products/{id}/update', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateProduct'])->name('doctor-admin.store-products.update');
        Route::get('/doctor-admin/store-orders', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeOrders'])->name('doctor-admin.store-orders');
        Route::post('/doctor-admin/store-orders/{id}/status', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateOrderStatus'])->name('doctor-admin.store-orders.status');
        Route::get('/doctor-admin/chat-inbox', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'chatInbox'])->name('doctor-admin.chat-inbox');
        Route::get('/doctor-admin/chat/conversations/{conversationId}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'chatMessages'])->whereNumber('conversationId')->name('doctor-admin.chat.messages');
        Route::get('/doctor-admin/chat/conversations/{conversationId}/attachments/{messageId}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'downloadChatAttachment'])->whereNumber('conversationId')->whereNumber('messageId')->name('doctor-admin.chat.attachment');
        Route::post('/doctor-admin/chat/conversations/{conversationId}/attachments/{messageId}/confirm-download', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'confirmChatAttachmentDownload'])->whereNumber('conversationId')->whereNumber('messageId')->name('doctor-admin.chat.confirm-download');
        Route::post('/doctor-admin/chat/conversations/{conversationId}/attachments/{messageId}/save-medical', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'saveChatAttachmentToMedical'])->whereNumber('conversationId')->whereNumber('messageId')->name('doctor-admin.chat.save-medical');
        Route::post('/doctor-admin/chat/send', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'sendChatMessage'])->name('doctor-admin.chat.send');
        Route::get('/doctor-admin/qa-management', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'qaManagement'])->name('doctor-admin.qa-management');
        Route::post('/doctor-admin/qa/{id}/reply', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'replyQA'])->name('doctor-admin.qa.reply');
        Route::post('/doctor-admin/qa/{id}/toggle-publish', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'togglePublishQA'])->name('doctor-admin.qa.toggle-publish');
        Route::post('/doctor-admin/qa/{id}/update-answer', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateAnswer'])->name('doctor-admin.qa.update-answer');
        Route::post('/doctor-admin/qa', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeQA'])->name('doctor-admin.qa.store');

        // Patient Directory (Section 6)
        Route::get('/doctor-admin/patients', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'patients'])->name('doctor-admin.patients');
        Route::get('/doctor-admin/lab-reports', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'incomingLabReports'])->name('doctor-admin.lab-reports');
        Route::post('/doctor-admin/lab-reports/{id}/review', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'reviewLabReport'])->whereNumber('id')->name('doctor-admin.lab-reports.review');
        Route::get('/doctor-admin/vitals-monitor', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'vitalsMonitor'])->name('doctor-admin.vitals-monitor');
        Route::get('/doctor-admin/patients/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'patientDetails'])->whereNumber('id')->name('doctor-admin.patients.show');
        Route::get('/doctor-admin/patients/{id}/emr', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'patientEmr'])->whereNumber('id')->name('doctor-admin.patients.emr');
        Route::get('/doctor-admin/patients/{id}/emr/quick', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'patientEmrQuick'])->whereNumber('id')->name('doctor-admin.patients.emr.quick');

        // Electronic Prescriptions (Section 6)
        Route::get('/doctor-admin/prescriptions', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'prescriptions'])->name('doctor-admin.prescriptions');
        Route::get('/doctor-admin/prescriptions/create', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'createPrescription'])->name('doctor-admin.prescriptions.create');
        Route::post('/doctor-admin/prescriptions', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storePrescription'])->name('doctor-admin.prescriptions.store');

        // Medication Refills Manager (Section 6)
        Route::get('/doctor-admin/refills', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'refills'])->name('doctor-admin.refills');
        Route::post('/doctor-admin/refills/{id}/approve', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'approveRefill'])->whereNumber('id')->name('doctor-admin.refills.approve');
        Route::post('/doctor-admin/refills/{id}/reject', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'rejectRefill'])->whereNumber('id')->name('doctor-admin.refills.reject');

        // Clinic Payment Methods & Payouts (Section 6)
        Route::get('/doctor-admin/payment-methods', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'paymentMethods'])->name('doctor-admin.payment-methods');
        Route::post('/doctor-admin/payment-methods', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'savePaymentMethods'])->name('doctor-admin.payment-methods.save');
        Route::post('/doctor-admin/payout-requests', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storePayoutRequest'])->name('doctor-admin.payout-requests.store');
        Route::post('/doctor-admin/payout-requests/{id}/cancel', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'cancelPayoutRequest'])->whereNumber('id')->name('doctor-admin.payout-requests.cancel');
        Route::post('/doctor-admin/payout-requests/{id}/process', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'processPayoutRequest'])->whereNumber('id')->name('doctor-admin.payout-requests.process');

        // Doctor Certificates & Credentials (Section 6)
        Route::get('/doctor-admin/doctor-certificates', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'doctorCertificates'])->name('doctor-admin.doctor-certificates');
        Route::post('/doctor-admin/doctor-certificates/credentials', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateDoctorCredentials'])->name('doctor-admin.doctor-certificates.credentials');
        Route::post('/doctor-admin/doctor-certificates', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeDoctorCertificate'])->name('doctor-admin.doctor-certificates.store');
        Route::delete('/doctor-admin/doctor-certificates/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'destroyDoctorCertificate'])->whereNumber('id')->name('doctor-admin.doctor-certificates.destroy');
        Route::post('/doctor-admin/doctor-awards', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storeDoctorAward'])->name('doctor-admin.doctor-awards.store');
        Route::delete('/doctor-admin/doctor-awards/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'destroyDoctorAward'])->whereNumber('id')->name('doctor-admin.doctor-awards.destroy');

        // Patient Diet & Care Instructions (Section 6)
        Route::get('/doctor-admin/patients/{id}/diet-instructions', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'patientDietInstructions'])->whereNumber('id')->name('doctor-admin.patients.diet-instructions');
        Route::post('/doctor-admin/patients/{id}/diet-instructions', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'storePatientDietInstruction'])->whereNumber('id')->name('doctor-admin.patients.diet-instructions.store');
        Route::delete('/doctor-admin/patients/{id}/diet-instructions/{instructionId}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'destroyPatientDietInstruction'])->whereNumber('id')->name('doctor-admin.patients.diet-instructions.destroy');

        // Referral Program & Loyalty Rewards (Section 6)
        Route::get('/doctor-admin/referrals', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'referrals'])->name('doctor-admin.referrals');
        Route::post('/doctor-admin/referrals/settings', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateReferralSettings'])->name('doctor-admin.referrals.settings');
        Route::post('/doctor-admin/referrals/adjust-points', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'adjustReferralPoints'])->name('doctor-admin.referrals.adjust-points');

        // Staff Notifications Center
        Route::get('/doctor-admin/notifications', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'notifications'])->name('doctor-admin.notifications');
        Route::post('/doctor-admin/notifications/{id}/read', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'markNotificationRead'])->name('doctor-admin.notifications.read');
        Route::post('/doctor-admin/notifications/read-all', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'markAllNotificationsRead'])->name('doctor-admin.notifications.read-all');
        Route::delete('/doctor-admin/notifications/{id}', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'deleteNotification'])->name('doctor-admin.notifications.destroy');

        // Clinic Subscription, Packages, Add-ons & Platform Paymob Checkout (Section 6)
        Route::get('/doctor-admin/subscription', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'index'])->name('doctor-admin.subscription');
        Route::get('/doctor-admin/subscription/renew', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'renewForm'])->name('doctor-admin.subscription.renew');
        Route::post('/doctor-admin/subscription/renew/pay', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'initiateRenewalPay'])->name('doctor-admin.subscription.renew.pay');
        Route::get('/doctor-admin/subscription/plans', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'plans'])->name('doctor-admin.subscription.plans');
        Route::post('/doctor-admin/subscription/plans/checkout', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'initiatePlanOrFeaturePay'])->name('doctor-admin.subscription.plans.checkout');
        Route::get('/doctor-admin/subscription/payment-return', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'paymentReturn'])->name('doctor-admin.subscription.payment-return');
        Route::get('/doctor-admin/subscription/invoices/{billing}', [\App\Http\Controllers\Mobile\DoctorSubscriptionController::class, 'showInvoice'])->whereNumber('billing')->name('doctor-admin.subscription.invoice');

        // Clinic Legal Policies, Contact Us & About Us (Section 6 - Single Record View & Update Only)
        Route::get('/doctor-admin/terms', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'terms'])->name('doctor-admin.terms');
        Route::match(['put', 'post'], '/doctor-admin/terms', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateTerms'])->name('doctor-admin.terms.update');

        Route::get('/doctor-admin/refund-policy', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'refundPolicy'])->name('doctor-admin.refund-policy');
        Route::match(['put', 'post'], '/doctor-admin/refund-policy', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateRefundPolicy'])->name('doctor-admin.refund-policy.update');

        Route::get('/doctor-admin/privacy-policy', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'privacyPolicy'])->name('doctor-admin.privacy-policy');
        Route::match(['put', 'post'], '/doctor-admin/privacy-policy', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updatePrivacyPolicy'])->name('doctor-admin.privacy-policy.update');

        Route::get('/doctor-admin/contact-us', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'contactUs'])->name('doctor-admin.contact-us');
        Route::match(['put', 'post'], '/doctor-admin/contact-us', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateContactUs'])->name('doctor-admin.contact-us.update');

        Route::get('/doctor-admin/about-us', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'aboutUs'])->name('doctor-admin.about-us');
        Route::match(['put', 'post'], '/doctor-admin/about-us', [\App\Http\Controllers\Mobile\DoctorAdminHubController::class, 'updateAboutUs'])->name('doctor-admin.about-us.update');
    });

    // Phase 0: Design System & Foundation Showcase
    Route::view('/foundation', 'mobile.foundation')->name('foundation');
    Route::view('/ui-kit', 'mobile.ui-kit')->name('ui-kit');
    Route::get('/suspended-preview', fn () => response()->view('mobile.clinic-suspended', ['clinic' => \App\Models\Clinic::first()]))->name('clinic-suspended.preview');
    Route::get('/feature-disabled-preview', fn () => response()->view('mobile.feature-disabled', ['clinic' => \App\Models\Clinic::first(), 'featureKey' => 'video-consultations', 'featureName' => 'مكالمات الفيديو والاستشارات الطبية (Telehealth)']))->name('feature-disabled.preview');

    // Unified Mobile App Preview
    Route::view('/clinic-app', 'clinic_app.unified_app')->name('clinic-app.preview');
});
