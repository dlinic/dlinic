# 📋 المهام التنفيذية الحالية لواجهات الموبايل (Storybook Updated Hierarchy)

- [x] **القسم 0: 🚀 التطبيق التفاعلي والأساسيات المشتركة (Foundation & Shell)** [100% مكتمل ومختبر]
  - [x] إطار المحاكي وشريط الحالة وساعة النظام `x-mobile.layout`
  - [x] الهيدر الموحد والهيدر الداخلي `x-mobile.header` و `x-mobile.inner-header`
  - [x] شريط التنقل السفلي الموحد `x-mobile.bottom-nav`
  - [x] القائمة الجانبية المنزلقة `x-mobile.side-drawer`
  - [x] محرك الثيم وتوكنز الألوان الموحدة `themeManager.js`
  - [x] نظام التنبيهات المنبثقة `toastManager.js`
  - [x] صفحة المعاينة والتأكيد المباشر: `/mobile/foundation`

- [x] **القسم 1: 🏥 الترحيب والتهيئة واختيار العيادة ومجموعة المصادقة (Onboarding & Auth Suite)** [10/10 - 100% مكتمل ومختبر]
  - [x] `01_OnboardingWelcomeScreen` (الترحيب ومميزات التطبيق) -> `/mobile/onboarding`
  - [x] `02_ChooseDoctorGatewayScreen` (بوابة اختيار الطبيب ومسح QR) -> `/mobile/choose-doctor`
  - [x] `03_WorkspaceSelectorScreen` (اختيار والتبديل بين عياداتك) -> `/mobile/workspaces`
  - [x] `04_ScanWorkspaceQrScreen` (مسح QR لإضافة عيادة جديدة) -> `/mobile/scan-qr`
  - [x] `06_LoginScreen` (تسجيل الدخول المباشر برقم الهاتف) -> `/mobile/login`
  - [x] `07_LoginOtpScreen` (التحقق من رمز OTP) -> `/mobile/login-otp`
  - [x] `08_RegisterScreen` (إنشاء حساب مريض جديد) -> `/mobile/register`
  - [x] `09_ForgotPasswordScreen` (استعادة كلمة المرور) -> `/mobile/forgot-password`
  - [x] `10_NewPasswordScreen` (تعيين كلمة المرور الجديدة) -> `/mobile/new-password`
  - [x] `11_CompleteMedicalProfileScreen` (استكمال الملف الطبي المبدئي) -> `/mobile/complete-profile`

- [ ] **القسم 2: 📱 رحلة المريض الرئيسية والحجز (Patient Core & Booking)** [3/15]
  - [x] `01_HomeScreen` (الصفحة الرئيسية للعيادة) -> `/mobile/home`
  - [ ] `02_ClinicServicesScreen` (دليل خدمات وأسعار العيادة)
  - [x] `03_DoctorProfileBranchesScreen` (بروفايل الطبيب والفروع) -> `/mobile/doctor-profile` [مكتمل ومطور]
  - [ ] `04_DoctorCertificatesAwardsScreen` (الشهادات والاعتمادات الطبية)
  - [ ] `05_DoctorStoryVideoScreen` (استوري وفيديوهات الطبيب)
  - [x] `06_BookingScreen` (حجز كشف وموعد بالعيادة) -> `/mobile/booking`
  - [ ] `07_HomeVisitBookingScreen` (طلب الكشف والزيارة المنزلية)
  - [ ] `08_BookingPaymentScreen` (سداد وحجز الكشف أونلاين)
  - [ ] `09_BookingSuccessScreen` (تأكيد الحجز بنجاح)
  - [ ] `10_AppointmentDetailsScreen` (تذكرة الكشف والباركود)
  - [ ] `11_MyAppointmentsScreen` (قائمة مواعيدي وتاريخ الكشوفات)
  - [ ] `12_RealtimeQueueTrackerScreen` (متابعة طابور العيادة اللحظي)
  - [ ] `13_WaitlistScreen` (قائمة الانتظار الذكية)
  - [ ] `14_RescheduleCancelAppointmentScreen` (تعديل أو إلغاء الموعد)
  - [ ] `15_DigitalInvoiceReceiptScreen` (الفاتورة الإلكترونية وإيصال السداد)

- [ ] **القسم 3: 🩺 السجلات والروشتات والمتابعة الطبية (Medical Records)** [0/7]
- [ ] **القسم 4: 💬 الاستشارات والتطبيب عن بُعد (Telehealth & Chat)** [0/7]
- [ ] **القسم 5: 🛍️ متجر مستلزمات ومنتجات العيادة (Clinic Medical Store)** [0/4]
- [ ] **القسم 6: 👤 الحساب الشخصي وإعدادات المريض (Profile & Settings)** [0/11]
- [ ] **القسم 7: 👩‍⚕️ بوابة تشغيل واستقبال العيادة (Clinic Staff Operations)** [0/11]
- [ ] **القسم 8: 👨‍⚕️ لوحة تحكم وإدارة الطبيب الشاملة (Doctor Admin Portal)** [0/17]
- [x] **القسم 9: 🧱 المكونات الذرية (UI Atoms & Components)** [5/5]
