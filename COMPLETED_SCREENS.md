# 📋 سجل الشاشات المكتملة — العيادة الرقمية (Completed Screens Registry)

> **تاريخ التحديث الأخير**: 2026-11-06
> **المعايير الهندسية المتبعة**: Atomic Blade Components • Unified CSS Design Tokens • RTL Cairo Typography • Modular JS Services

---

## 📊 إحصائيات الإنجاز السريع

| المؤشر | القيمة |
| :--- | :--- |
| **إجمالي الشاشات المكتملة والمعتمدة** | **14 شاشة متكاملة** |
| **المكونات الذرية المبنية (Blade Components)** | **+45 مكون مستقل** |
| **حالة التصميم والمحاذاة** | موحدة 100% (RTL + Unified Theme) |
| **المزامنة مع Storybook** | متطابقة ومحدثة بالكامل |

---

## 📱 قائمة الشاشات المكتملة بالتفصيل

---

### 1. 🚀 شاشات التهيئة والترحيب واختيار العيادة (Onboarding & Setup)

#### 1️⃣ شاشة الترحيب ومميزات التطبيق (Onboarding Welcome Screen)
* **المسار (Route)**: `/onboarding`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/onboarding/welcome.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/onboarding/welcome.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.preauth-header` (هيدر موحد بكارت الطبيب وتبديل الثيم)
  - `x-mobile.onboarding.hero-slide` (كارت الصورة الفاخر بتقنية الإضاءة الناعمة والسلايدر الطبي)
  - `x-mobile.onboarding.dots-indicator` (مؤشر الكبسولة التفاعلي الممتد)
  - `x-mobile.onboarding.action-buttons` (زر إنشاء الحساب وزر الدخول بالهاتف)
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/onboardingPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/onboardingPage.js)
* **شاشة Storybook**: [`stories/OnboardingWelcomeScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/OnboardingWelcomeScreen.js)

---

#### 2️⃣ بوابة اختيار الطبيب ومسح QR (Choose Doctor Gateway Screen)
* **المسار (Route)**: `/mobile/choose-doctor`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/gateway/choose-doctor.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/gateway/choose-doctor.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.gateway.welcome-banner`
  - `x-mobile.gateway.doctor-card`
  - `x-mobile.gateway.scan-card`
  - `x-mobile.gateway.bottom-action`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/gatewayPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/gatewayPage.js)
* **شاشة Storybook**: [`stories/ChooseDoctorGatewayScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/ChooseDoctorGatewayScreen.js)

---

#### 3️⃣ اختيار والتبديل بين عياداتك (Workspace Selector Screen)
* **المسار (Route)**: `/mobile/workspaces`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/workspace/selector.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/workspace/selector.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.preauth-header` (هيدر موحد لتبديل الثيم وزر الرجوع للرئيسية)
  - `x-mobile.gateway.welcome-banner` (صندوق الترحيب العريض والشادو الناعم)
  - `x-mobile.gateway.doctor-card` (كروت الأطباء الموحدة بأزرار الراديو المخصصة والبادجات)
  - `x-mobile.gateway.scan-card` (زر مسح QR كود المباشر)
  - `x-mobile.gateway.bottom-action` (شريط الدخول للعيادة الثابت)
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/gatewayPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/gatewayPage.js)
* **شاشة Storybook**: [`stories/WorkspaceSelectorScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/WorkspaceSelectorScreen.js)

---

#### 4️⃣ مسح QR لإضافة عيادة جديدة (Scan Workspace QR Screen)
* **المسار (Route)**: `/mobile/scan-qr`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/workspace/scan-qr.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/workspace/scan-qr.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.workspace.camera-viewport`
  - `x-mobile.workspace.scanned-preview`
  - `x-mobile.workspace.manual-input`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/scanWorkspaceQrPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/scanWorkspaceQrPage.js)
* **شاشة Storybook**: [`stories/ScanWorkspaceQrScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/ScanWorkspaceQrScreen.js)

---

### 2. 🔐 باقة شاشات المصادقة وأمان الحساب (Auth & Identity Suite)

#### 5️⃣ شاشة تسجيل الدخول برقم الهاتف (Login Screen)
* **المسار (Route)**: `/mobile/login`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/auth/login.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/auth/login.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.preauth-header` (هيدر موحد لرجوع المصادقة)
  - `x-mobile.auth.intro` (عنوان ووصف ترحيبي موسط ومتوازن)
  - `x-mobile.auth.phone-field` (حقل هاتف موحد بالعلم وكود الدولة `🇪🇬 +20`)
  - `x-mobile.auth.password-field` (حقل كلمة المرور مع أيقونة القفل وزر إظهار العين)
  - `x-mobile.auth.login.actions` (زر الدخول ورابط التحويل لإنشاء الحساب)
  - `x-mobile.auth.security-badge` (بادج التشفير الطبي الدولي)
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/loginPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/loginPage.js)
* **شاشة Storybook**: [`stories/LoginScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/LoginScreen.js)

---

#### 6️⃣ شاشة التحقق برمز OTP (Login OTP Verification Screen)
* **المسار (Route)**: `/mobile/login-otp`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/auth/otp.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/auth/otp.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.preauth-header`
  - `x-mobile.auth.otp.intro` (شارة رقم الهاتف)
  - `x-mobile.auth.otp.otp-digit-inputs` (4 مربعات رقمية تفاعلية للـ OTP)
  - `x-mobile.auth.otp.resend-timer` (عداد تنازلي مع زر إعادة الإرسال عند الانتهاء)
  - `x-mobile.auth.otp.submit-button` (زر التأكيد والمتابعة)
  - `x-mobile.auth.security-badge`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/loginOtpPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/loginOtpPage.js)
* **شاشة Storybook**: [`stories/LoginOtpScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/LoginOtpScreen.js)

---

#### 7️⃣ إنشاء حساب مريض جديد (Register Screen)
* **المسار (Route)**: `/mobile/register`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/auth/register.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/auth/register.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.auth.register.name-field` (الاسم الثلاثي أو الرباعي)
  - `x-mobile.auth.phone-field` (رقم الهاتف مع العلم)
  - `x-mobile.auth.register.gender-age-row` (قائمة الجنس المخصصة + تقويم تاريخ الميلاد الطبي العربي المطور بشبكة الـ 12 شهر والسنوات)
  - `x-mobile.auth.password-field` (كلمة المرور وتأكيدها)
  - `x-mobile.auth.register.terms-check` (خانة الموافقة الطبية)
  - `x-mobile.auth.register.terms-modal` (المودال القابل للسحب والتوسيع لأعلى)
  - `x-mobile.auth.register.bottom-action`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/registerPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/registerPage.js)
* **شاشة Storybook**: [`stories/RegisterScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/RegisterScreen.js)

---

#### 8️⃣ استعادة كلمة المرور (Forgot Password Screen)
* **المسار (Route)**: `/mobile/forgot-password`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/auth/forgot-password.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/auth/forgot-password.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.auth.intro`
  - `x-mobile.auth.phone-field`
  - `x-mobile.auth.forgot-password.sms-info-box` (كارت توضيحي لمعايير الرسائل القصيرة)
  - `x-mobile.auth.forgot-password.actions` (زر الإرسال الموجه يساراً + رابط العودة لتسجيل الدخول الموحد)
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/forgotPasswordPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/forgotPasswordPage.js)
* **شاشة Storybook**: [`stories/ForgotPasswordScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/ForgotPasswordScreen.js)

---

#### 9️⃣ تعيين كلمة مرور جديدة (New Password Screen)
* **المسار (Route)**: `/mobile/new-password`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/auth/new-password.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/auth/new-password.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.auth.intro`
  - `x-mobile.auth.password-field`
  - `x-mobile.auth.new-password.strength-meter` (مؤشر قياس قوة كلمة المرور التفاعلي)
  - `x-mobile.auth.submit-button`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/newPasswordPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/newPasswordPage.js)
* **شاشة Storybook**: [`stories/NewPasswordScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/NewPasswordScreen.js)

---

#### 🔟 استكمال الملف الطبي المبدئي (Complete Medical Profile Screen)
* **المسار (Route)**: `/mobile/complete-profile`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/auth/complete-profile.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/auth/complete-profile.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.auth.medical-profile.chronic-diseases-picker` (اختيار الأمراض المزمنة بشرائح تفاعلية)
  - `x-mobile.auth.medical-profile.allergies-field` (حقل الحساسية الدوائية والغذائية)
  - `x-mobile.auth.medical-profile.emergency-contact-row` (بيانات شخص للطوارئ وصلة القرابة)
  - `x-mobile.auth.medical-profile.actions`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/completeProfilePage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/completeProfilePage.js)
* **شاشة Storybook**: [`stories/CompleteMedicalProfileScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/CompleteMedicalProfileScreen.js)

---

### 3. 📱 رحلة المريض والحجز (Patient Core & Booking)

#### 1️⃣1️⃣ الصفحة الرئيسية للعيادة (Clinic Home Screen)
* **المسار (Route)**: `/home`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/home.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/home.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.header` (هيدر الهوية الديناميكية وكارت الطبيب وزر المسح والثيم والقائمة)
  - `x-mobile.home.patient-card` (خلفية mesh-gradient وخط النبض والقياسات الحيوية الثلاثة)
  - `x-mobile.home.quick-actions` (الخدمات الست: الحجز، فيديو، الروشتات، التحاليل، المتجر، الانتظار الذكي)
  - `x-mobile.home.upcoming-appointment` (كبسولة التاريخ والتفاصيل والشارات والأزرار الثلاثة)
  - `x-mobile.home.daily-tip` (نصيحة الطبيب وتنسيق الاقتباس والمشاركة)
  - `x-mobile.home.clinic-branches` (فروع ومواعيد العيادة وحالة الفتح الآن وأزرار الحجز السريع)
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/homePage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/homePage.js)
* **شاشة Storybook**: [`stories/HomeScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/HomeScreen.js)

---

#### 1️⃣2️⃣ بروفايل الطبيب والفروع والخدمات (Doctor Profile Screen)
* **المسار (Route)**: `/doctor-profile`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/doctor-profile.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/doctor-profile.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.doctor.hero-card`
  - `x-mobile.doctor.bio-card`
  - `x-mobile.doctor.services-list`
  - `x-mobile.doctor.branches-list`
  - `x-mobile.doctor.social-channels`
  - `x-mobile.doctor.service-modal`
  - `x-mobile.doctor.branch-map-modal`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/doctorProfilePage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/doctorProfilePage.js)
* **شاشة Storybook**: [`stories/DoctorProfileScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/DoctorProfileScreen.js)

---

#### 1️⃣3️⃣ حجز كشف وموعد بالعيادة (Booking Screen)
* **المسار (Route)**: `/booking`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/booking.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/booking.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.booking.doctor-mini-hero`
  - `x-mobile.booking.step-indicator` (مؤشر الخطوات الـ 4)
  - `x-mobile.booking.branch-selector`
  - `x-mobile.booking.service-selector`
  - `x-mobile.booking.date-picker`
  - `x-mobile.booking.time-slots`
  - `x-mobile.booking.patient-form`
  - `x-mobile.booking.review-card`
  - `x-mobile.booking.summary-bar`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/bookingPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/bookingPage.js)
* **شاشة Storybook**: [`stories/BookingScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/BookingScreen.js)

---

#### 1️⃣4️⃣ دليل خدمات وأسعار وباقات العيادة (Clinic Services & Pricing Guide)
* **المسار (Route)**: `/mobile/services`
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/services/index.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/services/index.blade.php)
* **المكونات الذرية (Components)**:
  - `x-mobile.inner-header` (هيدر داخلي صلب مع زر العودة للرئيسية والوضع الليلي والقائمة)
  - `x-mobile.services.service-category-tabs` (شريط البحث الفوري والتبويبات الأفقية المصنفة بعدادات الخدمات)
  - `x-mobile.services.package-highlight-card` (كارت الباقة الشاملة الأكثر طلباً مع نسبة التوفير وما تشمله الباقة)
  - `x-mobile.services.service-item-card` (بطاقات الخدمات والفحوصات مع المدة والشارات والأسعار وتفاصيل الفحص)
  - `x-mobile.services.empty-services` (شاشة فارغة عند عدم وجود نتائج بحث وزر إعادة التعيين)
  - `x-mobile.doctor.service-modal` (نافذة البوتوم شيت المنبثقة لشرح الفحص والتحضيرات وزر الحجز المباشر)
  - `x-mobile.bottom-nav` و `x-mobile.side-drawer`
* **ملف الـ JavaScript**: [`resources/js/mobile/pages/servicesPage.js`](file:///home/mosaber/laravel_projects/my_clinic/resources/js/mobile/pages/servicesPage.js)
* **شاشة Storybook**: [`stories/ClinicServicesScreen.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/ClinicServicesScreen.js)

---

### 4. 👨‍⚕️ لوحة تحكم الطبيب وطاقم العيادة (Doctor Hub & Admin Portal)

#### 1️⃣5️⃣ تصنيفات الخدمات الطبية (Service Categories Screen)
* **المسار (Route)**: `/mobile/doctor-admin/service-categories`
* **الصلاحية والأمان**: الطبيب وطاقم العيادة المصرح لهم (`manage_services` / `manage_clinic_settings`).
* **جدول البيانات**: جدول `categories` (حقل `name` وعزل العيادة `clinic_id`).
* **الهيدرز المرسلة**: دعم وإلزام هيدر العيادة `X-Clinic-ID` و `Authorization Bearer Token` و `X-CSRF-TOKEN`.
* **ملف الواجهة (Blade View)**: [`resources/views/mobile/doctor-admin/service-categories.blade.php`](file:///home/mosaber/laravel_projects/my_clinic/resources/views/mobile/doctor-admin/service-categories.blade.php)
* **النوافذ المنبثقة (Popups)**:
  - مودال منبثق (Popup 1) لإضافة وتعديل التصنيف مع حقل `name` فقط وزر الحفظ التفاعلي.
  - مودال منبثق (Popup 2) لتأكيد الحذف وحماية البيانات من حذف التصنيفات المرتبطة بخدمات.
* **شاشة Storybook**: [`stories/doctor_admin/07b_DoctorServiceCategoriesScreen.stories.js`](file:///home/mosaber/laravel_projects/my_clinic/stories/doctor_admin/07b_DoctorServiceCategoriesScreen.stories.js)
* **ملف الاختبارات (Feature Tests)**: [`tests/Feature/DoctorServiceCategoriesTest.php`](file:///home/mosaber/laravel_projects/my_clinic/tests/Feature/DoctorServiceCategoriesTest.php) (9 اختبارات ناجحة 100%).

---

## 🎯 معايير الجودة الثابتة المطبقة في كل شاشة
- [x] **تسميات واضحة باللغة العربية (RTL First)**
- [x] **تصميم ذري خفيف وقابل لإعادة الاستخدام (Thin Blade Components)**
- [x] **ألوان وثيم ليلي ونهاري موحد من الـ CSS Tokens**
- [x] **أمان الحقول وتناسق الـ Focus Rings (`rounded-2xl`)**
- [x] **تطابق بنسبة 100% بين واجهة Laravel و Storybook**
