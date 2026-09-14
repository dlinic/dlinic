# 📱 خارطة طريق وخطة تنفيذ شاشات الموبايل (Front-End Master Roadmap)
> **المرجع البصري والتفاعلي المعتمد**: Storybook (`stories/` & `stories/doctor_admin/`) — الترتيب والهيكلة الرسمية المحدثة  
> **المعايير المعمارية**: Atomic Blade Components + Modular JS Services + RTL Cairo Typography + Tailwind CSS

---

## 🧭 ملخص إحصائيات النظام المحدث
- **إجمالي الشاشات في Storybook**: 82 شاشة تفاعلية
- **الأقسام والمراحل المعتمدة**: 10 أقسام مرتبة رقمياً (من 0 إلى 9)
- **المنهجية**: تنفيذ كل شاشة كـ (Blade View + Atomic Components + Modular JS Service + Route + Mock Data)

---

## 📌 الفهرس العام للأقسام والمراحل (Storybook Hierarchy)

0. [القسم 0: 🚀 التطبيق التفاعلي والأساسيات المشتركة (Foundation & Shell)](#القسم-0--التطبيق-التفاعلي-والأساسيات-المشتركة-foundation--shell)
1. [القسم 1: 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)](#القسم-1--الترحيب-والتهيئة-واختيار-العيادة-onboarding--setup)
2. [القسم 2: 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)](#القسم-2--رحلة-المريض-الرئيسية-والحجز-patient-core--booking)
3. [القسم 3: 🩺 السجلات والروشتات والمتابعة الطبية (Medical Records)](#القسم-3--السجلات-والروشتات-والمتابعة-الطبية-medical-records)
4. [القسم 4: 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)](#القسم-4--الاستشارات-والتطبيب-عن-بعد-telehealth--chat)
5. [القسم 5: 🛍️ متجر مستلزمات ومنتجات العيادة (Clinic Medical Store)](#القسم-5--متجر-مستلزمات-ومنتجات-العيادة-clinic-medical-store)
6. [القسم 6: 👤 الحساب الشخصي وإعدادات المريض (Profile & Settings)](#القسم-6--الحساب-الشخصي-وإعدادات-المريض-profile--settings)
7. [القسم 7: 👩‍⚕️ بوابة تشغيل واستقبال العيادة (Clinic Staff Operations)](#القسم-7--بوابة-تشغيل-واستقبال-العيادة-clinic-staff-operations)
8. [القسم 8: 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Portal)](#القسم-8--لوحة-تحكم-وإدارة-الطبيب-الشاملة-doctor-admin-portal)
9. [القسم 9: 🧱 المكونات الذرية (UI Atoms & Components)](#القسم-9--المكونات-الذرية-ui-atoms--components)

---

## 🏗️ تفصيل الشاشات والمهام وفق الترتيب الجديد لـ Storybook

---

### القسم 0: 🚀 التطبيق التفاعلي والأساسيات المشتركة (Foundation & Shell)
*حالة المرحلة: مكتملة بنسبة 100% ومختبرة*

- [x] **00_InteractiveApp (التطبيق التفاعلي الشامل وخريطة الشاشات)**
  - [x] إطار المحاكي وشريط الحالة وساعة النظام `x-mobile.layout`
  - [x] الهيدر الموحد والهيدر الداخلي `x-mobile.header` و `x-mobile.inner-header`
  - [x] شريط التنقل السفلي `x-mobile.bottom-nav` والقائمة الجانبية `x-mobile.side-drawer`
  - [x] محرك الثيم وتوكنز الألوان الموحدة `themeManager.js`
  - [x] نظام التنبيهات المنبثقة `toastManager.js`
  - [x] شاشة المعاينة والاختبار المباشر: `/foundation`

---

### القسم 1: 🏥 الترحيب والتهيئة واختيار العيادة (Onboarding & Setup)
*الهدف: شاشات البداية، مسح الكود، اختيار الطبيب، والمصادقة بالـ OTP*

- [x] **01_OnboardingWelcomeScreen (الترحيب ومميزات التطبيق)**
  - [x] View: `resources/views/mobile/onboarding/welcome.blade.php`
  - [x] Components: `hero-slide`, `dots-indicator`, `action-buttons`
  - [x] JS Service: `resources/js/mobile/pages/onboardingPage.js`
  - [x] Route: `/onboarding`
- [x] **02_ChooseDoctorGatewayScreen (بوابة اختيار الطبيب ومسح QR)**
  - [x] View: `resources/views/mobile/gateway/choose-doctor.blade.php`
  - [x] Components: `header`, `welcome-banner`, `doctor-card`, `scan-card`, `bottom-action`
  - [x] JS Service: `resources/js/mobile/pages/gatewayPage.js`
  - [x] Route: `/mobile/choose-doctor`
- [x] **03_WorkspaceSelectorScreen (اختيار والتبديل بين عياداتك)**
  - [x] View: `resources/views/mobile/workspace/selector.blade.php`
  - [x] Components: `header`, `welcome-banner`, `doctor-card`, `scan-card`, `bottom-action`
  - [x] JS Service: `resources/js/mobile/pages/workspaceSelectorPage.js`
  - [x] Route: `/mobile/workspaces`
- [x] **04_ScanWorkspaceQrScreen (مسح QR لإضافة عيادة جديدة)**
  - [x] View: `resources/views/mobile/workspace/scan-qr.blade.php`
  - [x] Components: `header`, `camera-viewport`, `scanned-preview`, `manual-input`
  - [x] JS Service: `resources/js/mobile/pages/scanWorkspaceQrPage.js`
  - [x] Route: `/mobile/scan-qr`
- [x] **06_LoginScreen (تسجيل الدخول المباشر برقم الهاتف)**
  - [x] View: `resources/views/mobile/auth/login.blade.php`
  - [x] Components: `header`, `intro`, `phone-field`, `password-field`, `actions`, `security-badge`
  - [x] JS Service: `resources/js/mobile/pages/loginPage.js`
  - [x] Route: `/mobile/login`
- [x] **07_LoginOtpScreen (التحقق من رمز OTP)**
  - [x] View: `resources/views/mobile/auth/otp.blade.php`
  - [x] Components: `intro`, `otp-digit-inputs`, `resend-timer`, `submit-button`, `security-badge`
  - [x] JS Service: `resources/js/mobile/pages/loginOtpPage.js`
  - [x] Route: `/mobile/login-otp`
- [x] **08_RegisterScreen (إنشاء حساب مريض جديد)**
  - [x] View: `resources/views/mobile/auth/register.blade.php`
  - [x] Components: `intro`, `name-field`, `phone-field`, `gender-age-row`, `password-field`, `terms-check`, `terms-modal`, `bottom-action`
  - [x] JS Service: `resources/js/mobile/pages/registerPage.js`
  - [x] Route: `/mobile/register`
- [x] **09_ForgotPasswordScreen (استعادة كلمة المرور)**
  - [x] View: `resources/views/mobile/auth/forgot-password.blade.php`
  - [x] Components: `intro`, `phone-field`, `sms-info-box`, `actions`
  - [x] JS Service: `resources/js/mobile/pages/forgotPasswordPage.js`
  - [x] Route: `/mobile/forgot-password`
- [x] **10_NewPasswordScreen (تعيين كلمة المرور الجديدة)**
  - [x] View: `resources/views/mobile/auth/new-password.blade.php`
  - [x] Components: `intro`, `password-field`, `strength-meter`, `confirm-field`, `actions`
  - [x] JS Service: `resources/js/mobile/pages/newPasswordPage.js`
  - [x] Route: `/mobile/new-password`
- [x] **11_CompleteMedicalProfileScreen (استكمال الملف الطبي المبدئي)**
  - [x] View: `resources/views/mobile/auth/complete-profile.blade.php`
  - [x] Components: `intro`, `chronic-diseases-picker`, `allergies-field`, `emergency-contact-row`, `actions`
  - [x] JS Service: `resources/js/mobile/pages/completeProfilePage.js`
  - [x] Route: `/mobile/complete-profile`

---

### القسم 2: 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)
*الهدف: الواجهة الرئيسية، بروفايل الطبيب، دورة الحجز، التذاكر، والمواعيد*

- [x] **01_HomeScreen (الصفحة الرئيسية للعيادة)**
  - [x] View: `resources/views/mobile/home.blade.php`
  - [x] Components: `patient-card`, `quick-actions` (بما فيها متجر العيادة والانتظار الذكي), `upcoming-appointment`, `clinic-videos`, `daily-tip`, `clinic-branches`
  - [x] Route: `/home`
- [x] **02_ClinicServicesScreen (دليل خدمات وأسعار العيادة)**
  - [x] View: `resources/views/mobile/services/index.blade.php`
  - [x] Components: `service-category-tabs`, `service-item-card`, `package-highlight-card`, `empty-services`, `service-modal`
  - [x] JS Service: `resources/js/mobile/pages/servicesPage.js`
  - [x] Route: `/mobile/services`
- [x] **03_DoctorProfileBranchesScreen (بروفايل الطبيب والفروع)**
  - [x] View: `resources/views/mobile/doctor-profile.blade.php`
  - [x] Components: `hero-card`, `bio-card`, `services-list`, `branches-list`, `social-channels`, `service-modal`, `branch-map-modal`
  - [x] Route: `/mobile/doctor-profile`
- [ ] **04_DoctorCertificatesAwardsScreen (الشهادات والاعتمادات الطبية)**
  - [ ] View: `resources/views/mobile/doctor/credentials.blade.php`
  - [ ] Components: `credentials-badge-list`, `awards-card`, `board-certificate-view`
  - [ ] Route: `/doctor-credentials`
- [ ] **05_DoctorStoryVideoScreen (استوري وفيديوهات الطبيب)**
  - [ ] View: `resources/views/mobile/doctor/story.blade.php`
  - [ ] Components: `story-player-header`, `progress-bars`, `video-controls`
  - [ ] Route: `/doctor-story`
- [x] **06_BookingScreen (حجز كشف وموعد بالعيادة)**
  - [x] View: `resources/views/mobile/booking.blade.php`
  - [x] Components: `doctor-mini-hero`, `step-indicator`, `branch-selector`, `service-selector`, `date-picker`, `time-slots`, `patient-form`, `review-card`, `summary-bar`
  - [x] Route: `/booking`
- [ ] **07_HomeVisitBookingScreen (طلب الكشف والزيارة المنزلية)**
  - [ ] View: `resources/views/mobile/booking/home-visit.blade.php`
  - [ ] Components: `geo-location-picker`, `patient-symptoms-input`, `urgency-radio`
  - [ ] Route: `/home-visit`
- [ ] **08_BookingPaymentScreen (سداد وحجز الكشف أونلاين)**
  - [ ] View: `resources/views/mobile/booking/payment.blade.php`
  - [ ] Components: `booking-bill-card`, `payment-methods-grid`, `coupon-code-box`
  - [ ] Route: `/booking/payment`
- [ ] **09_BookingSuccessScreen (تأكيد الحجز بنجاح)**
  - [ ] View: `resources/views/mobile/booking/success.blade.php`
  - [ ] Components: `success-lottie-badge`, `digital-ticket-card`, `calendar-actions`
  - [ ] Route: `/booking/success`
- [ ] **10_AppointmentDetailsScreen (تذكرة الكشف والباركود)**
  - [ ] View: `resources/views/mobile/appointments/details.blade.php`
  - [ ] Components: `expanded-ticket-card`, `qr-code-scanner-view`, `clinic-directions-btn`
  - [ ] Route: `/appointment-details`
- [ ] **11_MyAppointmentsScreen (قائمة مواعيدي وتاريخ الكشوفات)**
  - [ ] View: `resources/views/mobile/appointments/index.blade.php`
  - [ ] Components: `appointment-status-tabs` (Upcoming, Past, Cancelled), `appointment-item-card`
  - [ ] Route: `/appointments`
- [ ] **12_RealtimeQueueTrackerScreen (متابعة طابور العيادة اللحظي)**
  - [ ] View: `resources/views/mobile/appointments/queue-tracker.blade.php`
  - [ ] Components: `queue-number-card`, `countdown-timer`, `patients-ahead-badge`
  - [ ] Route: `/queue-tracker`
- [ ] **13_WaitlistScreen (قائمة الانتظار الذكية)**
  - [ ] View: `resources/views/mobile/appointments/waitlist.blade.php`
  - [ ] Components: `waitlist-status-card`, `preferred-slots-chips`, `auto-book-toggle`
  - [ ] Route: `/waitlist`
- [ ] **14_RescheduleCancelAppointmentScreen (تعديل أو إلغاء الموعد)**
  - [ ] View: `resources/views/mobile/appointments/reschedule-cancel.blade.php`
  - [ ] Components: `reschedule-date-picker`, `cancel-reasons-radio`, `confirm-action-sheet`
  - [ ] Route: `/reschedule-cancel`
- [ ] **15_DigitalInvoiceReceiptScreen (الفاتورة الإلكترونية وإيصال السداد)**
  - [ ] View: `resources/views/mobile/appointments/invoice-receipt.blade.php`
  - [ ] Components: `invoice-paper-card`, `breakdown-table`, `pdf-share-actions`
  - [ ] Route: `/invoice-receipt`

---

### القسم 3: 🩺 السجلات والروشتات والمتابعة الطبية (Medical Records)
*الهدف: الملف الصحي، الأدوية، التحاليل، ضغط الدم، والمنبه*

- [ ] **01_MedicalHistoryScreen (التاريخ المرضي والحساسية)**
  - [ ] View: `resources/views/mobile/medical/history.blade.php`
  - [ ] Components: `medical-timeline`, `diagnosis-tag-group`, `doctor-notes-card`
  - [ ] Route: `/medical-history`
- [ ] **02_PrescriptionsScreen (الروشتات والأدوية الحالية)**
  - [ ] View: `resources/views/mobile/medical/prescriptions.blade.php`
  - [ ] Components: `prescription-card-item`, `dosage-instruction-badge`, `download-rx-btn`
  - [ ] Route: `/prescriptions`
- [ ] **03_LabReportsScreen (التحاليل والفحوصات وتقارير الأشعة)**
  - [ ] View: `resources/views/mobile/medical/lab-reports.blade.php`
  - [ ] Components: `report-item-row`, `result-gauge-bar`, `upload-test-fab`
  - [ ] Route: `/lab-reports`
- [ ] **04_BloodPressureTrackerScreen (متتبع قياسات ضغط الدم والنبض)**
  - [ ] View: `resources/views/mobile/medical/tracker.blade.php`
  - [ ] Components: `vitals-chart-card`, `bp-pulse-inputs-sheet`, `history-table`
  - [ ] Route: `/health-tracker`
- [ ] **05_MedicineReminderAlarmScreen (منبه وتذكير مواعيد الأدوية الذكي)**
  - [ ] View: `resources/views/mobile/medical/medicine-reminder.blade.php`
  - [ ] Components: `alarm-schedule-item`, `pill-taken-action-btn`, `add-alarm-modal`
  - [ ] Route: `/medicine-reminder`
- [ ] **06_MedicationRefillRequestScreen (طلب تكرار وصرف علاج)**
  - [ ] View: `resources/views/mobile/medical/refill-request.blade.php`
  - [ ] Components: `refill-drug-selector`, `pharmacy-delivery-radio`, `submit-refill-btn`
  - [ ] Route: `/medication-refill`
- [ ] **07_DietNutritionGuideScreen (الحمية والتغذية العلاجية)**
  - [ ] View: `resources/views/mobile/medical/nutrition.blade.php`
  - [ ] Components: `diet-category-card`, `allowed-forbidden-foods-list`, `water-tracker-widget`
  - [ ] Route: `/nutrition-guide`

---

### القسم 4: 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)
*الهدف: الشات المباشر، مكالمات الفيديو، الطوارئ والمقالات*

- [ ] **01_LiveChatScreen (المحادثة الفورية مع العيادة)**
  - [ ] View: `resources/views/mobile/telehealth/chat.blade.php`
  - [ ] Components: `chat-bubble-patient`, `chat-bubble-doctor`, `attachment-bar`, `quick-replies`
  - [ ] Route: `/chat`
- [ ] **02_VideoCallWaitingRoomScreen (غرفة انتظار استشارة الفيديو)**
  - [ ] View: `resources/views/mobile/telehealth/waiting-room.blade.php`
  - [ ] Components: `cam-mic-preview-box`, `queue-status-indicator`, `enter-call-btn`
  - [ ] Route: `/video-waiting-room`
- [ ] **03_VideoConsultationScreen (مكالمة الاستشارة المرئية)**
  - [ ] View: `resources/views/mobile/telehealth/video-call.blade.php`
  - [ ] Components: `fullscreen-doctor-video`, `pip-patient-video`, `call-controls-dock`
  - [ ] Route: `/video-call`
- [ ] **04_EmergencySOSScreen (طوارئ القلب والدعم العاجل)**
  - [ ] View: `resources/views/mobile/telehealth/emergency-sos.blade.php`
  - [ ] Components: `sos-pulsing-btn`, `ambulance-direct-call`, `first-aid-steps`
  - [ ] Route: `/emergency-sos`
- [ ] **05_HealthArticlesTipsScreen (المقالات والنصائح الطبية)**
  - [ ] View: `resources/views/mobile/articles/index.blade.php`
  - [ ] Components: `featured-article-card`, `article-grid-card`, `category-chips`
  - [ ] Route: `/articles`
- [ ] **06_ArticleDetailScreen (تفاصيل المقال الطبي)**
  - [ ] View: `resources/views/mobile/articles/show.blade.php`
  - [ ] Components: `article-hero-cover`, `article-rich-body`, `author-badge`, `share-bar`
  - [ ] Route: `/article-detail`
- [ ] **07_BranchLocatorMapScreen (فروع العيادة والاتجاهات)**
  - [ ] View: `resources/views/mobile/branches/map-locator.blade.php`
  - [ ] Components: `interactive-map-view`, `branch-card-carousel`, `route-navigation-btn`
  - [ ] Route: `/branches-locator`

---

### القسم 5: 🛍️ متجر مستلزمات ومنتجات العيادة (Clinic Medical Store)
*الهدف: كتالوج المتجر، تفاصيل المنتج، سلة المشتريات وتتبع الطلبات*

- [ ] **01_ClinicStoreCatalogScreen (متجر مستلزمات العيادة والمنتجات الطبية)**
  - [ ] View: `resources/views/mobile/store/catalog.blade.php`
  - [ ] Components: `store-hero-banner`, `product-category-pills`, `product-card-grid`, `cart-floating-fab`
  - [ ] Route: `/store`
- [ ] **02_ProductDetailScreen (تفاصيل المنتج وتوصية الطبيب)**
  - [ ] View: `resources/views/mobile/store/product-detail.blade.php`
  - [ ] Components: `product-image-carousel`, `doctor-recommendation-badge`, `add-to-cart-bar`
  - [ ] Route: `/product-detail`
- [ ] **03_StoreCartCheckoutScreen (سلة المشتريات وإتمام الطلب والدفع)**
  - [ ] View: `resources/views/mobile/store/cart-checkout.blade.php`
  - [ ] Components: `cart-items-editor`, `shipping-address-card`, `checkout-summary-box`
  - [ ] Route: `/store/cart`
- [ ] **04_StoreOrderTrackingScreen (تتبع شحنة وتوصيل طلبات المتجر)**
  - [ ] View: `resources/views/mobile/store/order-tracking.blade.php`
  - [ ] Components: `order-stepper-progress`, `delivery-courier-card`, `support-help-link`
  - [ ] Route: `/store/orders`

---

### القسم 6: 👤 الحساب الشخصي وإعدادات المريض (Profile & Settings)
*الهدف: الملف الشخصي، العائلة، التأمين، طرق الدفع، الإعدادات*

- [ ] **01_PatientProfileScreen (الملف الشخصي للمريض)**
  - [ ] View: `resources/views/mobile/profile/index.blade.php`
  - [ ] Components: `profile-avatar-card`, `patient-stats-ribbon`, `menu-items-list`
  - [ ] Route: `/profile`
- [ ] **02_EditProfileScreen (تعديل البيانات الشخصية)**
  - [ ] View: `resources/views/mobile/profile/edit.blade.php`
  - [ ] Components: `avatar-picker`, `edit-info-form`, `save-bar`
  - [ ] Route: `/profile/edit`
- [ ] **03_FamilyMembersScreen (أفراد العائلة والمرافقين)**
  - [ ] View: `resources/views/mobile/profile/family.blade.php`
  - [ ] Components: `family-member-card`, `add-member-sheet`, `book-for-member-btn`
  - [ ] Route: `/family-members`
- [ ] **04_InsurancePartnersScreen (شركات التأمين وبطاقة التأمين)**
  - [ ] View: `resources/views/mobile/profile/insurance.blade.php`
  - [ ] Components: `digital-insurance-card`, `partner-companies-grid`, `coverage-modal`
  - [ ] Route: `/insurance-partners`
- [ ] **05_PaymentMethodsScreen (طرق الدفع والمحافظ الإلكترونية)**
  - [ ] View: `resources/views/mobile/profile/payments.blade.php`
  - [ ] Components: `saved-cards-list`, `wallet-balance-card`, `add-card-sheet`
  - [ ] Route: `/payment-methods`
- [ ] **06_NotificationsCenterScreen (مركز الإشعارات والتنبيهات)**
  - [ ] View: `resources/views/mobile/profile/notifications.blade.php`
  - [ ] Components: `notification-filter-tabs`, `notification-card`, `mark-all-read`
  - [ ] Route: `/notifications`
- [ ] **07_PatientFeedbackSuggestionsScreen (تقييم الطبيب وإرسال المقترحات)**
  - [ ] View: `resources/views/mobile/profile/feedback.blade.php`
  - [ ] Components: `star-rating-bar`, `aspects-tags-group`, `comment-textarea`
  - [ ] Route: `/feedback`
- [ ] **08_ReferralProgramScreen (برنامج المكافآت ودعوة الأصدقاء)**
  - [ ] View: `resources/views/mobile/profile/referral.blade.php`
  - [ ] Components: `referral-code-box`, `rewards-points-card`, `invite-friends-btn`
  - [ ] Route: `/referral`
- [ ] **09_HelpCenterFAQScreen (مركز المساعدة والأسئلة الشائعة)**
  - [ ] View: `resources/views/mobile/profile/help.blade.php`
  - [ ] Components: `faq-search-box`, `accordion-faq-item`, `contact-hotline-btn`
  - [ ] Route: `/help-center`
- [ ] **10_AppSettingsScreen (إعدادات التطبيق والمظهر والأمان)**
  - [ ] View: `resources/views/mobile/profile/settings.blade.php`
  - [ ] Components: `theme-mode-selector`, `language-picker`, `biometric-toggle`
  - [ ] Route: `/app-settings`
- [ ] **11_EmptyStateOfflineScreen (الحالات الفارغة ووضع عدم الاتصال)**
  - [ ] View: `resources/views/mobile/profile/offline.blade.php`
  - [ ] Components: `offline-vector`, `cached-offline-data-view`, `reconnect-btn`
  - [ ] Route: `/offline`

---

### القسم 7: 👩‍⚕️ بوابة تشغيل واستقبال العيادة (Clinic Staff Operations)
*الهدف: واجهات الموبايل لطاقم وسكرتارية وتمريض العيادة*

- [ ] **01_SecretaryQueueScannerScreen (استقبال العيادة ومسح الباركود)**
  - [ ] View: `resources/views/mobile/staff/secretary-queue.blade.php`
  - [ ] Route: `/staff/secretary-queue`
- [ ] **02_NurseVitalsIntakeScreen (تمريض العيادة وقياس المؤشرات الحيوية)**
  - [ ] View: `resources/views/mobile/staff/nurse-vitals.blade.php`
  - [ ] Route: `/staff/nurse-vitals`
- [ ] **03_StaffDoctorDashboardScreen (لوحة تحكم الطبيب السريرية)**
  - [ ] View: `resources/views/mobile/staff/doctor-dashboard.blade.php`
  - [ ] Route: `/staff/doctor-dashboard`
- [ ] **04_StaffPatientsListScreen (سجل مرضى العيادة والملفات)**
  - [ ] View: `resources/views/mobile/staff/patients-list.blade.php`
  - [ ] Route: `/staff/patients`
- [ ] **05_DoctorRxBuilderScreen (تحرير الروشتة الطبية الإلكترونية)**
  - [ ] View: `resources/views/mobile/staff/rx-builder.blade.php`
  - [ ] Route: `/staff/rx-builder`
- [ ] **06_StaffChatConversationsScreen (محادثات المرضى واستفساراتهم)**
  - [ ] View: `resources/views/mobile/staff/chat-inbox.blade.php`
  - [ ] Route: `/staff/chat-inbox`
- [ ] **07_StaffManagementScreen (إدارة طاقم العيادة والأدوار)**
  - [ ] View: `resources/views/mobile/staff/staff-management.blade.php`
  - [ ] Route: `/staff/management`
- [ ] **08_DoctorScheduleExceptionsScreen (جدول العمل الأسبوعي والإجازات)**
  - [ ] View: `resources/views/mobile/staff/schedule-exceptions.blade.php`
  - [ ] Route: `/staff/schedule-exceptions`
- [ ] **09_ClinicRevenueReportScreen (التقرير المالي وحركة الخزينة)**
  - [ ] View: `resources/views/mobile/staff/revenue-report.blade.php`
  - [ ] Route: `/staff/revenue`
- [ ] **10_PatientFeedbackManagementScreen (صندوق ملاحظات ومقترحات المرضى)**
  - [ ] View: `resources/views/mobile/staff/feedback-management.blade.php`
  - [ ] Route: `/staff/feedback`
- [ ] **11_UploadClinicStoryScreen (رفع ونشر استوري جديد للعيادة)**
  - [ ] View: `resources/views/mobile/staff/upload-story.blade.php`
  - [ ] Route: `/staff/upload-story`

---

### القسم 8: 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Portal)
*المرجع: `stories/doctor_admin/`*

- [ ] **01_DoctorAdminDashboardScreen (لوحة التحكم الرئيسية للطبيب)**
  - [ ] View: `resources/views/mobile/doctor_admin/dashboard.blade.php`
  - [ ] Route: `/doctor-admin/dashboard`
- [ ] **02_DoctorStaffListScreen (قائمة طاقم العيادة والموظفين)**
  - [ ] View: `resources/views/mobile/doctor_admin/staff-list.blade.php`
  - [ ] Route: `/doctor-admin/staff`
- [ ] **03_DoctorAddEditStaffScreen (إضافة وتعديل موظف وتحديد الصلاحيات)**
  - [ ] View: `resources/views/mobile/doctor_admin/staff-edit.blade.php`
  - [ ] Route: `/doctor-admin/staff/edit`
- [ ] **04_DoctorAppBrandingScreen (التحكم في هوية وألوان وثيمات التطبيق)**
  - [ ] View: `resources/views/mobile/doctor_admin/branding.blade.php`
  - [ ] Route: `/doctor-admin/branding`
- [ ] **05_DoctorAppFeaturesToggleScreen (التحكم في تفعيل وإيقاف ميزات التطبيق)**
  - [ ] View: `resources/views/mobile/doctor_admin/features-toggle.blade.php`
  - [ ] Route: `/doctor-admin/features`
- [ ] **06_DoctorBranchesSchedulesScreen (إدارة الفروع ومواعيد العمل والاستثناءات)**
  - [ ] View: `resources/views/mobile/doctor_admin/branches-schedules.blade.php`
  - [ ] Route: `/doctor-admin/branches`
- [ ] **07_DoctorServicesPricingScreen (إدارة الخدمات والأسعار وباقات العيادة)**
  - [ ] View: `resources/views/mobile/doctor_admin/services-pricing.blade.php`
  - [ ] Route: `/doctor-admin/services`
- [ ] **08_DoctorRxMedicinesHubScreen (بنك الأدوية والروشتة الإلكترونية)**
  - [ ] View: `resources/views/mobile/doctor_admin/rx-hub.blade.php`
  - [ ] Route: `/doctor-admin/rx-hub`
- [ ] **09_DoctorContentStoriesScreen (إدارة محتوى التطبيق والمقالات والاستوري)**
  - [ ] View: `resources/views/mobile/doctor_admin/content-stories.blade.php`
  - [ ] Route: `/doctor-admin/content`
- [ ] **10_DoctorFinanceReportsScreen (التقارير المالية والخزينة والأرباح)**
  - [ ] View: `resources/views/mobile/doctor_admin/finance-reports.blade.php`
  - [ ] Route: `/doctor-admin/finance`
- [ ] **11_DoctorPatientReviewsScreen (تقييمات وآراء المرضى والردود)**
  - [ ] View: `resources/views/mobile/doctor_admin/patient-reviews.blade.php`
  - [ ] Route: `/doctor-admin/reviews`
- [ ] **12_DoctorBroadcastNotificationsScreen (إرسال الإشعارات والتنبيهات الجماعية)**
  - [ ] View: `resources/views/mobile/doctor_admin/broadcast-notifications.blade.php`
  - [ ] Route: `/doctor-admin/broadcast`
- [ ] **13_DoctorAdminAuditLogScreen (سجل حركات ونشاط موظفي العيادة والأمان)**
  - [ ] View: `resources/views/mobile/doctor_admin/audit-log.blade.php`
  - [ ] Route: `/doctor-admin/audit-log`
- [ ] **14_DoctorPromoCouponsScreen (إدارة كوبونات الخصم والعروض الترويجية)**
  - [ ] View: `resources/views/mobile/doctor_admin/promo-coupons.blade.php`
  - [ ] Route: `/doctor-admin/coupons`
- [ ] **15_DoctorPrintableRxScreen (معاينة وطباعة الروشتة الورقية الرسمية A5)**
  - [ ] View: `resources/views/mobile/doctor_admin/printable-rx.blade.php`
  - [ ] Route: `/doctor-admin/printable-rx`
- [ ] **16_DoctorProductsStoreAdminScreen (إدارة منتجات ومتجر ومخزون العيادة)**
  - [ ] View: `resources/views/mobile/doctor_admin/products-admin.blade.php`
  - [ ] Route: `/doctor-admin/products`
- [ ] **17_DoctorStoreOrdersManagementScreen (متابعة وإدارة طلبات وتوصيل المتجر)**
  - [ ] View: `resources/views/mobile/doctor_admin/store-orders.blade.php`
  - [ ] Route: `/doctor-admin/store-orders`

---

### القسم 9: 🧱 المكونات الذرية (UI Atoms & Components)
*المكونات القابلة لإعادة الاستخدام في أكثر من شاشة*

- [x] `01_DoctorCard (كارت الطبيب)` -> `components/mobile/doctor/hero-card.blade.php`
- [x] `02_DateStrip (شريط التواريخ)` -> `components/mobile/booking/date-picker.blade.php`
- [x] `03_TimeSlots (الفترات الزمنية)` -> `components/mobile/booking/time-slots.blade.php`
- [x] `04_ConsultationType (نوع الاستشارة)` -> `components/mobile/booking/service-selector.blade.php`
- [x] `05_BookingSummary (ملخص الحجز)` -> `components/mobile/booking/summary-bar.blade.php`
