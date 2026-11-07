# 📱 خارطة طريق وخطة تنفيذ شاشات الموبايل (Front-End Master Roadmap)
> **المرجع البصري والتنفيذي المعتمد**: المعاينة الحية وشريط المحاكي الجانبي (`desktop-screens-sidebar.blade.php`)
> **المعايير المعمارية**: Atomic Blade Components + Cairo Typography + RTL Native + Tailwind CSS + Scoped Guards & Auth

---

## 🧭 ملخص إحصائيات النظام المحدث (Single Source of Truth)
- **إجمالي الشاشات المنفذة والمختبرة**: 72 شاشة تفاعلية
- **الأقسام الرسمية المعتمدة**: 7 أقسام متناسقة (من المرحلة 0 إلى القسم 6)
- **نسبة الإنجاز الإجمالية**: 100% (72 / 72 شاشة مكتملة)
- **حالة الأمان والحماية**: محكومة بصلاحيات الموظف/الطبيب (`EnsureDoctorAdminAccess`) مع تسجيل أنشطة وتدقيق سريري كامل (`ActivityLog`).

---

## 📌 الفهرس العام للأقسام والمراحل

0. [المرحلة 0: 🎨 نظام التصميم ومكتبة المكونات (UI Kit & Foundation)](#المرحلة-0--نظام-التصميم-ومكتبة-المكونات-ui-kit--foundation) (2 شاشات)
1. [القسم 1: 🏥 شاشات التهيئة وبوابة الدخول (Onboarding & Auth)](#القسم-1--شاشات-التهيئة-وبوابة-الدخول-onboarding--auth) (12 شاشة)
2. [القسم 2: 📱 رحلة المريض والحجز (Patient Core & Booking)](#القسم-2--رحلة-المريض-والحجز-patient-core--booking) (14 شاشة)
3. [القسم 3: 🩺 الملف الطبي والتحاليل والمتابعة (Clinical & Medical Records)](#القسم-3--الملف-الطبي-والتحاليل-والمتابعة-clinical--medical-records) (9 شاشات)
4. [القسم 4: 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)](#القسم-4--الاستشارات-والتطبيب-عن-بعد-telehealth--chat) (5 شاشات)
5. [القسم 5: 🛍️ متجر العيادة والمستلزمات الطبية (Clinic Medical Store)](#القسم-5--متجر-العيادة-والمستلزمات-الطبية-clinic-medical-store) (6 شاشات)
6. [القسم 6: 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Hub)](#القسم-6--لوحة-تحكم-وإدارة-الطبيب-الشاملة-doctor-admin-hub) (24 شاشة)

---

### المرحلة 0: 🎨 نظام التصميم ومكتبة المكونات (UI Kit & Foundation)
*الحالة: مكتمل بنسبة 100%*

- [x] **00_MobileUiKitShowcase (مكتبة المكونات الموحدة)**
  - View: `resources/views/mobile/ui-kit.blade.php`
  - Route: `/mobile/ui-kit`
- [x] **00_DesignSystemFoundation (دليل الأساسيات والألوان)**
  - View: `resources/views/mobile/foundation.blade.php`
  - Route: `/mobile/foundation`

---

### القسم 1: 🏥 شاشات التهيئة وبوابة الدخول (Onboarding & Auth)
*الحالة: مكتمل بنسبة 100% (12 شاشة)*

- [x] **01_OnboardingWelcomeScreen (شاشة الترحيب والبداية)**
  - View: `resources/views/mobile/onboarding/welcome.blade.php`
  - Route: `/mobile/onboarding`
- [x] **02_LoginScreen (تسجيل الدخول بالهاتف)**
  - View: `resources/views/mobile/auth/login.blade.php`
  - Route: `/mobile/login`
- [x] **03_RegisterScreen (إنشاء حساب مريض جديد)**
  - View: `resources/views/mobile/auth/register.blade.php`
  - Route: `/mobile/register`
- [x] **04_LoginOtpScreen (التحقق برمز OTP)**
  - View: `resources/views/mobile/auth/login-otp.blade.php`
  - Route: `/mobile/login-otp`
- [x] **05_CompleteMedicalProfileScreen (استكمال الملف الطبي المبدئي)**
  - View: `resources/views/mobile/auth/complete-profile.blade.php`
  - Route: `/mobile/complete-profile`
- [x] **06_ForgotPasswordScreen (استعادة كلمة السر)**
  - View: `resources/views/mobile/auth/forgot-password.blade.php`
  - Route: `/mobile/forgot-password`
- [x] **07_NewPasswordScreen (تعيين كلمة السر الجديدة)**
  - View: `resources/views/mobile/auth/new-password.blade.php`
  - Route: `/mobile/new-password`
- [x] **08_ActiveDoctorScreen (طبيبك الحالي - دخول / تغيير)**
  - View: `resources/views/mobile/gateway/active-doctor.blade.php`
  - Route: `/mobile/active-doctor`
- [x] **09_ChooseDoctorGatewayScreen (تغيير واختيار الأطباء)**
  - View: `resources/views/mobile/gateway/choose-doctor.blade.php`
  - Route: `/mobile/choose-doctor`
- [x] **10_WorkspaceSelectorScreen (شاشة العيادات المضافة)**
  - View: `resources/views/mobile/workspace/selector.blade.php`
  - Route: `/mobile/workspaces`
- [x] **11_ScanWorkspaceQrScreen (مسح QR كود العيادة)**
  - View: `resources/views/mobile/workspace/scan-qr.blade.php`
  - Route: `/mobile/scan-qr`
- [x] **12_AuthWelcomeScreen (بوابة الدخول البديلة)**
  - View: `resources/views/mobile/auth/welcome.blade.php`
  - Route: `/mobile/auth-welcome`

---

### القسم 2: 📱 رحلة المريض والحجز (Patient Core & Booking)
*الحالة: مكتمل بنسبة 100% (14 شاشة)*

- [x] **01_HomeScreen (الصفحة الرئيسية للعيادة)**
  - View: `resources/views/mobile/home.blade.php`
  - Route: `/mobile/home`
- [x] **02_ClinicServicesScreen (دليل الخدمات والأسعار)**
  - View: `resources/views/mobile/booking/services.blade.php`
  - Route: `/mobile/services`
- [x] **03_DoctorProfileBranchesScreen (بروفايل الطبيب والفروع)**
  - View: `resources/views/mobile/doctor/profile.blade.php`
  - Route: `/mobile/doctor-profile`
- [x] **04_BookingScreen (حجز كشف وموعد بالعيادة)**
  - View: `resources/views/mobile/booking/index.blade.php`
  - Route: `/mobile/booking`
- [x] **05_DoctorCertificatesAwardsScreen (الشهادات والاعتمادات الطبية)**
  - View: `resources/views/mobile/booking/doctor-certificates.blade.php`
  - Route: `/mobile/booking/doctor-certificates`
- [x] **06_DoctorStoryVideoScreen (استوري وفيديوهات الطبيب)**
  - View: `resources/views/mobile/booking/doctor-stories.blade.php`
  - Route: `/mobile/booking/doctor-stories`
- [x] **07_HomeVisitBookingScreen (طلب الكشف المنزلي)**
  - View: `resources/views/mobile/booking/home-visit.blade.php`
  - Route: `/mobile/booking/home-visit`
- [x] **08_BookingPaymentScreen (سداد وحجز الكشف أونلاين)**
  - View: `resources/views/mobile/booking/payment.blade.php`
  - Route: `/mobile/booking/payment`
- [x] **09_BookingSuccessScreen (تأكيد الحجز وتذكرة الكشف)**
  - View: `resources/views/mobile/booking/success.blade.php`
  - Route: `/mobile/booking/success`
- [x] **10_AppointmentDetailsScreen (تذكرة الكشف والباركود QR)**
  - View: `resources/views/mobile/booking/appointment-details.blade.php`
  - Route: `/mobile/booking/appointment-details`
- [x] **11_MyAppointmentsScreen (قائمة مواعيدي وتاريخ الكشوفات)**
  - View: `resources/views/mobile/booking/my-appointments.blade.php`
  - Route: `/mobile/appointments`
- [x] **12_RealtimeQueueTrackerScreen (متابعة طابور العيادة اللحظي)**
  - View: `resources/views/mobile/booking/queue-tracker.blade.php`
  - Route: `/mobile/booking/queue-tracker`
- [x] **13_WaitlistScreen (قائمة الانتظار الذكية)**
  - View: `resources/views/mobile/booking/waitlist.blade.php`
  - Route: `/mobile/booking/waitlist`
- [x] **14_RescheduleCancelAppointment (تعديل أو إلغاء الموعد)**
  - View: `resources/views/mobile/booking/reschedule-cancel.blade.php`
  - Route: `/mobile/booking/reschedule-cancel`

---

### القسم 3: 🩺 الملف الطبي والتحاليل والمتابعة (Clinical & Medical Records)
*الحالة: مكتمل بنسبة 100% (9 شاشات)*

- [x] **01_PatientProfileMedicalHistory (الملف الطبي والتاريخ المرضي)**
  - View: `resources/views/mobile/profile/index.blade.php`
  - Route: `/mobile/profile`
- [x] **02_PrescriptionsArchiveScreen (الروشتات وصرف الأدوية)**
  - View: `resources/views/mobile/profile/prescriptions.blade.php`
  - Route: `/mobile/profile/prescriptions`
- [x] **03_LabRadiologyReportsScreen (التحاليل والأشعة الطبية)**
  - View: `resources/views/mobile/profile/lab-reports.blade.php`
  - Route: `/mobile/profile/lab-reports`
- [x] **04_BloodPressureTrackerScreen (متابعة قياس الضغط والنبض)**
  - View: `resources/views/mobile/profile/blood-pressure.blade.php`
  - Route: `/mobile/profile/blood-pressure`
- [x] **05_DietNutritionGuideScreen (إرشادات التغذية والحمية)**
  - View: `resources/views/mobile/profile/diet-instructions.blade.php`
  - Route: `/mobile/profile/diet-instructions`
- [x] **06_AllergiesChronicDiseases (سجل الحساسية والأمراض المزمنة)**
  - View: `resources/views/mobile/profile/medical-history.blade.php`
  - Route: `/mobile/profile/medical-history`
- [x] **07_FamilyMembersHealthScreen (ملفات أفراد العائلة)**
  - View: `resources/views/mobile/profile/family-members.blade.php`
  - Route: `/mobile/profile/family-members`
- [x] **08_MedicationRefillRequest (طلب إعادة تكرار الروشتة)**
  - View: `resources/views/mobile/profile/refill-request.blade.php`
  - Route: `/mobile/profile/refill-request`
- [x] **09_EmergencySOSTriageScreen (طوارئ القلب والدعم العاجل)**
  - View: `resources/views/mobile/profile/emergency-sos.blade.php`
  - Route: `/mobile/profile/emergency-sos`

---

### القسم 4: 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)
*الحالة: مكتمل بنسبة 100% (5 شاشات)*

- [x] **01_LiveChatWithDoctorScreen (المحادثة الطبية الفورية)**
  - View: `resources/views/mobile/telehealth/chat.blade.php`
  - Route: `/mobile/telehealth/chat`
- [x] **02_VideoConsultationScreen (مكالمة الفيديو مع الطبيب)**
  - View: `resources/views/mobile/telehealth/video-call.blade.php`
  - Route: `/mobile/telehealth/video-call`
- [x] **03_AudioConsultationCallScreen (المكالمة الصوتية الطبية)**
  - View: `resources/views/mobile/telehealth/audio-call.blade.php`
  - Route: `/mobile/telehealth/audio-call`
- [x] **04_DoctorQAScreen (بنك الأسئلة الشائعة واستشر الطبيب)**
  - View: `resources/views/mobile/telehealth/qa.blade.php`
  - Route: `/mobile/telehealth/qa`
- [x] **05_TelehealthPreCallCheck (فحص الكاميرا والمايك قبل المكالمة)**
  - View: `resources/views/mobile/telehealth/pre-call-check.blade.php`
  - Route: `/mobile/telehealth/pre-call-check`

---

### القسم 5: 🛍️ متجر العيادة والمستلزمات الطبية (Clinic Medical Store)
*الحالة: مكتمل بنسبة 100% (6 شاشات)*

- [x] **01_ClinicStoreCatalogScreen (كتالوج متجر مستلزمات العيادة)**
  - View: `resources/views/mobile/store/index.blade.php`
  - Route: `/mobile/store`
- [x] **02_ProductDetailsScreen (تفاصيل المنتج وتوصية الطبيب)**
  - View: `resources/views/mobile/store/product.blade.php`
  - Route: `/mobile/store/product/101`
- [x] **03_StoreCartCheckoutScreen (سلة المشتريات وإتمام الطلب)**
  - View: `resources/views/mobile/store/cart.blade.php`
  - Route: `/mobile/store/cart`
- [x] **04_StoreOrderTrackingScreen (تتبع توصيل وشحن الطلب)**
  - View: `resources/views/mobile/store/order-tracking.blade.php`
  - Route: `/mobile/store/order-tracking`
- [x] **05_StoreOrdersHistoryScreen (سجل طلباتي السابقة)**
  - View: `resources/views/mobile/store/orders-history.blade.php`
  - Route: `/mobile/store/orders-history`
- [x] **06_StoreReviewsWishlistScreen (قائمة الرغبات وتقييمات المنتجات)**
  - View: `resources/views/mobile/store/wishlist-reviews.blade.php`
  - Route: `/mobile/store/wishlist-reviews`

---

### القسم 6: 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Hub)
*الحالة: مكتمل بنسبة 100% وجاهز للتشغيل السريري والإداري الفعلي (24 شاشة)*
*حماية المسار: `EnsureDoctorAdminAccess` + عزل العيادة الحالية ومطابقة الطبيب + تسجيل تدقيق فوري `ActivityLog`*

- [x] **01_DoctorAdminHubDashboard (لوحة تحكم الطبيب الرئيسية ومؤشرات الطابور الحية)**
  - View: `resources/views/mobile/doctor-admin/dashboard.blade.php`
  - Route: `/mobile/doctor-admin/dashboard`
- [x] **02_DoctorClinicSettings (التحكم وإعدادات العيادة)**
  - View: `resources/views/mobile/doctor-admin/settings.blade.php`
  - Route: `/mobile/doctor-admin/settings`
- [x] **03_DoctorPatientsDirectory (سجل وملفات الأطفال والمرضى مع حفظ مريض جديد)**
  - View: `resources/views/mobile/doctor-admin/patients.blade.php`
  - Route: `/mobile/doctor-admin/patients`
  - Mutation API: `POST /mobile/doctor-admin/patients`
- [x] **04_DoctorChatInbox (استشارات الشات الطبي للأمهات مع معالجة آمنة ضد XSS)**
  - View: `resources/views/mobile/doctor-admin/chat-inbox.blade.php`
  - Route: `/mobile/doctor-admin/chat-inbox`
  - Mutation API: `POST /mobile/doctor-admin/chat/send`
- [x] **05_DoctorVideoCalls (استشارات الفيديو كول مع روابط فحص وتحويل معتمدة)**
  - View: `resources/views/mobile/doctor-admin/video-calls.blade.php`
  - Route: `/mobile/doctor-admin/video-calls`
- [x] **06_DoctorRefillApprovals (طلبات إعادة صرف الأدوية مع الموافقة والتعديل السريري)**
  - View: `resources/views/mobile/doctor-admin/refill-approvals.blade.php`
  - Route: `/mobile/doctor-admin/refill-approvals`
  - Mutation API: `POST /mobile/doctor-admin/refill-approvals/{id}/action`
- [x] **07_DoctorMedicalReportsCertificates (مُولّد التقارير الطبية والإجازات المدرسية)**
  - View: `resources/views/mobile/doctor-admin/medical-reports.blade.php`
  - Route: `/mobile/doctor-admin/medical-reports`
- [x] **08_DoctorQAManagementScreen (بنك الأسئلة واستشارات الأمهات مع إجابة فورية)**
  - View: `resources/views/mobile/doctor-admin/qa-management.blade.php`
  - Route: `/mobile/doctor-admin/qa-management`
  - Mutation API: `POST /mobile/doctor-admin/qa-management/{id}/reply`, `POST /mobile/doctor-admin/qa-management/faq`
- [x] **09_DoctorVaccinesColdChainTracker (سجل التطعيمات ومخزون الأمصال وإرسال تذكيرات)**
  - View: `resources/views/mobile/doctor-admin/vaccines-tracker.blade.php`
  - Route: `/mobile/doctor-admin/vaccines-tracker`
  - Mutation API: `POST /mobile/doctor-admin/vaccines-tracker/dose`, `POST /mobile/doctor-admin/vaccines-tracker/stock`, `POST /mobile/doctor-admin/vaccines-tracker/remind`
- [x] **10_DoctorRxBuilderScreen (الروشتة الإلكترونية الذكية وحاسبة الجرعات)**
  - View: `resources/views/mobile/doctor-admin/rx-builder.blade.php`
  - Route: `/mobile/doctor-admin/rx-builder`
- [x] **11_DoctorPrintableRxScreen (معاينة وطباعة الروشتة الرسمية A5)**
  - View: `resources/views/mobile/doctor-admin/printable-rx.blade.php`
  - Route: `/mobile/doctor-admin/printable-rx`
- [x] **12_DoctorMedicinesBankScreen (بنك الأدوية والجرعات الافتراضية مع إصلاح JavaScript)**
  - View: `resources/views/mobile/doctor-admin/medicines-bank.blade.php`
  - Route: `/mobile/doctor-admin/medicines-bank`
  - Mutation API: `POST /mobile/doctor-admin/medicines-bank`
- [x] **13_StaffManagementScreen (إدارة الطاقم وصلاحيات الموظفين)**
  - View: `resources/views/mobile/doctor-admin/staff.blade.php`
  - Route: `/mobile/doctor-admin/staff`
- [x] **14_ClinicBranchesSchedule (إدارة الفروع ومواعيد العمل والاستثناءات)**
  - View: `resources/views/mobile/doctor-admin/schedules.blade.php`
  - Route: `/mobile/doctor-admin/schedules`
- [x] **15_ClinicServicesPricing (إدارة الخدمات والأسعار والباقات الطبية)**
  - View: `resources/views/mobile/doctor-admin/services-pricing.blade.php`
  - Route: `/mobile/doctor-admin/services-pricing`
- [x] **15b_DoctorServiceCategories (تصنيفات الخدمات الطبية بالعيادة)**
  - View: `resources/views/mobile/doctor-admin/service-categories.blade.php`
  - Route: `/mobile/doctor-admin/service-categories`
  - Mutation API: `POST /api/v1/clinic-service-categories`, `PUT /api/v1/clinic-service-categories/{id}`, `DELETE /api/v1/clinic-service-categories/{id}`
  - Popups: نافذة منبثقة للإضافة والتعديل بحقل `name` فقط في جدول `categories` + نافذة منبثقة لتأكيد الحذف
  - Header: تمرير `X-Clinic-ID` و `Bearer Token` تلقائياً
- [x] **16_AppFeaturesToggleScreen (التحكم في تفعيل وتعطيل ميزات التطبيق وحفظها)**
  - View: `resources/views/mobile/doctor-admin/features-toggle.blade.php`
  - Route: `/mobile/doctor-admin/features-toggle`
  - Mutation API: `POST /mobile/doctor-admin/features-toggle`
- [x] **17_AppBrandingCustomizerScreen (تخصيص هوية وألوان وشعار التطبيق)**
  - View: `resources/views/mobile/doctor-admin/branding.blade.php`
  - Route: `/mobile/doctor-admin/branding`
  - Mutation API: `POST /mobile/doctor-admin/branding`
- [x] **17b_ClinicVideoCategoriesScreen (تصنيفات الفيديوهات للعيادة - عرض وإضافة وتعديل وحذف بـ Popups)**
  - View: `resources/views/mobile/doctor-admin/video-categories.blade.php`
  - Route: `/mobile/doctor-admin/video-categories`
  - Mutation API: `POST /api/v1/clinic-video-categories`, `PUT /api/v1/clinic-video-categories/{id}`, `DELETE /api/v1/clinic-video-categories/{id}`
- [x] **18_ClinicVideosContentManager (رفع ونشر فيديوهات العيادة القصيرة والتصنيفات)**
  - View: `resources/views/mobile/doctor-admin/videos-upload.blade.php`
  - Route: `/mobile/doctor-admin/videos-upload`
  - Mutation API: `POST /api/v1/clinic-videos`, `DELETE /api/v1/clinic-videos/{id}`
- [x] **18b_DoctorStoriesScreen (الحالات والفيديوهات القصيرة - WhatsApp Stories مدة 24 ساعة)**
  - View: `resources/views/mobile/doctor-admin/stories.blade.php`
  - Route: `/mobile/doctor-admin/stories`
  - Mutation API: `POST /api/v1/doctor/stories`, `DELETE /api/v1/doctor/stories/{id}`
- [x] **19_ClinicFinanceRevenueReports (التقارير المالية والخزينة والأرباح)**
  - View: `resources/views/mobile/doctor-admin/finance.blade.php`
  - Route: `/mobile/doctor-admin/finance`
- [x] **20_DoctorBroadcastNotifications (إرسال الإشعارات الجماعية والتنبيهات)**
  - View: `resources/views/mobile/doctor-admin/broadcast.blade.php`
  - Route: `/mobile/doctor-admin/broadcast`
  - Mutation API: `POST /mobile/doctor-admin/broadcast`
- [x] **21_DoctorPromoCouponsScreen (إدارة وإصدار وتفعيل كوبونات الخصم والعروض)**
  - View: `resources/views/mobile/doctor-admin/coupons.blade.php`
  - Route: `/mobile/doctor-admin/coupons`
  - Mutation API: `POST /mobile/doctor-admin/coupons`
- [x] **22_DoctorStoreProductsManager (إدارة منتجات ومخزون متجر العيادة)**
  - View: `resources/views/mobile/doctor-admin/store-products.blade.php`
  - Route: `/mobile/doctor-admin/store-products`
- [x] **25_RolesAndPermissionsScreen (الأدوار والصلاحيات وإدارة صلاحيات طاقم العيادة)**
  - View: `resources/views/mobile/doctor-admin/roles.blade.php`
  - Route: `/mobile/doctor-admin/roles`
  - Mutation API: `POST /api/v1/doctor/roles`, `PUT /api/v1/doctor/roles/{id}`, `DELETE /api/v1/doctor/roles/{id}`
