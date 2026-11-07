<!-- ⚠️ AGENT: READ THESE HARD STOPS BEFORE EVERY RESPONSE ⚠️ -->
## 🔴 HARD STOPS — Non-Negotiable Rules for MyClinic (NativePHP & Laravel)

Before ANY change in `my_clinic`, verify:
- [ ] Am I testing pure Laravel logic (login, booking, coupons, appointments) using `php artisan test` instead of touching the Android device? (If No → STOP)
- [ ] Am I about to spam sequential `php artisan tinker --execute` commands? (If Yes → STOP. Inspect `storage/logs/laravel.log` or write a targeted test)
- [ ] Am I about to steal the user's phone focus with `adb am start` or repetitive `screencap`? (If Yes → STOP. Respect the user's physical device)
- [ ] Am I about to trigger a cold Gradle/NativePHP build in the middle of coding? (If Yes → STOP. Verify backend & web assets first)
- [ ] Am I using `sed` in the shell instead of the surgical `edit_file` tool? (If Yes → STOP)

---

### ⚡ 1. Decoupled Fast Verification (بروتوكول السرعة وفصل الباك إند عن الموبايل)
1. **Local Test-Driven Verification (اختبار محلي فوري بدلاً من الموبايل):**
   - 90% of issues (booking validation, coupon discounts, appointment slots, phone authentication, doctor schedules) are **standard Laravel business logic**.
   - **ALWAYS verify logic via:**
     `php artisan test --filter="<TargetTestName>"` (takes ~1 second).
   - **NEVER** rebuild an Android APK or pull SQLite databases over ADB just to check if an API route, controller, or Eloquent model works.
2. **Zero Iterative NativePHP / Gradle Builds (منع إعادة بناء التطبيق أثناء التعديل):**
   - NativePHP Android builds (`./gradlew assembleDebug` or `native:build`) take minutes and waste memory.
   - Run builds **ONLY ONCE** at the very end of the task, and only when the user explicitly asks to package or install the mobile application.

---

### 🛡️ 2. Device Courtesy & Zero ADB Abuse (احترام جهاز المستخدم ومنع احتكار الشاشة)
1. **Never Steal Foreground Focus (`am start`):**
   - The user has their physical phone connected via ADB/Wi-Fi (`192.168.1.2:5555`).
   - **NEVER** repeatedly launch intents or activities (`adb shell am start`) that pop up on the user's active phone screen while they are using it.
   - Testing on a live device should only happen when requested, and visual checks must be limited to **one single screenshot gate** at the end.
2. **No Repetitive ADB SQLite Pulling:**
   - Do NOT run loops of `adb run-as ... cat database.sqlite > /tmp/phone_db.sqlite`.
   - If device-specific database state must be inspected, write a single command or reproducible seed.

---

### 🔍 3. Log-Driven Diagnostics vs. Zero Tinker Thrashing (التشخيص الموجه بالـ Logs)
1. **Zero Micro-Tinker Spamming:**
   - **STRICTLY FORBIDDEN** to execute 10-30 sequential `php artisan tinker --execute="..."` commands probing columns, IDs, and models one by one.
   - When an unexpected error occurs (e.g. 500, "حدث خطأ غير متوقع", or missing data):
     - **First action:** Check the latest error trace in `tail -n 60 storage/logs/laravel.log`.
     - **Second action:** If reproducing complex data, write a targeted test method in `tests/Feature/` or a standalone scratch script.
2. **Surgical Edits Only (No `sed` Stream Hacks):**
   - **NEVER** use `sed -i` or terminal stream editors on PHP, Blade, or JS files.
   - Inspect exact line numbers and indentation with `read_file`, then make clean, contiguous changes with `edit_file`.

---

### 🏥 4. Domain & Clinical Integrity (سلامة البيانات والمنطق الطبي)
1. **Zero Data Fabrication (منع الفبركة الطبية):**
   - Never hardcode synthetic doctor availability, fake appointment statuses, or dummy coupon calculations to bypass edge cases.
   - If data is absent, handle the `null` state cleanly and return an empty collection `[]` or clear Arabic error message.
2. **Financial & Booking Race Condition Guard:**
   - Always wrap appointment booking, payment status updates, and coupon consumption inside a database transaction (`DB::transaction()`).
   - Use `lockForUpdate()` on appointment slots to prevent double-booking.

---

### 🎨 5. Mobile Web & Arabic RTL Precision (دقة الواجهة ودعم العربية)
1. **Arabic-First RTL Layout:**
   - All mobile layouts in `resources/views/` and Alpine.js templates must respect Right-to-Left (RTL) directionality (`dir="rtl"`).
   - Use Tailwind logical properties (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`) instead of hardcoded `ml-`, `mr-`, `left-`, `right-`.
   - Ensure Arabic typography (Cairo/Tajawal) does not overflow screen boundaries or card containers on small mobile viewports.
2. **Clean Code & English Comments Only:**
   - **NEVER** write Arabic comments inside PHP or JavaScript code. Arabic belongs strictly in UI labels, translations, and user notifications. Code comments and docstrings must remain in clear English.

---

### 💬 6. Chat Health & Context Discipline (إدارة المحادثة ومنع التضخم)
1. **Chat Lifecycle Limit (20-25 دور كحد أقصى):**
   - Keep tasks focused. If a chat approaches 25 turns or addresses multiple unrelated modules (e.g. switching from doctor schedules to pharmacy inventory), start a fresh chat or run `/compact`.
2. **Review Changes Section:**
   - Conclude every task with a concise summary: clickable file links, list of modified components, and verification test command output (`php artisan test`).
