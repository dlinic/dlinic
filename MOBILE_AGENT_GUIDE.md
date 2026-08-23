# 📱 MyClinic Mobile — Agent Guide & Architecture Constitution

> **الإصدار**: 1.0 | **تاريخ الإنشاء**: أغسطس 2026
>
> هذا الملف هو المرجع الوحيد والإلزامي لأي وكيل (Agent) أو مطور يعمل على
> الجزء الأمامي (Frontend) لتطبيق العيادة على الموبايل.
> **لا يُسمح بكتابة أي سطر كود موبايل بدون الرجوع إليه أولاً.**

---

## 1. المشروع — نظرة عامة

**MyClinic** هو تطبيق طبي متعدد الطبقات يتكون من:

| الطبقة | المنصة | المسار |
|--------|--------|--------|
| **Mobile Frontend** | Web → NativePhP App | `resources/views/mobile/` |
| **Admin Dashboard** | Web (Desktop) | `resources/views/admin/` |
| **REST API** | Laravel Backend | `routes/api.php` |

> قاعدة ذهبية: كود الموبايل مفصول تماماً عن الداشبورد. الـ API وحده مشترك.

---

## 2. هيكل المجلدات الإلزامي للموبايل

```
my_clinic/
├── resources/
│   ├── css/
│   │   └── app.css                        ← نظام التصميم العالمي (Design Tokens)
│   ├── js/
│   │   └── mobile/
│   │       ├── pages/                     ← JS مخصص لكل صفحة موبايل
│   │       │   └── homePage.js
│   │       ├── services/
│   │       │   └── themeManager.js
│   │       ├── mocks/
│   │       │   └── clinicMockData.js
│   │       └── [pageNamePage.js]
│   └── views/
│       ├── mobile/                        ← صفحات الموبايل (Blade Pages)
│       │   ├── home.blade.php
│       │   └── [page].blade.php
│       └── components/
│           └── mobile/                    ← كل مكونات الموبايل هنا
│               ├── layout.blade.php
│               ├── header.blade.php
│               ├── bottom-nav.blade.php
│               ├── side-drawer.blade.php
│               ├── section-title.blade.php
│               ├── icon-button.blade.php
│               └── home/
│                   ├── patient-card.blade.php
│                   ├── quick-actions.blade.php
│                   ├── upcoming-appointment.blade.php
│                   ├── clinic-videos.blade.php
│                   ├── daily-tip.blade.php
│                   └── clinic-branches.blade.php
├── routes/
│   ├── web.php                            ← روابط لوحة التحكم والداشبورد فقط
│   ├── mobile.php                         ← روابط شاشات الموبايل (Blade / NativePhP)
│   └── api.php                            ← الـ API الحقيقي المشترك لكل الطبقات
└── MOBILE_AGENT_GUIDE.md                  ← هذا الملف
```

### قواعد المجلدات (يُمنع مخالفتها):
1. **أي صفحة موبايل جديدة** → `resources/views/mobile/[name].blade.php`
2. **أي مكوّن موبايل عام** → `resources/views/components/mobile/[name].blade.php`
3. **أي مكوّن خاص بصفحة** → `resources/views/components/mobile/[page]/[name].blade.php`
4. **أي ملف JS للموبايل** → `resources/js/mobile/pages/[pageName]Page.js`
5. **لا يُوضع أي كود CSS أو JS مباشرة في ملفات الـ Blade** — فقط عبر `@vite()` و `@push('scripts')`

---

## 3. نظام الألوان الديناميكي (Dynamic Color System)

### 3.1 المبدأ الأساسي
كل لون في التطبيق مربوط بـ **CSS Custom Property** معرّف في `resources/css/app.css`.
**لا يُستخدم أي لون هاردكود** مباشرةً في Blade أو Tailwind خارج ملف `app.css`.

### 3.2 متغيرات الألوان المعتمدة (Token Reference)

```
--clinic-bg            الخلفية الرئيسية للصفحة
--clinic-bg-subtle     خلفية عناصر داخل الصفحة
--clinic-card          خلفية الكروت والبطاقات
--clinic-border        لون الإطارات
--clinic-border-subtle إطارات خفيفة جداً
--clinic-text          النص الرئيسي
--clinic-muted         النص الثانوي
--clinic-subtle        النص الخافت
--clinic-primary       اللون الأساسي (أزرق ملكي)
--clinic-primary-hover hover state
--clinic-primary-soft  خلفية خفيفة
--clinic-primary-ghost خلفية أخف جداً
--clinic-primary-ring  حلقة التركيز
--clinic-accent        التيل الفيروزي
--clinic-accent-hover
--clinic-accent-soft
--clinic-accent-ghost
--clinic-success / --clinic-success-light
--clinic-warning / --clinic-warning-light
--clinic-danger  / --clinic-danger-light
```

### 3.3 كيفية الاستخدام في Tailwind

```html
<!-- صحيح -->
<div class="bg-clinic-card border border-clinic-border text-clinic-text">

<!-- خطأ - لا تستخدم ألوان Tailwind المباشرة -->
<div class="bg-slate-800 border border-gray-700 text-white">
```

### 3.4 التلوين الديناميكي من API (Runtime Theming)

يوفر `themeManager.js` دالة `applyClinicColors()` تُطبّق ألوان العيادة الخاصة فوراً:

```js
import { applyClinicColors } from '../services/themeManager.js';

// بعد جلب بيانات العيادة من الـ API
applyClinicColors({
    primary_color: '#0D6EFD',   // اللون الأساسي للعيادة
    accent_color: '#10B981',    // لون النجاح والتأكيد
});
```

هذا يغيّر اللون على مستوى CSS Variable، أي ينعكس على **كل عناصر التطبيق فوراً** بدون Re-build.

---

## 4. معمارية Blade Components

### 4.1 مكوّن الـ Layout الرئيسي

```blade
<x-mobile.layout :activeTab="'[tab-name]'" :hideBottomNav="false">
    <x-slot:title>عنوان الصفحة</x-slot:title>

    <x-mobile.header />
    <div class="p-4 space-y-6">
        {{-- المكونات --}}
    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/[pageName]Page.js'])
    @endpush
</x-mobile.layout>
```

**الـ Props المتاحة:**

| Prop | النوع | الوصف |
|------|-------|-------|
| `activeTab` | `string` | التبويب النشط: `home`, `appointments`, `chat`, `notifications`, `profile` |
| `hideBottomNav` | `bool` | إخفاء البوتوم ناف (لصفحات الدفع أو OTP) |

### 4.2 فئات CSS المخصصة المعتمدة

```
clinic-glow-primary    توهج أزرق للكروت
clinic-glow-accent     توهج تيل للكروت
clinic-glow-amber      توهج كهرماني للكروت
clinic-patient-gradient كارت المريض (Gradient)
premium-shadow         ظل ناعم متعدد الطبقات
glow-blue              توهج أزرق خارجي
glow-emerald           توهج أخضر خارجي
interactive-card       حركة spring عند اللمس
hide-scrollbar         إخفاء الـ Scrollbar
mesh-gradient          خلفية الهيدر الرئيسي
animate-pulse-subtle   نبضة خفية للعناصر الحية
```

---

## 5. معمارية JavaScript للموبايل

### 5.1 هيكل كل ملف JS لصفحة

```js
/**
 * [pageName]Page.js — وصف قصير للصفحة
 */

import { initTheme, toggleThemeMode } from '../services/themeManager.js';
import { mockClinicConfig } from '../mocks/clinicMockData.js';

// State المركزي للصفحة
const state = {
    isLoading: false,
};

// نقطة الدخول الوحيدة
document.addEventListener('DOMContentLoaded', () => {
    initTheme();
    setupThemeToggle();
    initPage();
});

function setupThemeToggle() {
    const btn = document.getElementById('theme-toggle-btn');
    if (!btn) return;
    btn.addEventListener('click', () => {
        toggleThemeMode();
        updateThemeIcon();
    });
}

function updateThemeIcon() {
    const icon = document.getElementById('theme-icon');
    if (icon) icon.textContent = document.documentElement.classList.contains('dark')
        ? 'light_mode' : 'dark_mode';
}

async function initPage() {
    // جلب البيانات وتهيئة الصفحة
}
```

### 5.2 قواعد JS الإلزامية
1. **لا `var`** — فقط `const` و `let`
2. **لا `innerHTML` لإدخال HTML** من بيانات خارجية — استخدم `textContent` أو `createElement` (XSS Protection)
3. **كل الطلبات للـ API** ستمر عبر `apiService.js` (سيُبنى في `resources/js/mobile/services/`)
4. **لا Logic في الـ Blade** — الـ JS مسؤول عن كل التفاعل
5. **كل `async function` ملفوفة بـ `try/catch`**

### 5.3 نمط الـ Event Delegation (إلزامي للقوائم)

```js
// صحيح — مستمع واحد على الحاوية
document.getElementById('slots-container').addEventListener('click', (e) => {
    const slot = e.target.closest('[data-slot-id]');
    if (!slot) return;
    selectSlot(slot.dataset.slotId);
});

// خطأ — مستمع على كل عنصر
document.querySelectorAll('.slot-btn').forEach(btn => {
    btn.addEventListener('click', () => { /* ... */ });
});
```

---

## 6. نظام الـ API (استهلاك فقط — API Consumption)

### 6.1 المبدأ المعماري الحاكم
> ⚠️ **قاعدة صارمة**: نحن في فريق/وكيل الموبايل **لا نبني أو نبرمج Endpoints أو Controllers أو Services للـ API في الـ Backend**. 
> دورنا يقتصر 100% على:
> 1. بناء واجهات الموبايل ومكونات Blade وتفاعلات الـ JS.
> 2. استهلاك (Consume) الـ API عبر `apiService.js`.
> 3. الاعتماد على `clinicMockData.js` كبيانات تجريبية (Mock) تحاكي الـ Contract حتى يكتمل الـ API من الـ Backend.

### 6.2 خدمة `apiService.js` الموحدة
- كل طلبات الـ HTTP من واجهات الموبايل تمر حصراً عبر `resources/js/mobile/services/apiService.js`.
- تحتوي على Smart Fallback: إذا لم يكن الـ Endpoint جاهزاً في الـ Backend أو حدث خطأ، تستخدم تلقائياً بيانات الـ Mock المطابقة للعقد بدون كسر واجهة المستخدم.

### 6.3 هيكل استجابة الـ API المتوقع (Standard API Contract)
**كل Response من الـ API يلتزم بالبنية التالية:**
```json
{
    "success": true,
    "message": "تم بنجاح",
    "data": {},
    "meta": { "page": 1, "total": 100 }
}
```

في حالة الخطأ:
```json
{
    "success": false,
    "message": "رسالة الخطأ",
    "errors": { "field": ["رسالة الخطأ"] }
}
```

### 6.3 قواعد الأمان
1. **كل Endpoint محمي بـ `auth:sanctum`** ما عدا Login/Register
2. **CSRF Token** يُرسل تلقائياً (meta tag موجود في Layout)
3. **لا secrets في JS** — المفاتيح تأتي من Backend فقط
4. **Rate Limiting** على كل endpoints الحساسة

---

## 7. قواعد الكود الإلزامية (Code Standards)

### 7.1 PHP / Laravel

```php
// Type Hints إلزامية في كل دالة
public function show(Patient $patient): JsonResponse

// Form Requests للـ Validation
public function store(StoreAppointmentRequest $request): JsonResponse

// Service Layer للمنطق
class AppointmentService
{
    public function book(array $data, Patient $patient): Appointment
    {
        // المنطق هنا
    }
}

// لا Validation داخل Controller
// $request->validate([...]); // خطأ!
```

### 7.2 Blade Components

```blade
{{-- Props محددة دائماً مع قيم افتراضية --}}
@props([
    'title'    => 'العنوان الافتراضي',
    'icon'     => 'info',
    'isActive' => false,
])

{{-- استخدام Design Tokens فقط --}}
<div class="bg-clinic-card rounded-2xl border border-clinic-border">

{{-- لا استخدام ألوان Tailwind المباشرة --}}
{{-- bg-white dark:bg-slate-800 — خطأ! --}}
```

---

## 8. توافق NativePhP (قواعد مستقبلية)

النظام مبني ليعمل مع **NativePhP** لتحويل التطبيق لـ Native App:

1. **لا `window.location.href`** — استخدم `<a href>` العادي أو History API
2. **لا External CDN Links** في الـ Layout — كل الأصول محلية (Vite)
3. **الخطوط محلية** — Cairo وMaterial Symbols في `resources/fonts/`
4. **لا `sessionStorage` للبيانات الحساسة** — فقط `localStorage`
5. **كل الـ Assets** عبر `@vite()` — لا روابط مطلقة

---

## 9. خريطة الصفحات (Page Map)

| الصفحة | Blade | JS | Route | Status |
|--------|-------|----|-------|--------|
| الرئيسية | `mobile/home.blade.php` | `mobile/pages/homePage.js` | `/home` | مكتملة |
| حجز الكشف | `mobile/booking.blade.php` | `mobile/pages/bookingPage.js` | `/booking` | قادم |
| مواعيدي | `mobile/appointments.blade.php` | `mobile/pages/appointmentsPage.js` | `/appointments` | قادم |
| المحادثة | `mobile/chat.blade.php` | `mobile/pages/chatPage.js` | `/chat` | قادم |
| ملفي | `mobile/profile.blade.php` | `mobile/pages/profilePage.js` | `/profile` | قادم |
| قائمة الانتظار | `mobile/waitlist.blade.php` | `mobile/pages/waitlistPage.js` | `/waitlist` | قادم |
| استشارة فيديو | `mobile/video-consultation.blade.php` | `mobile/pages/videoPage.js` | `/video-consultation` | قادم |
| الدفع | `mobile/payment.blade.php` | `mobile/pages/paymentPage.js` | `/booking/payment` | قادم |
| تأكيد الحجز | `mobile/booking-success.blade.php` | — | `/booking/success` | قادم |
| تسجيل الدخول | `mobile/login-otp.blade.php` | `mobile/pages/loginPage.js` | `/login-otp` | قادم |

---

## 10. Workflow إضافة صفحة جديدة (Checklist)

```
[ ] 1. إنشاء ملف الصفحة:
        resources/views/mobile/[name].blade.php

[ ] 2. استخدام الـ Layout الموحد:
        <x-mobile.layout :activeTab="'[tab]'">

[ ] 3. تحديد المكونات المطلوبة:
        موجودة → استخدمها مباشرة
        جديدة  → أنشئها في components/mobile/

[ ] 4. إنشاء ملف الـ JS:
        resources/js/mobile/pages/[name]Page.js

[ ] 5. إضافة Entry Point في vite.config.js

[ ] 6. تحديث Route في routes/mobile.php

[ ] 7. تشغيل البناء:
        npm run build && php artisan view:clear && php artisan view:cache

[ ] 8. اختبار في Chrome وأخذ Screenshot
```

---

## 11. أدوات التطوير والبناء

```bash
# بيئة التطوير (HMR)
npm run dev

# بناء للإنتاج
npm run build && php artisan view:clear && php artisan view:cache

# خادم لارافيل
php artisan serve --port=8001

# مسح الكاش
php artisan optimize:clear
```

---

## 12. قواعد الاختبار (Testing Rules)

قبل الإبلاغ بأن أي مهمة مكتملة:
1. تشغيل `npm run build` بدون أخطاء
2. تشغيل `php artisan view:cache` بدون أخطاء
3. فتح الصفحة في Chrome والتأكد البصري
4. التحقق من عمل الصفحة في الوضع الليلي (Dark Mode)
5. التحقق من عمل القائمة الجانبية (Side Drawer)
6. أخذ Screenshot وإرفاقه في الرد

---

## 13. فحص الأداء وتتبع الطلبات باستخدام Laravel Telescope (إلزامي للـ Agent)

> 🔭 **قاعدة إلزامية لأي Agent أو مطور**:
> تم تثبيت وتفعيل **Laravel Telescope** في المشروع على الرابط: `http://127.0.0.1:8001/telescope`.
> يجب على الـ Agent استخدامه والرجوع إليه لمراقبة الأداء وفحص سلامة النظام في الحالات التالية:

### 13.1 متى يجب استخدام Telescope؟
1. **فحص أداء الـ API و زمن الاستجابة (Performance & Duration)**:
   - الدخول على تبويب `Requests` لمراقبة مدة تنفيذ كل Endpoint (Duration بالمللي ثانية) واستهلاك الذاكرة (Memory Usage).
2. **كشف مشاكل الـ N+1 Queries والضغط على قاعدة البيانات**:
   - الدخول على تبويب `Queries` للتأكد من عدم تكرار استعلامات SQL في حلقة `foreach` واستخدام الـ Eager Loading (`with()`) دائماً.
3. **تتبع الـ Payloads والـ Headers**:
   - فحص مدخلات الـ Request والـ Response Payload للتأكد من مطابقتها لعقد الـ API (Contract Schema).
4. **تتبع الأخطاء والـ Exceptions في الوقت الفعلي**:
   - الدخول على تبويب `Exceptions` و `Logs` لتحليل أي خطأ 500 أو Runtime Exception ومعرفة مسار الـ Stack Trace بدون تخمين.

---

*آخر تحديث: أغسطس 2026*
