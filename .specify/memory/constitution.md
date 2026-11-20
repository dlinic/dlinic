# MyClinic Project Constitution

## Core Principles

### I. Decoupled Fast Verification (بروتوكول السرعة وفصل الباك إند)
All Laravel business logic (authentication, appointments, booking, chat, telehealth, prescriptions, stores) must be verified locally via `php artisan test`. No iterative Android / Gradle builds during feature development. Builds occur only once at release.

### II. Zero Device & ADB Abuse (احترام جهاز المستخدم)
Never spam `adb am start` or steal phone focus. Physical device interactions are strictly limited to one final verification screenshot when explicitly requested.

### III. Log-Driven Diagnostics & Zero Tinker Thrashing (التشخيص الموجه بالـ Logs)
Zero sequential tinker commands probing database columns. Diagnose issues by inspecting `storage/logs/laravel.log` and writing reproducible automated test cases.

### IV. Anti-Fabrication & Clinical Integrity (سلامة البيانات والمنطق الطبي)
Zero synthetic or fabricated data. Never mock doctor availability, vital signs, or financial amounts. Empty database state returns empty collections or clear Arabic error messages. Financial and booking operations must use database transactions (`DB::transaction`) and pessimistic locks (`lockForUpdate`).

### V. Multi-Tenant Isolation & Anti-IDOR (الأمان الصارم وعزل المستأجرين)
Every patient and clinic staff request must be strictly scoped to their tenant clinic and authenticated identity. Cross-clinic data leakage or IDOR manipulation must be rejected immediately with 403 or 404.

### VI. Arabic RTL Precision (دقة الواجهة ودعم العربية)
All user interfaces, Blade views, and messages must support Arabic Right-to-Left (RTL) formatting with Tailwind logical properties (`ms-`, `me-`, `ps-`, `pe-`, `start-`, `end-`). Code comments must remain in clear English.

### VII. Exhaustive Delivery Gate (بوابة الإنجاز الكامل)
Never claim feature completion without running targeted automated test suites covering Happy Path, Negative cases, and Security boundaries. All assertions must pass 100% green.
