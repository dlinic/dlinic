# تقرير مراجعة لوحة الـ Super Admin — Dlinic

> **النوع:** مراجعة قراءة فقط (Static Read-Only Audit) — مفيش أي ملف في المشروع اتعدّل.
> **التاريخ:** 2026-12-05
> **الـ Stack:** Laravel 12 · PHP 8.3 (مطلوب) · nWidart Modules · Multi-DB Tenancy · Bootstrap 4 + jQuery · Spatie Permission · Fastlane + NativePHP Android

---

## ⚠️ لازم تعرف الأول: التقرير القديم بقى قديم

لقيت في جذر المشروع `SUPER_ADMIN_AUDIT_REPORT.md` قديم (حوالي 100 KB، اتعمل قبل آخر تعديلات الكود). راجعت ادعاءاته الأساسية على الكود الحالي، ومعظمها **اتصلّح فعلاً**:

| ادعاء التقرير القديم | الحالة في الكود الحالي |
|---|---|
| فتح `/admin/push-templates` بيمسح تعديلات الأدمن | **اتصلّح** — `seedDefaultTemplates()` دلوقتي بتعمل `firstOrCreate` للمفقود بس (`PushNotificationTemplate.php:~118`) |
| `is_force_update` بيقفل التطبيق بـ 426 على أحدث إصدار | **اتصلّح** — الشرط بقى `is_force_update && hasNewerVersion` (`AppVersion.php:48-50`) |
| 0/6 Security Headers | **اتصلّح جزئياً** — فيه 4 headers + HSTS (`SecurityHeaders.php`)، لسه مفيش CSP |
| `window.toastr` مش متحمّل | **اتصلّح** — `toastr.min.js` متحمّل في الـ layout (`layouts/admin/app.blade.php:131`) |
| `custom.css?v={{ time() }}` | **اتصلّح** — بقى `filemtime()` (`app.blade.php:26,35`) |
| 0 صور بـ `loading="lazy"` | **اتصلّح** — 8 من 9 `<img>` فيها lazy + width/height (الوحيدة اللي مفيهاش هي لوجو صفحة الـ login وده مقصود: `fetchpriority="high"`) |
| 0% Skeleton | **اتحسّن** — 33 من 43 view فيها skeleton/placeholder |
| مفيش `Fastfile` ولا حماية للـ Fastlane | **اتصلّح** — فيه `fastlane/Fastfile` + `clinic_android.rb` وبناء معزول في clone + قفل + تنقيح لوجات |
| `IdentifyTenant` قبل `StartSession` | **اتصلّح** — `appendToPriorityList(StartSession, IdentifyTenant)` في `bootstrap/app.php` |

**يعني اعتمد على التقرير ده مش القديم.** التقرير ده اتكتب باسم جديد (`SUPER_ADMIN_AUDIT_REPORT_2026-12-05.md`) والقديم لسه زي ما هو.

---

## حدود المراجعة دي (صراحة)

مكنش عندي shell على جهازك (مفيش `device_bash`)، فقرأت الكود بنسخ الملفات. **اللي اتعمل:** قراءة ~140 ملف (routes, middleware, 31 controller, services, requests, models, layout، 43 view، config، Fastlane كامل). **اللي معملتوش:** أي حاجة بتتنفّذ — تفاصيلها في قسم "ما لم يُختبر" تحت. فكل حكم هنا "من الكود" مش "من تشغيل فعلي".

---

## ملخص سريع: أخطر ٥ مشاكل

| # | الخطورة | المشكلة | المكان |
|---|---|---|---|
| 1 | **High (يتأكد على السيرفر)** | `.env` الحالي: `APP_ENV=local` + `APP_DEBUG=true` + `LOG_LEVEL=debug` + `SESSION_ENCRYPT=false`. لو نفس الشكل وصل لسيرفر حقيقي = صفحات debug + session مش مشفّرة + cookie مش `secure` (لأن `secure` بتعتمد على `APP_ENV=production`) | `.env`، `config/session.php` |
| 2 | **Medium (يتأكد)** | مجلد `chrome_profile_v2/` (بروفايل Chrome كامل — ممكن فيه cookies/Login Data) و`scratch/` و`.claude/.kilo/.opencode/.specify` في جذر المشروع و**مش ظاهرين في `.gitignore`** | جذر المشروع، `.gitignore` |
| 3 | **Medium** | الـ 2FA اختياري للـ Super Admin: لو الأدمن ما فعّلهوش، الدخول بالباسورد لوحده. وحد المحاولات per (حساب+IP) = 5 كل 5 دقايق و per IP = 15 — هجوم موزّع على IPs كتير على نفس الحساب مفيش له قفل على مستوى الحساب | `SuperAdminLoginService.php:~25-95` |
| 4 | **Medium** | الـ Reaper بيرجّع أي build عمره أكتر من ساعتين لـ `draft` من غير ما يشوف الـ lock، بينما بناء `both` ممكن ياخد لحد 7500 ثانية. النتيجة: build شغال يتلغي ونتيجته تتمسح | `routes/console.php`، `ClinicAppService.php:344-362` |
| 5 | **Medium** | الـ Fastfile فيه lane واحد بس (`android`)، لكن الـ service بتسمح بـ `ios`/`both` على macOS. كل build iOS هيفشل بعد ما يدخل الطابور | `fastlane/Fastfile`، `ClinicAppService.php:~393,~665` |

> **مفيش Critical اتأكد من الكود.** الكود نفسه ناضج: كل route محمي، الـ Fastlane محكم، والتقرير القديم اتصلّح أغلبه.

---

## الأخطاء بالتفصيل

### H1 — إعدادات `.env` للتطوير (High لو وصلت للإنتاج)
- **المكان:** `.env` (`APP_ENV=local`, `APP_DEBUG=true`, `LOG_LEVEL=debug`, `SESSION_ENCRYPT=false`, `APP_URL=http://localhost`)
- **ملاحظة:** `.env` متجاهل في git (سطر 3 في `.gitignore`) فمش تسريب، لكنه تشيك-ليست نشر.
- **التأثير لو اتنشر كده:** `config/session.php` بيخلّي `secure` cookie مشروطة بـ `APP_ENV === 'production'` يعني هتتبعت على HTTP عادي، وشاشة الأخطاء تفضح مسارات وإعدادات. ومعالج الاستثناءات في `bootstrap/app.php` بيخبّي الرسالة بس لو `production`.
- **الحل:** على السيرفر: `APP_ENV=production APP_DEBUG=false LOG_LEVEL=warning SESSION_ENCRYPT=true SESSION_SECURE_COOKIE=true SESSION_DOMAIN=<domain>`، وشغّل `php artisan config:cache`. وضيف فحص في الـ deploy يفشل لو `APP_DEBUG=true` والـ env = production.

### M1 — ملفات محلية مش في `.gitignore`
- **المكان:** `chrome_profile_v2/` (فيه `Default/`, `Safe Browsing/`, `Crashpad/`…)، `scratch/`، `.claude/`، `.kilo/`، `.opencode/`، `.specify/`
- **المشكلة:** `.gitignore` فيه `.env*` و`/archive/*` و`storybook-static` بس. بروفايل المتصفح ممكن يحتوي cookies وجلسات.
- **تأكد بالأمر ده (قراءة فقط):**
  ```bash
  git ls-files chrome_profile_v2 scratch .claude .kilo .opencode | head
  git check-ignore -v chrome_profile_v2
  ```
  لو رجّع ملفات = اتعمل لها commit، لازم تتشال من التاريخ وتغيّر أي جلسة كانت داخله.
- **الحل:** ضيف في `.gitignore`: `/chrome_profile_v2/` و`/scratch/` و`/.kilo/` و`/.opencode/`.

### M2 — تسجيل الدخول: 2FA اختياري وماقفلش على مستوى الحساب
- **المكان:** `app/Services/Admin/SuperAdminLoginService.php` (المفاتيح `admin-login:{login}|{ip}` و`admin-login-ip:{ip}`)، وفرع `hasTwoFactorEnabled()`.
- **السيناريو:** مهاجم عنده 100 IP يجرّب باسوردات على إيميل super admin: كل IP يحصل على 5 محاولات → 500 محاولة/5 دقايق من غير ما حاجة تقفل الحساب. لو الأدمن مفعّلش 2FA، أي باسورد صح = دخول.
- **الحل:**
  ```php
  // قفل إضافي على الحساب لوحده
  $accountKey = 'admin-login-account:'.Str::lower($normalizedLogin);
  if (RateLimiter::tooManyAttempts($accountKey, 20)) { return ['status'=>'throttled','seconds'=>RateLimiter::availableIn($accountKey)]; }
  // ... وعند الفشل: RateLimiter::hit($accountKey, 900);
  ```
  وإجبار 2FA: في `EnsureSuperAdmin` لو `! $user->hasTwoFactorEnabled()` وجّهه لصفحة التفعيل قبل أي صفحة تانية.

### M3 — الـ Reaper ممكن يلغي build شغّال
- **المكان:** `routes/console.php` (`clinic-apps:reap-stale-builds` كل ساعة بدون `--hours`)، و`ClinicAppService::reapStaleBuilds()` (سطر 344) بيفلتر `updated_at < now()-2h`، و`revertStuckBuildingApp()` (سطر 316) مش بيفحص الـ lock.
- **الحسبة:** مهلة الـ job لـ `both` = `3600×2 + 300 = 7500s` (≈2س05د) > ساعتين. وفي نفس الوقت `recoverStaleBuilds()` بيستخدم العتبة الصح `2×timeout+900`. يعني فيه "منظّفين" بعتبتين مختلفتين.
- **التأثير:** build `both` (macOS) متأخر عن ساعتين يتحوّل لـ `draft` وهو شغال. لما يخلص، الـ transaction بتلاقي `status !== 'building'` فبتتجاهل النتيجة وبتمسح الـ artifacts (`discardCreatedBuildArtifacts`) — ساعتين شغل ضايعين. على Windows (Android فقط، timeout 3600) المشكلة نظرية.
- **الحل:** احذف الجدولة القديمة واعتمد على `recoverStaleBuilds()` وحدها، أو مرّر العتبة من الـ config:
  ```php
  Schedule::command('clinic-apps:reap-stale-builds', ['--hours' => 3])->hourly();
  ```
  وجوّه `reapStaleBuilds` تأكد إن `Cache::lock(buildSessionLockKey(...))` مش محجوز قبل الـ revert.

### M4 — لا يوجد lane لـ iOS
- **المكان:** `fastlane/Fastfile` (فيه `platform :android` بس)، `ClinicAppService.php` بيسمح بـ `ios|both` ويشغّل `fastlane ios build` (سطر ~1197).
- **التأثير:** على سيرفر macOS، build iOS يعدي كل الفحوصات ويدخل الطابور ثم يفشل بـ "lane not found". مفيش `Appfile` ولا `match`/signing لـ iOS.
- **الحل:** إما تضيف lane `ios build` فعلي (+ `Appfile` + `match` أو API key)، أو تمنع `ios`/`both` في `triggerBuild()` ورسالة واضحة "iOS غير مدعوم حالياً" لحد ما يتجهز. وتأكد إن الـ UI مش بيعرض الخيار.

### M5 — مفيش CSP
- **المكان:** `app/Http/Middleware/SecurityHeaders.php` (تعليق صريح إن CSP مؤجّل بسبب الـ inline scripts).
- **التأثير:** لو حصل XSS في لوحة فيها مستندات KYC وأسرار بوابات دفع، مفيش طبقة ثانية. (لقيت `{!! !!}` كلها على نصوص ترجمة أو SVG QR مولّد من السيرفر، ومفيش XSS مؤكد.)
- **الحل:** ابدأ بـ `Content-Security-Policy-Report-Only` مع nonce، وبعدين شدّد تدريجياً.

### L1 — الـ temporary password بيعدّي في الـ session بدون تشفير
- **المكان:** `ClinicController::resetDoctorPassword` (سطر 536-542) بيعمل `session()->flash('doctor_initial_credentials', [... 'temporary_password' ...])` والـ session في الـ DB و`SESSION_ENCRYPT=false` في `.env`.
- **التأثير:** الباسورد المؤقت مخزّن نصاً (متسلسل) في جدول `sessions` لحد الـ request التالي. تأثير محدود (flash + محتاج وصول للـ DB).
- **الحل:** `SESSION_ENCRYPT=true` (الافتراضي في `config/session.php`) — ده نفس الإصلاح بتاع H1.

### L2 — عمليات حساسة من غير throttle
- Routes من غير `throttle`: `clinic-apps.trigger-build`، `clinics.destroy/archive/change-package`، `subscriptions.renew/update-status`، `storage.update/cleanup`، `maintenance.update`، `platform-broadcasts.store`، CRUD الأدمنز والأدوار.
- كلهم وراء `auth + super.admin + admin.permission` (fail-closed)، فالخطر الأساسي هو الضغط المزدوج (double submit) مش الاختراق. `triggerBuild` محمي بـ `lockForUpdate` وفحص `building`، وبث الإشعارات بيستخدم `lockForUpdate` في تسجيل الـ batches.
- **الحل:** `->middleware('throttle:sensitive-action')` على الأهم، وزر submit يتعطّل بعد أول ضغطة (لقيت 5 view بس فيها guard).

### L3 — بحث `LIKE '%term%'` وقوائم dropdown كاملة
- `ClinicAppService.php:55-56,106-107` و`InAppBannerService::paginate` بيستخدموا wildcard في الأول (مش بيستفيد من index) ومش بيهرب `%` و`_`. على أحجام الأدمن مقبول.
- قوائم العيادات في 5+ صفحات بتتحمّل كاملة (من كاش، وده كويس) لكن على آلاف العيادات هتتقل. فيه route `clinics.search` جاهز تستخدمه مع select2 AJAX.

### L4 — إعدادات غير متسقة في المحاكاة
- `triggerBuild()` بيقرا `config('clinicapps.simulate_build', true)` بينما الـ config نفسه الافتراضي `false`. ومنع المحاكاة بيتم بس لو `APP_ENV=production`، فعلى `staging` ممكن تطلع ملفات `.aab` وهمية بحالة `ready`. الحل: اجعل الافتراضي `false` في الاتنين، وامنع المحاكاة في أي بيئة غير `local/testing`.

### L5 — لا يتم تسجيل نسخة الكود المبني
- الـ build بيعمل `git clone` للـ HEAD **المتعمل له commit** (`CLINIC_APPS_BUILD_PROJECT_PATH`=مجلد المشروع نفسه). تعديلات غير مرفوعة مش هتدخل البناء، ومفيش تسجيل لـ commit SHA في `build_logs`. ضيف `git rev-parse HEAD` للـ artifacts علشان كل APK/AAB يتتبع لمصدره.

---

## قسم لكل محور

### 1) Testing (وظيفي)
**اللي اتعمل:** تتبع كل route وcontroller وفورم من الكود. **اللي ماتعملش:** تشغيل فعلي (انظر "ما لم يُختبر").
- **Route coverage للصلاحيات:** قارنت كل route في `routes/web.php` (~170) بخريطة `config/admin_permissions.php`. مفيش route أدمن من غير mapping (الاستثناءات الوحيدة login/2FA وهي guest). غياب mapping = 403 للكل (fail-closed) — ده سلوك آمن.
- **Edge cases متغطّاة في الكود:** حدود `max:` في الـ Requests، Arabic/Unicode في `LocalizationSanitizer`، تحقق ألوان `#RRGGBB`، regex لـ package id وversion، سبب الرفض وحالات النشر عبر endpoint مستقل.
- **محتاج اختبار يدوي:** double submit، back-button بعد refund، session expiry أثناء AJAX، soft-deleted relations، رفع ملف ضخم/نوع غلط.

### 2) Security
**تمام ومتأكد منه:**
- كل routes الأدمن: `auth:web` + `auth.session` + `super.admin` + `admin.permission` (`routes/web.php:58-60`)، وفحص إيقاف الحساب والـ 2FA في `EnsureSuperAdmin`.
- `AdminAccess` بيستخدم role grants بس (بيتجاهل direct permissions القديمة)، و`admins.*` و`roles.*` root-only.
- مفيش `exec/shell_exec/system` بمدخلات مستخدم: الاستدعاء الوحيد `exec('where ffmpeg')` بأمر ثابت (`MediaCompressionService.php:~453`).
- مفيش `orderBy` من input؛ كل `selectRaw/DB::raw` على تعبيرات ثابتة (DashboardService بيستخدم `$monthSql` و`$effectiveAmountSql` متولدين داخلياً).
- Open redirect محمي: `NotificationController::resolveSafeRedirectUrl`.
- رفع الصور: `mimes` + `max` + `dimensions`، ومعالجة بـ GD بتشيل EXIF.
- Stack traces القادمة من تطبيقات الموبايل بتتعرض بـ `.text()` (مش HTML) في `telemetry.blade.php:~372`.
- تسجيل الدخول: `Hash::check` على dummy hash لحماية التوقيت، و`session()->regenerate(true)`.
- مفيش `{!! !!}` على بيانات مستخدم (فقط ترجمات، وSVG للـ QR).
- Font Awesome من CDN **بـ SRI** (`app.blade.php:42-45`).

**ملاحظات:** H1، M1، M2، M5، L1، L2 فوق.
**اتحقق منه جزئياً/لم يُراجَع:** `ClinicPaymentGatewayController` وتخزين أسرار البوابات وR2 (هل متشفّرة `encrypted` cast؟)، منطق الـ refund في `BillingService` (63 KB)، `TwoFactorAuthenticationService`، `SuperAdminManagementService`، وCORS.

### 3) N+1
- مفيش N+1 مؤكد. الكنترولرز بتستخدم `with([...])` بأعمدة محددة (مثلاً `ClinicController::show` سطر 111-190 بـ `simplePaginate` لكل تبويب، و`PackageController`)، وبتجمّع الـ clinic ids ثم `whereIn` بدل استعلام لكل صف (`ClinicAppController:245-247`).
- **التوصية:** فعّل `Model::preventLazyLoading(! app()->isProduction())` في `AppServiceProvider` — جربت أدور عليه ومالقيتوش. وده أسرع وسيلة تكشف أي N+1 مخفي في الـ views اللي مقدرتش أقيسها.

### 4) Indexes
**ما اتعملش:** مفيش `EXPLAIN` (محتاج DB). لاحظت وجود `app/Support/PerformanceIndexMigration.php` و`RemoveDuplicateIndexMigration.php` وده معناه إن الفريق اشتغل على الـ indexes، لكن محتواهم والـ migrations نفسها ما اتراجعتش.
**توصية محددة تتنفذ:** شغّل `EXPLAIN` على: بحث `LIKE '%…%'` (L3)، وفلاتر `clinic_billings` بتاريخ + حالة، وجداول `activity_logs` وسجل الـ crash (`ORDER BY created_at DESC`)، وتأكد من فهرس مركّب `(status, updated_at)` على `clinic_apps` (بيستخدمه الـ reaper والـ recovery كل 5 دقايق).

### 5) Pagination
- كل القوائم اللي شفتها paginated (`paginate`/`simplePaginate`). الاستعلامات عبر قواعد البيانات محدودة بـ `MAX_CROSS_DB_PER_PAGE=100` و`MAX_CROSS_DB_WINDOW=1000` (`TenantManager.php:350-354`) — تصميم ممتاز.
- **ملاحظة قابلية التوسع:** `paginateAcrossDatabases` بتمرّ على **كل** قاعدة عيادة في كل request (count + window query لكل DB). مع مئات العيادات الصفحة هتبطئ؛ فكّر في جدول مركزي مُجمّع (denormalized) للـ telemetry والـ billing.
- `crashLogs`/`activity` بـ `limit(20)`. مفيش `->get()` على جدول كبير بدون حد في اللي قريته.

### 6) Images
- **كويس:** رفع → إعادة ترميز GD → WebP، شيل EXIF/GPS، تدوير حسب Orientation، حماية decompression bomb، thumbnails WebP، profiles: standard جودة 80 (1600px)، طبي 88 (2200px)، avatar 512px، store_asset جودة 95/4096px (`StorageConfigService::compressionProfile`).
- **تحفظ:** الـ icon/splash للتطبيقات لازم تكون 1024² و2732² بالظبط، وبتتحوّل PNG للـ build. تمام.
- **Lazy/CLS:** 8/9 `<img>` فيها `loading="lazy"` وبعضها `width/height`. (اللوجو الأساسي `fetchpriority=high` عن قصد.) فيه صور بـ `data-fallback-src` لـ thumbnail، ممتاز.
- **ماتأكدتش منه:** الأحجام الفعلية بعد الضغط على صور حقيقية (محتاج رفع).

### 7) Caching
- **موجود:** الـ dashboard stats (`Cache::put 300s` + قفل `Cache::add` ضد الـ stampede)، `PlatformSetting` (كاش 300s + `forget` عند الحفظ)، dropdown العيادات، كاش `AppVersion` مع `forgetCheckCache` عند الحفظ/الحذف، `SchemaCache`.
- **Production:** لازم `php artisan config:cache route:cache view:cache event:cache` وOPcache. **لم يتم التحقق** إن `route:cache` شغّال (لو في closures في routes الموديولات هيفشل).
- **التوصية:** غيّر `CACHE_STORE` و`SESSION_DRIVER` و`QUEUE_CONNECTION` من `database` لـ Redis في الإنتاج؛ الثلاثة على الـ DB بيعملوا ضغط على نفس الاتصال (وفي Tenancy الاتصال المركزي).

### 8) Skeleton loading
- 33 من 43 view فيها skeleton/placeholder.
- **ناقص (10):** `access`, `auth/login`, `profile/edit`, `maintenance/index`, `roles/form`, `banners/create`, `clinic_apps/create`, `clinic_apps/show`, `broadcasts/show`, `subscriptions/invoice`. أغلبها فورم/صفحة ثابتة (مش محتاج). الوحيد المفيد: `clinic_apps/show` (فيه build logs وبيتحدّث).

### 9) Performance
**ما اتقاسش:** زمن الصفحات وعدد الاستعلامات والـ memory (محتاج تشغيل). دي التخمينات من الكود:
- الأثقل غالباً: `clinics/show` (85 KB view + 6 تبويبات)، `dashboard/index` (49 KB + مقاييس عبر كل DB، مخففة بكاش 5 دقايق/24 ساعة وjob كل 5 دقايق)، `moderation/index` (39 KB)، `storage/index` و`subscriptions/index`.
- العنق الأساسي المتوقع: المرور على كل tenant database (انظر Pagination).
- **للقياس:** شغّل `php artisan route:list`، وفعّل Telescope مؤقتاً أو `DB::listen` على 8 صفحات رئيسية، وسجّل عدد الاستعلامات/الزمن.

### 10) Fastlane (white-label)
**المسار كما تتبعته:** صفحة `clinic-apps` ← `ClinicAppController::triggerBuild` ← `ClinicAppService::triggerBuild` (فحوصات + `lockForUpdate` + status=building + رقم build) ← dispatch لـ `BuildClinicAppJob` على طابور `builds` واتصال `database_builds/redis_builds` ← `processQueuedRealBuild` ← `runRealBuild` ← `git clone --no-local` لمجلد workspace فريد ← `fastlane android build ...` ← `ClinicAndroidBuild#run` (composer, npm ci, native:install, Gradle `bundleRelease`, `jarsigner`) ← فحص الـ AAB (ZipArchive) ← نسخ لتخزين خاص ← status=ready ← تنزيل عبر `clinic-apps.download-artifact`.

**النقاط القوية (متأكد منها من الكود):**
- **Command injection:** كل أوامر `Process::run([...])` و`sh(*command)` بمصفوفة args، مفيش shell. `output_name` بـ regex ومقارنة `basename`. package/version/slug/alias كلها بـ regex قبل الاستخدام.
- **الطابور:** البناء كله في Job (`ShouldQueue`)، `failOnTimeout`، `timeout = platformTimeout×(1|2)+300`. `retry_after` في الإعداد = `max(4200, 2×timeout+600)` ويتم **فحصه** قبل البناء (`assertRealBuildReady` سطر ~618) — يمنع تكرار الـ job في نصه.
- **العزل والتزامن:** workspace لكل build (`storage/app/tmp/build_sessions/{clinic}_{n}_{uuid}`)، وكل مجلدات gradle/composer/npm داخله، وقفل عام `clinic_app_build_runner` (افتراضياً build واحد في الوقت) + قفل لكل `(clinic, app)`.
- **الأسرار:** بيئة الـ child process بتمسح كل متغيرات الـ parent (`array_fill_keys(...,false)`) وبترجّع قائمة بيضاء فقط. مفاتيح التوقيع **ما بتتمررش** إلا لما `CLINIC_APPS_BUILD_SIGNING_ENV` يسمح، وبتتشال من البيئة أثناء `composer/npm/Gradle` وبترجع بس لخطوة `jarsigner`. كلمات المرور بـ `-storepass:env` (مش على سطر الأوامر). الـ `.env` الخاص بالـ build بيتكتب بـ `0600` ومفيش أسرار حقيقية جواه، ومفيهوش DB حي (`sqlite :memory:`).
- **اللوجات:** `sanitizeBuildLog` بينقّح password/secret/token/keystore + أي قيمة env اسمها KEY/SECRET/PASSWORD + المسارات الداخلية، ويقص لـ 64 KB. وعرضها في الصفحة مُهرّب (`{{ }}`) ومُنقّح مرتين.
- **التنظيف:** `finally { deleteBuildWorkspace }` + job يومي `pruneAbandonedBuildWorkspaces` + حذف artifacts بعد 90 يوم + `recoverStaleBuilds` كل 5 دقايق.
- **التحقق من المدخلات:** `ClinicAppRequest`: اسم ≤30، ألوان hex، package id بقواعد Android وكلمات محجوزة (يمنع `com.example`/`com.android`)، version `x.y.z`، أيقونة 1024² و2732² (≤2/4 MB)، **وتفرّد** package/bundle بيتفحص في الـ service (سطر 1902-1908). الـ build بيعيد التحقق من نفس القواعد وبيقارن SHA-256 للصور بين لحظة الـ queue ولحظة البناء.
- **حالة الـ build:** `draft/building/ready/failed` + `build_queued_at/started_at` + لوج مقروء + إشعار للأدمن.

**الثغرات:** M3 (reaper)، M4 (iOS)، L4، L5، وتحت:
- **L6 (تحقق مطلوب على Windows):** الـ service بتشغّل `Process::run(['fastlane', ...])` وداخل Ruby بيتشغّل `composer`/`npm`/`gradlew.bat`. على Windows ملفات `fastlane`/`composer`/`npm` عادةً `.bat`/`.cmd`، وPHP `proc_open` بدون shell ممكن ما يلاقيهاش من غير الامتداد. الـ `.env` بيدل إن الفريق مجهّز toolchain على Windows (`D:/xampp/.../build-toolchain`) وفيه معالجة `Gem.win_platform?` في الـ Ruby، فغالباً اتجرب، لكن **أنا مقدرتش أتأكد**. افتح `build_logs` لأي build حقيقي سابق للتأكد.
- **L7 (أداء):** كل build بيبدأ بـ Gradle/composer/npm caches فاضية (كلها داخل الـ workspace)، وبينزّل PHP binaries من الشبكة، يعني كل بناء بيبدأ من الصفر (غالباً 15-40 دقيقة). لو الوقت مشكلة، احتفظ بـ cache للقراءة فقط خارج الـ workspace.
- **L8 (قابلية توسع):** القفل العام بيخلي كل العيادات في طابور واحد. مناسب لجهاز بناء واحد، وفيه `CLINIC_APPS_ALLOW_PARALLEL_BUILDS` لو عندك أكتر.
- **لم يتم اختبار بناء فعلي** (مفيش shell ولا Android SDK هنا). ما اتأكدتش من branding الناتج.

---

## النقاط الكويسة

1. **Authorization محكم:** 4 طبقات (auth + session + super.admin + permission لكل route) و fail-closed، مع root-only للأدمنز والأدوار وإجراءات تحتاج صلاحيات مفصّلة (`action_routes` للـ moderation والحذف).
2. **حماية الجلسات:** `AdminSession`، قفل التوقيت، regenerate، و2FA بـ recovery codes.
3. **Fastlane pipeline** بجودة عالية: عزل، قفل، تنقيح أسرار، تحقق، تنظيف، وإعادة محاولة آمنة.
4. **Media pipeline:** WebP، EXIF stripping، حماية قنابل الضغط، thumbnails، ledger للحصص.
5. **Caching ذكي:** stampede locks، invalidation عند الكتابة، وcross-DB window محدود.
6. **التقرير القديم اتعالج أغلبه** (انظر أول التقرير).
7. **Telescope** مقفول بـ gate للإيميلات المسموح بها و`TELESCOPE_ENABLED=false` افتراضياً.

---

## ترتيب الإصلاح المقترح

1. **قبل أي نشر:** H1 (متغيرات الإنتاج + SESSION_ENCRYPT + secure cookie) وM1 (`git ls-files` + `.gitignore`).
2. **أسبوع واحد:** M2 (قفل حساب + إجبار 2FA)، M3 (اعتماد reaper واحد)، M4 (iOS lane أو منعه)، L1.
3. **بعده:** L2 (throttle + منع double-submit)، L5 (تسجيل commit SHA)، M5 (CSP Report-Only)، تفعيل `preventLazyLoading`.
4. **تحسينات:** Redis للـ cache/session/queue، select2 AJAX للعيادات، تحسين بحث `LIKE`، تجميع الـ telemetry مركزياً.
5. **شغّل بعدها** كل الفحوصات اللي اتقيدت تحت.

---

## ما لم يُختبر ولماذا

| البند | السبب | إزاي تتأكد |
|---|---|---|
| `php artisan route:list` | مفيش shell على جهازك | شغّله وقارنه بـ `routes/web.php` (قارنت ساكناً: ~170 route، كلها mapped) |
| الدخول كـ guest/أدوار تانية وIDOR فعلياً | محتاج تشغيل التطبيق | اختبار Feature موجود (`tests/Feature/Admin`)؛ شغّله: `php artisan test --filter=Admin` |
| `EXPLAIN` والـ indexes | محتاج DB | انظر قسم Indexes |
| قياس زمن/استعلامات/ذاكرة الصفحات | محتاج تشغيل | Telescope أو `DB::listen` |
| `composer audit` / `npm audit` | محتاج shell + شبكة | شغّلهم محلياً |
| Semgrep/PHPStan/gitleaks | مش متاحين | اختياري |
| Fastlane test build لكل منصة | مفيش shell/SDK؛ iOS مستحيل على Windows | على جهاز البناء: عيادة تجريبية + `CLINIC_APPS_SIMULATE_BUILD=false` |
| فحص `.env` على الإنتاج | مجرد نسخة dev | انظر H1 |
| تعرّض `http://localhost/dlinic/.env` | مش اتجرّب (لتفادي قراءة الأسرار) | تأكد إن الـ DocumentRoot = `public/`، وإلا فملف `.env` ممكن يتحمّل من المتصفح |
| فحص كل الـ views سطر بسطر وكل الـ controllers بالكامل | الحجم | اتفحصت بالـ grep للأنماط الخطرة، وقريت اللي حاسم |
| ملفات خارج النطاق (`DoctorAdminHub*`، mobile APIs) | خارج لوحة الـ Super Admin | — |
