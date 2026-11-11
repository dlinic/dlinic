# 📋 قائمة المهام التنفيذية للشاشات المعتمدة (Approved Screens Todo & Execution Plan)

> **الهدف**: فحص وتقفيل كل شاشة معتمدة بالكامل (Frontend + Backend + Database + Tests) مع إغلاق كافة الشاشات المرتبطة بها في تدفق الاستخدام لضمان عدم وجود أي جزء ناقص أو وهمي (Mock).

---

## 🧭 فهرس المجموعات المعتمدة
1. [باقة المصادقة والتهيئة (Auth Suite) - 11 شاشة [مكتملة ومقفلة 100%]](#1-باقة-المصادقة-والتهيئة-auth-suite-11-شاشة-مكتملة-ومقفلة-100)
2. [دورة الحجز والمواعيد (Booking & Appointments Loop) [أولوية 1 للتقفيل]](#2-دورة-الحجز-والمواعيد-booking--appointments-loop-أولوية-1-للتقفيل)
3. [الصفحة الرئيسية والخدمات وبروفايل الطبيب (Home, Services & Profile) [أولوية 2]](#3-الصفحة-الرئيسية-والخدمات-وبروفايل-الطبيب-أولوية-2)
4. [الملف الطبي والروشتات (Medical Profile & Prescriptions) [أولوية 3]](#4-الملف-الطبي-والروشتات-أولوية-3)

---

## 1. باقة المصادقة والتهيئة (Auth Suite) - 11 شاشة [مكتملة ومقفلة 100%]
*الحالة: تم إنجازها، تأمينها، ربطها بـ Sanctum و MySQL، واجتياز 28 اختبار Feature Test بنجاح.*

- [x] **01_OnboardingWelcomeScreen** (`/mobile/onboarding`)
  - [x] واجهة السلايدر التفاعلي والمميزات.
  - [x] التنقل إلى إنشاء حساب أو تسجيل الدخول.
- [x] **02_ChooseDoctorGatewayScreen** (`/mobile/choose-doctor`)
  - [x] اختيار الطبيب والعيادة.
- [x] **03_WorkspaceSelectorScreen** (`/mobile/workspaces`)
  - [x] استعراض عيادات المريض والتنقل بينها.
- [x] **04_ScanWorkspaceQrScreen** (`/mobile/scan-qr`)
  - [x] مسح كود QR أو إدخال الكود القصير.
- [x] **05_AuthWelcomeScreen** (`/mobile/auth-welcome`)
  - [x] شاشة الهوية مع أزرار الدخول، التسجيل، أو الدخول كزائر.
- [x] **06_LoginScreen** (`/mobile/login`)
  - [x] فحص الهاتف تلقائياً وتحديد نوع الحساب (مريض / موظف).
  - [x] تسجيل الدخول الحقيقي بـ `PatientLoginRequest` وإصدار Sanctum Bearer Token.
- [x] **07_LoginOtpScreen** (`/mobile/login-otp`)
  - [x] مربعات الـ 6 أرقام مع دعم اللصق المباشر.
  - [x] عداد تنازلي 60 ثانية مع Rate Limiting صارم (5 محاولات/ساعة).
  - [x] التحقق من الكود وتفعيل الحساب.
- [x] **08_RegisterScreen** (`/mobile/register`)
  - [x] تقويم الميلاد الطبي، اختيار النوع، كلمة المرور والشروط.
  - [x] التحقق عبر `PatientRegisterStep1Request` وتخزين مؤقت في الـ Cache لمدة 10 دقائق.
- [x] **09_ForgotPasswordScreen** (`/mobile/forgot-password`)
  - [x] طلب كود الاستعادة عبر الـ SMS مع `ForgotPasswordRequest`.
- [x] **10_NewPasswordScreen** (`/mobile/new-password`)
  - [x] تعيين كلمة المرور الجديدة مع مؤشر القوة و `ResetPasswordRequest`.
  - [x] إبطال وتدمير كافة التوكنات والجلسات القديمة على الأجهزة الأخرى.
- [x] **11_CompleteMedicalProfileScreen** (`/mobile/complete-profile`)
  - [x] إدخال الأمراض المزمنة، الحساسية الدوائية، وطوارئ العائلة.
  - [x] حفظ البيانات واستكمال الحساب.

---

## 2. دورة الحجز والمواعيد (Booking & Appointments Loop) [أولوية 1 للتقفيل]
*الهدف: تحويل الحجز من واجهة وهمية برقم عشوائي إلى حجز فعلي في قاعدة البيانات يظهر فوراً في تذاكر ومواعيد المريض.*

### 📍 الشاشات المعنية في هذه الحلقة:
* **شاشات معتمدة حالية**:
  - `06_BookingScreen` (`/mobile/booking`)
  - `11_MyAppointmentsScreen` (`/mobile/appointments`)
* **شاشات تابعة يجب تقفيلها لاكتمال التدفق الطبيعي للحجز**:
  - `08_BookingPaymentScreen` (`/mobile/booking/payment`)
  - `09_BookingSuccessScreen` (`/mobile/booking/success`)
  - `10_AppointmentDetailsScreen` (`/mobile/booking/appointment-details`)
  - `14_RescheduleCancelAppointment` (`/mobile/booking/reschedule-cancel`)

### 📝 قائمة المهام التنفيذية (Todo Tasks):
- [x] **1. محرك الباك إند والفاليديشن (Backend & Database)**:
  - [x] إنشاء كلاس التحقق: `App\Http\Requests\Api\Booking\StoreAppointmentRequest` مع رسائل عربية كاملة.
  - [x] إنشاء كلاس التحقق: `App\Http\Requests\Api\Booking\CancelAppointmentRequest` و `RescheduleAppointmentRequest`.
  - [x] إنشاء `AppointmentService` لمعالجة:
    - التحقق من عدم تضارب الموعد (Double-booking prevention).
    - حجز السلوت الزمني في جدول `appointments`.
    - توليد كود حجز رسمي فريد (مثل `APT-2026-XXXX`).
    - تسجيل المريض إن كان الحجز كزائر أو ربطه بحساب المريض الحالي.
  - [x] مسار الـ API: `POST /api/v1/appointments` لحفظ الحجز للمريض وطاقم العيادة.
  - [x] مسار الـ API: `GET /api/v1/patient/appointments` لجلب مواعيد المريض مقسمة (قادمة، سابقة، ملغاة).
  - [x] مسار الـ API: `POST /api/v1/appointments/{id}/cancel` لإلغاء الموعد مع تسجيل السبب.
  - [x] مسار الـ API: `POST /api/v1/appointments/{id}/reschedule` لتعديل موعد الكشف مع منع التعارض.
  - [x] إنشاء Feature Test متكامل: `tests/Feature/PatientBookingAndAppointmentsTest.php` (6 اختبارات نجحت 100%).

- [x] **2. تعديل شاشة الحجز المعتمدة (`06_BookingScreen` - `/mobile/booking`)**:
  - [x] تعديل `resources/js/mobile/services/bookingManager.js`:
    - [x] إزالة كود الـ `setTimeout` وتوليد الكود العشوائي الوهمي.
    - [x] استدعاء الـ API الحقيقي `POST /api/v1/appointments` مع تمرير التوكن المخزن وعزل العيادة.
    - [x] معالجة أخطاء عدم توافر الموعد وعرض تنبيه Toast عربي.
    - [x] عند النجاح: التوجيه التلقائي لشاشة نجاح الحجز والتذكرة `09_BookingSuccessScreen` مع تمرير بيانات الموعد.
    - [x] تحديث `BookingFlowService` و `BookingFlowController` لقراءة الموعد الحقيقي وعرضه في شاشة النجاح.

- [x] **3. تقفيل شاشات نجاح وتفاصيل الحجز (Connected Screens)**:
  - [x] تقفيل شاشة `09_BookingSuccessScreen` (`/mobile/booking/success`):
    - [x] عرض كارت تذكرة الكشف الذكية والباركود المولد الحقيقي.
    - [x] زر "إضافة للتقويم" مع توليد ملف `.ics` والتوافق مع تقويم الهاتف وجوجل.
    - [x] زر "عرض تفاصيل الموعد" مع تمرير الـ ID والكود لشاشة التفاصيل.
    - [x] زر "العودة للرئيسية" وزر "سجل مواعيدي".
  - [x] تقفيل شاشة `10_AppointmentDetailsScreen` (`/mobile/booking/appointment-details`):
    - [x] قراءة تفاصيل الموعد الحقيقي من قاعدة البيانات بمعرف الـ ID أو الكود.
    - [x] إظهار العنوان وخريطة الفرع وزر فتح خرائط Google المباشر.
    - [x] إظهار إرشادات التحضير للكشف الطبية والفحوصات المطلوبة.
    - [x] زر إعادة جدولة الموعد وزر إلغاء الموعد الفوري عبر الـ API مع نافذة منبثقة لتحديد السبب.
  - [x] تقفيل شاشة `reschedule-cancel` وربط زر الإلغاء عبر الـ API الفعلي.

- [x] **4. تقفيل شاشة مواعيدي المعتمدة (`11_MyAppointmentsScreen` - `/mobile/appointments`)**:
  - [x] تعديل `AppointmentsService.php` لقراءة بيانات المريض المسجل من جدول `appointments` بدلاً من الـ Mock Array.
  - [x] عرض المواعيد في التبويبات الثلاثة (مواعيد قادمة، مواعيد مكتملة سابقة، مواعيد ملغاة).
  - [x] إظهار كارت Empty State أنيق في حال لم يكن لدى المريض مواعيد في أي تبويب مع زر "احجز موعدك الآن".
  - [x] جعل كل كارت موعد قابلاً للضغط وينقل لشاشة تفاصيل التذكرة `10_AppointmentDetailsScreen`.
  - [x] دعم أزرار الإجراءات السريعة (تعديل الموعد، إلغاء، متابعة الطابور الحي).

- [x] **5. الاختبارات الآلية (Feature Tests)**:
  - [x] كتابة ملف اختبار: `tests/Feature/MobileBookingApiTest.php`:
    - [x] اختبار حجز كشف بنجاح وحفظه في قاعدة البيانات.
    - [x] اختبار منع الحجز المزدوج في نفس التوقيت والفرع.
    - [x] اختبار استعراض مواعيد المريض المسجل فقط دون كشف مواعيد مرضى آخرين (Data Isolation).
    - [x] اختبار إلغاء الموعد وتحديث حالته إلى `cancelled`.

---

## 3. الصفحة الرئيسية والخدمات وبروفايل الطبيب (أولوية 2)
*الهدف: جعل الصفحة الرئيسية والخدمات تعكس بيانات المريض الحقيقية وتتكامل مع شاشة الحجز بدون أي فصل.*

### 📍 الشاشات المعنية:
* `01_HomeScreen` (`/mobile/home`)
* `02_ClinicServicesScreen` (`/mobile/services`)
* `03_DoctorProfileBranchesScreen` (`/mobile/doctor-profile`)

### 📝 قائمة المهام التنفيذية (Todo Tasks):
- [x] **1. شاشة الرئيسية (`01_HomeScreen`)**:
  - [x] قراءة اسم المريض وصورته من ملفه، مع صورة افتراضية عند عدم تسجيل صورة.
  - [x] ربط كارت "موعدك القادم" بموعد المريض القادم من جدول `appointments`، مع استبعاد المواعيد التي انتهت اليوم وإظهار حالة حجز عند عدم وجود موعد.
  - [x] عرض فروع العيادة وساعات العمل وحالة الفتح الحالية من جداول `branches` و`schedules`، وعرض البنرات النشطة من `in_app_banners`.
  - [x] قراءة ضغط الدم والنبض من ملف المريض، وإظهار حالة "غير مسجل" عند عدم وجود قراءات.
  - [x] إخفاء مدخل قائمة الانتظار مؤقتاً مع إبقاء الشاشة ومسارها في الكود؛ الربط بقاعدة البيانات مؤجل.
  - [x] التحقق من روابط الخدمات السريعة للحجز والخدمات والملف الطبي والمواعيد.
- [ ] **2. دليل الخدمات (`02_ClinicServicesScreen`)**:
  - [ ] ربط زر "احجز الفحص الآن" داخل كروت الخدمات ومودال الفحص بنقل المستخدم مباشرة لشاشة الحجز مع تمرير `?service_id={id}` لتحديده تلقائياً.
- [ ] **3. بروفايل الطبيب (`03_DoctorProfileBranchesScreen`)**:
  - [ ] ربط زر "حجز كشف بالفرع" بنقل المستخدم لشاشة الحجز مع تمرير الفرع تلقائياً `?branch_id={id}`.

---

## 4. الملف الطبي والروشتات (أولوية 3)
*الهدف: ربط الملف الطبي ببيانات المريض الفعلية وقاعدة البيانات.*

### 📍 الشاشات المعنية:
* `01_PatientProfileMedicalHistory` (`/mobile/profile`)
* `02_PrescriptionsArchiveScreen` (`/mobile/profile/prescriptions`)

### 📝 قائمة المهام التنفيذية (Todo Tasks):
- [ ] **1. شاشة الملف الطبي (`/mobile/profile`)**:
  - [ ] تعديل `PatientProfileService.php` ليقرأ من كائن `Patient` في جدول `patients` في قاعدة البيانات.
  - [ ] إظهار فصيلة الدم، الطوارئ، الحساسية، والأمراض المزمنة التي سجلها المريض في خطوة التسجيل.
  - [ ] إظهار العدادات الحقيقية (عدد الزيارات الفعلية من جدول `appointments`).
- [ ] **2. شاشة أرشيف الروشتات (`/mobile/profile/prescriptions`)**:
  - [ ] ربط الروشتات بجدول الروشتات أو إظهار شاشة خالية (Empty State) أنيقة إذا لم تكن هناك روشتات مسجلة للمريض بعد، مع زر لحجز أول كشف.

---

## 🚀 خطة التنفيذ الموصى بها للبدء فوراً:
1. **البدء فوراً بـ المجموعة 2 (دورة الحجز والمواعيد)** لأنها تمثل جوهر التطبيق الطبي والخدمة الأساسية التي يدخل المريض من أجلها.
2. تتبع وإتمام كل بند في هذه القائمة مع وضع علامة `[x]` فور الانتهاء والتحقق بالاختبارات الآلية.
