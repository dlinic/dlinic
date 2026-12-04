# Final Delivery Audit — MyClinic (Dlinic)

> **تحديث الإصلاحات (Remediation Round 1):** كل الـ Critical والـ High (C1, H1–H9) تم إصلاحها بـ regression tests أحمر-أخضر. التفاصيل في قسم "حالة الإصلاحات" في نهاية التقرير.

> **النطاق:** الإبلكيشن بالكامل بباك إنده — تطبيق المريض (mobile screens)، Doctor Hub، الـ APIs، الـ services/jobs/webhooks، والتخزين (R2). الداشبورد خارج النطاق إلا حيث يتقاطع مع الشيرد كود.
> **الفرع/الـ SHA:** `saber` @ `2992cf38322bc23a89a1386ac3d5fcc14a2b081e`
> **الوضع:** Deep review — read-only. لم يُعدَّل أي ملف غير هذا التقرير، ولم تُشغَّل migrations على قاعدة `my_clinic`.
> **Stack:** Laravel 12.74، PHP 8.3.6، PHPUnit، Blade + JS، Sanctum، tenancy (single-DB محليًا)، NativePHP 3.3 للـ runtime، وFastlane لبناء الوايت-ليبل.
> **الأدوات:** `composer audit` ✅ 0 · `npm audit --omit=dev` ✅ 0 · `pint --test` ⚠️ drift قديم على مستوى الريبو · semgrep/phpstan/gitleaks غير مثبتة · 770 route تم فحصها.
> **الاختبارات:** Unit 33 ✅ · Modules 25 ✅ · Feature 1801 passed / 10 skipped / 0 failed (آخر تشغيل على نفس الـ SHA).

---

## ملخص سريع — أخطر ٥ مشاكل

1. **Critical — تجاوز مصادقة كامل عبر `?simulator=1`**: أي زائر غير مسجل يفتح كل شاشات `GET /mobile/doctor-admin/*` كطبيب حقيقي لأي عيادة، ويقرأ ملفات المرضى والروشتات والمحادثات. (regression)
2. **High — Paymob: مال يُحصَّل بدون خدمة**: إلغاء فاتورة self-service تلقائيًا عند بدء checkout جديد لا يبطل رابط الدفع القديم؛ لو اتدفع، التسوية ترفض الفاتورة `failed` بدون تفعيل أو استرداد.
3. **High — استرداد فرق إعادة الجدولة يخصم `paid_amount` مرتين**: السجل المالي يقل، وأي استرداد لاحق يدفع أقل من المستحق.
4. **High — استرداد اشتراك مدفوع لا يلغي المدة/الميزات**: العيادة تحتفظ بخدمة مجانية بعد استرداد كامل.
5. **High — تصعيد صلاحيات داخل العيادة**: موظف عنده `manage_staff` فقط يقدر يمنح دوره أي صلاحية (فلوس/اشتراكات/إعدادات/مرضى).

---

## Critical Issues

### C1. تجاوز المصادقة بالكامل عبر `simulator` — قراءة PHI لأي عيادة بدون تسجيل دخول
- **Location:** `app/Http/Middleware/EnsureDoctorAdminAccess.php:555` · `:570-572` · `:600-608` · `:631-663` · `routes/mobile.php:370`
- **Severity:** Critical · **Confidence:** 95 · **Provenance:** regression (commit `2a346dda`)
- **What:** `$isSimulator = $request->has('simulator') || $request->header('X-Simulator') === 'true' || app()->runningUnitTests();` بدون أي فحص للبيئة. عند وجوده بيتخطى فحص الـ 401، وبعدها الـ middleware بيجيب الـ clinic من `clinic_id`/`X-Clinic-ID` ويجيب دكتور حقيقي (`doctor_id` أو أول دكتور) ويعمل `auth('staff')->setUser($doctor)` + `setUserResolver`.
- **Failure scenario:** `GET /mobile/doctor-admin/patients/123?simulator=1&clinic_id=7` بدون أي token/cookie → يرجع ملف المريض الكامل (EMR) لعيادة 7. نفس الشيء لـ `patients`, `patients/{id}/emr`, `prescriptions`, `lab-reports`, `chat/conversations/{id}` (ومرفقاتها), `store-orders` (اسم/هاتف/عنوان العميل), `staff` (بيانات الموظفين), `analytics`, `schedules`, `services-pricing`. المسارات المالية/الكوبونات/الاشتراك محجوبة قبل النقطة دي، لكن باقي الـ Hub مفتوح.
- **Evidence:** سطر 555 بيقيم المتغير في كل البيئات؛ الحارس الوحيد بعده هو منع الـ verbs المعدّلة (`POST/PUT/PATCH/DELETE`) في 570، فكل GET مسموح. الكود القديم كان `if (app()->environment('production')) { ...401... }`.
- **Why it matters:** أعلى تصنيف — بيانات مرضى ووصفات ومحادثات عبر tenant boundaries بدون أي مصادقة.
- **Fix:** احذف wire-up الـ simulator من middleware الإنتاج، أو احصره في `app()->environment(['local','testing'])` + `config('app.debug')`، وضيف authorization حقيقي للقراءة. لا تعتمد على منع الـ verbs فقط.
- **Test hint:** Feature test: guest → `GET /mobile/doctor-admin/patients?simulator=1` لازم يكون 401/302، وأيضًا `X-Simulator: true`؛ ولازم يتشغّل بدون `runningUnitTests()` short-circuit (مثلاً عبر middleware unit test مباشر).
- **Blast radius:** كل routes مجموعة `mobile.doctor-admin.*` (~60+ route) · **Exploitability:** EASY (public, single request).

---

## High Priority

### H1. Paymob: فاتورة self-service ملغاة يمكن دفعها → مال يُحصَّل بدون تفعيل أو استرداد
- **Location:** `Modules/Payment/app/Services/DoctorSubscriptionService.php:659` (تُستدعى من `:286`, `:385`, `:451`) · `Modules/Payment/app/Services/PlatformBillingSettlementService.php:37` · `Modules/Payment/app/Http/Controllers/PaymentWebhookController.php:895-921`
- **Severity:** High · **Confidence:** 86 · **Provenance:** pre-existing
- **What:** كل checkout جديد بينفّذ `cancelUncapturedSelfServicePendingInvoices()` اللي بيحوّل كل فاتورة `pending` بدون `paymob_transaction_id` إلى `failed` — حتى لو لها `paymob_order_id` ورابط دفع شغّال. التسوية بعد كده بترفض أي فاتورة مش `pending` بـ `billing_not_payable` (409) بدون refund.
- **Failure scenario:** الدكتور بدأ تجديد → فاتورة #1 + رابط Paymob. رجع وبدأ تجديد تاني → #1 بقت `failed` و#2 اتcreated. دفع الرابط القديم #1 → Paymob حصّل المبلغ وأرسل webhook صحيح → التسوية ترجع `billing_not_payable`، مفيش outbox/تفعيل/استرداد، والـ webhook يتسجل 409.
- **Fix:** (1) عند إلغاء pending، ألغِ الـ Paymob order/Intention لو الـ API يسمح، أو (2) اقبل التسوية لفاتورة `failed` بسبب `self_service` وأصدر review/refund تلقائيًا بدل رفض صامت.
- **Test hint:** Feature test بترتيب: initiate #1 → initiate #2 → webhook success لـ #1 → assert either activation+outbox أو refund attempt/outbox، ومش 409 صامت.
- **Blast radius:** كل عمليات تجديد/ترقية/إضافة ميزة.

### H2. استرداد فرق إعادة الجدولة يخصم `paid_amount` مرتين
- **Location:** `Modules/Payment/app/Services/PaymobRefundService.php:845` · `Modules/Appointment/app/Services/AppointmentService.php:1408`, `:1571`, `:1590-1607`
- **Severity:** High · **Confidence:** 86 · **Provenance:** pre-existing
- **What:** إعادة الجدولة بتحدّث `paid_amount = newPrice` قبل ما تصدر استرداد الفرق. بعد نجاح الاسترداد، `settleAppointmentForContext()` في فرع `reschedule_price_diff` بتنقص `paid_amount` تاني بمبلغ الاسترداد.
- **Failure scenario:** موعد مدفوع 500 → إعادة جدولة لخدمة 300: `paid_amount=300`, refund=200. بعد نجاح الاسترداد: `paid_amount = 300-200 = 100` بدل 300. لاحقًا لو الموعد اتلغى واستُرد، النظام يسترد 100 بدل 300 → المريض يخسر 200، والتقارير المالية أقل من الواقع.
- **Fix:** في فرع `reschedule_price_diff` ممنوع خصم `paid_amount` مرة تانية؛ الحالة المالية اتعملت already في `AppointmentService`. عدّل الـ settlement ليحدّث status/remaining فقط.
- **Test hint:** Feature test: reschedule 500→300 مع mock refund success → `assertDatabaseHas appointments paid_amount=300`، ثم cancel+refund → refund attempt = 300.

### H3. استرداد اشتراك مدفوع لا يلغي المدة أو الميزات
- **Location:** `Modules/Payment/app/Services/PlatformBillingRefundService.php:579-600` · `Modules/Payment/app/Services/PlatformBillingActivationService.php:57-90`
- **Severity:** High · **Confidence:** 80 · **Provenance:** pre-existing
- **What:** نجاح الاسترداد بيحدّث `payment_status`, `refunded_amount`, `refund_reason`, `refunded_at`, `refund_reference` فقط. لا يوجد أي كود بيقصّر `clinics.ends_at` أو يعطّل `clinic_features` بعد refund كامل، ولا listener بيعكس التفعيل.
- **Failure scenario:** اشتراك 12 شهر (12,000) → التفعيل يمدد `ends_at` ويفعّل الميزات → Admin يعمل refund كامل → الفلوس ترجع لكن العيادة تحتفظ بـ 12 شهر وميزات مجانًا.
- **Fix:** عند `is_fully_refunded`: أعد حساب `ends_at` (اطرح مدة الفاتورة أو ارجع لآخر billing صالح)، وعطّل ميزات الباقة/الإضافات اللي كانت من هذه الفاتورة، وسجّل activity log. غلّفها في transaction واحد.
- **Test hint:** Feature test: paid renewal → activation → full refund → assert `ends_at` رجع و`clinic_features` اتغيرت.

### H4. تصعيد صلاحيات: `manage_staff` يمنح دوره أي صلاحية
- **Location:** `Modules/Clinic/app/Services/RoleManagementService.php:128-160`, `:255-276` · `Modules/Clinic/routes/api.php:136-145` · `app/Http/Middleware/CheckStaffPermission.php:62-92`
- **Severity:** High · **Confidence:** 85 · **Provenance:** pre-existing
- **What:** `updateRole()` بتجيب الدور بـ `clinic_id` فقط (مش شرط إنه دور المستخدم نفسه)، و`syncRolePermissions()` بتزامن أي مفاتيح permissions نشطة ومفعّلة. أي موظف عنده `manage_staff` يقدر يعدّل دوره (أو دور زميل) ويضيف `manage_billing`, `manage_subscriptions`, `manage_clinic_settings`, `manage_patients`...
- **Failure scenario:** سكرتير بـ `manage_staff` فقط → `PUT /api/v1/doctor/roles/{ownRoleId}` بـ `permissions` واسعة → الطلب يعدي `staff.permission:manage_staff,manage_clinic_settings` → دوره يتوسّع → يدخل صفحات الفلوس/الاشتراك/المرضى.
- **Fix:** امنع تعديل دور المستخدم الحالي/الأدوار الممنوحة لنفس الـ actor، أو حدد سقف permissions لا يمكن تجاوزه إلا من doctor؛ وتحقق أن كل مفتاح مُمرَّر مسموح للـ actor. يفضّل permission `manage_roles` منفصلة عن `manage_staff`.
- **Test hint:** Feature test: secretary w/ manage_staff يحاول يضيف `manage_billing` لدوره → 403، ولدور تاني → 403/مسموح بسقف.

### H5. Blocked phone يعيد تسجيل الدخول عبر legacy endpoint + tokens دائمة
- **Location:** `Modules/Auth/app/Services/UnifiedAuthService.php:2053-2089` · `Modules/Auth/routes/api.php:52-53` · `config/sanctum.php:53`
- **Severity:** High · **Confidence:** 85 · **Provenance:** pre-existing
- **What:** `legacyStaffLogin()` مابيفحصش `isPhoneBlocked()` ولا `kyc_status` (عكس `staffLogin()` في `:529` و`:599`). كمان التوكن الناتج `expiresAt = null` لو مش forced password change، و`sanctum.expiration = null` → توكن دائم.
- **Failure scenario:** Admin يعمل block لرقم → المستخدم يدخل `POST /api/staff/login` بـ email/password → توكن جديد شغّال على endpoints ستاف مش مغطاة بـ `EnsureTokenMatchesClinicWorkspace` (مثل تحميل روشتة/تقرير عبر `PatientSubScreensController:421-437` و`EnsureTelehealthParticipantAccess`). الحظر مالوش أثر كامل.
- **Fix:** أضف `isPhoneBlocked` + `kyc_status` في `legacyStaffLogin`، وحط expiry افتراضي للتوكنات deprecated أو احذف legacy routes بعد migration.
- **Test hint:** Feature test: block phone → legacy login → 403؛ وتوكن legacy له `expires_at` غير null.

### H6. Telemetry عام بدون مصادقة يكتب في `build_logs` لأي عيادة
- **Location:** `Modules/Clinic/routes/api.php:52` · `Modules/Clinic/app/Services/ClinicAppTelemetryService.php:19-46` · `Modules/Clinic/app/Http/Requests/ReportClinicAppTelemetryRequest.php:16-24`
- **Severity:** High · **Confidence:** 85 · **Provenance:** pre-existing
- **What:** `POST /api/v1/clinic-app/telemetry` بدون auth/throttle، والـ payload بيحدد `clinic_id`/`slug`. الـ service بتجيب app العيادة، ولو مش موجودة بترجع `ClinicApp::first()`، وتضيف سطر فيه `app_version`/`build_id` (max 50، ويقبل newlines) إلى `build_logs` (longText) المعروض كـ build log في الأدمن.
- **Failure scenario:** مهاجم يرسل `clinic_id` لأي عيادة مع `app_version` فيه أسطر مزيفة → يزوّر سجل البناء ويضخّم العمود بلا حد. لو العيادة مالهاش app row، الكتابة تروح لعيادة تانية (fallback).
- **Fix:** احذف fallback لـ `ClinicApp::first()`، واطلب توقيع/توكن app-specific (أو على الأقل throttle + تجاهل أي clinic لا يطابق الـ slug/token)، وامنع الـ newlines في `app_version`/`build_id`.
- **Test hint:** Feature test: telemetry بدون توقيع → 401/422؛ ومع `clinic_id` مختلف عن app token → ممنوع؛ وassert أن `build_logs` مش بتتقبل newlines.

### H7. قراءة بيانات موعد عيادة أخرى عبر تغيير رقم الهاتف
- **Location:** `app/Services/Mobile/BookingFlowService.php:781` (`phone` equality) · `app/Http/Controllers/Mobile/PatientSubScreensController.php:209-216` (تغيير phone بدون OTP) · `routes/mobile.php:275`
- **Severity:** High · **Confidence:** 80 · **Provenance:** pre-existing
- **What:** `canViewAppointment()` بتسمح لو `actor.phone === appointment.patient.phone` بدون التحقق من الـ patient identity/clinic. وبما إن المريض يقدر يغيّر `phone` من البروفايل بدون تحقق، ممكن ينتحل رقم مريض في عيادة تانية.
- **Failure scenario:** مريض عيادة A يعدّل رقمه لرقم الضحية في عيادة B (التفرد على `(clinic_id, phone)` فيسمح)، ثم `GET /mobile/booking/appointment-details?appointment_id=<victim id>` بدون clinic cookie → يرجع اسم/هاتف المريض والطبيب والفرع والموعد والدفع.
- **Fix:** اربط قرار الوصول بـ `patient_id`/`appointment.patient_id` (والـ tenant) مش بالهاتف؛ واطلب OTP عند تغيير الهاتف.
- **Test hint:** Feature test: مريض A يغيّر phone لرقم مريض B → يفتح موعد B → 403/404.

### H8. Capture بعد انتهاء المهلة يُسقَط بدون review أو refund
- **Location:** `Modules/Payment/app/Services/PaymentStateMachine.php:223-227` · `Modules/Payment/app/Http/Controllers/PaymentWebhookController.php:561-574`
- **Severity:** High · **Confidence:** 80 · **Provenance:** pre-existing
- **What:** لو الـ appointment اتلغى/اترفض قبل معالجة الـ webhook، `settleCapturedPaymob()` بترجع `out_of_order` بسبب `appointment->status ∈ [rejected, cancelled, ...]`، والـ controller بيرجع حالة غير `processed` بدون `recordLateCaptureForReview` (اللي بتتنادى فقط لو الـ payment نفسه مش pending).
- **Failure scenario:** مهلة الدفع 10:00؛ المريض دفع 10:00:05؛ command/طلب تاني ألغى الموعد؛ الـ webhook الصحيح يوصل → `out_of_order`؛ الفلوس متحصلة، الحجز مرفوض، مفيش review/refund.
- **Fix:** عند `out_of_order` الناتج عن appointment مغلق، سجّل late-capture review + أنشئ refund attempt تلقائيًا (أو alert)، متسيبش الحالة صامتة.
- **Test hint:** Feature test: reject appointment ثم webhook success → refund attempt/review موجود.

### H9. الـ white-label build بيعمل simulate افتراضيًا وينتج artifacts وهمية "ready"
- **Location:** `config/clinicapps.php:24` · `.env.example:105` · `Modules/Clinic/app/Services/ClinicAppService.php:213`, `:243-263`, `:906-958`
- **Severity:** High (delivery risk) · **Confidence:** 82 · **Provenance:** pre-existing
- **What:** `CLINIC_APPS_SIMULATE_BUILD` افتراضيًا `true`. الـ trigger بيكتب ملفات نصية `.aab`/`.ipa`، يحط `status=ready`، ويخزن روابط تحميل، والرسالة "completed successfully" بدون أي تمييز إنها simulated.
- **Failure scenario:** نشر بـ `.env.example` → الضغط على Build → حالة `ready` وملف "AAB" نصي → فريق النشر يتعامل معاه كأنه حقيقي.
- **Fix:** اجعل الـ default `false` في `.env.example`، وارفض الـ simulate في production أو على الأقل وضّح `[SIMULATED]` في الـ status/response، ولا تسمح بـ `ready` بدون build حقيقي.
- **Test hint:** Config/deploy test: production env + simulate=true → يرفض/يحذر؛ والـ UI يوضح simulated.

---

## Medium Priority

### M1. قراءة metadata عيادة أخرى عبر `/api/v1/workspace/current?clinic_id=`
- **Location:** `Modules/Clinic/app/Services/WorkspaceService.php:439-442` · route `Modules/Clinic/routes/api.php:22-24`
- **Severity:** Medium · **Confidence:** 85 · **What:** فرع الـ staff بيستخدم `$requestedClinicId` بدون التأكد أن الموظف عضو في العيادة دي.
- **Scenario:** سكرتير عيادة A يطلب `?clinic_id=999` → اسم العيادة/الطبيب/التخصص/الفروع وعناوينها وأرقامها. (بيانات metadata مش سجلات مرضى).
- **Fix:** تحقق من العضوية (`ClinicStaff::where('phone'...)->where('clinic_id',...)->exists()`) قبل الإرجاع.
- **Test:** Feature: staff A → clinic B → 403/404.

### M2. استردادات `appointment_refund` / `appointment_cancel_reject` لا تُحدّث الموعد بعد النجاح المتأخر
- **Location:** `Modules/Payment/app/Services/PaymobRefundService.php:789-850` (الفروع: `admin_refund`, `doctor_admin_refund`, `reschedule_price_diff` فقط)
- **Severity:** Medium · **Confidence:** 80 · **What:** لو نتيجة الاسترداد غير معروفة ثم تأكدت لاحقًا، الموعد يفضل `payment_status=paid` رغم الاسترداد.
- **Scenario:** رفض موعد مدفوع → refund timeout → `refund_verifying`؛ لاحقًا reconcile/webhook يؤكد الاسترداد → payment `refunded` لكن appointment لسه `paid` → إيرادات مبالغ فيها ونزاعات مالية.
- **Fix:** أضف معالجة للسياقين في `settleAppointmentForContext` (مثل `admin_refund`).

### M3. تعديل فاتورة لها Paymob order شغّال يسبب رفض الـ capture
- **Location:** `Modules/Payment/app/Services/BillingService.php:361`, `:797`
- **Severity:** Medium · **Confidence:** 80 · **What:** الحراسة على `paymob_transaction_id` فقط، مش `paymob_order_id`؛ فاتورة pending برابط دفع مفتوح يمكن تعديل مبلغها/حالتها يدويًا → الـ capture بعدها `amount_mismatch`/`billing_not_payable`.
- **Fix:** امنع أي تعديل/تغيير حالة لو `paymob_order_id` موجود و`payment_status='pending'` (أو ألغِ الـ order أولًا).

### M4. بيانات عيادة موقوفة عبر cookie `active_clinic_id` غير المشفّر
- **Location:** `Modules/Clinic/app/Http/Controllers/ClinicPolicyController.php:344-346` · `app/Http/Middleware/IdentifyTenant.php:191-198` · `bootstrap/app.php:57-64`
- **Severity:** Medium · **Confidence:** 80 · **What:** `resolvePublicClinic()` بترجع الـ tenant الحالي بدون إعادة فحص `status`، و`IdentifyTenant` بتقرأ الكوكي بدون فلترة status، والكوكي مستثنى من التشفير.
- **Scenario:** `GET /api/v1/public/contact-us` + `Cookie: active_clinic_id=<suspended id>` → سياسة/بيانات تواصل عيادة موقوفة (المفروض 404).
- **Fix:** أعد فحص `status='active'` في fallback الـ tenant، وفلتر الـ tenant cookie بالحالة.

### M5. Public policy API: كتابة على GET + reconnect لقاعدة التينانت + بلا throttle
- **Location:** `Modules/Clinic/app/Http/Controllers/ClinicPolicyController.php:270-289`, `:359-369` · `Modules/Clinic/app/Models/ClinicPolicy.php:236-255` · `Modules/Clinic/routes/api.php:30-48`
- **Severity:** Medium · **Confidence:** 80 · **What:** كل GET عام بينفّذ `getOrCreatePolicy()` (insert/update محتمل) و`switchDatabase()` (purge+reconnect)، ومفيش throttle على `/api/v1/public/*`.
- **Scenario:** تكرار `GET ?clinic_id=N` → إنشاء صفوف افتراضية لعيادات لم تُزرع + إعادة اتصال DB لكل طلب + enumeration عبر 200/404.
- **Fix:** افصل defaults عن GET (seed عند إنشاء العيادة)، وأضف `throttle` للـ public API، وتجنّب reconnect متكرر بنفس الطلب.

### M6. تعديل التطبيق بعد build يخلي الحالة `ready` ويخدم artifact قديم
- **Location:** `Modules/Clinic/app/Services/ClinicAppService.php:172-181`, `:974-1008` · `Modules/Clinic/app/Observers/ClinicAppObserver.php:22-33`
- **Severity:** Medium · **Confidence:** 85 · **What:** تعديل الاسم/package/الألوان لا يبطل البناء؛ والتحميل يحسب المسار من الإعداد الحالي فيرجع artifact قديم أو 404 حسب `version`.
- **Fix:** عند أي تغيير مؤثر على الـ build، أعد `status=draft` وأفرغ/أرشف artifacts؛ أو اربط artifact بهاش إعدادات.

### M7. إطلاق build بدون package/bundle/icon
- **Location:** `Modules/Clinic/app/Services/ClinicAppService.php:211-343`, `:659-670` · `Modules/Clinic/app/Services/ClinicService.php:289-296` · `resources/views/admin/clinic_apps/index.blade.php:145-150`
- **Severity:** Medium · **Confidence:** 85 · **What:** `triggerBuild()` بتتحقق فقط من `status=building`؛ عيادة white-label جديدة بدون `android_package_name`/`ios_bundle_id` تقدر تعمل build يفشل دائمًا أو ينتج config فاضي.
- **Fix:** readiness gate قبل الـ build (package/bundle/version/icon/splash) + تعطيل الزرار في الـ UI.

### M8. Build يعلّق في `building` لو الـ dispatch فشل أو مفيش worker
- **Location:** `Modules/Clinic/app/Services/ClinicAppService.php:290-337` · `config/clinicapps.php:31-35` · `routes/console.php`
- **Severity:** Medium · **Confidence:** 80 · **What:** `building` يتكتب داخل transaction قبل dispatch برّه try/catch؛ مفيش reaper للأبنية العالقة، والحارس بيمنع أي retry.
- **Fix:** dispatch داخل try/catch مع rollback/إعادة الحالة، أضف stale-build reaper scheduled command، وتحقق من consumer queue في النشر.

### M9. تحميل تاريخ الشات بالكامل بدون حد
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:4083`, `:4120`
- **Severity:** Medium · **Confidence:** 90 · **What:** `$conversation->messages()->orderBy('created_at')->get()` بدون `limit`/cursor في inbox وفي فتح المحادثة.
- **Scenario:** محادثة 50k رسالة → 50k model + JSON في كل تحميل inbox (بيختار أحدث محادثة تلقائيًا).
- **Fix:** `paginate(50)`/cursor + تحميل الأقدم عند الطلب.

### M10. تقرير الإيرادات يحمّل نفس المدفوعات مرتين بكامل الموديلات
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:3242-3245`, `:3269-3272`
- **Severity:** Medium · **Confidence:** 90 · **What:** استعلامان متطابقان `->with(...)->get()` لتجميع الخدمة والفرع بعد 5 aggregates.
- **Fix:** استعلام `selectRaw('SUM(amount) as revenue, COUNT(*) as count')->groupBy(...)` واحد لكل تجميع، أو مرر النتائج من استعلام واحد.

### M11. Feature flags تُحسب ~40–60 استعلامًا لكل صفحة Doctor Hub
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:29-33`, `:116-121`, `:297-310`, `:2456-2518` (70 استدعاء `Schema::hasTable` في الملف)
- **Severity:** Medium · **Confidence:** 88 · **What:** كل capability/feature بتعمل `hasTable` + feature + clinic_features، مرتين (system + active)، بدون cache، مع أن `Modules/Clinic/app/Services/ClinicFeatureService.php:221,424` بيستخدم `Cache::remember(...,600)` وبيتم invalidation في `:2213-2214`.
- **Fix:** استخدم الـ cache الموجود أو memoize على مستوى الطلب، وخزّن نتيجة `hasTable` في static.

### M12. `whereDate` يلغي فهارس التواريخ في المدفوعات والمواعيد
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:968`, `:1006`, `:3221-3226`, `:5457` · `Modules/Appointment/app/Services/QueueService.php:64,94,110,132,160,236`
- **Severity:** Medium · **Confidence:** 85 · **What:** `whereDate('payments.paid_at', ...)` و`whereDate('appointment_date', ...)` تتcompile إلى `date(col)=?` فلا تستخدم `appointments_clinic_date_idx` ولا أي فهرس على `paid_at` (غير موجود أصلًا).
- **Fix:** استخدم نطاق `[start, end)` بدل `whereDate`, وأضف فهرس `(clinic_id, paid_at)` / `(appointments_clinic_id, appointment_date)`.

### M13. البث الجماعي: insert لكل مريض + FCM متزامن داخل الطلب
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:3481`, `:3508-3538` · `app/Http/Controllers/Mobile/DoctorAdminHubController.php:1607-1614`
- **Severity:** Medium · **Confidence:** 90 · **What:** تحميل كل المرضى ثم `create()` لكل واحد ثم `send()` لـ FCM في نفس الطلب.
- **Scenario:** 20k مريض → 20k insert + HTTP call طويل، partial writes، وretry يكرر كل الصفوف.
- **Fix:** queued job + `insert()` chunks + `afterCommit` + idempotency للمحتوى.

### M14. أرشيف الروشتات غير مقسّم لصفحات
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:5913`, `:5944-5948`
- **Severity:** Medium · **Confidence:** 88 · **What:** `->latest(...)->latest('id')->get()` بدون `paginate/limit` مع relations، و3 إحصاءات `whereMonth/whereYear` على نفس الجدول.
- **Fix:** `paginate(25)` + إحصاءات بـ `selectRaw`/نطاقات تاريخ مفهرسة.

### M15. دليل المرضى يعيد عدّاً ثقيلاً 5 مرات ويحمّل تاريخ كل مريض
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:5696-5699`, `:5744-5765`
- **Severity:** Medium · **Confidence:** 84 · **What:** 4 counts + pagination count على scope فيه 3 EXISTS، ثم تحميل كل مواعيد مرضى الصفحة لاختيار آخر موعد.
- **Fix:** cache للإحصاءات، واستعلام `MAX(appointment_date)` مجمّع لكل patient_id بدل تحميل الكل.

### M16. N+1 في قائمة مكالمات الفيديو
- **Location:** `app/Services/Mobile/DoctorAdminHubService.php:1219-1243`
- **Severity:** Low · **Confidence:** 93 · **What:** داخل `map` لكل call: `Schema::hasTable('prescriptions')` + استعلام روشتة.
- **Fix:** preload `whereIn('video_call_id'/'appointment_id', $ids)` مرة واحدة + memoize hasTable.

---

## Low Priority / Hardening

- **L1. لا توجد Security Headers middleware** (`X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, HSTS/CSP). الصفحات العامة قابلة للتضمين في iframe. *(hardening — Medium/Low)*
- **L2. `php artisan route:cache` سيفشل** لوجود 18 Route Closure في `routes/*.php` و`Modules/*/routes/*.php` (مثل `routes/api.php:8` و`routes/mobile.php:92-94`). يفضل تحويلها لكونترولرات/`Route::view` للـ deploy caching.
- **L3. ملفات runtime متتبعة في git:** 17 ملف `storage/framework/clinic-operation-locks/*.lock` داخل الريبو. أضف `/storage/framework/clinic-operation-locks` إلى `.gitignore` وامسحها من الـ index.
- **L4. Pint drift** على مستوى الريبو (قديم، مش من التغييرات الأخيرة) — شغّل `vendor/bin/pint` مرة واحدة في PR منفصل.

---

## Needs verification (بدون Severity)

1. **Paymob: نجاح لاحق بعد فشل نهائي يُرفض كـ `attempt_mismatch`** — `Modules/Payment/app/Services/PaymentStateMachine.php:152` · confidence 68. يعتمد على سلوك Paymob في إعادة المحاولة على نفس الـ order. *الفحص الحاسم:* webhook تجريبي بـ T1 فاشل ثم T2 ناجح.
2. **Account enumeration بتوقيت `/api/v1/auth/forgot-password`** — `Modules/Auth/app/Services/UnifiedAuthService.php:1267-1280` · confidence 70. يحتاج مزوّد SMS حقيقي لقياس الفرق.
3. **`X-Clinic-ID` يتقدم على عيادة الـ staff في مسار web** — `app/Services/Mobile/DoctorAdminHubService.php:45-54` · `app/Http/Middleware/EnsureDoctorAdminAccess.php:409-440` · confidence 60. يحتاج تأكيد إن عندكم web-login لأطباء (User مركزي يطابق ClinicStaff).
4. **عدم التحقق من أبعاد icon/splash** — `Modules/Clinic/app/Http/Requests/ClinicAppRequest.php:41-42` · confidence 65. يعتمد على Fastfile غير الموجود في الريبو.
5. **ثغرات denylist للامتدادات في MediaCompressionService** (shtm/xht/xml/xsl/mht) — غير مؤكدة؛ تعتمد على إعداد webserver. *(Recommendation)*

---

## أقسام المحاور

### Testing
- ✅ 1859 اختبار أخضر على نفس الـ SHA (Unit 33, Modules 25, Feature 1801) + 10 skipped.
- ❌ **فجوة حرجة:** لا يوجد اختبار يغطي `?simulator=1` لأن `runningUnitTests()` يفعّل وضع المعاينة دائمًا — الاختبارات لا تستطيع كشف C1.
- ❌ **MySQL concurrency suite** (5 اختبارات) لا يعمل في التشغيل الافتراضي: `ConcurrentAppointmentBookingMysqlTest`, `ConcurrentPaymobSettlementMysqlTest`, `AdminNotificationMysqlTest`, `RefundSchemaMysqlTest` — تحتاج `tests/Support/phpunit.mysql-concurrency.xml`.
- ⚠️ WebP tests skip (GD webp غير مفعّل) — `MediaCompressionServiceTest`, `StorageAndChatSecurityAuditTest`.
- ⚠️ اختبارات adversarial تتخطى عند غياب جداول (`AdversarialSection3And4AuditTest`) — يجب ضبط migrations في بيئة الاختبار.
- ❌ لا E2E يغطي: Paymob cancel→capture، reschedule refund، subscription refund revoke.

### Security
- **FAIL:** Authorization chain (C1, H4, H7) · **FAIL:** Integrity/logs (H6) · **FAIL:** Auth failures (H5).
- **PASS:** OTP hashing/expiry/reuse/attempt cap، fixed code محصور local/testing، dual IP+phone throttles، session regeneration، HMAC Paymob، secret sanitization، upload MIME/size/private disks، no tracked secrets، composer/npm audit.
- **N/A / Hardening:** security headers (L1)، CSP.

### N+1
- M9 (chat history)، M16 (video calls)، M15 (patient directory)، M11 (feature flags/hasTable)، M13 (broadcast).

### Indexes
- ناقص: `payments(clinic_id, paid_at)`، `chat_conversations(clinic_id, last_message_at)` (M12, DB finding 12).
- موجود وسليم: `appointments(clinic_id,status)`, `(clinic_id,appointment_date)`, unique idempotency؛ `payments(clinic_id,status)` + unique paymob ids؛ prescriptions/lab `(clinic_id,patient_id)`.

### Pagination
- ❌ غير مقسّم: prescriptions (M14)، chat (M9)، broadcast targets (M13).
- ✅ مقسّم: notifications (limit 100)، chat API messages (`per_page`)، patient directory (paginate).

### Images
- ✅ `MediaCompressionService`: WebP conversion بجودة profile، EXIF strip (JPEG)، size limits، detect MIME، dangerous MIME denylist.
- ⚠️ لا تحقق من أبعاد icon/splash (Needs verification #4)؛ لا تحقق statically من `loading="lazy"`/width-height لكل الصور (تحتاج تدقيق UI).

### Caching
- ✅ `ClinicFeatureService` يستخدم `Cache::remember(600)` + invalidation.
- ❌ `DoctorAdminHubService` لا يستخدمه في capabilities (M11)؛ layout/header/side-drawer إعادة استعلام Clinic لكل صفحة (Recommendation).
- ⚠️ route:cache غير جاهز (L2).

### Skeleton loading
- 58 ملف mobile فيه `animate-pulse` — تغطية جزئية جيدة. 24 شاشة doctor-admin فيها `fetch`؛ تحتاج جولة UI للتأكد من skeleton لكل قائمة async. لم يتم قياسها آليًا في هذه المراجعة.

### Performance
- لم يتم قياس query counts/زمن كل صفحة آليًا (Telescope موجود في الريبو لكن لم يُستخدم في وضع read-only). التقديرات أعلاه مبنية على code trace وأحجام واقعية.
- أثقل النقاط المرشحة: Doctor Hub dashboard/calendar (M11+M12)، revenue report (M10)، chat inbox (M9)، patient directory (M15).

### NativePHP / Fastlane white-label
- المسار الفعلي: Admin `ClinicAppController` → `ClinicAppService::triggerBuild` → transaction (`status=building`) → `BuildClinicAppJob` → `fastlane android|ios build` عبر `Process` (args array، آمن من command injection) → `storage/app/private/builds/{clinic_id}` → تنزيل من لوحة الأدمن.
- ✅ لا command injection في مسار البناء؛ artifacts private؛ workspace معزول + `Cache::lock`؛ لا keystore/.env متتبع.
- ❌ simulate افتراضي (H9)؛ status/artifacts قديمة بعد التعديل (M6)؛ مفيش readiness gate (M7)؛ stuck building (M8).
- ❌ **لم يمكن التحقق:** لا يوجد `Fastfile`/`fastlane/`/`Gemfile` في الريبو و`CLINIC_APPS_BUILD_PROJECT_PATH` فارغ في `.env.example` — لذلك lanes/التوقيع/keystore/حجم الأيقونات الفعلي غير قابل للمراجعة.

---

## النقاط الكويسة اللي شغالة صح
1. **OTP core قوي:** hashed، expiry، single-use، ربط بالحساب/العيادة، حد 3 محاولات، throttles مزدوجة IP+phone، والكود الثابت `000000` محصور في local/testing فقط.
2. **Paymob HMAC** مبني بترتيب الحقول الصحيح لـ POST/GET، fail-closed عند سر فارغ/mock، وصفحات الرجوع read-only لا تغيّر الحالة؛ اللوجات منقّحة من hmac/PAN/PII.
3. **الرفع والتخزين:** أسماء عشوائية، رفض امتدادات خطرة، private disk للملفات الطبية، فحص ownership في التحميل، ومنع traversal.
4. **الاختبارات:** تغطية واسعة (1859) تشمل adversarial/security suites، وسكربتات محاكي وأدلة E2E موجودة.
5. **Rate limiting** شامل وموزّع على IP+phone للـ auth/OTP/booking/payment.

---

## ترتيب الإصلاح المقترح حسب الأولوية

1. **C1 — simulator bypass** (فورًا، قبل أي تسليم): إزالة الـ bypass من الإنتاج + regression test لا يعتمد على `runningUnitTests()`.
2. **H4 — تصعيد الصلاحيات**، **H5 — blocked phones/tokens**: إغلاق مسارات التصعيد وإعادة المصادقة.
3. **H1, H2, H3, H8 — مسائل الفلوس**: منع capture بدون خدمة/استرداد، تصحيح paid_amount، إلغاء المدة/الميزات عند refund، late-capture review.
4. **H6, H7 — بيانات/كتابة غير مصرح بها**: telemetry موقّع، وربط الموعد بالـ patient_id.
5. **H9 — simulate default**: اجعله false في production وأوضح الـ UI.
6. **M1–M8** (الأمان/الـ build correctness)، ثم **M9–M16** (الأداء)، ثم **L1–L4**.
7. تشغيل **MySQL concurrency suite** + WebP قبل التسليم.

---

## أي حاجة ما قدرتش أختبرها وليه
- **Fastlane lanes/التوقيع/keystore:** الملفات خارج الريبو (`CLINIC_APPS_BUILD_PROJECT_PATH` فارغ) — لم أستطع مراجعة الـ build الحقيقي ولا أيقونات/سبلاش.
- **قياس أداء كل صفحة (queries/ms/memory):** المراجعة read-only؛ لم أشغّل Telescope/DB profiling على بيانات إنتاج.
- **إرسال SMS/WhatsApp حقيقي:** لم أختبر توقيت enumeration (Needs verification #2).
- **سلوك Paymob الفعلي لإعادة المحاولة على نفس الـ order:** يحتاج sandbox/webhook حقيقي (Needs verification #1).
- **Security headers الفعلية على production web server:** غير موجودة في الكود، لكن قد تُضاف على reverse proxy خارج الريبو.
- **تغطية skeleton/الصور بصريًا على كل الشاشات:** تحتاج جولة UI/E2E بصرية كاملة.

---

## Prompt to fix all issues

```text
Fix the following findings in /home/mosaber/laravel_projects/my_clinic (branch saber), in this order, one at a time, with a red-green regression test for each:

1) CRITICAL C1: Remove the unauthenticated simulator bypass in app/Http/Middleware/EnsureDoctorAdminAccess.php:555.
   - Gate ?simulator / X-Simulator to app()->environment(['local','testing']) AND config('app.debug').
   - Never bind a real doctor for guests in production. Add Feature tests (guest + header) asserting 401/302 without runningUnitTests() short-circuit.

2) HIGH H4: Stop privilege escalation in Modules/Clinic/app/Services/RoleManagementService.php:128-160,255-276.
   - Block editing the actor's own role and cap granted permissions to the actor's level.
   - Add test: secretary with manage_staff cannot grant manage_billing/manage_clinic_settings.

3) HIGH H5: Add isPhoneBlocked() + kyc_status checks to legacyStaffLogin (Modules/Auth/app/Services/UnifiedAuthService.php:2053-2089) and give legacy tokens an expiry.

4) HIGH H1: In DoctorSubscriptionService::cancelUncapturedSelfServicePendingInvoices (line 659) cancel/void the Paymob order or accept later settlement of a failed self-service invoice with refund/outbox instead of billing_not_payable.
   Add test: initiate #1, initiate #2, webhook success for #1 → activation or refund attempt, never silent 409.

5) HIGH H2: Remove the second paid_amount subtraction in PaymobRefundService.php:845 (reschedule_price_diff).
   Test: reschedule 500→300 then refund 200 → paid_amount stays 300.

6) HIGH H3: On full platform refund (PlatformBillingRefundService settleConfirmedAttempt) revert clinics.ends_at and disable features activated by that invoice, inside one transaction.
   Test: renew 12m → activate → full refund → ends_at reverted + features disabled.

7) HIGH H8: On out_of_order due to a closed appointment (PaymentWebhookController:561-574 / PaymentStateMachine:223), create a late-capture review + refund attempt automatically.

8) HIGH H6: Secure POST /api/v1/clinic-app/telemetry (Modules/Clinic/routes/api.php:52):
   - Remove ClinicApp::first() fallback, require app-bound signature/token, throttle, reject newlines in app_version/build_id.

9) HIGH H7: Bind appointment access to patient_id/tenant, not phone equality (BookingFlowService:781); require OTP to change patient phone (PatientSubScreensController:209-216).

10) HIGH H9: Set CLINIC_APPS_SIMULATE_BUILD=false in .env.example, fail build in production when simulate=true, and mark simulated artifacts in status/UI.

11) MEDIUM M1-M8 and LOW L1-L4: apply the documented fixes (workspace membership check, refund context settlement, live paymob_order_id edit guard, suspended-clinic status check, public policy GET side effects + throttle, build invalidation/readiness/stuck reaper, security headers, route closures for route:cache, untrack lock files, run pint).

12) PERFORMANCE M9-M16: add pagination/cursor to chat, single aggregate queries for revenue, cache memoized feature flags/hasTable, replace whereDate with ranges + add indexes (payments(clinic_id,paid_at), chat_conversations(clinic_id,last_message_at)), queue broadcast fan-out, paginate prescriptions, MAX(last visit) for patient directory, preload prescriptions for video calls.

After each fix: run the related tests, then the full Feature suite, and re-run this audit's focused areas. Do not push without explicit approval.
```

---

## حالة الإصلاحات — Remediation Round 1 (Critical + High)

كل إصلاح اتعمل بمنهجية أحمر-أخضر: الاختبار اتكتب الأول، اتأكد إنه **يفشل** على الكود الحالي (RED)، ثم الإصلاح، ثم نجاح (GREEN) بدون انحدار.

| # | الحالة | الإصلاح (file) | الـ Regression Test |
|---|---|---|---|
| **C1** simulator bypass | ✅ مقفولة | `EnsureDoctorAdminAccess::isSimulatorRequest()` — المعاينة مسموحة فقط في local/testing؛ production يقفل 401/302 كامل | `tests/Unit/EnsureDoctorAdminAccessSimulatorTest.php` (5 اختبارات) — كان أحمر: query/header بيعديوا في production |
| **H1** capture على فاتورة self-service ملغاة | ✅ مقفولة | `PlatformBillingSettlementService` — فاتورة `failed` بلا `paymob_transaction_id` وسببها `self_service:` تُقبل للتسوية | `DoctorSubscriptionTest::test_captured_payment_on_auto_cancelled_self_service_invoice_still_settles` — كان 409 صامت |
| **H2** خصم `paid_amount` مرتين | ✅ مقفولة | `PaymobRefundService::settleAppointmentForContext` — فرع `reschedule_price_diff` لم يعد يخصم المبلغ | `PaymobRescheduleRefundAccountingTest` — كان `paid_amount` بيبقى 100 بدل 300 |
| **H3** refund لا يلغي المدة/الميزات | ✅ مقفولة | `PlatformBillingRefundService::revokeActivatedEntitlements()` — استرداد كامل يرجع `ends_at` لآخر فترة مدفوعة ويعطّل ميزات الفاتورة غير المضمّنة بالباقة | `DoctorSubscriptionTest::test_full_platform_refund_revokes_activated_subscription_period` |
| **H4** تصعيد صلاحيات `manage_staff` | ✅ مقفولة | `RoleManagementService::authorizeRoleMutation/authorizeRoleAssignment` — ممنوع تعديل دورك ومنح/إسناد صلاحيات لا تملكها | `RoleEscalationPreventionTest` (5 اختبارات) — كان 3 مسارات تصعيد مفتوحة |
| **H5** blocked phone عبر legacy login + توكن دائم | ✅ مقفولة | `UnifiedAuthService::legacyStaffLogin` — فحص `isPhoneBlocked` + KYC، وتوكن بمدة صلاحية (30 يوم/ساعة) | `LegacyStaffLoginHardeningTest` (3 اختبارات) |
| **H6** telemetry بدون مصادقة | ✅ مقفولة | إزالة fallback لـ `ClinicApp::first()`، رفض newlines (validation + sanitize)، حد 400 سطر للـ build_logs، throttle 60/min | `ClinicAppTelemetryHardeningTest` (2 اختبار) — كان كتابة عبر العيادات + حقن سجل |
| **H7** وصول بالهاتف المستنسَخ | ✅ مقفولة (مع تعديل تصنيف) | `BookingFlowService::canViewAppointment` — حذف فرج تطابق الهاتف (كان يخدم فقط الوصول بين العيادات لأن `patients.phone` فريد داخل العيادة) | `AppointmentPhoneIdentityAccessTest` (3 اختبارات) — كان الموعد يُحل بالهاتف المستنسَخ |
| **H8** capture بعد إلغاء المهلة يُسقط صامتًا | ✅ مقفولة | `PaymentStateMachine::recordLateCaptureForReview` يقبل `pending` + حارس pending→disputed، والـ webhook يسجل الاسترجاع المتأخر للمراجعة بدل تجاهله | `PaymentResilienceAndEdgeCasesTest::test_capture_after_deadline_cancellation_is_recorded_for_review` |
| **H9** simulate build افتراضيًا | ✅ مقفولة | default `false` في config و`.env.example`، رفض simulate في production، ووسم `simulated: true` في الـ artifacts | `ClinicAppBuildFactoryTest` (تحديث اختبار الافتراضي + اختبار حارس production الجديد) |

**تعديل تصنيف H7:** إعادة الإنتاج عبر HTTP الكامل كانت معتمدة على حالة middleware متداخلة؛ تم إثبات الثغرة على مستوى `canViewAppointment` مباشرة (الموعد يُحل بالفعل بالهاتف المستنسَخ بدون tenant scope). الوصول الشامل end-to-end في الإنتاج هيعتمد على ترتيب الـ tenant resolution — الإصلاح (حذف الفرع الخطير) كامل ونهائي مهما كان المسار، لأن السبب الجذري اتشال.

### لسه مفتوح (Round 2 مقترح)
- **Medium M1–M8** و**Low L1–L4** و**الأداء M9–M16** كما هي موصوفة أعلاه، بالترتيب نفسه.

---

## حالة الإصلاحات — Round 3 (فجوات الاختبارات + Needs-Verification)

### فجوات الاختبارات — اتقفلت
| البند | النتيجة |
|---|---|
| **MySQL Concurrency Suite** (7 اختبارات معزولة) | ✅ **8/8 passed على MySQL حقيقي** (99 assertion، ~28 دقيقة) — الحجز المتزامن، تكرار webhooks، سباق checkout، حالات refund، وأقفال العمليات كلها متحققة فعليًا على محرك الإنتاج |
| **WebP tests** | ✅ GD WebP مُفعّل — اختبارات الضغط والتخزين بتشتغل (3/3 + 1) |
| **Adversarial skips** | ✅ اختبارات Section 3/4 الأمنية بتشتغل كاملة في الران العادي (10/10) — المتخطى فقط 2 insurance شرعيين (شاشة مدمجة) |

### Needs-Verification — اتقفلت
| # | البند | النتيجة |
|---|---|---|
| **B1** Paymob retry بعد فشل نهائي | ✅ إصلاح: الـ capture الناجح بـ transaction مختلف على نفس الـ order بيتسجل `disputed` للمراجعة بدل `attempt_mismatch`. **واختبار جديد كشف باج إضافي**: `$sanitizedPayload` غير معرّف في مسار الفشل → **كل webhook فشل نهائي كان يرجع 500** ولا يسجل `failed` — اتصلح وأصبح يعمل (regression test `test_successful_retry_after_definitive_failure_is_recorded_for_review`) |
| **B2** Timing enumeration في forgot-password | ✅ إرسال OTP أصبح **queued** (`SendOtpMessageJob`) لمسار استعادة كلمة المرور فقط. **وكشف باج جذري**: Laravel 12 يرجع default `null` للـ dependency الاختياري غير المربوط → `OtpSenderService` كان يُحقن `null` (إرسال OTP عبر الخدمة كان no-op فعليًا!) — أضفنا `singleton` + دعم الـ legacy binding في `AuthServiceProvider` (81+59 اختبار auth خضراء) |
| **B3** X-Clinic-ID في مسار web | ✅ **ثبت إنه غير قابل للاستغلال**: Sanctum `staff` guard بيرجع web user في أول بلوك فيتم رفضه (403) قبل الوصول للفرع الثاني. أضفنا حارس defense-in-depth في فرع الـ web + اختبارين يثبتان المنع |
| **B4** أبعاد icon/splash | ✅ `dimensions:min_width=512,min_height=512` للأيقونة و`640x640` للسبلاش + اختبارين (64x64 مرفوضة، 512+ مقبولة) |
| **B5** denylist الامتدادات | ✅ أضفنا `shtm, stm, xht, xml, xsl, xslt, mht, mhtml, wsf, wsh, hta, jar, class, scr, com, msi, reg` + assertions |

### المتبقي الصغير
| # | البند | النتيجة |
|---|---|---|
| **C1** FCM sync في البث | ✅ `SendClinicBroadcastPushJob` (queued + retries + afterCommit) — الاختبار يثبت dispatch الـ job مع بقاء الـ in-app rows في نفس الطلب |
| **C2** Pint | ⏳ commit منفصل في نهاية الراوند (بدون تغييرات وظيفية) |

### اللي فضل "Not verified" بعد Round 3
- **Paymob sandbox حقيقي**: الإصلاحات مغطاة باختبارات محاكاة موقّعة، لكن التحقق النهائي ضد حساب Paymob sandbox لسه محتاج credentials.
- **قياس زمن forgot-password فعليًا** مع مزوّد SMS حقيقي (الإصلاح البنيوي موجود: queued delivery).
- **Fastfile/توقيع البناء** خارج الريبو (مش قابل للمراجعة من الكود).
