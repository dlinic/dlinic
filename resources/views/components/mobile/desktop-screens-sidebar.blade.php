@php
    $userAgent = request()->header('User-Agent') ?? '';
    $isMobileDevice = preg_match('/(Android|webOS|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini|wv|Mobile|NativePHP)/i', $userAgent)
        || request()->header('X-Native-App') === '1'
        || request()->header('X-NativePHP') === '1'
        || request()->header('X-NativePHP-Req-Id') !== null
        || request()->cookie('is_native_app') === '1'
        || request()->has('native');

    $isSimulatorActive = request()->has('simulator')
        ? (request('simulator') !== '0' && request('simulator') !== 'false')
        : (session('mobile_simulator_active', request()->cookie('mobile_simulator_active') === '1'));

    if ($isMobileDevice || !$isSimulatorActive) {
        return;
    }

    $currentUrl = request()->path();

    try {
        $capsSidebar = app(\App\Services\Mobile\DoctorAdminHubService::class)->getClinicCapabilities();
        $isPediatricSidebar = $capsSidebar['is_pediatric'] ?? true;
    } catch (\Throwable $e) {
        $isPediatricSidebar = true;
    }

    $sections = [
        [
            'id' => 'sec_foundation',
            'title' => 'المرحلة 0: نظام التصميم ومكتبة المكونات (UI Kit)',
            'icon' => 'widgets',
            'color' => 'blue',
            'completed' => 2,
            'total' => 2,
            'isOpen' => str_contains($currentUrl, 'ui-kit') || str_contains($currentUrl, 'foundation'),
            'screens' => [
                ['name' => '00_MobileUiKitShowcase', 'label' => 'مكتبة المكونات الموحدة (UI Kit)', 'url' => '/mobile/ui-kit', 'status' => 'completed', 'icon' => 'widgets'],
                ['name' => '00_DesignSystemFoundation', 'label' => 'دليل الأساسيات والألوان', 'url' => '/mobile/foundation', 'status' => 'completed', 'icon' => 'palette'],
            ]
        ],
        [
            'id' => 'sec_auth',
            'title' => 'القسم 1: شاشات التهيئة وبوابة الدخول',
            'icon' => 'rocket_launch',
            'color' => 'emerald',
            'completed' => 14,
            'total' => 14,
            'isOpen' => str_contains($currentUrl, 'onboarding') || str_contains($currentUrl, 'auth-welcome') || str_contains($currentUrl, 'active-doctor') || str_contains($currentUrl, 'choose-doctor') || str_contains($currentUrl, 'workspaces') || str_contains($currentUrl, 'scan-qr') || str_contains($currentUrl, 'login') || str_contains($currentUrl, 'register') || str_contains($currentUrl, 'password') || str_contains($currentUrl, 'complete-profile'),
            'screens' => [
                ['name' => '01_OnboardingWelcomeScreen', 'label' => 'شاشة الترحيب والبداية', 'url' => '/mobile/onboarding', 'status' => 'completed', 'icon' => 'waving_hand'],
                ['name' => '02_LoginScreen', 'label' => 'تسجيل الدخول بالهاتف', 'url' => '/mobile/login', 'status' => 'completed', 'icon' => 'phone_iphone'],
                ['name' => '03_RegisterScreen', 'label' => 'إنشاء حساب مريض جديد', 'url' => '/mobile/register', 'status' => 'completed', 'icon' => 'person_add'],
                ['name' => '04_LoginOtpScreen', 'label' => 'التحقق برمز OTP', 'url' => '/mobile/login-otp', 'status' => 'completed', 'icon' => 'mark_email_read'],
                ['name' => '05_CompleteMedicalProfileScreen', 'label' => 'استكمال الملف الطبي المبدئي', 'url' => '/mobile/complete-profile', 'status' => 'completed', 'icon' => 'assignment_ind'],
                ['name' => '06_ForgotPasswordScreen', 'label' => 'استعادة كلمة السر', 'url' => '/mobile/forgot-password', 'status' => 'completed', 'icon' => 'lock_reset'],
                ['name' => '07_NewPasswordScreen', 'label' => 'تعيين كلمة السر الجديدة', 'url' => '/mobile/new-password', 'status' => 'completed', 'icon' => 'password'],
                ['name' => '08_ActiveDoctorScreen', 'label' => 'طبيبك الحالي (دخول / تغيير)', 'url' => '/mobile/active-doctor', 'status' => 'completed', 'icon' => 'badge'],
                ['name' => '09_ChooseDoctorGatewayScreen', 'label' => 'تغيير واختيار الأطباء', 'url' => '/mobile/choose-doctor', 'status' => 'completed', 'icon' => 'manage_accounts'],
                ['name' => '10_WorkspaceSelectorScreen', 'label' => 'شاشة العيادات المضافة', 'url' => '/mobile/workspaces', 'status' => 'completed', 'icon' => 'hub'],
                ['name' => '11_ScanWorkspaceQrScreen', 'label' => 'مسح QR كود العيادة', 'url' => '/mobile/scan-qr', 'status' => 'completed', 'icon' => 'qr_code_scanner'],
                ['name' => '12_AuthWelcomeScreen', 'label' => 'بوابة الدخول البديلة', 'url' => '/mobile/auth-welcome', 'status' => 'completed', 'icon' => 'key'],
                ['name' => '13_ClinicSuspendedScreen', 'label' => 'العيادة متوقفة مؤقتاً لمراجعة الحساب', 'url' => '/mobile/suspended-preview', 'status' => 'completed', 'icon' => 'pause_circle'],
                ['name' => '14_FeatureDisabledScreen', 'label' => 'الميزة غير مفعلة باشتراك العيادة', 'url' => '/mobile/feature-disabled-preview', 'status' => 'completed', 'icon' => 'lock'],
            ]
        ],
        [
            'id' => 'sec_booking',
            'title' => 'القسم 2: رحلة المريض والحجز',
            'icon' => 'calendar_month',
            'color' => 'blue',
            'completed' => 13,
            'total' => 12,
            'isOpen' => str_contains($currentUrl, 'booking') || str_contains($currentUrl, 'services') || str_contains($currentUrl, 'doctor-profile') || str_contains($currentUrl, 'appointments'),
            'screens' => [
                ['name' => '01_HomeScreen', 'label' => 'الصفحة الرئيسية للعيادة', 'url' => '/mobile/home', 'status' => 'completed', 'icon' => 'home'],
                ['name' => '02_ClinicServicesScreen', 'label' => 'دليل الخدمات والأسعار', 'url' => '/mobile/services', 'status' => 'completed', 'icon' => 'medical_services'],
                ['name' => '03_DoctorProfileBranchesScreen', 'label' => 'بروفايل الطبيب والفروع', 'url' => '/mobile/doctor-profile', 'status' => 'completed', 'icon' => 'account_circle'],
                ['name' => '06_BookingScreen', 'label' => 'حجز كشف وموعد بالعيادة', 'url' => '/mobile/booking', 'status' => 'completed', 'icon' => 'calendar_today'],
                ['name' => '04_DoctorCertificatesAwardsScreen', 'label' => 'الشهادات والاعتمادات الطبية', 'url' => '/mobile/booking/doctor-certificates', 'status' => 'completed', 'icon' => 'workspace_premium'],
                ['name' => '05_DoctorStoryVideoScreen', 'label' => 'استوري وفيديوهات الطبيب', 'url' => '/mobile/booking/doctor-stories', 'status' => 'completed', 'icon' => 'play_circle'],
                ['name' => '08_BookingPaymentScreen', 'label' => 'سداد وحجز الكشف أونلاين', 'url' => '/mobile/booking/payment', 'status' => 'completed', 'icon' => 'payment'],
                ['name' => '09_BookingSuccessScreen', 'label' => 'تأكيد الحجز وتذكرة الكشف', 'url' => '/mobile/booking/success', 'status' => 'completed', 'icon' => 'check_circle'],
                ['name' => '10_AppointmentDetailsScreen', 'label' => 'تذكرة الكشف والباركود QR', 'url' => '/mobile/booking/appointment-details', 'status' => 'completed', 'icon' => 'confirmation_number'],
                ['name' => '11_MyAppointmentsScreen', 'label' => 'قائمة مواعيدي وتاريخ الكشوفات', 'url' => '/mobile/appointments', 'status' => 'completed', 'icon' => 'event_note'],
                ['name' => '12_RealtimeQueueTrackerScreen', 'label' => 'متابعة طابور العيادة اللحظي', 'url' => '/mobile/booking/queue-tracker', 'status' => 'completed', 'icon' => 'hourglass_top'],
                ['name' => '14_RescheduleCancelAppointment', 'label' => 'تعديل أو إلغاء الموعد', 'url' => '/mobile/booking/reschedule-cancel', 'status' => 'completed', 'icon' => 'edit_calendar'],
                ['name' => '15_PatientTermsScreen', 'label' => 'الشروط والأحكام (عرض)', 'url' => '/mobile/terms', 'status' => 'completed', 'icon' => 'gavel'],
                ['name' => '16_PatientRefundPolicyScreen', 'label' => 'سياسة الاسترداد (عرض)', 'url' => '/mobile/refund-policy', 'status' => 'completed', 'icon' => 'currency_exchange'],
                ['name' => '17_PatientPrivacyPolicyScreen', 'label' => 'سياسة الخصوصية (عرض)', 'url' => '/mobile/privacy-policy', 'status' => 'completed', 'icon' => 'privacy_tip'],
                ['name' => '18_PatientContactUsScreen', 'label' => 'تواصل معنا (عرض)', 'url' => '/mobile/contact-us', 'status' => 'completed', 'icon' => 'contact_support'],
                ['name' => '19_PatientAboutUsScreen', 'label' => 'من نحن (عرض)', 'url' => '/mobile/about-us', 'status' => 'completed', 'icon' => 'info'],
            ]
        ],
        [
            'id' => 'sec_clinical',
            'title' => 'القسم 3: الملف الطبي والتحاليل',
            'icon' => 'clinical_notes',
            'color' => 'indigo',
            'completed' => 7,
            'total' => 7,
            'isOpen' => str_contains($currentUrl, 'profile'),
            'screens' => [
                ['name' => '01_PatientProfileMedicalHistory', 'label' => 'الملف الطبي والتاريخ المرضي', 'url' => '/mobile/profile', 'status' => 'completed', 'icon' => 'badge'],
                ['name' => '02_PrescriptionsArchiveScreen', 'label' => 'الروشتات وصرف الأدوية', 'url' => '/mobile/profile/prescriptions', 'status' => 'completed', 'icon' => 'prescriptions'],
                ['name' => '03_LabRadiologyReportsScreen', 'label' => 'التحاليل والأشعة الطبية', 'url' => '/mobile/profile/lab-reports', 'status' => 'completed', 'icon' => 'science'],
                ['name' => '04_BloodPressureTrackerScreen', 'label' => 'متابعة قياس الضغط والنبض', 'url' => '/mobile/profile/blood-pressure', 'status' => 'completed', 'icon' => 'vital_signs'],
                ['name' => '05_DietNutritionGuideScreen', 'label' => 'إرشادات التغذية والحمية', 'url' => '/mobile/profile/diet-instructions', 'status' => 'completed', 'icon' => 'nutrition'],
                ['name' => '06_AllergiesChronicDiseases', 'label' => 'سجل الحساسية والأمراض المزمنة', 'url' => '/mobile/profile/medical-history', 'status' => 'completed', 'icon' => 'coronavirus'],
                ['name' => '08_MedicationRefillRequest', 'label' => 'طلب إعادة تكرار الروشتة', 'url' => '/mobile/profile/refill-request', 'status' => 'completed', 'icon' => 'medication'],
            ]
        ],
        [
            'id' => 'sec_telehealth',
            'title' => 'القسم 4: الاستشارات والمحادثة',
            'icon' => 'forum',
            'color' => 'purple',
            'completed' => 5,
            'total' => 5,
            'isOpen' => str_contains($currentUrl, 'telehealth'),
            'screens' => [
                ['name' => '01_LiveChatWithDoctorScreen', 'label' => 'المحادثة الطبية الفورية', 'url' => '/mobile/telehealth/chat', 'status' => 'completed', 'icon' => 'chat'],
                ['name' => '02_VideoConsultationScreen', 'label' => 'مكالمة الفيديو مع الطبيب', 'url' => '/mobile/telehealth/video-call', 'status' => 'completed', 'icon' => 'videocam'],
                ['name' => '03_AudioConsultationCallScreen', 'label' => 'المكالمة الصوتية الطبية', 'url' => '/mobile/telehealth/audio-call', 'status' => 'completed', 'icon' => 'call'],
                ['name' => '04_DoctorQAScreen', 'label' => 'بنك الأسئلة الشائعة واستشر الطبيب', 'url' => '/mobile/telehealth/qa', 'status' => 'completed', 'icon' => 'quiz'],
                ['name' => '05_TelehealthPreCallCheck', 'label' => 'فحص الكاميرا والمايك قبل المكالمة', 'url' => '/mobile/telehealth/pre-call-check', 'status' => 'completed', 'icon' => 'settings_voice'],
            ]
        ],
        [
            'id' => 'sec_store',
            'title' => 'القسم 5: متجر العيادة والمستلزمات',
            'icon' => 'shopping_bag',
            'color' => 'amber',
            'completed' => 6,
            'total' => 6,
            'isOpen' => str_contains($currentUrl, 'store'),
            'screens' => [
                ['name' => '01_ClinicStoreCatalogScreen', 'label' => 'كتالوج متجر مستلزمات العيادة', 'url' => '/mobile/store', 'status' => 'completed', 'icon' => 'storefront'],
                ['name' => '02_ProductDetailsScreen', 'label' => 'تفاصيل المنتج وتوصية الطبيب', 'url' => '/mobile/store/product', 'status' => 'completed', 'icon' => 'inventory_2'],
                ['name' => '03_StoreCartCheckoutScreen', 'label' => 'سلة المشتريات وإتمام الطلب', 'url' => '/mobile/store/cart', 'status' => 'completed', 'icon' => 'shopping_cart'],
                ['name' => '04_StoreOrderTrackingScreen', 'label' => 'تتبع توصيل وشحن الطلب', 'url' => '/mobile/store/order-tracking', 'status' => 'completed', 'icon' => 'local_shipping'],
                ['name' => '05_StoreOrdersHistoryScreen', 'label' => 'سجل طلباتي السابقة', 'url' => '/mobile/store/orders-history', 'status' => 'completed', 'icon' => 'receipt_long'],
                ['name' => '06_StoreReviewsWishlistScreen', 'label' => 'قائمة الرغبات وتقييمات المنتجات', 'url' => '/mobile/store/wishlist-reviews', 'status' => 'completed', 'icon' => 'favorite'],
            ]
        ],
        [
            'id' => 'sec_admin',
            'title' => 'القسم 6: لوحة تحكم الطبيب (Doctor Hub)',
            'icon' => 'admin_panel_settings',
            'color' => 'blue',
            'completed' => 27,
            'total' => 27,
            'isOpen' => str_contains($currentUrl, 'doctor-admin'),
            'screens' => array_values(array_filter([
                ['name' => '01_DoctorAdminHubDashboard', 'label' => 'لوحة تحكم الطبيب الرئيسية', 'url' => '/mobile/doctor-admin/dashboard', 'status' => 'completed', 'icon' => 'dashboard'],
                ['name' => '02_DoctorClinicSettings', 'label' => 'التحكم وإعدادات العيادة', 'url' => '/mobile/doctor-admin/settings', 'status' => 'completed', 'icon' => 'tune'],
                ['name' => '04_DoctorChatInbox', 'label' => $isPediatricSidebar ? 'استشارات الشات الطبي للأمهات' : 'استشارات الشات الطبي والمراجعين', 'url' => '/mobile/doctor-admin/chat-inbox', 'status' => 'completed', 'icon' => 'chat'],
                ['name' => '05_DoctorVideoCalls', 'label' => 'استشارات الفيديو كول', 'url' => '/mobile/doctor-admin/video-calls', 'status' => 'completed', 'icon' => 'video_call'],
                ['name' => '08_DoctorQAManagementScreen', 'label' => $isPediatricSidebar ? 'بنك الأسئلة واستشارات الأمهات' : 'بنك الأسئلة واستشارات الطبية', 'url' => '/mobile/doctor-admin/qa-management', 'status' => 'completed', 'icon' => 'quiz'],
                ['name' => '13_StaffManagementScreen', 'label' => 'إدارة الطاقم والموظفين', 'url' => '/mobile/doctor-admin/staff', 'status' => 'completed', 'icon' => 'group'],
                ['name' => '14_ClinicBranchesSchedule', 'label' => 'إدارة الفروع ومواعيد العمل', 'url' => '/mobile/doctor-admin/schedules', 'status' => 'completed', 'icon' => 'apartment'],
                ['name' => '14b_DoctorPendingApprovals', 'label' => 'اعتمادات الحجوزات المعلقة', 'url' => '/mobile/doctor-admin/pending-approvals', 'status' => 'completed', 'icon' => 'pending_actions'],
                ['name' => '14c_DoctorFutureCalendar', 'label' => 'رزنامة مواعيد العيادة المستقبلية', 'url' => '/mobile/doctor-admin/calendar', 'status' => 'completed', 'icon' => 'calendar_month'],
                ['name' => '15_ClinicServicesPricing', 'label' => 'إدارة الخدمات والأسعار والباقات', 'url' => '/mobile/doctor-admin/services-pricing', 'status' => 'completed', 'icon' => 'sell'],
                ['name' => '15b_DoctorServiceCategoriesScreen', 'label' => 'تصنيفات الخدمات', 'url' => '/mobile/doctor-admin/service-categories', 'status' => 'completed', 'icon' => 'category'],
                ['name' => '16_AppFeaturesToggleScreen', 'label' => 'التحكم في تفعيل ميزات التطبيق', 'url' => '/mobile/doctor-admin/features-toggle', 'status' => 'completed', 'icon' => 'toggle_on'],
                ['name' => '17_AppBrandingCustomizerScreen', 'label' => 'تخصيص هوية وألوان التطبيق', 'url' => '/mobile/doctor-admin/branding', 'status' => 'completed', 'icon' => 'palette'],
                ['name' => '17b_ClinicVideoCategoriesScreen', 'label' => 'تصنيفات الفيديوهات', 'url' => '/mobile/doctor-admin/video-categories', 'status' => 'completed', 'icon' => 'category'],
                ['name' => '18_ClinicStoriesContentManager', 'label' => 'محتوى التطبيق وفيديوهات العيادة', 'url' => '/mobile/doctor-admin/videos-upload', 'status' => 'completed', 'icon' => 'smart_display'],
                ['name' => '18b_DoctorStoriesScreen', 'label' => 'الحالات والفيديوهات القصيرة', 'url' => '/mobile/doctor-admin/stories', 'status' => 'completed', 'icon' => 'amp_stories'],
                ['name' => '19_ClinicFinanceRevenueReports', 'label' => 'التقارير المالية والخزينة', 'url' => '/mobile/doctor-admin/finance', 'status' => 'completed', 'icon' => 'attach_money'],
                ['name' => '20_DoctorBroadcastNotifications', 'label' => 'إرسال الإشعارات الجماعية', 'url' => '/mobile/doctor-admin/broadcast', 'status' => 'completed', 'icon' => 'campaign'],
                ['name' => '21_DoctorPromoCouponsScreen', 'label' => 'إدارة كوبونات الخصم والعروض', 'url' => '/mobile/doctor-admin/coupons', 'status' => 'completed', 'icon' => 'redeem'],
                ['name' => '22_DoctorStoreProductsManager', 'label' => 'إدارة منتجات ومخزون المتجر', 'url' => '/mobile/doctor-admin/store-products', 'status' => 'completed', 'icon' => 'category'],
                ['name' => '25_RolesAndPermissionsScreen', 'label' => 'الأدوار والصلاحيات', 'url' => '/mobile/doctor-admin/roles', 'status' => 'completed', 'icon' => 'admin_panel_settings'],
                ['name' => '26_ClinicSubscriptionAndPlansScreen', 'label' => 'باقتي والاشتراكات بالمنصة', 'url' => '/mobile/doctor-admin/subscription', 'status' => 'completed', 'icon' => 'workspace_premium'],
                ['name' => '27_DoctorTermsAndConditionsScreen', 'label' => 'الشروط والأحكام', 'url' => '/mobile/doctor-admin/terms', 'status' => 'completed', 'icon' => 'gavel'],
                ['name' => '28_DoctorRefundPolicyScreen', 'label' => 'سياسة الاسترداد', 'url' => '/mobile/doctor-admin/refund-policy', 'status' => 'completed', 'icon' => 'currency_exchange'],
                ['name' => '29_DoctorPrivacyPolicyScreen', 'label' => 'سياسة الخصوصية', 'url' => '/mobile/doctor-admin/privacy-policy', 'status' => 'completed', 'icon' => 'privacy_tip'],
                ['name' => '30_DoctorContactUsScreen', 'label' => 'تواصل معنا (Contact Us)', 'url' => '/mobile/doctor-admin/contact-us', 'status' => 'completed', 'icon' => 'contact_support'],
                ['name' => '31_DoctorAboutUsScreen', 'label' => 'من نحن (About Us)', 'url' => '/mobile/doctor-admin/about-us', 'status' => 'completed', 'icon' => 'info'],
            ])),
        ],
    ];

    // The clinic store is on hold for everyone (config dlinic.store_enabled).
    if (! config('dlinic.store_enabled')) {
        $sections = array_values(array_filter($sections, fn ($s) => ($s['id'] ?? '') !== 'sec_store'));
        foreach ($sections as &$sec) {
            $sec['screens'] = array_filter($sec['screens'], fn ($s) => ! $s || ! preg_match('#^/mobile/(store|doctor-admin/store-)#', $s['url'] ?? ''));
        }
        unset($sec);
    }

    foreach ($sections as &$sec) {
        $sec['screens'] = array_values(array_filter($sec['screens']));
        $sec['total'] = count($sec['screens']);
        $sec['completed'] = count(array_filter($sec['screens'], fn($s) => ($s['status'] ?? '') === 'completed'));
    }
    unset($sec);

    $totalCompleted = array_sum(array_column($sections, 'completed'));
    $totalAll = array_sum(array_column($sections, 'total'));
    $percent = $totalAll > 0 ? (int) round(($totalCompleted / $totalAll) * 100) : 100;
@endphp

    <!-- 🌟 Desktop Sidebar Container Beside Simulator -->
<aside id="desktop-screens-sidebar"
       class="hidden lg:flex flex-col w-[350px] h-[880px] bg-slate-900/95 text-slate-100 border border-slate-800 rounded-[36px] shadow-2xl p-4 overflow-hidden flex-shrink-0 space-y-3 backdrop-blur-xl select-none text-right">

    <!-- 🔹 1. رأس القائمة: العنوان وشريط الإنجاز -->
    <div class="space-y-3 pb-3 border-b border-slate-800/80 flex-shrink-0">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-2xl bg-clinic-primary text-white flex items-center justify-center shadow-lg shadow-clinic-primary/25">
                    <span class="material-symbols-outlined text-[20px]">account_tree</span>
                </div>
                <div class="text-right">
                    <h2 class="text-sm font-black text-white tracking-tight">دليل شاشات العيادة</h2>
                    <span class="text-[10px] text-slate-400">التنقل السريع بين الشاشات المعتمدة</span>
                </div>
            </div>

            <a href="http://localhost:6006" target="_blank" title="فتح Storybook في نافذة منفصلة"
               class="w-8 h-8 rounded-full bg-slate-800 hover:bg-pink-600 text-slate-300 hover:text-white flex items-center justify-center transition-all shadow-xs active:scale-90">
                <span class="material-symbols-outlined text-[16px]">auto_stories</span>
            </a>
        </div>

        <!-- شريط تقدم الإنجاز العام -->
        <div class="bg-slate-800/60 p-2.5 rounded-2xl border border-slate-700/50 space-y-1.5">
            <div class="flex items-center justify-between text-[11px] font-bold">
                <span class="text-slate-300 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>الشاشات المعتمدة</span>
                </span>
                <span class="text-clinic-primary font-mono font-black">{{ $totalCompleted }} / {{ $totalAll }} ({{ $percent }}%)</span>
            </div>
            <div class="w-full h-2 rounded-full bg-slate-950 overflow-hidden p-0.5 border border-slate-800">
                <div class="h-full bg-gradient-to-l from-clinic-primary to-emerald-400 rounded-full transition-all duration-500"
                     style="width: {{ $percent }}%"></div>
            </div>
        </div>

        <!-- حقل البحث السريع داخل الشاشات -->
        <div class="relative">
            <span class="material-symbols-outlined absolute right-3 top-1/2 -translate-y-1/2 text-[16px] text-slate-400 pointer-events-none">search</span>
            <input type="text"
                   id="desktop-screens-search"
                   placeholder="بحث في أقسام وشاشات المشروع..."
                   class="w-full pr-9 pl-3 py-2 bg-slate-950/80 border border-slate-800 rounded-xl text-xs text-slate-200 placeholder:text-slate-500 focus:outline-hidden focus:border-clinic-primary transition-colors text-right"/>
        </div>
    </div>

    <!-- 🔹 2. القائمة الرئيسية للأقسام بنظام الـ Dropdown Accordion -->
    <div class="flex-1 overflow-y-auto space-y-2.5 pr-1 pl-0.5 text-right font-medium hide-scrollbar" id="desktop-screens-container">

        @foreach ($sections as $section)
            <div class="desktop-section-group bg-slate-950/60 border border-slate-800 rounded-2xl overflow-hidden transition-all"
                 data-section-id="{{ $section['id'] }}">
                <!-- زر الأكورديون (Dropdown Toggle Header) -->
                <button type="button"
                        class="desktop-section-btn w-full p-2.5 flex items-center justify-between hover:bg-slate-800/40 transition-colors cursor-pointer text-right">
                    <div class="flex items-center gap-2 min-w-0">
                        <div class="w-7 h-7 rounded-lg bg-slate-800 text-clinic-primary flex items-center justify-center shrink-0 border border-slate-700">
                            <span class="material-symbols-outlined text-[15px]">{{ $section['icon'] }}</span>
                        </div>
                        <div class="min-w-0">
                            <h3 class="text-xs font-black text-slate-200 truncate">{{ $section['title'] }}</h3>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="text-[9px] font-bold text-slate-400">{{ $section['completed'] }} من {{ $section['total'] }} شاشة</span>
                                @if ($section['completed'] === $section['total'])
                                    <span
                                        class="px-1.5 py-0.2 rounded-full bg-emerald-500/15 text-emerald-400 text-[8px] font-black border border-emerald-500/20">معتمد 100%</span>
                                @elseif ($section['completed'] > 0)
                                    <span class="px-1.5 py-0.2 rounded-full bg-blue-500/15 text-clinic-primary text-[8px] font-black border border-blue-500/20">قيد الإنجاز</span>
                                @else
                                    <span class="px-1.5 py-0.2 rounded-full bg-slate-700/30 text-slate-400 text-[8px] font-bold">قيد الانتظار</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <span
                        class="material-symbols-outlined text-[16px] text-slate-400 transition-transform duration-200 desktop-section-chevron {{ $section['isOpen'] ? 'rotate-180' : '' }}">expand_more</span>
                </button>

                <!-- محتوى الشاشات للقسم (Dropdown Content) -->
                <div class="desktop-section-content {{ $section['isOpen'] ? '' : 'hidden' }} border-t border-slate-800/70 p-2 space-y-1 bg-slate-900/60">
                    @foreach ($section['screens'] as $screen)
                        @if (($screen['status'] ?? '') !== 'deferred')
                        @php
                            $screenClean = trim($screen['url'], '/');
                            $currentPath = trim(request()->path(), '/');
                            $isCurrent = ($screen['url'] !== '#' && (
                                $currentPath === $screenClean ||
                                (str_contains($screenClean, 'product') && str_starts_with($currentPath, 'mobile/store/product'))
                            ));
                            $isCompleted = $screen['status'] === 'completed';
                        @endphp

                        @php
                            $targetUrl = $screen['url'];
                            if ($targetUrl !== '#' && $isSimulatorActive && !str_contains($targetUrl, 'simulator=')) {
                                $separator = str_contains($targetUrl, '?') ? '&' : '?';
                                $targetUrl .= $separator . 'simulator=1';
                            }
                        @endphp

                        <a href="{{ $targetUrl }}"
                           class="desktop-screen-item flex items-center justify-between p-2 rounded-xl {{ $isCurrent ? 'bg-clinic-primary text-white shadow-md font-black' : 'bg-slate-950/40 hover:bg-slate-800 text-slate-300 hover:text-white border border-slate-800/60 hover:border-clinic-primary/40' }} transition-all group cursor-pointer"
                           data-screen-name="{{ $screen['name'] }} {{ $screen['label'] }}">
                            <div class="flex items-center gap-2 min-w-0">
                                <span
                                    class="material-symbols-outlined text-[14px] {{ $isCurrent ? 'text-white' : 'text-clinic-primary group-hover:scale-110' }} transition-transform shrink-0">{{ $screen['icon'] }}</span>
                                <div class="min-w-0 text-right">
                                    <span
                                        class="text-xs truncate block {{ $isCurrent ? 'font-black text-white' : 'font-bold text-slate-200' }}">{{ $screen['label'] }}</span>
                                    <span
                                        class="text-[9px] {{ $isCurrent ? 'text-white/80' : 'text-slate-500' }} block truncate font-mono">{{ $screen['name'] }}</span>
                                </div>
                            </div>
                            <div class="flex items-center gap-1 shrink-0">
                                @if ($isCurrent)
                                    <span class="px-1.5 py-0.2 rounded-full bg-white/20 text-white text-[8px] font-black flex items-center gap-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                        <span>الحالية</span>
                                    </span>
                                @elseif ($isCompleted)
                                    <span
                                        class="px-1.5 py-0.2 rounded-full bg-emerald-500/15 text-emerald-400 border border-emerald-500/20 text-[8px] font-black">
                                        معتمد
                                    </span>
                                @else
                                    <span class="px-1.5 py-0.2 rounded-full bg-amber-500/15 text-amber-300/90 border border-amber-500/20 text-[8px] font-bold">
                                        قيد التنفيذ
                                    </span>
                                @endif
                                <span
                                    class="material-symbols-outlined text-[13px] {{ $isCurrent ? 'text-white' : 'text-slate-500 group-hover:text-clinic-primary' }}">arrow_back</span>
                            </div>
                        </a>
                        @endif
                    @endforeach
                </div>
            </div>
        @endforeach

    </div>

    <!-- 🔹 3. أسفل السايدبار: أزرار تحكم سريعة -->
    <div class="pt-2 border-t border-slate-800/80 flex items-center justify-between gap-2 flex-shrink-0 text-xs font-bold">
        <a href="http://localhost:6006" target="_blank"
           class="flex-1 py-2 px-3 rounded-xl bg-gradient-to-r from-pink-600 to-rose-600 hover:from-pink-700 hover:to-rose-700 text-white flex items-center justify-center gap-1.5 shadow-sm transition-all active:scale-98">
            <span class="material-symbols-outlined text-[14px]">auto_stories</span>
            <span>فتح Storybook التفاعلي (6006)</span>
        </a>
        <a href="{{ $isSimulatorActive ? '/mobile/home?simulator=1' : '/mobile/home' }}" title="العودة للرئيسية"
           class="py-2 px-3 rounded-xl bg-slate-800 hover:bg-clinic-primary hover:text-white text-slate-300 border border-slate-700 transition-all active:scale-98">
            <span class="material-symbols-outlined text-[15px]">home</span>
        </a>
    </div>

</aside>
