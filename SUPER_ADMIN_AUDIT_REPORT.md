# تقرير المراجعة الشاملة للوحة الـ Super Admin — Dlinic (`SUPER_ADMIN_AUDIT_REPORT.md`)

> **نوع المراجعة:** Read-Only Deep Audit (بدون أي تعديل على ملفات المشروع أو قاعدة البيانات أو `.env`)  
> **الفرع والـ Commit:** `main` · `1f62355ce598c8849de3bde683b71c33ca502956`  
> **الـ Stack المكتشف:** Laravel `12.x` · PHP `8.2.12` محلياً (`^8.3` في `composer.json`) · MariaDB `10.4.32` · PHPUnit `11.5.58` · Bootstrap 4 + jQuery 3.7 + Vite 6 + Laravel Reverb + Spatie Permission 6 + nWidart Modules 13  
> **نطاق التغطية:** **169** Super Admin Route · **32** Admin Controller · **20+** Service (`app/Services/Admin` + `Modules/*/Services`) · **16+** FormRequest · **78** Blade View (3 Layouts + 75 Admin Views) · Jobs & Commands · Middleware & Support · Migrations & Indexes · Assets & Fastlane White-Label Build Flow  
> **الأدوات والاختبارات التي تم تشغيلها:**
> - `php vendor/bin/phpunit tests/Feature/Admin --do-not-cache-result`: **✅ 312 / 312 passed (3,900 assertions)**
> - `composer audit`: **✅ 0 security advisories**
> - `npm audit --omit=dev`: **✅ 0 vulnerabilities**
> - MariaDB `10.4.32` Read-Only `EXPLAIN` + `SHOW INDEX`: **✅ تم الفحص المباشر على 26 استعلام و19 جدول**
> - Benchmark معزول في الذاكرة (`SQLite :memory:`) لـ **38 صفحة** + تحقق عملي لـ **8 ثغرات/أخطاء حرجة** + قياس تضاعف الاستعلامات مع `CACHE_STORE=database`
> - لم يتم تشغيل: `phpstan`/`semgrep`/`gitleaks`/`fastlane` (غير مثبّتين على الجهاز)، ولا `pint` (غير مطلوب لتقارير المراجعة النصية).

---

## التقييم العام والحكم النهائي (Score & Verdict)

| المحور | الدرجة (/10) | الملخص السريع |
|---|---:|---|
| **Correctness (صحة المنطق)** | **4 / 10** | عدة ميزات أساسية مكسورة فعلياً (مسح تعديلات Push Templates، قفل التطبيق على المستخدمين المحدّثين بـ 426، 404 في toggleFeature، 404 في KYC مع R2، كسر `packages` في Multi-DB). |
| **Security (الأمان)** | **5 / 10** | أساس RBAC و2FA وRefunds قوي جداً، لكن في ثغرات خطيرة: Cross-Tenant IDOR في حذف الحسابات والفروع، خلل ترتيب `IdentifyTenant`، غياب كامل للـ Security Headers (0/6)، غياب Rate Limiting على عمليات حساسة، تسريب أسرار `.env` في Fastlane process، وCSS Injection في Banners. |
| **Performance (الأداء)** | **4 / 10** | N+1 خطير في `StorageConfigService` (24 cache query في moderation)، 6 استعلامات Cross-DB بتعمل `->get()` مفتوح، `custom.css?v={{ time() }}` كاسر الـ browser cache، `exec()` متزامن في `/admin/storage`، و575 KB ملفات JS ميتة. |
| **Database & Indexes** | **5 / 10** | أكثر من 30 index مركّب ناقص (مُثبت بـ `EXPLAIN`)، استعلامات بتقتل الـ index (`YEAR()`, `DATE()`, `LIKE '%Patient%'`)، و157,636 صف في `telescope_entries` بدون prune مجدول. |
| **Caching & Production Readiness** | **5 / 10** | 17 Route Closure كاسرين `route:cache`، باج في `config/cache.php:47`، OPcache مش مفعّل محلياً، تخزين Eloquent Models في الكاش، وObservers متسجلة مرتين. |
| **Images & Media** | **4 / 10** | 0/15 `<img>` فيها `loading="lazy"` أو `width`/`height`، 3 صور بدون `alt`، لوجو 327 KB و507 KB، والـ WebP compression بيبوّظ أيقونات وSplash التطبيقات ومش بيشيل EXIF دايماً. |
| **UX & Skeleton Loading** | **3 / 10** | تغطية Skeleton Loading **0%**، و`window.toastr` غير محمّل في 37/37 صفحة مما يجعل كل رسائل AJAX صامتة، مع غياب حماية Double-Submit على العمليات المالية والهدّامة. |
| **Fastlane White-Label** | **2 / 10** | `CLINIC_APPS_SIMULATE_BUILD=false` في `.env` بينما مفيش لا `Fastfile` ولا `Appfile` ولا مشروع `iOS` أصلاً، ومسار البناء بيعدّل على `base_path()` مباشرةً. |
| **Testing (الاختبارات)** | **7 / 10** | 312 اختبار Admin ناجحين (مجهود ممتاز في الـ security hardening والـ refunds)، لكن فيها فجوات لم تلتقط الأخطاء الحرجة المذكورة. |
| **الدرجة الإجمالية (Overall)** | **4.0 / 10** | **مقيّدة عند 4/10 بسبب وجود مشاكل Critical مفتوحة.** |

> **الحكم النهائي (Final Verdict):** 🔴 **Request Changes** — غير جاهز للإنتاج بصورته الحالية (خصوصاً مسار Fastlane White-Label، ووضع Multi-DB، وثغرة `IdentifyTenant` / `AccountDeletionRequest` / `Branch`، والأخطاء الوظيفية الحرجة).

---

## ملخص سريع: أخطر 5 مشاكل في لوحة الـ Super Admin

| # | الخطورة | المشكلة ومكانها | الخلاصة والتأثير المباشر |
|---|---|---|---|
| **1** | **Critical** | **مسار Fastlane White-Label غير مكتمل وخطير أمنياً وتشغيلياً** (`Modules/Clinic/app/Services/ClinicAppService.php:681-750`, `.env`, `config/queue.php`) | `.env` عليه `CLINIC_APPS_SIMULATE_BUILD=false` رغم عدم وجود `Fastfile` أو `Appfile` أو مشروع `nativephp/ios` نهائياً؛ والأخطر إن `runRealBuild()` بيشغّل Fastlane على `base_path()` (كود السيرفر الحي!) ويمرر كل أسرار `.env` للـ child process ويعرض `build_logs` بدون تنقيح، ومع Redis الـ `retry_after=90s` قصاد `timeout=3900s` بيقتل البناء في نصه! |
| **2** | **Critical** | **حذف مريض غلط Cross-Tenant + تعديل فرع عيادة تانية + خلل ترتيب `IdentifyTenant` و`RejectWritesDuringMigration`** (`bootstrap/app.php:49-55`, `AccountDeletionRequestController.php:33`, `BranchService.php:131`, `RejectWritesDuringMigration.php:23`) | `IdentifyTenant` شغال كـ Global Middleware **قبل** `StartSession`، فـ `auth('web')->user()` دايماً `null` والـ Central Bypass للسوبر أدمن ميت! لو في كوكي `active_clinic_id`، طلب `AccountDeletionRequest::update` بيحذف مريض العيادة الغلط، وتغيير `clinic_id` في تعديل فرع بيبوّظ بيانات عيادة تانية، ووقت الـ write-lock الأدمن بيتقفل عليه `/ar/admin/maintenance` و`/ar/admin/logout` بـ 503! |
| **3** | **Critical** | **5 ميزات أساسية مكسورة بالكامل في الإنتاج** (`PushNotificationTemplate.php:110`, `AppVersion.php:48`, `clinics/show.blade.php:354`, `DoctorKycService.php:264`, `PackageService.php:35`) | (1) فتح `/admin/push-templates` بيمسح كل تعديلات الأدمن ويرجع القوالب للـ defaults (مُثبت عملياً)؛ (2) تفعيل `is_force_update` بيقفل التطبيق بـ HTTP 426 على الناس اللي على أحدث إصدار (مُثبت عملياً)؛ (3) تفعيل/إيقاف ميزة من صفحة العيادة بيرجع 404 (مُثبت عملياً)؛ (4) مستندات KYC بترجع 404 لو R2 Private مفعّل؛ (5) `/admin/packages` بيضرب 500 في Multi-DB. |
| **4** | **Critical / High** | **اختفاء `window.toastr` في 37/37 صفحة + غياب كامل لـ Security Headers (0/6) + غياب Rate Limiting على العمليات الحساسة + تسريب `sandbox_secret_key`** (`layouts/admin/app.blade.php`, `bootstrap/app.php:94-106`, `routes/web.php:73-77,137-193`) | PHPFlasher مش بيحقن `toastr.min.js` إلا لو في Flash في الـ Session؛ فالـ 37 صفحة العادية معندهاش `toastr` وكل رسائل AJAX (Test Connection، Toggles، Copy) بتضيع في صمت! ومعاها 0/6 Security Headers (اللوحة قابلة للـ Clickjacking)، و0 rate limiting على تعطيل الـ 2FA وتغيير الباسورد والـ Refunds وإرسال SMS لإعادة تعيين باسورد الطبيب. |
| **5** | **High** | **استعلامات N+1 حادة + `->get()` مفتوح عبر قواعد البيانات + أكثر من 30 Index ناقص + تعطيل الـ Browser/Route Cache** (`StorageConfigService.php:55`, `MobileSessionService.php:97`, `layouts/admin/app.blade.php:36`, `routes/*.php`) | مع `CACHE_STORE=database` صفحة `/admin/moderation` بتعمل **41 query منهم 24 قراءة مكررة لجدول `cache`** (مُثبت عملياً)، و6 شاشات بتسحب جداول كاملة في RAM بـ `->get()`، و`custom.css?v={{ time() }}` بيكسر كاش المتصفح في كل نقلة، و17 Route Closure مانعين `php artisan route:cache`، وتغطية Skeleton Loading **0%**. |

---

## 1. الفحص الوظيفي وسيناريوهات الـ Edge Cases (Testing)

تم تتبع كل صفحة وفورم وفلتر وبحث وترتيب ومودال وزر وتصدير في لوحة الـ Super Admin، مع تشغيل 312 اختبار موجودين + تحقق عملي لسيناريوهات الأعطال.

### F1. `PushNotificationTemplate::seedDefaultTemplates()` بيمسح كل تعديلات الأدمن مع كل فتح للصفحة
- **الخطورة:** `Critical`
- **المكان:** `Modules/Notification/app/Models/PushNotificationTemplate.php:109-111` · `Modules/Notification/app/Services/PushTemplateService.php:14` · `app/Http/Controllers/Admin/PushTemplateController.php:45,58`
- **المشكلة:** `PushTemplateService::paginate()` بينادي `seedDefaultTemplates()` في كل `GET /admin/push-templates`، والـ method بتعمل `self::updateOrCreate(...)` على الـ 4 قوالب الافتراضية!
- **إزاي تتكرر (مُثبت عملياً `[V1]`):** عدّل أي قالب أو اقفله (`toggle-status`) ← الكنترولر بيعمل `redirect()->route('admin.push-templates.index')` ← الصفحة بتفتح وتشغّل `updateOrCreate` ← التعديل والإيقاف بيتمسحوا ويرجعوا للـ hardcoded defaults في أقل من ثانية!
- **التأثير:** ميزة تعديل وتعطيل قوالب الإشعارات الافتراضية غير شغالة نهائياً + 8 استعلامات (4 SELECT + 4 UPDATE) في كل GET request.
- **الحل المقترح:**
```php
// Modules/Notification/app/Models/PushNotificationTemplate.php
foreach ($defaults as $item) {
    self::firstOrCreate(['trigger_key' => $item['trigger_key']], $item);
}
// والأفضل: نقل الـ seeding لـ Seeder/Migration أو حصره داخل Cache::rememberForever('push_templates_seeded_v1', ...)
```

### F2. `ClinicController::toggleFeature()` بيرجع HTTP 404 دايماً من صفحة تفاصيل العيادة
- **الخطورة:** `Critical`
- **المكان:** `routes/web.php:134` · `Modules/Clinic/app/Models/Feature.php:48-51` · `resources/views/admin/clinics/show.blade.php:354,1017-1018`
- **المشكلة:** الـ Route `POST clinics/{clinic}/toggle-feature/{feature}` مربوط بـ `Feature` اللي `getRouteKeyName()` فيها بيرجع `'key'` (مثل `online-payments`)، بينما الـ Blade والـ JS بيبعتوا `data-feature-id="{{ $feature->id }}"` (رقم!).
- **إزاي تتكرر (مُثبت عملياً `[V3]`):** افتح `/ar/admin/clinics/{slug}#features` واضغط أي switch ← بيبعت `/toggle-feature/1` ← Laravel بيدور على `WHERE key = '1'` ← **HTTP 404** والـ switch بيرجع تاني.
- **التأثير:** تعطيل كامل لتبديل ميزات العيادة من شاشة تفاصيل العيادة.
- **الحل المقترح:**
```blade
{{-- resources/views/admin/clinics/show.blade.php:354 --}}
data-feature-key="{{ $feature->key }}"
```
مع تعديل الـ JS يقرأ `$(this).data('feature-key')` (أو تعديل الـ route لـ `{feature:id}`).

### F3. `DoctorKycController::document()` بيرجع 404 لما Cloudflare R2 Private يكون شغال
- **الخطورة:** `Critical`
- **المكان:** `Modules/Clinic/app/Services/DoctorKycService.php:263-273` · `app/Services/FileUploadService.php:45-49,112-115`
- **المشكلة:** رفع مستندات الـ KYC في `ClinicService` بيستخدم `uploadPrivate()` اللي بيرفع على `r2_private` لما R2 يكون مفعّل، لكن `DoctorKycService::resolveDocument()` بيدور في `['local', 'public']` فقط ومش بينادي `StorageConfigService::resolveDiskForPath()`.
- **إزاي تتكرر:** فعّل Cloudflare R2 Private ← ارفع مستندات ترخيص لدكتور ← افتح `/admin/doctor-kyc/{doctor}/document/license` ← **HTTP 404**.
- **التأثير:** توقف كامل لمراجعة وتوثيق مستندات الأطباء في الإنتاج بمجرد تفعيل R2.
- **الحل المقترح:**
```php
$storageConfig = app(\App\Services\Storage\StorageConfigService::class);
$storageConfig->applyRuntimeConfig();
$disk = $storageConfig->resolveDiskForPath(null, $path, true);
abort_unless($disk && Storage::disk($disk)->exists($path), 404);
```

### F4. `PackageService::getPaginated()` بيضرب HTTP 500 في وضع Multi-DB + `inUse()` بيسمح بحذف باقات وميزات مستخدمة
- **الخطورة:** `Critical`
- **المكان:** `Modules/Clinic/app/Services/PackageService.php:33-35` · `Modules/Clinic/app/Models/Package.php:64-67` · `Modules/Clinic/app/Models/Feature.php:64-67`
- **المشكلة:** `Package` جدول مركزي (`central`) بينما `ClinicBilling` و`ClinicFeature` جداول Tenant. `Package::query()->withCount(['billings as clinics_count'])` بيبني Subquery على جدول `clinic_billing` داخل قاعدة البيانات المركزية (مش موجود فيها في Multi-DB!)، وكمان بيعدّ الفواتير مش عدد العيادات الفريدة. ونفس الفكرة `Package::inUse()` و`Feature::inUse()` بيفحصوا الـ DB الافتراضية فقط وبيتجاهلوا قواعد بيانات عيادات الـ White-Label!
- **إزاي تتكرر:** في وضع `TENANCY_MULTI_DATABASE=true` افتح `/admin/packages` ← `SQLSTATE[42S02]: Base table or view not found: central.clinic_billing`. أو احذف باقة مستخدمة في عيادة White-Label فقط ← بتتحذف وتكسر فواتيرها!
- **الحل المقترح:** تجميع عدد العيادات الفريدة عبر `TenantManager::forEachDatabase()` (مع Cache)، وفحص `inUse()` عبر كل قواعد الـ Tenants قبل السماح بالحذف.

### F5. `window.toastr` غير معرّف في 37/37 صفحة — كل تنبيهات AJAX صامتة تماماً!
- **الخطورة:** `Critical`
- **المكان:** `resources/views/layouts/admin/app.blade.php` · `resources/views/admin/clinic_gateways/index.blade.php:212-218` · و11 صفحة AJAX أخرى (`clinics`, `branches`, `subscriptions`, `platform_payment`, `features`, `packages`, `permissions`, `specialties`, `clinic_features`, `package_change_modal`)
- **المشكلة:** باكدج `php-flasher/flasher-toastr-laravel` بتحقن `toastr.min.js` **فقط** لو في Flash message في الـ Session. في التحميل العادي لكل صفحات GET (مُثبت عملياً `[V5]`: **37 من 37 صفحة** لا تحتوي على `toastr.min.js`)، `typeof toastr === 'undefined'`.
- **إزاي تتكرر:** افتح `/admin/platform-payment` أو `/admin/clinics/{slug}` واضغط "اختبار الاتصال" أو زر نسخ الـ Webhook أو أي switch ← الطلب يتنفذ ولا يظهر للمستخدم أي إشعار بالنجاح أو الفشل!
- **الحل المقترح:** تحميل `toastr.min.css` و`toastr.min.js` بشكل ثابت في `layouts/admin/app.blade.php` (أو عمل Helper موحّد `window.AdminToast` مبني على `#admin-toast-container`) وتعطيل حقن jQuery المكرر من PHPFlasher.

### F6. `AppVersion`: Checkbox `is_active` مش بيتلغي + `is_force_update` بيقفل التطبيق على المستخدمين المحدّثين!
- **الخطورة:** `High`
- **المكان:** `Modules/Clinic/app/Models/AppVersion.php:48-49` · `Modules/Clinic/app/Services/AppVersionService.php:38,46` · `Modules/Clinic/app/Http/Requests/AppVersionRequest.php:17-21` · `app/Http/Middleware/EnforceMobilePlatformPolicies.php:29-44`
- **المشكلة:**
  1. الفورم مش فيه hidden input `0` لـ `is_active`، والـ Service كاتب `(bool) ($data['is_active'] ?? true)` ← لو شلت علامة صح من "نشط" وعملت حفظ بيرجع `true` غصب عنك!
  2. `AppVersion::evaluateUpdate()` كاتب: `$needsForceUpdate = $this->is_force_update || version_compare($clientVersion, $this->min_supported_version, '<')`.
  3. مفيش Semver regex ولا تحقق إن `latest_version >= min_supported_version`، ولا منع تكرار قاعدتين active لنفس `(platform, app_type)`.
- **إزاي تتكرر (مُثبت عملياً `[V2]`):** فعّل `is_force_update` على إصدار `latest=2.0.0` ← مريض جهازه على `2.0.0` (أحدث نسخة!) بيدخل على الـ API ← `evaluateUpdate('2.0.0')` بيرجع `force_update: true` ← **HTTP 426 APP_VERSION_UNSUPPORTED** في Loop لا نهائي!
- **الحل المقترح:**
```php
// Modules/Clinic/app/Models/AppVersion.php:48-49
$hasNewerVersion  = version_compare($clientVersion, $this->latest_version, '<');
$needsForceUpdate = version_compare($clientVersion, $this->min_supported_version, '<')
    || ($this->is_force_update && $hasNewerVersion);
```
ومعالجة `is_active` و`is_force_update` بـ `$this->boolean(...)` في `AppVersionRequest::prepareForValidation()` مع إضافة Semver regex `/^\d+\.\d+\.\d+$/`.

### F7. `PlatformBroadcastService::store()` يسرّب `clinic_id` القديم داخل إشعار عام لكل المنصة
- **الخطورة:** `High`
- **المكان:** `Modules/Notification/app/Services/PlatformBroadcastService.php:175,181-193` · `resources/views/admin/broadcasts/create.blade.php:133-140`
- **المشكلة:** لما الأدمن يختار "عيادة محددة" ويختار عيادة #5 وبعدين يغيّر رأيه لـ "كل المرضى"، الـ JS بيخفي الـ `<select>` فقط من غير ما يفضّي قيمته، والـ Service بيحفظ `clinic_id = 5` بغض النظر عن `target_audience`!
- **التأثير:** الإشعار المقصود إرساله لكل مرضى المنصة بيتبعت لعيادة #5 فقط!
- **الحل المقترح:** `$clinicId = $audience === 'clinic' && ! empty($data['clinic_id']) ? (int) $data['clinic_id'] : null;` وتفريغ الـ `<select>` في JS وفي `StorePlatformBroadcastRequest::prepareForValidation()`.

### F8. كوارث مالية ومنطقية في `BillingService` و`ClinicService::confirmPackageChange()`
- **الخطورة:** `High`
- **المكان:** `Modules/Payment/app/Services/BillingService.php:270-297,431,1183-1204` · `Modules/Payment/app/Http/Requests/BillingRequest.php:33-38` · `Modules/Clinic/app/Services/ClinicService.php:872-948`
- **المشاكل المؤكدة:**
  1. **Overflow لـ `DECIMAL(5,2)` (مُثبت عملياً `[V8]`):** إدخال `discount_amount = 10000` على فاتورة بـ `100` بيحسب `discount_percent = 10000.00` ← يضرب `SQLSTATE[22003]: Numeric value out of range` في MySQL Strict Mode!
  2. **`storeSubscription()` يحسب بسعر الباقة القديمة:** بيتجاهل سعر `$package->price` المختارة وياخد `$clinic->currentPackage()`!
  3. **`months_count` بدون حد أقصى (`max`) في الـ Backend:** إدخال `99999999` يكسر تاريخ `ends_at` بـ 500.
  4. **تعديل `amount` ممكن عبر POST:** الحقل `readonly` في HTML فقط، لكن الـ Request والـ Service بيقبلوا أي `amount`.
  5. **`confirmPackageChange()`:** (أ) بيفعّل ميزات الباقة الجديدة من غير ما يتحقق إن `feature->is_active == true`، (ب) ما بيطرحش ميزات الباقة الجديدة من `$disableFeatureIds`، (ج) بيعدّل `package_id` على فاتورة مدفوعة (`paid`/`refunded`/Paymob) بدون `assertInvoiceCanBeEdited()` ولا `ClinicOperationLock`!
  6. **ناقص `paymob_transaction_id` في `select()` (`BillingService.php:42-48,122-128`)** رغم إن `subscriptions/index.blade.php:214,254` بتعتمد عليه، و`patient_payments.blade.php:118` بتخفي زر الـ Refund لو الحالة `partially_refunded` رغم إن `PaymobRefundService` يدعم الاسترداد الجزئي المتكرر!
- **الحل المقترح:** منع `discount_amount > $grossAmount`، إضافة `max:120` على `months_count`، حساب السعر من الباقة المختارة، التحقق من `is_active` وعدم تعديل الفواتير المدفوعة في `confirmPackageChange()`، وإضافة `paymob_transaction_id` في `select()`.

### F9. باجات واجهة وفورمز وإدخالات متفرقة (Verified UI/Edge-Case Bugs)
| # | الخطورة | المكان | المشكلة والسيناريو | الحل المختصر |
|---|---|---|---|---|
| **F9.1** | `High` | `admin/subscriptions/create.blade.php:96` | `{{ __('subscriptions.previous_invoice_ends', ['date' => '<span id="lastBillingEndsSpan"></span>']) }}` بيطبع كود HTML حرفياً على الشاشة ويكسر تحديث التاريخ بالـ JS (**مُثبت عملياً `[V4]`**). | افصل الـ `<span>` خارج `{{ }}` أو استخدم `{!! !!}` بأمان مع نص ثابت. |
| **F9.2** | `High` | `admin/permissions/index.blade.php:116` | `$('#statusBadge-' + key)` بيفشل لأن `key` فيها نقاط (`admin.clinics.view`) وjQuery بيعتبرها CSS classes! | استخدم `$(document.getElementById('statusBadge-' + key))`. |
| **F9.3** | `High` | `admin/permissions/create.blade.php:24` | فورم يشير لـ `route('admin.permissions.store')` غير موجود أصلاً في `route:list` (يرمي `RouteNotFoundException`). | احذف ملف الـ view غير المستخدم. |
| **F9.4** | `High` | `admin/roles/form.blade.php:7,25` | فورم إنشاء دور جديد محبوس جوه `@adminRoute('admin.roles.update')` بدل `store`، و`explode(' — ', $label)[1]` يرمي `Undefined array key 1` لو ما فيش فاصل. | `@adminRoute($role->exists ? 'admin.roles.update' : 'admin.roles.store')` و`?? $label`. |
| **F9.5** | `High` | `admin/branches/index.blade.php:162` | تاج `</main>` زائد بيقفل `<main class="app-content">` بدري ويبوّظ الـ DOM للمودالات. | احذف السطر 162. |
| **F9.6** | `High` | 6 ملفات Blade (`patient_payments:119`, `telemetry:14`, `doctor_kyc/show:88`, `clinics/show:373`, `clinic_apps/index:149,161`, `subscriptions/index:210`) | أزرار فتح المودالات غير محمية بـ `@adminRoute` بينما الفورم جوه المودال محمي ← الأدمن اللي معندوش صلاحية بيفتحله مودال فاضي مكسور من غير زرار إغلاق! | لف كل زر Trigger بنفس `@adminRoute(...)` بتاع الفورم. |
| **F9.7** | `High` | `clinics/index:270-337`, `branches/index:201-284`, `clinic_features/index:25,356`, `subscriptions/index:381`, `package_change_modal:208`, `broadcasts/create:120`, `storage/index:300-330` | **Double-Submit & Race Conditions:** مفيش disable للزرار أثناء الحفظ على عمليات مالية/جماعية (تغيير باقة، Refund، Broadcast، R2 Cleanup بدون حتى رسالة تأكيد!، أرشفة عيادة بدون تأكيد!)؛ متغيرات closure مشتركة بتبوظ الصف الغلط لو ضغطت سريع؛ مودال `clinic_features` يحتفظ ببيانات آخر تعديل؛ `.status-select` مش بترجع لقيمتها عند فشل AJAX. | أضف Double-Submit guard موحد (`btn.disabled = true`)، `confirm` على الـ Cleanup/Archive، تصفير المودال على `hidden.bs.modal`، وحفظ القيمة السابقة قبل AJAX. |
| **F9.8** | `High` | `admin/clinic_apps/telemetry.blade.php:113` · `admin/subscriptions/invoice.blade.php:59-61` | كارت "الأعطال المفتوحة" بيعد الصفحة الحالية فقط (`$crashes->where('status','open')->count()`) مش الإجمالي؛ الفاتورة بتعرض "قيد الانتظار" للحالات `failed` و`refunded`! | احسب `openCrashesCount` في الكنترولر، واستخدم `match($subscription->payment_status)` في الفاتورة. |
| **F9.9** | `Medium` | `app/Traits/NormalizesActiveStatus.php:13` · `MaintenanceModeController.php:29` · `PushTemplateController.php:43` | استخدام `$this->has('is_active')` بيحوّل القيمة الصريحة `is_active=0` أو `false` لـ `true`! | استخدم `$request->boolean(...)`. |
| **F9.10** | `Medium` | `Clinic.php:83-89`, `Package.php:75-81`, `Specialty.php:63-69` · `WorkspaceService.php:95` | **Arabic/Unicode:** `Str::slug('عيادة النور')` بيرجع `''` فتتصادم كل العيادات العربية في `clinic-1, clinic-2...` بـ O(N) loop وRace Condition على `UNIQUE(slug)`؛ و`updateShortCode` بيحفظ lowercase بينما `resolveQrToken` بيدور بـ `strtoupper()`! | استخدم `name_en` أو suffix عشوائي + retry على duplicate، ووحّد `mb_strtoupper()` في الحفظ والبحث. |
| **F9.11** | `Medium` | `ProfileRequest.php:27-35` · `AdminRequest.php:63` · `ClinicService.php:502,684` | مفيش `unique:users,phone` (إدخال رقم مكرر يضرب 500 `SQLSTATE[23000]`)، وتعديل `doctor_phone` لرقم ممرضة موجودة في نفس العيادة يضرب 500، و`Clinic::doctorOwner()` بدون `orderBy('id')` (غير حتمي مع تعدد الأطباء). | أضف `Rule::unique` مع `PhoneNormalizer` و`orderBy('id')`. |
| **F9.12** | `Medium` | `PlatformMonitorService.php:195` · `ContentModerationController.php:23` · `SmsMonitorService.php:84` · `MobileSessionController.php:24` | `->sortByDesc('created_at')->sortByDesc('id')` بيلغي ترتيب التاريخ تماماً؛ `?tab=foo` يعرض pagination بدون جدول؛ `BlockPhoneRequest` يقبل `"abc"` ويحفظ `""` في `blocked_phones`؛ `?token_name[]=x` و`?search[]=x` و`/{id}` غير الرقمي في `mobile-sessions`/`sms-monitor` بيضربوا 500؛ `QaQuestion` بـ `clinic_id = null` مستحيل مراجعته؛ `old()` و`@error` ناقصين في 6 شاشات (`storage`, `sms_monitor`, `profile 2FA`, `platform_payment`, `maintenance`, `banners`). | `sortBy([['created_at','desc'],['id','desc']])`، `whereNumber('id')`، `PhoneNormalizer::isValid()`، وتوحيد validation للفلاتر وعرض `@error`/`old()`. |
| **F9.13** | `Medium` | `ClinicService.php:1067-1127` · `BillingService.php:777` · `MediaStorageController.php:113-164` | حذف عيادة بيسيب صفوفها في `dlinic_app` يتيمة ويكتب سجل `delete_blocked` في الـ DB الغلط في Multi-DB؛ `deleteSubscription()` بيكراش لو `$billing->clinic` محذوف؛ `MediaStorageController` بيبعت `User` مكان `$subject` في `ActivityLogService::log()`. | نظّف الصفوف المبدئية قبل الحذف، استخدم `?->`، واستخدم named arguments في `ActivityLogService::log()`. |

---

## 2. الأمان (Security)

### جدول OWASP Top 10 (تقييم لوحة الـ Super Admin)

| # | OWASP Category | الحالة | الملاحظات الأساسية |
|---|---|---|---|
| A01 | Broken Access Control | **FAIL** | الـ RBAC deny-by-default ممتاز، لكن في ثغرات Cross-Tenant IDOR في `AccountDeletionRequestController::update` و`BranchController::update` وخلل `IdentifyTenant`، وتصعيد حالة `status` في `ClinicAppRequest`. |
| A02 | Cryptographic Failures | **PARTIAL** | تشفير R2 وPaymob و2FA قوي، لكن `config/hashing.php` فيها `verify => false`، `SESSION_ENCRYPT=false` (مع حفظ `admin_2fa_setup_secret` في الـ session)، و`mobile_maintenance_bypass_key` غير مشفّر ومطبوع في الـ DOM. |
| A03 | Injection | **PARTIAL** | Eloquent bindings و`Process::run([...])` ممتازين (لا SQLi خام ولا RCE مباشر)، لكن في Stored CSS Injection في `InAppBanner.background_color`، و`addslashes()` غير آمن في توليد `nativephp.php`، و`window.location.hash` في jQuery selector، و`LIKE` wildcards غير مهروبة. |
| A04 | Insecure Design | **FAIL** | مسار Fastlane مش معزول وبيعدّل `base_path()`، وغياب Rate Limiting على 2FA disable / refunds / SMS password reset / gateway test، وفحص تكرار Paymob merchant متخطى في Multi-DB. |
| A05 | Security Misconfiguration | **FAIL** | **0/6 HTTP Security Headers**، `SESSION_SECURE_COOKIE` غير محدد، `allow_otp_debug` مربوط بـ `APP_DEBUG`، `.env` محلي عليه `APP_DEBUG=true` و`DB_USERNAME=root` بدون باسورد، و`storage/app/public/builds` فيها ملفات artifacts قديمة. |
| A06 | Vulnerable & Outdated Components | **PASS** | `composer audit` = **0 CVEs** · `npm audit --omit=dev` = **0 vulnerabilities**. (ملاحظة: Chart.js CDN بدون pin أو SRI). |
| A07 | Identification & Auth Failures | **PARTIAL** | 2FA و`security_version` وtiming-safe login ممتازين، لكن `session()->regenerate()` بدون `$destroy=true` في 3 مواضع، و2FA login قابل لتجاوز الـ rate limit بتغيير الـ IP، وتغيير `phone` في البروفايل بدون `old_password`، وتفرقة enumeration في `/login`. |
| A08 | Software & Data Integrity | **FAIL** | Chart.js CDN بدون SRI، وFont Awesome على صفحة اللوجن بدون SRI، والـ `ActivityLog` محمي وممتاز، والـ CSRF مفعّل بالكامل بدون استثناءات. |
| A09 | Security Logging & Monitoring | **PARTIAL** | `ActivityLogService` ممتاز مع redaction للأسرار، لكن في عمليات حساسة ناقصها audit log (`refundSubscription`, `ContentModeration`, `PermissionController`) و`MediaStorageController` بيبعت باراميتر غلط، و`build_logs` غير منقّح. |
| A10 | SSRF | **PASS (مع تحفظ)** | R2 وPaymob endpoints مبنية من قوائم ثابتة/regex صارم (ممتاز!)؛ التحفظ الوحيد إن `media_r2_public_url` يقبل `http://` وعناوين داخلية، و`PlatformPaymentGatewayController::testConnection()` يفتقد `withoutRedirecting()` ويسرّب raw `$response->body()` و`$e->getMessage()`. |

### تفاصيل الثغرات الأمنية المؤكدة

#### S1. [Critical] Cross-Tenant IDOR وحذف المريض الغلط في `AccountDeletionRequestController::update`
- **المكان:** `routes/web.php:251` · `app/Http/Controllers/Admin/AccountDeletionRequestController.php:33-39` · `Modules/Patient/app/Http/Requests/AccountDeletionActionRequest.php:12-15` · `app/Http/Middleware/IdentifyTenant.php:165-223`
- **المشكلة:** `AccountDeletionRequest` جدول Tenant مربوط بـ Implicit Route Model Binding (`{deletionRequest}`), والـ FormRequest لا يشترط `clinic_id`. ولأن `IdentifyTenant` شغال قبل `StartSession` (انظر S3)، كوكي `active_clinic_id` غير المشفّرة لها أولوية على `$request->input('clinic_id')`!
- **السيناريو:** لو الأدمن كان فاتح `/mobile` على عيادة A (الكوكي `active_clinic_id=1`) وبعدين دخل لوحة الأدمن وضغط "تنفيذ الحذف" لطلب `id=5` يخص عيادة B ← `IdentifyTenant` يحوّل للـ DB بتاعة عيادة A ← Route Binding يجيب طلب `#5` من عيادة A ← يتم إخفاء بيانات وحذف **المريض الغلط في عيادة A**!
- **الحل المقترح:**
```php
// Route: POST account-deletion-requests/{id} ->whereNumber('id')
// AccountDeletionActionRequest::rules():
'clinic_id' => ['required', 'integer', 'min:1'],
// Controller/Service:
$tenantManager->runForRequiredClinic((int) $validated['clinic_id'], function () use ($id, $validated) {
    $req = AccountDeletionRequest::where('clinic_id', $validated['clinic_id'])->lockForUpdate()->findOrFail($id);
    // ...
});
```

#### S2. [Critical] Cross-Clinic Overwrite & Tenant Corruption عبر تغيير `clinic_id` في `BranchController::update()`
- **المكان:** `Modules/Clinic/app/Http/Requests/BranchRequest.php:25` · `Modules/Clinic/app/Services/BranchService.php:131-149` · `resources/views/admin/branches/edit.blade.php:25,33`
- **المشكلة:** فورم تعديل الفرع يرسل `clinic_id` قابل للتعديل في الـ body، و`Branch::$fillable` يحتوي على `clinic_id`. في Multi-DB، تغيير `clinic_id` لعيادة تانية يخلي `BelongsToTenant::resolveRouteBinding` يمسك Branch #1 في قاعدة بيانات العيادة التانية ويكتب عليه! وفي Single-DB ينقل الفرع لعيادة تانية بينما مواعيده وجداوله تفضل تابعة للعيادة الأولى!
- **الحل المقترح:** جعل `clinic_id` غير قابل للتعديل بعد الإنشاء (`Arr::except($data, ['clinic_id'])` في `BranchService::update()` وتعطيل الـ `<select>` في `branches/edit.blade.php`).

#### S3. [High] خلل ترتيب Global Middleware يعطّل Central Bypass للسوبر أدمن + يقفل `admin/maintenance` و`admin/logout` وقت الـ Write-Lock
- **المكان:** `bootstrap/app.php:49,53-55` · `app/Http/Middleware/IdentifyTenant.php:85,169` · `app/Http/Middleware/RejectWritesDuringMigration.php:23` · `app/Http/Middleware/EnforceMobilePlatformPolicies.php:22`
- **المشكلة:** `IdentifyTenant` و`EnforceMobilePlatformPolicies` متسجلين بـ `$middleware->append(...)` (Global)، يعني شغالين **قبل** `StartSession` و`EncryptCookies` وقبل Route Matching! نتيجة ده:
  1. `auth('web')->user()` جوه `IdentifyTenant:169` و`EnforceMobilePlatformPolicies:22` دايماً `null`! فالـ Central Bypass للسوبر أدمن واستثناء السوبر أدمن من وضع الصيانة مش شغالين!
  2. `!$request->is('admin*')` في `IdentifyTenant:85` و`$request->is('admin/maintenance*')` في `RejectWritesDuringMigration:23` مش بيطابقوا الروابط المترجمة `/ar/admin/...` و`/en/admin/...`! وقت الـ `platform_write_lock`، السوبر أدمن بيتمنع بـ **503** من إنه يقفل وضع الصيانة أو يعمل Logout!
- **الحل المقترح:** نقل `IdentifyTenant` و`EnforceMobilePlatformPolicies` داخل الـ `web` group **بعد** `EnsureAdminSession` (وداخل `api`)، وتعديل كل الـ `is()` checks لتشمل `*/admin/maintenance*` و`*/admin/logout` و`*/admin*`.

#### S4. [High] تصعيد صلاحية `status` في `ClinicAppRequest` و`UpdateAppPublishingStatusRequest`
- **المكان:** `Modules/Clinic/app/Http/Requests/ClinicAppRequest.php:37` · `Modules/Clinic/app/Services/ClinicAppService.php:172` · `Modules/Clinic/app/Http/Requests/UpdateAppPublishingStatusRequest.php:15`
- **المشكلة:** أدمن معاه `admin.clinic-apps.update` فقط (بدون `publish` ولا `build`) يقدر يبعت `status=published` أو `status=building` في فورم التعديل العادي! وبعت `status=building` بيعمل **DoS دائم** ويقفل إمكانية بناء التطبيق للأبد!
- **الحل المقترح:** حذف `status` وروابط المتاجر من `ClinicAppRequest` وإدارتها حصراً من `updatePublishingStatus` مع State Machine تمنع `building` يدوياً وتتحقق من وجود `build_number > 0`.

#### S5. [High] غياب Rate Limiting على الـ Endpoints الحساسة داخل لوحة الأدمن و`/reset-password`
- **المكان:** `routes/web.php:73-77,137-147,178-193,294` · `routes/auth.php:30-31,49,51`
- **المشكلة:** مفيش أي `throttle` على:
  - `DELETE /admin/profile/two-factor` و`POST /admin/profile/two-factor/recovery-codes` و`PUT /admin/profile` (يسمح بـ brute-force على الـ 6-digit TOTP أو `current_password` أو استهلاك CPU عبر فحص 8 bcrypt cost-12 hashes في كل محاولة recovery code!).
  - `POST /admin/clinics/{clinic}/reset-doctor-password` (SMS bombing).
  - `POST /admin/subscriptions/{id}/refund` و`patient-payments/{id}/refund` و`platform-payment/test` (API key oracle!) و`clinics/{clinic}/payment-gateway/test` و`storage/test` و`clinics/{clinic}/change-app-type`.
  - `POST /reset-password` و`POST /confirm-password` و`PUT /password`.
- **الحل المقترح:** إضافة `throttle:6,1` (أو limiters مخصصة + per-user `RateLimiter`) على كل هذه المسارات.

#### S6. [High] تسريب `sandbox_secret_key` / `production_secret_key` في Session Flash + تسريب Raw Paymob Errors + تجاوز فحص Merchant في Multi-DB
- **المكان:** `bootstrap/app.php:94-106` · `app/Http/Controllers/Admin/PlatformPaymentGatewayController.php:58,209-230` · `app/Http/Controllers/Admin/ClinicPaymentGatewayController.php:212-217`
- **المشكلة:**
  1. `$exceptions->dontFlash(...)` نسي `sandbox_secret_key`, `sandbox_public_key`, `production_secret_key`, `production_public_key` ← عند أي خطأ Validation، المفتاح السري `egy_sk_...` بيتخزن plaintext في جدول `sessions`!
  2. `PlatformPaymentGatewayController::testConnection()` بيرجع `$response->body()` و`$e->getMessage()` خام في JSON ويسمح بوضع `live` في غير الإنتاج.
  3. فحص تكرار `verified_merchant_fingerprint` بيفحص الـ DB بتاعة العيادة الحالية فقط، فيسمح لعيادتين White-Label بربط نفس حساب Paymob!
- **الحل المقترح:** إضافة الـ 4 مفاتيح لـ `dontFlash()`، تنظيف رسائل الخطأ في `PlatformPaymentGatewayController` وإضافة `withoutRedirecting()` و`app()->isProduction()` guard، وفحص تكرار `verified_merchant_fingerprint` في جدول مركزي أو عبر `forEachDatabase()`.

#### S7. [High] Stored CSS Injection في `InAppBanner.background_color` + ثغرة `Content-Type` في `FileService`/`FileUploadService`
- **المكان:** `Modules/Notification/app/Http/Requests/InAppBannerRequest.php:54` · `resources/views/admin/banners/index.blade.php:81` · `resources/views/mobile/home.blade.php:15` · `app/Services/Storage/MediaCompressionService.php:60-86` · `app/Services/FileService.php:60`
- **المشكلة:**
  1. `background_color` مش عليه Hex regex (فقط `max:30`) وبيتحقن في `style="background-color: {{ ... }};"` في لوحة الأدمن وشاشة الموبايل الرئيسية ← يسمح بحقن `#fff;background:url(https://attacker/px)` أو `position:fixed;inset:0`.
  2. `MediaCompressionService::detectActualMime()` و`isDangerousMime()` مكتوبين لكن **مش بيتم استدعاؤهم نهائياً** في `FileService`/`FileUploadService`! والـ `ContentType` على R2 بيتاخد من `$file->getMimeType()` — لو أي caller نسي `mimes:` ممكن يتحفظ SVG/HTML بـ `Content-Type: image/svg+xml` على CDN R2!
- **الحل المقترح:** فرض `regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/` على `background_color`، واستدعاء `detectActualMime()` + رفض `isDangerousMime()` داخل `FileService`/`FileUploadService`.

#### S8. [High] تجاوز حظر الأرقام (Phone Blacklist) في Multi-DB + بقاء توكنات `PatientGlobalProfile` بعد حذف الحساب + 403 لطلب المريض
- **المكان:** `Modules/Auth/app/Services/UnifiedAuthService.php:232` · `Modules/Auth/app/Models/BlockedPhone.php:33` · `Modules/Patient/app/Services/AccountDeletionRequestService.php:235-284` · `app/Http/Controllers/Admin/AccountDeletionRequestController.php:19`
- **المشكلة:**
  1. `UnifiedAuthService::isPhoneBlocked()` بيفحص `Schema::connection(config('database.default'))->hasTable('blocked_phones')` بينما الجدول مركزي (`central`) ← في Multi-DB يرجع `false` وكل الأرقام المحظورة تعدّي! وكمان `BlockedPhone::isBlocked()` ما بيستخدمش `PhoneNormalizer::normalize()`.
  2. إتمام حذف الحساب يمسح توكنات Tenant فقط ويسيب توكنات `PatientGlobalProfile` المركزية شغالة!
  3. `AccountDeletionRequestController::store()` بيفحص `instanceof \App\Models\Patient` بينما Sanctum بيرجع `Modules\Patient\Models\Patient` (بسبب `Relation::morphMap`) ← كل مريض ياخد 403.

#### S9. [High / Medium] غياب HTTP Security Headers (0/6) + CDN بدون SRI + إعدادات Session/Hash/Debug
- **المكان:** `public/.htaccess` · `bootstrap/app.php` · `resources/views/admin/dashboard/index.blade.php:562` · `resources/views/admin/auth/login.blade.php:17` · `config/session.php:50,172` · `config/hashing.php:33,50` · `config/app.php:44` · `config/admin_permissions.php:7`
- **المشاكل المؤكدة (`[V7]`):**
  - **0 من 6 Security Headers موجودة:** لا `X-Frame-Options` (Clickjacking)، لا `CSP`، لا `X-Content-Type-Options`، لا `HSTS`، لا `Referrer-Policy`، لا `Permissions-Policy`.
  - **Chart.js CDN بدون pin ولا SRI** (`dashboard/index.blade.php:562`) و**Font Awesome CDN على Login بدون SRI** (`login.blade.php:17`).
  - **11 رابط `target="_blank"` بدون `rel="noopener noreferrer"`** (منهم روابط فيديوهات وقصص العيادات في `moderation/index.blade.php:127,241`)، و`AppVersionRequest`/`ClinicAppRequest` يقبلون `'url'` بدون `:http,https`، و`clinics/show.blade.php:1009` يحقن `window.location.hash` خام في jQuery selector.
  - **تضييق أمني للـ Session & Auth:** `SESSION_ENCRYPT=false`، `SESSION_SECURE_COOKIE` فاضي (`null`)، `config/hashing.php` فيها `verify => false`، `allow_otp_debug` بيتفعّل تلقائياً لو `APP_DEBUG=true`، `session()->regenerate()` بدون `$destroy=true` في 3 مواضع، 2FA login rate-limit معتمد على IP فقط بدون حد أقصى للمحاولات على الـ `admin_2fa_pending`، وتغيير `phone` في البروفايل بدون `old_password`، وإيميلين Gmail شخصيين مكتوبين كـ fallback في `config/admin_permissions.php:7` و`AdminPermissionSetupService.php:15`، و`mobile_maintenance_bypass_key` غير مشفر ومطبوع في الـ HTML DOM.
  - **تدقيق `{!! !!}` (13/13 موضع):** تم فحص كل الـ 13 موضع في كل ملفات الـ Admin Blade — **كلها server-controlled أو محمية بـ `e()`** (لا يوجد XSS مباشر من `{!! !!}`).

---

## 3. استعلامات N+1 والاستعلامات المكررة (N+1)

| # | الخطورة | المكان | المشكلة والعدد الفعلي للاستعلامات | الحل المقترح |
|---|---|---|---|---|
| **N1** | **Critical** | `app/Services/Storage/StorageConfigService.php:55-96` + `moderation/index.blade.php:126-127,240-241` + `banners/index.blade.php:83` + `MediaStorageController.php:30-34` | `getSettings()` بدون in-memory memoization! مع `CACHE_STORE=database` (إعداد `.env` الحالي)، كل قراءة لـ `$video->video_url` أو `$banner->image_url` تضرب `SELECT` على جدول `cache` + `Crypt::decryptString()` + `Storage::exists()`! **مُثبت عملياً:** `/admin/moderation` (12 فيديو) ضربت **41 SQL query منهم 24 query لجدول `cache`**، و`/admin/banners` (12 بنر) ضربت **25 SQL query منهم 12 للـ `cache`**! | خزّن الإعدادات في خاصية static/instance داخل `StorageConfigService` (وصفرها في `forgetCache()` و`Runtime::onReset()`)، واحفظ `$url = $video->video_url` في متغير محلي داخل Blade. |
| **N2** | **High** | `app/Providers/AppServiceProvider.php:101-110` + `ClinicFeatureObserver.php:32` + `ClinicAppObserver.php:32` + `ClinicService.php:278-286,887-920` | الـ Observers بتعمل lazy-load لـ `$model->clinic?->slug` داخل Loops (`ClinicService::store` و`confirmPackageChange`)، والأخطر إنها **متسجلة مرتين** (على `Modules\*\Models\*` وعلى `App\Models\*` اللي بترث منها!) فكل حفظ بيطلق الـ Observer **مرتين** (2N query + 20N cache forgets)! | سجّل الـ Observer على الـ base model فقط، مرر `$clinic->slug` أو استخدم `ClinicFeature::withoutEvents()` / bulk `upsert()` مع `forgetClinicCaches()` واحدة في الآخر. |
| **N3** | **High** | `Modules/Clinic/app/Services/BranchService.php:204-259` | داخل `foreach ($appointments)` عند تعطيل فرع: `Schema::hasTable()` (N query) + `MobilePatientNotification::exists()` (N query) + `create()` (N insert) + `PushNotificationService::sendToPatient()` (N HTTP call متزامنة!). | انقل الإرسال لـ Queued Job، شيل `Schema::hasTable` من الـ loop، واجلب المبلّغين مسبقاً بـ `whereIn` واحدة + bulk `insert()`. |
| **N4** | **High** | `resources/views/layouts/admin/_header.blade.php:22-23` | استعلامين غير مكيشين (`unreadNotifications()->count()` + `notifications()->take(6)->get()`) بيتنفذوا مباشرة جوه Blade على **كل صفحة Super Admin** (وبدون فلترة صلاحيات `AdminNotificationService`). | حولها لـ AJAX lazy-load عند الضغط على الجرس (مع Skeleton) أو View Composer مكيش لكل أدمن بـ TTL 60s. |
| **N5** | **High** | `app/Http/Controllers/Admin/ClinicAppController.php:303-311` | في `purgeTelemetry()`: داخل `forEachDatabase()`, بيعمل `UPDATE clinic_apps` لكل صف في كل قواعد البيانات — تعقيد O(D × A) جوه Transaction! | جمّع الصفوف حسب `database_name` للعيادة ونفّذ `UPDATE ... CASE id WHEN` مرة واحدة لكل قاعدة. |
| **N6** | **Medium** | `app/Services/Admin/MaintenanceModeService.php:18-31` · `PlatformSetting.php:28-36` | **7 استعلامات متتالية غير مكيشة** لجدول `platform_settings` في صفحة `/admin/maintenance` (مُثبت عملياً: 17 SQL query منهم 7 duplicates!)، واستعلام قبل كل Queue Job في `AppServiceProvider:281`. | كيش كل `platform_settings` كـ array واحدة (`platform_settings_all_v1`) وصفرها عند `PlatformSetting::set()`. |
| **N7** | **Medium** | `ClinicController.php:128-166` · `clinics/show.blade.php:436,619,625` · `clinics/edit.blade.php:74` · `PackageController:72` · `PermissionController:40` · `DashboardService:78-85,432-499` | 4 `COUNT(*)` مكررة في `ClinicController::show` (بتتكرر فوراً في `paginate(15)` → **36 SQL query** في صفحة واحدة!) + استعلامات وكتابة DB (توليد QR!) جوه Blade؛ و5 scans مكررة على `clinic_billing` و4 على `clinics` في `DashboardService`. | استخدم `$paginator->total()`، انقل كل استعلامات Blade للكنترولر، وادمج الـ aggregates في `selectRaw` واحد. |
| **N8** | **Medium** | `ClinicPaymentGatewayOverviewController.php:36,137` · `ClinicAppTelemetryService.php:20-132` · `SmsMonitorService.php:36,59` · `Clinic.php:232,354` | استدعاءات متكررة لـ `Schema::hasTable()` / `Schema::hasColumn()` (`INFORMATION_SCHEMA`) في الـ hot paths (وبعضها جوه `forEachDatabase`!)، و`isConfigured()` بيفك تشفير 6 حقول 3 مرات لكل صف في `clinic_gateways/index.blade.php:103-106`. | احذف فحوصات الـ Schema القديمة أو اعملها static memoize لكل connection، واحسب `isConfigured` مرة واحدة في الكنترولر. |
| **N9** | **Medium** | `AdminController.php:45-52` · `AdminRoleController.php:42-47` · `ClinicVideo.php:66` · `Story.php:59` | نقص `load('roles:id')` و`load('permissions:id,name')` مع تكرار `->pluck()` داخل Blade loops؛ و`$appends` في `ClinicVideo`/`Story` بتضرب `2N` `EXISTS` عند أي serialization. | أضف `load()` في الكنترولر و`pluck()` مرة واحدة قبل الـ loop، وشيل `is_liked`/`is_saved`/`is_viewed` من `$appends` العام. |

---

## 4. فهارس قاعدة البيانات والـ EXPLAIN الحقيقي (Indexes)

تم تشغيل `EXPLAIN` و`SHOW INDEX` مباشرةً على قاعدة بيانات MariaDB `10.4.32` (`my_clinic`) بوضع Read-Only (`SET SESSION TRANSACTION READ ONLY`).

### نتائج `EXPLAIN` الفعلية (أبرز الاستعلامات التي تعمل Full Table / Full Index Scan)

| الاستعلام (Query Key) | `type` | `key` المستخدم | `Extra` | التشخيص |
|---|---|---|---|---|
| `clinics_expiring_active` (`WHERE status='active' AND ends_at <= ...`) | **`ALL`** | `NONE` | `Using where` | Full Table Scan — لا يوجد index على `status` أو `ends_at`! |
| `clinics_year_func_kill` (`WHERE YEAR(created_at) = 2026`) | **`ALL`** | `NONE` | `Using where; Using temporary; Using filesort` | `YEAR()` يقتل أي index + لا يوجد index على `created_at`. |
| `clinics_order_name` (`WHERE status='active' ORDER BY name`) | **`ALL`** | `NONE` | `Using where; Using filesort` | Full Scan + Filesort على كل Dropdown للعيادات. |
| `clinic_billing_status_year` (`WHERE payment_status='paid' AND YEAR(created_at)=2026`) | **`ALL`** | `NONE` | `Using where; Using temporary; Using filesort` | Full Scan — لا يوجد index على `(payment_status, created_at)`. |
| `payments_status_created` (`WHERE status='completed' ORDER BY created_at DESC, id DESC`) | **`ALL`** | `NONE` | `Using where; Using filesort` | Full Scan + Filesort. |
| `crash_logs_created_desc` (`ORDER BY created_at DESC LIMIT 15`) | **`ALL`** | `NONE` | `Using filesort` | Full Scan + Filesort. |
| `clinic_staff_kyc_queue` (`WHERE staff_type='doctor' AND kyc_status='pending' ORDER BY id DESC`) | **`index`** | `PRIMARY` | `Using where` | مسح كامل للـ Primary Key (لأن الـ index الموجود `(clinic_id, staff_type)` يبدأ بـ `clinic_id`!). |
| `activity_logs_recent` (`ORDER BY created_at DESC LIMIT 6`) | **`ALL`** | `NONE` | `Using filesort` | Full Scan + Filesort على جدول ينمو بسرعة شديدة! |
| `personal_access_tokens_like` (`WHERE tokenable_type LIKE '%Patient%' ORDER BY last_used_at DESC`) | **`ALL`** | `NONE` | `Using where; Using filesort` | **`LIKE '%Patient%'`** يقتل index الـ `tokenable_type` تماماً! |
| `patient_otps_24h` (`WHERE created_at >= NOW() - 1 DAY GROUP BY phone`) | **`index`** | `patient_otps_phone_created_idx` | `Using where; Using index` | Full Index Scan لأن الترتيب معكوس (`phone` أول عمود بدل `created_at`). |
| `video_calls_monthly` (`WHERE created_at BETWEEN ... GROUP BY clinic_id`) | **`index`** | `video_calls_clinic_id_index` | `Using where` | Full Index Scan — لا يوجد index يبدأ بـ `created_at`. |
| `app_versions_check` (`WHERE is_active=1 AND platform IN (...) AND app_type IN (...)`) | **`ALL`** | `NONE` | `Using where` | جدول `app_versions` فيه **`PRIMARY(id)` فقط — ZERO secondary indexes!** |
| `clinic_payment_gateways_active` (`WHERE gateway_name='paymob' AND is_active=1`) | **`ALL`** | `NONE` | `Using where` | Full Table Scan. |
| `packages_active_order` (`WHERE is_active=1 ORDER BY name`) | **`ALL`** | `NONE` | `Using where; Using filesort` | Full Scan + Filesort. |

### الفهارس المقترح إضافتها (Composite & Single Indexes — Migration Ready)
- **`clinics` (Central):** `['status', 'ends_at']`, `['ends_at']`, `['created_at']`, `['status', 'app_type', 'id']`, `['name']`, `['starts_at', 'ends_at']`
- **`clinic_billing` (Tenant):** `['payment_status', 'created_at']`, `['clinic_id', 'invoice_type', 'ends_at']`, `['clinic_id', 'invoice_type', 'id']`, `['starts_at']`, `['created_at', 'id']`
- **`payments` (Tenant):** `['status', 'created_at', 'id']`, `['patient_id', 'status']`
- **`clinic_apps` (Tenant):** `['status', 'id']`, `['last_telemetry_ping_at']`, `['crash_reports_count']`
- **`clinic_app_crash_logs` (Central):** `['created_at']`, `['clinic_app_id', 'created_at']`, `['status']`
- **`clinic_features` (Tenant):** `['is_enabled', 'feature_id']`, `['is_enabled', 'updated_at', 'id']`, `['updated_at', 'id']`
- **`clinic_staff` & `patients` (Tenant):** `clinic_staff(['staff_type', 'kyc_status', 'id'])`, `clinic_staff(['phone'])`, `patients(['phone'])`, `patients(['clinic_id', 'id'])`
- **`activity_logs` (Central & Tenant):** `['created_at']`, `['clinic_id', 'id']`, `['clinic_id', 'action', 'created_at']`
- **`notifications` (Central):** `['notifiable_type', 'notifiable_id', 'read_at', 'created_at']` (+ generated column للـ `data->type` بدل `JSON_EXTRACT` غير المفهرس)
- **`personal_access_tokens` (Central & Tenant):** `['last_used_at']`, `['tokenable_type', 'last_used_at']`, `['name', 'last_used_at']`
- **`device_tokens` & `patient_otps` & `blocked_phones`:** `device_tokens(['tokenable_type', 'platform'])`, `device_tokens(['tokenable_type', 'created_at'])`, `patient_otps(['created_at', 'phone'])`, `patient_otps(['is_used', 'created_at'])`, `blocked_phones(['phone', 'expires_at'])`, `blocked_phones(['created_at'])`
- **`video_calls`, `clinic_videos`, `stories`, `qa_questions`, `account_deletion_requests`:** `video_calls(['created_at', 'clinic_id', 'status'])`, `clinic_videos`/`stories(['moderation_status', 'created_at', 'id'])`, `qa_questions(['is_published', 'status', 'created_at'])`, `account_deletion_requests(['status', 'created_at', 'id'])`
- **`app_versions`, `platform_broadcasts`, `push_notification_templates`, `clinic_payment_gateways`, `admin_sessions`, `users`, `appointments`, `packages`, `features`, `specialties`:** `app_versions(['is_active', 'platform', 'app_type'])`, `platform_broadcasts(['target_audience', 'platform', 'created_at'])`, `clinic_payment_gateways(['gateway_name', 'is_active'])`, `admin_sessions(['user_id', 'revoked_at', 'last_activity'])`, `users(['is_super_admin', 'is_suspended', 'id'])`, `appointments(['clinic_id', 'appointment_date', 'start_time'])`, `packages(['is_active', 'name'])`.
- **فهارس مكررة يمكن حذفها لتقليل حمل الكتابة:**
  - `patients`: فيه `unique(['clinic_id', 'phone'])` **و** `index(['clinic_id', 'phone'])` (مُثبت في `SHOW INDEX`!).
  - `clinic_policies`: فيه `unique(['clinic_id', 'type'])` **و** `index(['clinic_id', 'type'])`.

### أنماط الاستعلامات اللي بتقتل الـ Index (يجب تعديلها في الكود)
1. **`YEAR(created_at)` و`DATE(starts_at/ends_at)`:** في `DashboardService.php:140,449` و`BillingService.php:87,90,155,158` و`ClinicService.php:181-182,1207` و`BranchService.php:225` ← حولها إلى `whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()])` ومقارنة مباشرة لأعمدة `DATE`.
2. **`tokenable_type LIKE '%Patient%'`:** في `MobileSessionService.php:36-38,46-47,76-77,92-94` ← استبدلها بـ `whereIn('tokenable_type', [Patient::class, \App\Models\Patient::class])`.
3. **تراكم `telescope_entries`:** الجدول فيه **157,636 صف** (و25,992 في `telescope_entries_tags`) ومفيش `Schedule::command('telescope:prune --hours=48')->daily()` في `routes/console.php`!

---

## 5. الـ Pagination والاستعلامات المفتوحة (`->get()`)

| # | الخطورة | المكان | المشكلة | الحل المقترح |
|---|---|---|---|---|
| **P1** | **Critical** | `Modules/Auth/app/Services/Admin/MobileSessionService.php:97-119` | في Multi-DB، بيعمل `->get()` **لكل** `personal_access_tokens` في كل قواعد البيانات ويعمل hydrate لكل مريض وموظف في RAM ثم يقص 20 صف فقط! | استخدم `TenantManager::paginateAcrossDatabases()` واعمل hydration للـ 20 صف المعروضين فقط. |
| **P2** | **High** | `ClinicPaymentGatewayOverviewController.php:94-179` · `PackageController.php:81-110` · `FeatureController.php:76-112` · `PlatformMonitorService.php:230-254` | كلهم في Multi-DB بيسحبوا كل صفوف `Clinic` + كل الجداول التابعة (`ClinicPaymentGateway`, `ClinicBilling`, `ClinicFeature`, `ClinicApp`) بـ `->get()` في الذاكرة قبل الـ slicing! | استخدم `paginateAcrossDatabases()` أو اعمل paginate على `clinics` في SQL ثم حمّل البيانات للـ 15 عيادة فقط. |
| **P3** | **High** | `ClinicAppController.php:227-262` (`telemetryOverview`) | يعرض **كل** `ClinicApp` بدون أي Pagination نهائياً. | أضف Pagination مستقل (`apps_page`) عبر `paginateAcrossDatabases()`. |
| **P4** | **High** | `DashboardService.php:607-616` · `ClinicService.php:201-206` | يسحب كل فواتير `clinic_billing` التاريخية بـ `->get()` عشان يعمل `->unique('clinic_id')` في PHP! | استخدم Subquery `WHERE id IN (SELECT MAX(id) FROM clinic_billing WHERE clinic_id IN (...) GROUP BY clinic_id)`. |
| **P5** | **High** | `BranchService.php:191-196` · `BillingService.php:909-912` · `MediaStorageController.php:136-168` | Loops تشغيلية (إشعارات تعطيل فرع، فحص تنبيهات الانتهاء، وتنظيف R2) تستخدم `->get()` المفتوح بدون `chunkById()`. | استخدم `chunkById(100)` داخل Queued Jobs. |
| **P6** | **Medium** | **17+ مكان** (`BillingController`, `BranchController`, `ClinicAppController`, `ClinicFeatureController`, `DoctorKycService`, `PlatformBroadcastService`, `InAppBannerService`, `ContentModerationService`, `PlatformMonitorService`...) | `Clinic::...->get()` المفتوح محمّل في كل شاشة للـ Filter Dropdowns وللـ Multi-DB hydration. | في الـ hydration اجلب `whereIn('id', $pageClinicIds)` فقط؛ وفي الـ Dropdowns كيش `[id => name]` أو استخدم AJAX Select2 autocomplete. للجداول الضخمة (`activity_logs`, `clinic_app_crash_logs`, `personal_access_tokens`, `notifications`, `patient_otps`) استخدم `simplePaginate()` أو `cursorPaginate()` لتجنب `COUNT(*)` المكلف. |
| **P7** | **Medium** | `PlatformMonitorService.php:66-83,186-204` (`devices`, `telehealth`) | بيجيب `limit(40)` لكل DB ويعرض العدد المقصوص كـ `total` في الـ Paginator (أرقام صفحات غلط!). | استخدم `TenantManager::paginateAcrossDatabases()`. |

---

## 6. الصور ومعالجة الوسائط (Images)

### أ) خط معالجة الصور المرفوعة (Backend Pipeline)
- **الموجود حالياً:** `MediaCompressionService` يحوّل JPG/PNG/WebP إلى **WebP (quality 80, max_px 1600 للـ `standard` و512 للـ `avatar`)** ويحمي من Decompression Bombs (`> 12000px` أو `> 128MB`) ويصحّح EXIF orientation.
- **المشاكل المكتشفة:**
  1. **تجريد EXIF غير مضمون (`MediaCompressionService.php:230`):** الكود يقبل الـ WebP فقط لو `strlen($webpBytes) < $originalSize`. لو الصورة صغيرة أو مضغوطة مسبقاً (أو فيها EXIF/GPS/XMP)، بيرجع لـ `$rawBytes` **الأصلية بدون حذف الـ EXIF metadata ولا تعديل!**
  2. **إفساد أيقونات وSplash المتاجر (`ClinicAppService.php:162,169`):** رفع `icon` (1024×1024) و`splash_screen` (2732×2732) بيمر على profile `standard` فيتحول لـ **WebP مضغوط ويُصغّر الـ Splash من 2732px لـ 1600px**! متجر Apple App Store يرفض WebP للأيقونات!
  3. **لا يوجد Thumbnails نهائياً:** جداول الأدمن بتعرض الصور الأصلية الكبيرة (أيقونة 1024×1024 أو بانر 1600px أو لوجو 512px) مصغّرة بالـ CSS لـ `32×32` أو `48×48` أو `120×50`!
  4. **البانرات تقبل GIF/BMP غير مضغوطين (`InAppBannerRequest.php:36`):** `image` يسمح بـ GIF/BMP حتى 4 MB بدون `dimensions:`، و`MediaCompressionService:282` يتخطى GIF/BMP تماماً.
  5. **حذف الملف القديم قبل التأكد من نجاح الرفع والـ DB Commit:** في `InAppBannerService.php:72` و`ClinicAppService.php:160,167`.
  6. **كسر روابط الأيقونات مع R2:** `ClinicAppService:820-821` و`clinic_apps/{index,edit,show}.blade.php` كاتبين `asset('storage/...')` بدل `StorageConfigService::publicUrl()`.

### ب) جرد كامل لجميع الـ 15 `<img>` Tag في لوحة الـ Super Admin
**النتيجة:** **0 من 15** فيها `loading="lazy"` · **0 من 15** فيها `width`/`height` (تسبب CLS / Layout Shift) · **3 من 15** بدون `alt` نهائياً!

| # | المكان | الصورة وحجمها | المشاكل والحل |
|---|---|---|---|
| 1 | `layouts/admin/_header.blade.php:5` | `Dlinic_Symbol_Transparent.png` (**327.2 KB!**) | **High Perf/CLS:** صورة 327 KB بتتحمّل في كل صفحة أدمن عشان تتعرض `32×32`! حوّلها لـ WebP `64×64` (~3 KB) + `width="32" height="32" fetchpriority="high"`. |
| 2–3 | `admin/auth/{login,two_factor_challenge}.blade.php:35,24` | `Dlinic_Logo_Transparent.png` (**507.4 KB!**) | **High LCP/CLS:** نص ميجا على صفحة الدخول! حوّلها لـ WebP (~15 KB) + `width`/`height` + `fetchpriority="high"`. |
| 4–5 | `admin/banners/{index,edit}.blade.php:83,97` | `$banner->image_url` (1600px) | ناقص `loading="lazy" decoding="async" width="120" height="50"` + thumbnail مصغر للجدول. |
| 6–7 | `admin/clinics/{index,edit}.blade.php:138,207` | `storage/$clinic->logo` | ناقص `loading="lazy" width="32" height="32"` + `alt="{{ $clinic->name }}"` بدل `"Logo"` + thumbnail. |
| 8–11 | `admin/clinic_apps/{index:98,show:26,edit:115,129}` | `icon` (1024px) & `splash_screen` | **3 مواضع بدون `alt` أصلاً** (`show:26`, `edit:115,129`) + أيقونة المتجر 1024px محمّلة في جدول `48×48` بدون `loading="lazy"` ولا `width`/`height` ولا thumbnail! |
| 12–15 | `admin/doctor_kyc/show.blade.php:25,131,178,222` | Avatar + 3 مستندات KYC عالية الدقة | ناقص `loading="lazy" decoding="async"` وحاوية ثابتة الارتفاع (تسبب CLS عنيف عند تحميل صور المستندات). |

---

## 7. التخزين المؤقت (Caching & Production Readiness)

### أ) بيانات قليلة التغيير وغير مكيشة (تُطلب باستمرار)
1. **`PlatformSetting` (`PlatformSetting.php:28-36`):** كيش الجدول بالكامل كـ `array<string, string>` (`platform_settings_all_v1`, TTL 300s) مع static memoization وصفره في `PlatformSetting::set()`.
2. **إشعارات الهيدر (`_header.blade.php:22-23`):** استعلامين على كل صفحة أدمن → كيش `admin_notif_hdr:{userId}` (60s) أو Lazy AJAX.
3. **قوائم `Specialties` و`Packages`:** `SpecialtyService::getAllActive()` و`PackageService::getAllActive()` مكيشين لكن `ClinicController` و`BillingController` و`ClinicService` و`BillingService` بيتجاهلوهم وبيستعلموا من الـ DB مباشرة!
4. **قائمة `Features` النشطة و`AdminRole` و`Clinics` Dropdown و`TenantManager::getDistinctDatabases()` و`AppVersionService::check()`:** كلها تحتاج `Cache::remember` (كـ plain arrays، مش Eloquent Collections!) مع Invalidation في الـ Observers/Services.
5. **تنبيهات الانتهاء (`getExpiringSubscriptions` / `getExpiringContracts`) وإحصائيات الشاشات (`Moderation`, `DoctorKyc`, `SmsMonitor`, `PlatformMonitor`):** كيش بـ TTL قصير (60–300s) مع invalidation عند التعديل.

### ب) أخطاء في الكاش والـ Observers الموجودة حالياً
- **تخزين Eloquent Models/Collections داخل الكاش (`DashboardService.php:73`, `PackageService.php:19`, `SpecialtyService.php:20`):** يضخّم الـ payload ويكسر الـ unserialize مع أي تحديث للـ Model → خزّن Plain Arrays/DTOs.
- **نقص Invalidation:** لا يوجد `FeatureObserver`؛ `ClinicObserver:31` لا يمسح `$clinic->getOriginal('slug')` عند تغيير الـ slug؛ `PackageService::update()` (`sync()`) لا يطلق `PackageObserver` لو أعمدة الباقة ما اتغيرتش؛ `DashboardService::TENANT_METRICS_CACHE_KEY` (24 ساعة) لا يتم تحديثه عند تغيير الفواتير في Multi-DB، وكمان `DashboardService:63-73` بيكيش الـ snapshot الفاضي (`'pending'`) لمدة 5 دقايق عند `?refresh=1`!
- **غياب Cache Stampede Guard:** `DashboardService:299` و`PlatformBroadcastService:95` بدون `Cache::add('...:refreshing', 1, 60)` فيطلقان Jobs مكررة عند انتهاء الكاش.
- **`MediaStorageLedgerService::checkQuotaAlert()` (`:249-275`):** لا يكتب في الكاش إلا لما المساحة تتعدى الحد → بيضرب `SELECT SUM(stored_size_bytes)` على الجدول كله **مع كل عملية رفع ملف في المنصة**!

### ج) جاهزية الإنتاج (Production Caching)
| العنصر | الحالة الحالية | المشكلة والحل |
|---|---|---|
| **`php artisan config:cache`** | ⚠️ **به باج في `config/cache.php:47`** | السطر 47 يستدعي `config('tenancy.central_connection', 'central')` داخل `config/cache.php` اللي بيتحمل أبجدياً **قبل** `tenancy.php`! استبدله بـ `env('TENANCY_CENTRAL_CONNECTION', 'central')`. (فحص `env()` خارج `config/`: **✅ نظيف 0 مخالفات**). |
| **`php artisan route:cache`** | 🔴 **مكسور (17 Route Closure)** | 17 Closure في `routes/web.php:25` و`routes/api.php:8` و`routes/mobile.php` (13) و`Modules/Auth/routes/api.php` (2). حوّلها لـ Invokable Controllers عشان `route:cache` يشتغل! |
| **`php artisan view:cache` / `event:cache`** | ⚠️ غير مفعّلين محلياً | شغّل `php artisan optimize` في `deploy.sh`. |
| **PHP OPcache** | 🔴 **غير محمّل (`OPcache extension not loaded`)** | فعّل `zend_extension=opcache` في الإنتاج (`opcache.enable=1`, `opcache.validate_timestamps=0`, `opcache.memory_consumption=256`, `opcache.jit=tracing`). |
| **`CACHE_STORE`** | ⚠️ `database` في `.env` | يحوّل كل `Cache::get/lock` لـ SQL query على MySQL → في الإنتاج استخدم `CACHE_STORE=redis`. |
| **HTTP Cache Headers & Assets** | 🔴 **كسر كامل لكاش المتصفح** | `custom.css?v={{ time() }}` في `app.blade.php:36` و`login:10` و`two_factor:9` يبطل كاش المتصفح على كل طلب (97.2 KB كل نقلة!) + `@import` مكرر للـ Google Fonts في `custom.css:6` + `public/.htaccess` خالي تماماً من `mod_expires` و`Cache-Control` و`mod_deflate`! استبدل `time()` بـ `filemtime()` أو Vite وأضف `ExpiresByType` و`immutable` لـ `/build/assets/*`. |

---

## 8. الـ Skeleton Loading (تغطية 0%)

لا يوجد أي Skeleton Placeholder (`.skeleton` / `@keyframes shimmer`) في أي صفحة من صفحات الـ Super Admin الـ 78 أو في `public/admin/css/custom.css`.

| الفئة | الصفحات والأماكن المفتقرة لـ Skeleton | الحالة الحالية والأولوية |
|---|---|---|
| **الرسوم البيانية (Charts)** | `dashboard/index.blade.php:333-335` (`mainAnalyticsChart`), `:368-374` (`appStatusChart`) | **P1:** مربع أبيض فاضي لحد ما Chart.js ينزل من CDN ← أضف shimmer chart skeleton يتشال في callback بعد التهيئة. |
| **كروت الـ Dashboard وقت الـ Pending Snapshot** | `dashboard/index.blade.php:38-287` (8 كروت KPI + جدولين + زر `?refresh=1`) | **P1:** بيعرض `"غير متاح"` أو `0` ثابت ← اعرض KPI skeletons + polling أوتوماتيك لما `$snapshotStatus === 'pending'`. |
| **نوافذ وأقسام الـ AJAX الديناميكية** | (1) `package_change_modal.blade.php:26-68` (`preview-package-change`)<br>(2) `subscriptions/create.blade.php:54-81` (`clinic-package-details`)<br>(3) `storage/index.blade.php:136,354` (`storage.test`) | **P1:** في `subscriptions/create` مفيش أي مؤشر تحميل أصلاً (`#priceBreakdownCard` فاضي!)، وفي `package_change_modal` مجرد `fa-spinner` يسبب قفزة layout ← أضف 3-card skeleton + price-breakdown skeleton. |
| **صور مستندات الـ KYC** | `doctor_kyc/show.blade.php:131,178,222` (3 صور عالية الدقة) | **P1:** ارتفاع 0px قبل التحميل ثم قفزة مفاجئة ← حاوية ثابتة `220px` مع shimmer skeleton يتشال على `onload`. |
| **جداول القوائم والفلاتر (22 صفحة)** | `clinics`, `branches`, `subscriptions`, `patient_payments`, `clinic_apps`, `telemetry`, `clinic_features`, `clinic_gateways`, `doctor_kyc`, `broadcasts`, `push_templates`, `account-deletion`, `platform-monitor/*` (3), `sms_monitor`, `app_versions`, `banners`, `moderation` (3 tabs), `mobile_sessions`, `notifications`, `admins`, `roles`, `permissions`, `packages`, `features`, `specialties`, `sessions` | **P2:** عند إرسال الفلتر أو التنقل بين الصفحات، أظهر `<x-admin.table-skeleton :rows="6" :cols="6" />` فوراً مكان `<tbody>`. |
| **كروت الإحصاءات (KPI Grids — 15 صفحة، 36+ كارت)** | `dashboard`, `branches/show`, `broadcasts`, `telemetry`, `clinic_gateways`, `doctor_kyc`, `mobile_sessions`, `moderation`, `notifications`, `devices`, `telehealth`, `sms_monitor`, `storage`, `platform_payment` | **P2:** مكون مشترك `.admin-skeleton-card` أثناء تحديث الفلاتر. |
| **قائمة إشعارات الهيدر** | `layouts/admin/_header.blade.php:59-108` | **P2:** حولها لـ Lazy AJAX عند فتح الجرس مع 4 صفوف skeleton (بيوفّر 2 SQL query من كل صفحة!). |

---

## 9. قياس الأداء وأثقل الصفحات (Performance)

### أ) نتائج القياس الفعلي (38 صفحة · 15 عيادة مزروعة · SQLite in-memory · PHP 8.2 بدون OPcache)
- **ذروة استهلاك الذاكرة (Peak PHP Memory):** `84 MB` عبر كامل الجلسة (متوسط ~54–56 MB للطلب الواحد).

| الترتيب (الأثقل) | الصفحة | HTTP | الزمن (ms) | SQL# (`array` cache) | SQL# (`database` cache) | Duplicates | HTML (KB) | السبب الرئيسي للاختناق |
|---:|---|---:|---:|---:|---:|---:|---:|---|
| **1** | `/admin/clinics/{slug}` | 200 | **2567 ms** | **36** | ~38+ | **5** | **141.0** | تحميل 6 Tabs بـ `paginate(15)` دفعة واحدة + 4 `COUNT(*)` مكررة + استعلامات وكتابة QR داخل Blade + حجم HTML ضخم. |
| **2** | `/admin/moderation` | 200 | **1038 ms** | **17** | **41 (24 cache!)** | 1 (+24) | **132.8** | `StorageConfigService::getSettings()` غير memoized يضرب 24 `SELECT` على جدول `cache` + 24 decrypt + 24 `exists()` لـ 12 صف! وفي Multi-DB يلف على كل القواعد. |
| **3** | `/admin/dashboard` (Cold) | 200 | **107 ms** (warm 54 ms) | **31** (warm 10) | **32+** | 2 | **78.2** | 4 `COUNT` منفصلة على `clinics` + 5 scans على `clinic_billing` + 2 على `clinic_features` + سحب فواتير تاريخية لـ `unique('clinic_id')`. |
| **4** | `/admin/clinic-apps/telemetry/overview` | 200 | **1439 ms** | **18** | ~20 | 2 | **148.7** | **أضخم HTML في اللوحة (148.7 KB)** + سحب كل `ClinicApp` بدون pagination + `COUNT` مكرر. |
| **5** | `/admin/storage` | 200 | **1064 ms** (warm 355 ms) | **13** | **19 (6 cache!)** | 1 (+6) | **71.1** | `MediaCompressionService::isFfmpegAvailable()` يشغّل `exec()` متزامن على الـ OS في كل فتح + 7 استدعاءات مكررة لـ `getSettings()`. |
| **6** | `/admin/push-templates` | 200 | **101 ms** | **20** | ~21 | **7** | **58.9** | 4 `SELECT` + 4 `UPDATE` (`updateOrCreate`) على كل GET! |
| **7** | `/admin/clinics` | 200 | **957 ms** | **19** | ~21+ | 1 | **138.0** | `getExpiringContracts()` + سحب فواتير تاريخية + HTML ضخم (138 KB) + لوجوهات بدون thumbnail. |
| **8** | `/admin/banners` | 200 | **459 ms** | **14** | **25 (12 cache!)** | 1 (+12) | **108.5** | 12 cache SELECTs + 12 decrypt من `StorageConfigService` + بانرات 1600px في جدول. |
| **9** | `/admin/subscriptions` | 200 | **131 ms** | **18** | ~20 | 1 | **120.0** | `getExpiringSubscriptions()` يلف على كل قواعد الـ Tenants في كل طلب بدون كاش + `Clinic::get()` مفتوح. |
| **10** | `/admin/maintenance` | 200 | **350 ms** | **17** | ~18 | **7** | **53.2** | 7 استعلامات متتالية غير مكيشة لـ `PlatformSetting::get()`. |
| **11** | `/admin/clinic-features` | 200 | **1615 ms** | **16** | ~18 | 1 | **100.4** | تحميل كل العيادات والميزات + رندر جدولين ومودالات كبيرة. |
| **12** | `/admin/clinic-payment-gateways` | 200 | **776 ms** | **17** | ~19 | 2 | **84.1** | فك تشفير 6 حقول 3 مرات لكل بوابة لكل صف + `Schema::hasColumn()` جوه loop + `->get()` مفتوح في Multi-DB. |

*(باقي الـ 26 صفحة: ما بين `65 ms` و`803 ms`، و`10–18` SQL query — منها 2 query ثابتة من `_header.blade.php` + 2 من session/roles في كل صفحة.)*

### ب) اختناقات الـ Frontend والـ Assets على كل صفحة Super Admin
- **420 KB CSS غير مضغوط** (`main.css` 322.6 KB + `custom.css` 97.2 KB cache-busted بـ `time()` + `@import` مكرر للـ Google Fonts).
- **149.3 KB WebSocket/Pusher bundle** (`_pusher-*.js`) محمّل على كل صفحة حتى لو Reverb مقفول.
- **jQuery 85.5 KB render-blocking في `<head>`** + حقن نسخة ثانية من jQuery (85.5 KB) لما PHPFlasher يظهر رسالة!
- **327 KB PNG لوجو في الهيدر** على كل صفحة و**507 KB PNG** في اللوجن.
- **166 KB JS على صفحة `/admin/login`** عشان listener ميت (`[data-toggle="flip"]`)!
- **575 KB ملفات JS plugins ميتة** في `public/admin/js/plugins/` (`chart.js`, `fullcalendar`, `dataTables`, `select2`, `vmap`, `moment`, `jquery-ui`, `datepicker`, `sweetalert`, `bootstrap-notify`) مش مستخدمة في أي view.

---

## 10. مسار بناء تطبيقات White-Label عبر Fastlane (Fastlane Audit)

### أ) تتبع الرحلة الكاملة End-to-End
1. **الفورم والكنترولر:** `admin/clinic_apps/{create,edit,show,index}.blade.php` → `ClinicAppController::{store,update,triggerBuild,updatePublishingStatus,downloadArtifact}` (`app/Http/Controllers/Admin/ClinicAppController.php`).
2. **الحفظ:** `ClinicAppRequest` → `ClinicAppService::storeOrUpdate()` (`Modules/Clinic/app/Services/ClinicAppService.php:137-206`) يرفع `icon` و`splash_screen` عبر `FileUploadService::upload()` (يمر على WebP compression!) ويحفظ في `clinic_apps`.
3. **بدء البناء:** `ClinicAppService::triggerBuild()` (`:211-343`) يأخذ `lockForUpdate()`، يرفض لو `status === 'building'`، يزوّد `build_number`، وإذا `simulate_build === true` يكتب ملفات نصية وهمية محلياً؛ وإذا `false` يضبط `status = 'building'` ويرسل `BuildClinicAppJob` على queue `builds` (`database_builds` لو default = `database`).
4. **تنفيذ Fastlane:** `BuildClinicAppJob::handle()` → `ClinicAppService::processQueuedRealBuild()` (`:373-528`) → `runRealBuild()` (`:628-800`) ينشئ مجلد مؤقت `storage/app/tmp/build_sessions/{token}/outputs`، يكتب `nativephp.php` و`clinic_config.json`، ويستدعي:
   `Process::path($buildProjectPath)->env($processEnv)->timeout($platformTimeout)->run(['fastlane', 'android|ios', 'build', ...])`
5. **المخرجات والتنزيل:** ينسخ الناتج لـ `Storage::disk('local')` (`storage/app/private/builds/{clinic_id}/`)، يمسح `$workspace` في `finally`، ويستعرض `build_logs` وروابط التنزيل عبر `downloadArtifact()` (`:966-1011`).

### ب) المشاكل الحرجة والعالية في مسار Fastlane

#### FL1. [Critical] غياب كامل لبنية Fastlane و`Fastfile` ومشروع iOS والتوقيع — رغم أن `.env` عليه `CLINIC_APPS_SIMULATE_BUILD=false`!
- **المكان:** `.env` (`CLINIC_APPS_SIMULATE_BUILD=false`, `CLINIC_APPS_BUILD_PROJECT_PATH=<NOT SET>`) · `Modules/Clinic/app/Services/ClinicAppService.php:704-750` · `nativephp/android/app/build.gradle.kts:14-65`
- **الدليل:** فحص المشروع بالكامل أثبت عدم وجود أي `Fastfile` أو `Appfile` أو `Matchfile` أو `Gemfile` أو مجلد `fastlane/` أو `nativephp/ios/`. ملف `nativephp/android/app/build.gradle.kts` يحتوي على placeholders خام (`REPLACE_APP_ID`, `REPLACEMECODE`) و`local.properties` فيه `sdk.dir=` فاضي. ولا يوجد `fastlane`/`ruby`/`java`/`adb` على السيرفر.
- **التأثير:** أي ضغطة على زر "بدء البناء" حالياً إما تعلّق التطبيق على `building` للأبد (لو مفيش worker على `database_builds`) أو تفشل فوراً بـ `fastlane: command not found`.
- **الحل:** إرجاع `CLINIC_APPS_SIMULATE_BUILD=true` حتى تجهيز بيئة بناء حقيقية، وإضافة Pre-Flight Check في `triggerBuild()` يتحقق من وجود `build_project_path` و`fastlane/Fastfile` والـ binaries قبل عمل Dispatch.

#### FL2. [Critical] Fastlane بيشتغل جوه `base_path()` (كود الإنتاج الحي!) بدون عزل — تلوّث وتدمير كامل عند البناء المتوازي
- **المكان:** `Modules/Clinic/app/Services/ClinicAppService.php:681-689,704,729` · `config/clinicapps.php:37-38`
- **المشكلة:** `$buildProjectPath` بيرجع لـ `base_path()` كافتراضي! مفيش clone/copy أو `git worktree` لكل جلسة بناء، ولا `git clean` بعد البناء. لو `allow_parallel_builds=true`، عميلين بيبنوا مع بعض على نفس ملفات `build.gradle.kts` و`AndroidManifest.xml` و`res/mipmap-*` فيضربوا شغل بعض! وحتى في البناء المتسلسل، بقايا أيقونات وإعدادات عيادة A تلوث تطبيق عيادة B وتكسر `git pull` على السيرفر!
- **الحل:** إلزام `CLINIC_APPS_BUILD_PROJECT_PATH` مخصص (ممنوع `base_path()`), وعمل `git worktree add` (أو نسخ نظيف لقالب الموبايل) داخل `$workspace/project` لكل Build مع `GRADLE_USER_HOME` منفصل وحذفه في `finally`.

#### FL3. [Critical] كارثة `retry_after = 90s` قصاد `timeout = 3900s` على Redis/Beanstalkd + `QUEUE_CONNECTION=sync` + `lock->block()`
- **المكان:** `config/queue.php:37-85` · `config/clinicapps.php:32-36` · `Modules/Clinic/app/Services/ClinicAppService.php:348-360,405-459,685-688` · `BuildClinicAppJob.php:24-43`
- **السيناريو:**
  1. `resolveBuildQueueConnection()` يختار `database_builds` (`retry_after=4200`) **فقط** لو الـ default هو `database`. لو الإنتاج على **Redis** (`retry_after = 90s`)، بعد 90 ثانية Worker 2 يعيد تشغيل نفس الـ Job ← يلاقي الـ Lock مقفول ← يعيد جدولة نفسه 12 مرة × 30 ثانية = 6 دقايق ← ينفد الحد الأقصى ويقلب الحالة `draft` (فشل) بينما Worker 1 لسه بيبني!
  2. لو `QUEUE_CONNECTION=sync`: البناء يشتغل **متزامن جوه الـ HTTP request** ويقفل PHP-FPM!
  3. `$runnerLock->block($runnerLockTtl)` (حتى 3900s) ينتظر **جوه** مهلة `$job->timeout` (3900s)؛ لو انتظر 2500s ورا عيادة تانية، يتبقى 1400s فقط ويتقتل في نص البناء!
- **الحل:** تعريف `redis_builds` بـ `retry_after >= 4200`، رفض البناء الحقيقي لو الـ queue driver هو `sync`، تنفيذ `ShouldBeUnique` على `BuildClinicAppJob`، واستبدال `$runnerLock->block()` بـ `$runnerLock->get()` + `$this->release(30)`.

#### FL4. [Critical] تسريب كل أسرار `.env` لـ child process الـ Fastlane + عرض `build_logs` بدون Redaction
- **المكان:** `Modules/Clinic/app/Services/ClinicAppService.php:691-750,562-583` · `resources/views/admin/clinic_apps/show.blade.php:183` · `ClinicAppTelemetryService.php:44-48,129-137`
- **المشكلة:** `Process::env($processEnv)` **يدمج** المتغيرات مع كل `$_ENV` بتاعة PHP Worker (`APP_KEY`, `DB_PASSWORD`, `PAYMOB_*`, `R2_SECRET_ACCESS_KEY`, Firebase keys...) ويمررها لـ Fastlane/Gradle/Ruby! ونتيجة stdout/stderr الخام بتتخزن كاملة في `build_logs` وتتعرض بدون أي تنقيح في الـ UI وتتبعت في إشعارات الأدمن، وكمان `ClinicAppTelemetryService` بيكتب pings وcrashes الموبايل في نفس عمود `build_logs` بلا حد أقصى للحجم!
- **الحل:** تمرير `false` في `->env([...])` لحذف كل الأسرار غير اللازمة من بيئة Fastlane (Allowlist فقط)، وتنقيح `build_logs` بـ Regex لإخفاء أي passwords/tokens/keystores/مسارات السيرفر، وتحديد حد أقصى (64 KB في DB)، وفصل telemetry عن `build_logs`.

#### FL5. [High] مشاكل Validation فادحة للـ Bundle ID / Package Name / Version / Icons / Splash + أخطاء Asset Pipeline
- **المكان:** `Modules/Clinic/app/Http/Requests/ClinicAppRequest.php:24-46` · `ClinicAppService.php:148-176,1079-1187` · `admin/clinic_apps/create.blade.php:51,61`
- **المشاكل:**
  1. **Regex بتاع `ios_bundle_id` معكوس تماماً:** يسمح بـ `_` ويرفض `-`، بينما Apple `CFBundleIdentifier` **يمنع `_` ويسمح بـ `-`**! والأسوأ إن `create.blade.php:61` يولّد قيمة افتراضية فيها `_` (`com.myclinic.clinic_name`) هترفضها Xcode/App Store!
  2. **`android_package_name`** يسمح بحروف Capital وكلمات Java محجوزة (`com.class.int`) وprefixes محجوزة (`com.android.*`, `com.example.*`)، ومع الأسماء العربية `Str::slug` يطلع `com.myclinic.`!
  3. **عدم التحقق من Semver لـ `version`:** يقبل `"v1.0"` (ظهر فعلياً في ملف `almrkz-alfrnsy_vv1.0_b2.aab` بحرفين `vv`!) ويقبل Downgrade (`2.0.0` → `1.0.0`) ويقبل حروف خاصة في `clinic_config.json`.
  4. **الـ `icon` و`splash_screen`:** مفيش `dimensions:` validation (رغم إن الـ UI بيطلب 1024×1024 و2732×2732)، و`FileUploadService` بيحوّلهم لـ **WebP مضغوط ويصغّر الـ Splash لـ 1600px**!
  5. **`app_name` يصل لـ 255 حرف** (حد App Store وGoogle Play هو 30 حرف) و`primary_color` يقبل `#fff` (3 خانات) اللي بيكسر `<input type="color">` وAndroid XML.
  6. **مفيش فحص اكتمال البيانات قبل `triggerBuild()`:** العيادة الجديدة بيتعملها `ClinicApp` فاضي (`null` في package/bundle/icon/splash/version) ويُسمح ببدء البناء عليه!

#### FL6. [High] حالة `building` عالقة للأبد عند `SIGKILL` + لا توجد حالة `failed` + بقايا ملفات Public/Gitignore
- **المكان:** `BuildClinicAppJob.php:24-69` · `ClinicAppService.php:499-589` · `storage/app/public/builds/` · `storybook-static/storage/builds/` · `.gitignore`
- **المشاكل:**
  1. عند `SIGKILL`/OOM/Restart، لا `failed()` ولا `finally` بيتنفذوا ← `status='building'` تفضل معلقة للأبد بدون Watchdog مجدول في `routes/console.php` ولا زرار "إلغاء/إعادة تعيين البناء"، ومجلد `storage/app/tmp/build_sessions/*` يفضل على الديسك للأبد.
  2. مفيش حالة `'failed'` في enum `clinic_apps.status` ← البناء الفاشل يرجع `'draft'`!
  3. **ملفات Artifacts قديمة موجودة في مسارات عامة:** 7 ملفات في `storage/app/public/builds/` و7 نسخ في `storybook-static/storage/builds/` (منها `almrkz-alfrnsy_config.json` به بيانات وميزات العيادة!) + 3 ملفات يتيمة في `storage/app/private/private/builds/1/` + junction `public/storage` مكسور ويشير لمسار قديم (`my_clinic` بدل `dlinic`).
  4. **`.gitignore` لا يمنع ملفات التوقيع:** ناقص `*.jks`, `*.keystore`, `*.p12`, `*.p8`, `*.mobileprovision`, `*.cer`!

#### FL7. [Medium] Command Injection Surface + مشاكل التنزيل والاحتفاظ بالملفات (`downloadArtifact`)
- **النقطة الإيجابية:** `Process::run([...])` يستخدم array syntax (لا يوجد shell command injection مباشر)، و`downloadArtifact()` آمن ضد Path Traversal لأن `$type` مقفول بـ map داخلي.
- **نقاط الضعف:**
  1. `ClinicAppService.php:660-671` يبني `nativephp.php` بـ `addslashes()` جوه single quotes ← يفسد أي `"` داخل اسم العيادة (استخدم `var_export()`).
  2. `routes/web.php:222` ناقصه `->whereIn('type', ['aab', 'ipa', 'json'])`.
  3. **تعديل `version` أو `slug` يكسر تنزيل آخر Build!** لأن `downloadArtifact()` يعيد حساب اسم الملف من `version` الحالية بدل قراءة المسار الثابت المحفوظ في `build_artifacts`.
  4. **مفيش اختيار منصة (`android` / `ios` / `both`) في الـ UI** (بيبعت `both` دايماً، فلو السيرفر Linux هيفشل في iOS ويضيّع AAB الأندرويد الناجح!)، وأزرار التنزيل التلاتة بتظهر دايماً حتى لو اتبنى Android فقط.
  5. **مفيش Cleanup للـ Artifacts القديمة** (50–200 MB لكل Build تتراكم للأبد على الديسك).

---

## النقاط الكويسة اللي شغالة صح في لوحة الـ Super Admin (Positive Aspects)

1. **نظام RBAC صارم (Deny-by-Default) وعزل الـ Root Role (`config/admin_permissions.php`, `app/Support/AdminAccess.php`):** كل الـ 169 Route متغطية بالكامل بصلاحيات محددة، ومعزولة بـ `super.admin` + `admin.permission`، مع حماية ذكية ضد حذف أو تجميد آخر Root Admin باستخدام `lockForUpdate()` (`SuperAdminManagementService.php:54-136`)، وصلاحيات منفصلة لكل Action في `action_routes` (`moderation` و`account-deletion-requests`).
2. **أمان الجلسات والـ 2FA (`EnsureUserSession.php`, `EnsureSuperAdmin.php`, `TwoFactorAuthenticationService.php`):** تدوير تلقائي لـ `security_version` و`remember_token` عند تغيير الباسورد أو الصلاحيات (`User.php:65-71`)، منع إعادة استخدام كود TOTP بـ `Cache::add()`، تشفير وبصمة bcrypt لرموز الاسترداد مع `lockForUpdate()`، وحماية ضد Timing Attacks في تسجيل الدخول (`SuperAdminLoginService.php:55-65`)، وإغلاق Telescope حتى على `local` لغير الـ Root مع 2FA (`TelescopeServiceProvider.php:41-251`).
3. **نظام الاسترداد المالي ذو المرحلتين (`PlatformBillingRefundService.php`, `PaymobRefundService.php`):** مثال يُحتذى به — يأخذ `lockForUpdate()` ويسجل محاولة `processing` ويحوّل الحالة لـ `refund_verifying` **قبل** استدعاء Paymob خارج الـ Transaction، لمنع الـ Double-Spend وتعليق DB Locks أثناء طلبات HTTP!
4. **حماية الـ CSRF و`{!! !!}` وSSRF في بوابات الدفع وR2:** صفر استثناءات CSRF، كل الـ 88 فورم POST فيها `@csrf`، كل الـ 13 `{!! !!}` آمنة، `NotificationController::resolveSafeRedirectUrl()` يمنع Open Redirects بقوة، و`PaymobGateway` و`StorageConfigService` يمنعان SSRF بنقاط نهاية ثابتة وRegex صارم.
5. **بث مستندات KYC الآمن (`DoctorKycController.php:66-92`, `FileUploadService.php:172-188`):** يمنع Path Traversal (`isSafeRelativePath`)، يتحقق من `SAFE_INLINE_MIMES`، ويضع `Cache-Control: private, no-store` و`X-Content-Type-Options: nosniff` و`X-Frame-Options: SAMEORIGIN`.
6. **تحديث العيادات بـ Staged Saga (`ClinicService::update()` `467-777`) وOutbox للإشعارات الجماعية (`SendPlatformBroadcastChunkJob.php`):** عزل ممتاز للـ Rollback بين الـ Central والـ Tenant مع حذف الملفات القديمة بعد الـ Commit فقط، وتوزيع الإشعارات بـ `chunkById(50)` بدون تكرار عند الـ retry.
7. **سجل نشاط محصّن ضد التعديل (`ActivityLog.php:34-43`, `ActivityLogService.php:114-145`):** يمنع تعديل أو حذف السجلات ويحذف الأسرار والتوكنات تلقائياً قبل الكتابة.
8. **تغطية اختبارات جيدة (312 Admin Test كلها خضراء):** استثمار واضح في اختبارات الأمان والـ Refunds والـ Tenancy.

---

## ترتيب مقترح للإصلاح حسب الأولوية (Fix Roadmap)

### المرحلة 1 — P0: عاجل وفوراً (قبل أي Deploy أو استخدام على الإنتاج)
1. **تأمين Fastlane فوراً:** رجّع `CLINIC_APPS_SIMULATE_BUILD=true` في `.env` لحد تجهيز بيئة البناء، امسح `storage/app/public/builds` و`storybook-static/storage/builds`، وأضف `*.jks`/`*.keystore`/`*.p12`/`*.p8`/`*.mobileprovision` لـ `.gitignore`.
2. **إصلاح الـ Middleware وCross-Tenant IDOR:** انقل `IdentifyTenant` و`EnforceMobilePlatformPolicies` بعد `EnsureAdminSession`، أصلح `RejectWritesDuringMigration` للروابط المترجمة `*/admin/*`، احمِ `AccountDeletionRequestController::update` بـ `clinic_id` إجباري و`runForRequiredClinic`، وامنع تعديل `clinic_id` في `BranchService::update()`.
3. **إصلاح الـ 5 ميزات المكسورة:** `PushNotificationTemplate::firstOrCreate`، `AppVersion::evaluateUpdate()` و`is_active`، `clinics/show.blade.php` (`data-feature-key`)، `DoctorKycService::resolveDocument()` (دعم `r2_private`)، `PackageService::getPaginated()` و`inUse()` في Multi-DB.
4. **إصلاح الأمان الأساسي:** أضف Middleware لـ HTTP Security Headers، أضف `sandbox_secret_key`/`production_secret_key` لـ `dontFlash()`، أضف Rate Limiting على 2FA/Profile/Refunds/Reset-Password/Gateway-Test، أصلح `UnifiedAuthService::isPhoneBlocked()` (اتصال `central`)، وفرض hex regex على `InAppBanner.background_color`.
5. **إصلاح `window.toastr` و`subscriptions/create.blade.php:96` و`BillingService`:** حمّل `toastr` في `layouts/admin/app.blade.php`، أصلح `<span id="lastBillingEndsSpan">`، وقيّد `discount_amount <= grossAmount` و`months_count <= 120` وأصلح `confirmPackageChange()`.

### المرحلة 2 — P1: خلال أسبوع (استقرار الـ Multi-DB والـ UX والـ Queries)
1. **إصلاح N+1 والأداء الحرجة:** أضف in-memory memoization في `StorageConfigService::getSettings()`، أزل تسجيل الـ Observers المزدوج من `AppServiceProvider`، انقل `BranchService::notifyPatientsForDeactivatedBranch` و`MediaStorageController::runCleanup` لـ Queued Jobs، وكيش `PlatformSetting` و`isFfmpegAvailable()`.
2. **استبدال كل `->get()` المفتوحة عبر قواعد البيانات:** في `MobileSessionService`, `ClinicPaymentGatewayOverviewController`, `PackageController`, `FeatureController`, `PlatformMonitorService`, `ClinicAppController::telemetryOverview`.
3. **إضافة Migration للـ Indexes المفقودة** + تعديل `YEAR()`/`DATE()`/`LIKE '%Patient%'` + جدولة `telescope:prune` في `routes/console.php`.
4. **إصلاح باقي أخطاء الواجهة:** `permissions/index.blade.php:116`، `branches/index.blade.php:162`، `roles/form.blade.php:7`، `permissions/create.blade.php`، توحيد `@adminRoute` على أزرار المودالات الـ 6، إضافة Double-Submit Guards، إصلاح `PlatformBroadcastService` تسريب `clinic_id` و`PlatformMonitorService::telehealth` sort.
5. **إصلاح جاهزية الإنتاج:** `config/cache.php:47`، تحويل الـ 17 Route Closure لتمكين `route:cache`، تغيير `custom.css?v={{ time() }}` لـ `filemtime()` أو Vite، حذف `@import` المكرر، وإضافة `mod_expires`/`mod_deflate` في `public/.htaccess`.

### المرحلة 3 — P2: تحسين التجربة والأداء (الأسابيع التالية)
1. **الصور والـ Skeleton Loading:** ضغط لوجوهات Dlinic (`327 KB` → `~3 KB` و`507 KB` → `~15 KB`)، توليد Thumbnails للجداول، فرض تجريد EXIF، إضافة `loading="lazy"` و`width`/`height` و`alt` للـ 15 `<img>`، وبناء نظام Skeleton Loading مشترك (Charts، Pending Dashboard KPIs، `package_change_modal`، `subscriptions/create`، صور KYC، الجداول، وجرس الإشعارات).
2. **تجهيز مصنع Fastlane الحقيقي:** كتابة `fastlane/Fastfile` + `Appfile` + `Gemfile`، عزل workspace بـ `git worktree` لكل بناء، إضافة `redis_builds` (`retry_after >= 4200`)، تنقيح `build_logs` وعزل `env`، إضافة حالة `failed` وWatchdog للأعطال العالقة، تصحيح Regex الـ iOS Bundle ID ومنع WebP compression لأصول المتاجر، وحفظ مسار الـ artifact الثابت وتنظيف النسخ القديمة.
3. **تقوية اختبارات الـ Regression:** إضافة اختبارات تغطي كل ثغرة وعطل تم اكتشافه (خصوصاً Multi-DB `packages`/`blocked_phones`/`AccountDeletionRequest`، `PushTemplates` persistence، `AppVersion` على `latest_version`، `toggleFeature`، و`BillingService` discount bounds).

### المرحلة 4 — P3: تنظيف وتحسين مستمر
- إزالة 575 KB من ملفات JS plugins الميتة في `public/admin/js/plugins/` وإزالة `#add-brand` الميت.
- توحيد تعريب `admin/storage/index.blade.php` وباقي النصوص الإنجليزية/العربية وإصلاح RTL/Bootstrap 4/Font Awesome 4.7 وكلاس `.select2` غير المحمّل وتصحيح إيميل الفاتورة `info.dinic@gmail.com`.
- إزالة التعليقات العربية من ملفات PHP/Blade التزاماً بقواعد المشروع.

---

## حاجات ما قدرتش أختبرها وليه (Not Verified / Coverage Limitations)

1. **تشغيل Build حقيقي عبر Fastlane لـ Android أو iOS:**
   - **السبب:** لا يوجد `Fastfile` أو `Appfile` أو `Gemfile` أو مشروع `nativephp/ios` في الريبو، وأدوات `fastlane`/`ruby`/`java`/`adb` غير مثبّتة على هذا الجهاز، و`build.gradle.kts` يحتوي على placeholders خام غير مهيّأة. (تم التحقق من طبقة Laravel والـ Simulation عبر `ClinicAppBuildFactoryTest` فقط.)
2. **القياس على بيئة الإنتاج الفعلية (Nginx / Cloudflare / Redis / Multi-DB MySQL محمّل بآلاف العيادات):**
   - **السبب:** المراجعة Read-Only على البيئة المحلية (XAMPP Windows بدون OPcache، وقاعدة MariaDB محلية فيها 2 عيادة فقط). تم قياس الـ 38 صفحة على SQLite in-memory معزول بـ 15 عيادة، وتم تشغيل `EXPLAIN` مباشرةً على MariaDB `10.4.32`، لكن أزمنة الـ latency الفعلية على شبكة Production مع Multi-DB وRedis ستحتاج قياساً إضافياً على Staging.
3. **الاختبار الحي لبوابات Paymob وCloudflare R2 وFCM Push والـ SMS Gateway:**
   - **السبب:** التزاماً بقاعدة Read-Only وعدم لمس أي حسابات أو بيانات خارجية حقيقية.
4. **اختبار الواجهة بصرياً في متصفح حي (`Playwright`/`Browser`) لكل الشاشات:**
   - **السبب:** تم الفحص الكامل لكل الـ 78 Blade View والـ CSS والـ JS والـ HTML الناتج عن الـ 38 صفحة عبر الـ HTTP Kernel، لكن لم يتم تشغيل سيرفر محلي حي أو لقطات شاشة بصرية (Visual Regression / Lighthouse Real Browser).
5. **أدوات التحليل الساكن الخارجية (`Larastan/PHPStan`, `Semgrep`, `Gitleaks`):**
   - **السبب:** غير مثبّتين في المشروع أو النظام؛ تم الاعتماد على مراجعة بشرية عميقة لـ 100% من ملفات النطاق مع التحقق البرمجي المباشر والـ 312 اختبار PHPUnit.


---

## ملحق: سجل التحقق (إيه اللي اتأكد عملياً وإيه اللي من قراية الكود)

### اتأكد عملياً بالتشغيل (Reproduced)
| الكود | الادعاء | النتيجة |
|---|---|---|
| `[V1]` | `GET /admin/push-templates` بيمسح تعديل القالب وبيرجّع `is_active=true` | ✅ اتأكد — الاسم رجع للـ default بعد فتح الصفحة |
| `[V2]` | `AppVersion::evaluateUpdate('2.0.0')` مع `latest=2.0.0` و`is_force_update=true` | ✅ اتأكد — `force_update=true` |
| `[V3]` | `POST clinics/{slug}/toggle-feature/{numeric_id}` | ✅ اتأكد — HTTP 404 |
| `[V4]` | `subscriptions/create` بيطبع `&lt;span id="lastBillingEndsSpan"&gt;` كنص | ✅ اتأكد في الـ HTML الناتج |
| `[V5]` | `toastr.min.js` مش موجود في الصفحات العادية | ✅ اتأكد — 37 من 37 صفحة HTTP 200 |
| `[V7]` | Security Headers على `/admin/dashboard` | ✅ اتأكد — 0 من 6 |
| `[V8]` | `calculateDiscount(gross=100, amount=10000)` | ✅ اتأكد — `discount_percent=10000` (أكبر من `DECIMAL(5,2)`) |
| N1 | تضاعف الاستعلامات مع `CACHE_STORE=database` | ✅ اتأكد — `/admin/moderation` = 41 query منهم 24 على `cache`، `/admin/banners` = 25 منهم 12 |
| EXPLAIN | Full scans على `clinics`, `clinic_billing`, `payments`, `activity_logs`, `app_versions`... | ✅ اتأكد على MariaDB 10.4.32 (read-only) |
| Routes | كل الـ 169 admin route عليهم `super.admin` + `admin.permission` ومتسجلين في `config/admin_permissions.php` | ✅ اتأكد بسكريبت على `route:list --json` (0 ناقص) |
| Guest | `GET /admin/dashboard` كـ guest | ✅ بيعمل redirect لـ `/admin/login` (في التشغيل اللي من غير bypass للـ localization) |

### اتأكد بقراية الكود سطر بسطر (Code-traced، من غير تشغيل)
- **S1 (AccountDeletionRequest IDOR):** اتأكد إن `Modules\Patient\Models\AccountDeletionRequest` موديل عادي **من غير** `BelongsToTenant`، يعني الـ binding بيتم على أي connection اختاره `IdentifyTenant`، وإن `AccountDeletionActionRequest` مش بيطلب `clinic_id`. الثغرة بتظهر في وضع **Multi-DB** بس.
- **S3 (`RejectWritesDuringMigration`):** اتأكد إن السطر 23 بيفحص `admin/maintenance*` من غير prefix اللغة، بينما كل الـ admin routes تحت `/{locale}/admin/...`.
- **S3 (`IdentifyTenant`):** اتأكد من `bootstrap/app.php:53` إنه متسجل بـ `append()` كـ global middleware (بيشتغل قبل `StartSession`).
- باقي البنود (Fastlane، `BranchService`، `PackageService` في Multi-DB، `DoctorKycService` مع R2) متتبعة من الكود بس، لأن الـ Multi-DB والـ R2 والـ Fastlane مش متاحين محلياً.

### ملاحظات أمانة عن طريقة القياس
- قياس الأداء اتعمل على **SQLite in-memory** عن طريق HTTP Kernel، مع تعطيل middleware التحويل بتاع اللغة (`LocaleSessionRedirect`, `LaravelLocalizationRedirectFilter`) **في السكريبت بس** عشان الطلبات توصل HTTP 200. كل الـ middleware التانية (auth، session، 2FA، RBAC، tenancy) كانت شغالة. الأرقام دي للمقارنة بين الصفحات، مش أرقام إنتاج.
- في واحد من التشغيلات طلب guest رجّع 200، وده من آثار السكريبت (الـ session store بيفضل في نفس الـ process بين الطلبات)، مش ثغرة. التشغيل النضيف رجّع redirect لصفحة الدخول.
- **الآثار الجانبية على الجهاز:** السكريبتات كتبت Blade views متكمبايلة في `storage/framework/views/` (ملفات cache متجاهلة في git) وممكن تكون أضافت سطور في `storage/logs/laravel.log`. مفيش أي ملف tracked اتعدّل (`git status` بيظهر `SUPER_ADMIN_AUDIT_REPORT.md` بس)، ومفيش أي كتابة على قاعدة MySQL الحقيقية (الـ EXPLAIN اتعمل في session `READ ONLY`).
- سكريبتات الفحص محفوظة خارج المشروع في مجلد الـ scratch بتاع المحادثة (`env_inspect.php`, `db_check.php`, `explain_audit.php`, `perf_and_verify.php`, `perf_db_cache.php`).
