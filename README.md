<div dir="rtl">

<p align="center">
  <img src="public/images/dlinic/logo.png" width="240" alt="شعار دلينيك - Dlinic Logo">
</p>

<h1 align="center">دلينيك - Dlinic</h1>
<h3 align="center">المنظومة الطبية الذكية لإدارة العيادات وتجربة المريض للهواتف المحمولة</h3>

<p align="center">
  <img src="https://img.shields.io/badge/Laravel-12.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white" alt="Laravel 12">
  <img src="https://img.shields.io/badge/PHP-8.3+-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.3+">
  <img src="https://img.shields.io/badge/Tailwind_CSS-3.4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white" alt="Tailwind CSS">
  <img src="https://img.shields.io/badge/Storybook-10.x-FF4785?style=for-the-badge&logo=storybook&logoColor=white" alt="Storybook">
  <img src="https://img.shields.io/badge/Vite-6.x-646CFF?style=for-the-badge&logo=vite&logoColor=white" alt="Vite">
  <img src="https://img.shields.io/badge/WebSockets-Reverb-F59E0B?style=for-the-badge&logo=socketdotio&logoColor=white" alt="Reverb WebSockets">
  <img src="https://img.shields.io/badge/RTL-Native_Arabic-10B981?style=for-the-badge" alt="Native Arabic RTL">
</p>

---

## 📋 فهرس المحتويات

دليل التشغيل الأمني: [استرداد بيانات المصادقة الثنائية للإدارة](docs/admin-two-factor-recovery.md).

1. [عن المشروع](#-عن-المشروع)
2. [المميزات والخصائص الهندسية](#-المميزات-والخصائص-الهندسية)
3. [المتطلبات الأساسية](#-المتطلبات-الأساسية-prerequisites)
4. [خطوات التثبيت والإعداد](#-خطوات-التثبيت-والإعداد)
5. [أوامر تشغيل المشروع](#-أوامر-تشغيل-المشروع)
6. [تشغيل ستوريبوك (Storybook)](#-تشغيل-ستوريبوك-storybook)
7. [محاكي الهاتف ودليل الشاشات المكتبي (Simulator)](#-محاكي-الهاتف-ودليل-الشاشات-المكتبي-simulator)
8. [تشغيل الاختبارات الآلية (Automated Tests)](#-تشغيل-الاختبارات-الآلية-automated-tests)
9. [هيكلية ومجلدات المشروع](#-هيكلية-ومجلدات-المشروع)

---

## 🌟 عن المشروع

**دلينيك (Dlinic)** هي منصة طبية متكاملة تربط بين الأطباء، المرضى، وإدارات المراكز والعيادات الطبية. تتميز المنصة بتقديم **تجربة مستخدم حصرية للهواتف الذكية (Mobile-First)** مبنية بنظام الـ RTL العربي الأصيل، وتتضمن:
- **نظام تصميم موحد (Design System & UI Kit)** مستوحى من أحدث معايير تجربة المستخدم الطبية.
- **محاكي هاتف واقعي (Interactive Phone Simulator)** يعرض واجهات الهواتف داخل المتصفح مع إمكانية التبديل بين الوضع الليلي والنهاري.
- **سايدبار مكتبي ذكي (Desktop Screens Navigator)** يضم **58 شاشة** موزعة على مراحل المشروع مع مؤشرات إنجاز واعتماد فورية.
- **تصفح فوري خالي من الوميض (Zero-Flash In-Frame SPA Router)** يتنقل داخل إطار الهاتف بسلاسة تامة بدون إعادة تحميل كامل للصفحة.
- **ربط لحظي تفاعلي** للإشعارات وتتبع أدوار الكشف وقوائم الانتظار عبر **Laravel Reverb WebSockets**.

---

## ⚙️ المميزات والخصائص الهندسية

* **الواجهة الأمامية**: Tailwind CSS 3 + Vanilla JS المعياري فائق السرعة + Vite 6.
* **البنية التحتية الخلفية**: Laravel 12 بتطبيق صارم لطبقة الخدمات (Service Layer Pattern) ونماذج الطلبات المخصصة (Form Requests).
* **دعم RTL العربي**: خط `Cairo` بأوزانه الكاملة، أيقونات `Material Symbols Outlined`، وتجاوب دقيق للهوامش والاتجاهات.
* **Storybook 10**: بيئة معزولة لعرض وتطوير واختبار كافة المكونات الذرية (Buttons, Cards, Inputs, Modals, Screens).
* **محاكاة الهاتف الذكي**: فريم أجهزة ذكية مع نوتش الكاميرا، ساعة النظام المحاكية، وشبكة وبطارية حية.

---

## 📦 المتطلبات الأساسية (Prerequisites)

تأكد من توفر الأدوات التالية على بيئة عملك:
* **PHP**: `>= 8.3` بإصدار أمني حديث؛ نسخة التحقق الحالية `8.3.37`. الامتدادات الأساسية: `pdo`, `mbstring`, `openssl`, `gd`, `bcmath`, `curl`, `xml`, `zip`, `sqlite3` أو `pdo_mysql`.
* **Composer**: `>= 2.2`
* **Node.js**: `>= 24.22.3 < 25`، وفق `.nvmrc` و`package.json`.
* **NPM**: النسخة المرفقة بإصدار Node المحدد.
* **قاعدة بيانات**: `SQLite` (افتراضية للتطوير السريع) أو `MySQL 8.0+`

### بناء تطبيقات العيادات White-label

البناء الحقيقي يحتاج مشروع Git مستقلًا مُثبتًا في مسار `CLINIC_APPS_BUILD_PROJECT_PATH` خارج مجلد هذا التطبيق، ويحتوي على `fastlane/Fastfile` مُسجّل في الـ commit. يتوقع النظام مساري `fastlane android build` و`fastlane ios build`، مع الخيارات `clinic_config_path` و`clinic_json_path` و`output_dir` و`output_name`، وأن يكتب كل مسار الحزمة إلى اسم المخرج المحدد. تُستنسخ نسخة مستقلة من الـ commit لكل جلسة؛ الملفات غير المسجّلة في Git لا تُنسخ. يُلزم Android SDK وJava وFastlane للأندرويد، وmacOS مع Xcode وFastlane للـ iOS، وتجهيز شهادات التوقيع قبل الإنتاج. لا يتضمن هذا المستودع مشروع بناء أو مفاتيح توقيع جاهزة.

يفحص النظام بنية أرشيف AAB أو IPA الأساسية قبل إتاحته، لكنه لا يتحقق من صحة التوقيع أو صلاحية رفع الحزمة إلى المتجر. يجب التحقق من التوقيع والحزمة الناتجة باستخدام أدوات المنصة واختبار رفعها في بيئة التوزيع المناسبة قبل النشر.

طبّق ترحيلي حالة البناء فقط على قواعد العيادات باستخدام `php artisan tenants:migrate-clinic-app-build-state`، ويمكن إضافة `--clinic=ID` لعيادة واحدة. الأمر لا يشغّل بقية الترحيلات، ويمكن فحص سجلات الترحيل أولًا بإضافة `--check`. ثم شغّل عاملًا لطابور `builds` على الاتصال المخصص، مثل `php artisan queue:work database_builds --queue=builds`، وفعّل Laravel scheduler. يستخدم البناء الحقيقي أقفال cache مشتركة وطابورًا غير متزامن بمهلة إعادة محاولة تتجاوز مهلة الـ job؛ يجب أن يرى جميع العمال نفس مخزن الأقفال. اتصال Redis المخصص اسمه `redis_builds`. التهيئة المحلية بمخزن `array` أو اتصال `sync` لا تصلح للبناء الحقيقي.

متغيرات بيئة عملية البناء محدودة. يمكن السماح صراحة بأسماء متغيرات التوقيع المحددة في الخدمة عبر `CLINIC_APPS_BUILD_SIGNING_ENV` مفصولة بفواصل، وتوفير قيمها في بيئة عامل البناء؛ لا تضع القيم في المستودع. يُمنع البناء التجريبي في الإنتاج. تُستعاد جلسات البناء المهجورة مجدولًا، وتُحذف المخرجات القديمة المعروفة بعد `CLINIC_APPS_ARTIFACT_RETENTION_DAYS` يومًا (90 افتراضيًا) مع الاحتفاظ بالبناء المشار إليه حاليًا.

يجب أن يكون مجلد `public` وحده هو جذر خادم الويب. ملفات منع الوصول داخل `storage/app/private` و`storage/app/tmp` حماية إضافية لـ Apache عندما يكون `AllowOverride` مفعّلًا، ولا تغني عن إعداد الخادم الصحيح، خصوصًا مع Nginx.

استخدم نسخة PHP المتوافقة نفسها في CLI وخادم الويب وعمال الطوابير. إعداد `config.platform` يحدد هدف حل الاعتماديات، ولا يبدل PHP المثبت فعليًا. تحقق من البيئة قبل التثبيت والترقية:

```bash
php --version
node --version
composer check-platform-reqs --lock
```

عند ترقية تثبيت قائم يعمل على PHP 8.2، جهز PHP المتوافق أولًا ثم أعد تثبيت الاعتماديات أو توليد autoload لتفعيل حارس النسخة. احتفظ بإعدادات النظام السابقة لخطة الرجوع؛ لا تستخدم تجاوز فحص المنصة لإخفاء اختلاف نسخة التشغيل.

---

## 🚀 خطوات التثبيت والإعداد

### 1. استنساخ المشروع والدخول للمجلد
```bash
git clone <repository_url>
cd my_clinic
```

### 2. تثبيت حزم PHP والاعتماديات
```bash
composer install
```

### 3. تثبيت حزم JavaScript و Node
```bash
npm install
```

### 4. إعداد ملف البيئة (.env) وتوليد المفتاح
```bash
cp .env.example .env
php artisan key:generate
```

### 5. إعداد قاعدة البيانات والهجرة (Migrations & Seeds)
لتهيئة قاعدة البيانات بالبيانات الطبية التجريبية، المستخدمين، والصلاحيات:
```bash
php artisan migrate --seed
```

### 6. ربط مجلد التخزين للملفات والوسائط
```bash
php artisan storage:link
```

---

## 💻 أوامر تشغيل المشروع

### 🟢 الخيار الأول: التشغيل الموحد التلقائي (الأسهل والأسرع)
يقوم هذا الأمر بتشغيل سيرفر Laravel، معالج الطوابير (Queue)، مراقب السجلات (Pail)، وسيرفر Vite بالتوازي في نافذة واحدة:
```bash
composer run dev
```

---

### 🔵 الخيار الثاني: التشغيل اليدوي المنفصل (Manual Services)
إذا كنت تفضل تشغيل كل خدمة في Terminal منفصل:

#### 1. تشغيل خادم Laravel (Port 8000):
```bash
php artisan serve --port=8000
```
> رابط المشروع في المتصفح: [http://127.0.0.1:8000](http://127.0.0.1:8000)

#### 2. تشغيل مجمع الأصول ومراقب التغييرات (Vite):
```bash
npm run dev
```
> أو لبناء أصول الإنتاج النهائية (Production Build):
```bash
npm run build
```

#### 3. تشغيل خادم الويب سوكيت اللحظي (Laravel Reverb):
```bash
php artisan reverb:start
```
> يعمل على المنفذ: `127.0.0.1:8080` لدعم تحديثات أدوار الكشف والإشعارات الفورية.

#### 4. تشغيل معالج الطوابير (Queue Listener):
```bash
php artisan queue:listen --tries=1
```

---

## 📚 تشغيل ستوريبوك (Storybook)

يحتوي المشروع على بيئة **Storybook 10** المتكاملة لعرض وتطوير جميع مكونات وشاشات واجهة المستخدم الطبية بشكل منفصل وتفاعلي:

### أمر تشغيل Storybook:
```bash
npm run storybook
```
- المنفذ الافتراضي: **`http://localhost:6006`**
- يتم فتح لوحة التحكم التفاعلية التي تمكنك من:
  - فحص المكونات التفاعلية (Buttons, Inputs, Badges, Modals).
  - معاينة الشاشات الطبية مع بيانات افتراضية مختلفة.
  - اختبار التباين وسهولة الوصول (Accessibility / a11y).
  - اختبار ألوان الثيم ونظام التصميم الموحد.

### بناء Storybook للإنتاج:
```bash
npm run build-storybook
```

---

## 📱 محاكي الهاتف ودليل الشاشات المكتبي (Simulator)

عند تشغيل الخادم والدخول لأي رابط تحت بادئة `/mobile/*`، ستظهر لك بيئة التطوير المزدوجة المتقدمة:

```
http://127.0.0.1:8000/mobile/home
```

### 1. مميزات محاكي الهاتف (Simulator Shell)
* **إطار هاتف واقعي**: أبعاد مطابقة لمعايير شاشات الهواتف الحديثة (عرض 412px مع حواف ناعمة).
* **Dynamic Header**: يضم ساعة محاكاة دقيقة، مؤشرات البطارية والشبكة، ونوتش الكاميرا.
* **مبدل الثيم (Dark / Light)**: زر فوري في الرأس للتبديل بين الوضع الليلي والنهاري مع حفظ الحالة تلقائياً في `localStorage`.
* **Zero-Flash SPA Router**: ميزة انتقال ذكية تعترض النقرات وتحدث المحتوى الداخلي فقط بدون وميض الصفحة أو إعادة تحميل السايدبار.

### 2. دليل الشاشات الجانبي (Desktop Screens Sidebar)
* يظهر يسار الهاتف على الشاشات الكبيرة ليمنح المطور والمختبر نظرة بانورامية لجميع الشاشات.
* **أكورديون تفاعلي**: لفتح وغلق أقسام المشروع بسلاسة.
* **بحث فوري**: فلترة الشاشات فورياً بمجرد كتابة جزء من الاسم أو الوظيفة.
* **شارات الحالة**: تصنيف الشاشات (معتمد 100% ✅، قيد التنفيذ ⏳، أو قيد الانتظار).
* **زر مباشر لفتح Storybook** (Port 6006) بنقرة واحدة.

### 3. خريطة المراحل والشاشات (58 شاشة)
| القسم / المرحلة | عدد الشاشات | الرابط الاستكشافي |
| :--- | :---: | :--- |
| **المرحلة 0: نظام التصميم ومكتبة المكونات** | 2 | `/mobile/ui-kit` & `/mobile/foundation` |
| **القسم 1: شاشات التهيئة وبوابة الدخول** | 12 | `/mobile/onboarding` |
| **القسم 2: رحلة المريض والحجز** (معتمد 100%) | 14 | `/mobile/home`, `/mobile/booking`, `/mobile/booking/reschedule-cancel` |
| **القسم 3: إدارة الملف الطبي والتقارير** | 8 | `/mobile/profile` |
| **القسم 4: التفاعل مع العيادة والاستشارات** | 7 | `/mobile/consultations` |
| **القسم 5: متجر العيادة والمنتجات الطبية** | 8 | `/mobile/store` |
| **القسم 6: الإعدادات والأمان** | 7 | `/mobile/settings` |

---

## 🧪 تشغيل الاختبارات الآلية (Automated Tests)

المشروع مغطى باختبارات تكامل ومميزات دقيقة (Feature Tests) تفحص استجابة الصفحات، طبقة الخدمات، والبيانات:

### تشغيل كافة الاختبارات:
```bash
php artisan test
```

### تشغيل اختبارات رحلة الحجز والموبايل فقط:
```bash
php artisan test tests/Feature/Booking* tests/Feature/RescheduleCancelScreenTest.php tests/Feature/WaitlistScreenTest.php
```

---

## 📂 هيكلية ومجلدات المشروع

```text
my_clinic/
├── app/
│   ├── Http/Controllers/Mobile/      # وحدات التحكم الخاصة بواجهات الموبايل
│   ├── Services/Mobile/              # طبقة منطق الأعمال والخدمات الطبية للموبايل
│   └── Services/Booking/             # خدمات الحجز، المواعيد، الإلغاء، وإعادة الجدولة
├── database/
│   ├── migrations/                   # هجرات قواعد البيانات
│   └── seeders/                      # بذور البيانات الافتراضية والتجريبية
├── resources/
│   ├── css/                          # ملفات Tailwind CSS والأساسيات
│   ├── js/
│   │   ├── mobile/                   # حزم JavaScript الخاصة بالمحاكي والصفحات
│   │   │   ├── services/             # مديري الثيم، السايدبار، التنقل SPA، والتوست
│   │   │   └── pages/                # ملفات التحكم بالصفحات المحددة
│   └── views/
│       ├── components/mobile/        # المكونات القابلة لإعادة الاستخدام (Blade Components)
│       │   ├── booking/              # مكونات رحلة الحجز الفرعية
│       │   ├── ui/                   # المكونات الذرية (أزرار، حقول، مربعات حوار)
│       │   └── desktop-screens-sidebar.blade.php # السايدبار الجانبي للشاشات
│       └── mobile/                   # شاشات وواجهات المريض والموبايل
├── archive/                          # أرشيف المحاكي والتصميم والملفات القديمة (غير جزء من التطبيق)
│   └── design/stories/               # قصص ومكونات Storybook 10
├── tests/
│   └── Feature/                      # اختبارات المميزات والـ Endpoints
└── package.json                      # نصوص وأدوات Storybook, Vite, Tailwind
```

---

## 🤝 الدعم والمساهمة

لأي استفسارات برمجية أو متطلبات تطويرية جديدة، يُرجى الرجوع لتوثيق المشروع الداخلي أو مراجعة مهندس النظام.

</div>
