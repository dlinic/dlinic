@php
    $dir = $isAr ? 'rtl' : 'ltr';
    $langSuffix = $isAr ? 'ar' : 'en';
    $txt = fn (string $key, string $fallback = ''): string => (string) ($settings["{$key}_{$langSuffix}"] ?? $settings["{$key}_ar"] ?? $fallback);
    $brandName = $txt('landing_brand_name', 'Dlinic');
    $defaultTheme = ($settings['landing_default_theme'] ?? 'light') === 'dark' ? 'dark' : 'light';
    $created = session('trial_created');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $dir }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $isAr ? 'انضم لنا — تجربة مجانية 7 أيام' : 'Join Us — 7-Day Free Trial' }} | {{ $brandName }}</title>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            try {
                var saved = localStorage.getItem('dlinic_landing_theme');
                var fallback = '{{ $defaultTheme }}';
                var theme = (saved === 'dark' || saved === 'light') ? saved : fallback;
                document.documentElement.classList.toggle('dark', theme === 'dark');
            } catch (e) {}
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/landing.js'])

    <style>
        :root {
            --lp-primary: {{ $settings['landing_color_primary'] ?? '#0875D1' }};
            --lp-primary-hover: {{ $settings['landing_color_primary_hover'] ?? '#0759A8' }};
            --lp-accent: {{ $settings['landing_color_accent'] ?? '#00A6B5' }};
            --lp-bg: {{ $settings['landing_color_bg_light'] ?? '#F8FBFD' }};
            --lp-card: {{ $settings['landing_color_card_light'] ?? '#FFFFFF' }};
            --lp-text: {{ $settings['landing_color_text_light'] ?? '#0B172A' }};
            --lp-muted: #52637A;
            --lp-border: #DCE6F2;
        }
        html.dark {
            --lp-bg: {{ $settings['landing_color_bg_dark'] ?? '#0B1120' }};
            --lp-card: {{ $settings['landing_color_card_dark'] ?? '#162238' }};
            --lp-text: {{ $settings['landing_color_text_dark'] ?? '#F1F5F9' }};
            --lp-muted: #94A3B8;
            --lp-border: #1E2D47;
        }
        body {
            background-color: var(--lp-bg);
            color: var(--lp-text);
            font-family: 'Cairo', 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }
        .lp-card { background-color: var(--lp-card); border: 1px solid var(--lp-border); }
        .lp-btn-primary {
            background: linear-gradient(135deg, var(--lp-primary), var(--lp-primary-hover));
            color: #ffffff;
        }
        .lp-text-primary { color: var(--lp-primary); }
        .lp-text-muted { color: var(--lp-muted); }
        .lp-border { border-color: var(--lp-border); }
    </style>
</head>
<body class="min-h-screen antialiased flex flex-col">
    <header class="border-b lp-border py-4 px-4 sm:px-6">
        <div class="max-w-5xl mx-auto flex items-center justify-between gap-4">
            <a href="{{ route('landing.home') }}" class="flex items-center gap-2 font-black text-lg lp-text-primary">
                <span>{{ $brandName }}</span>
            </a>
            <div class="flex items-center gap-2">
                <a href="{{ route('landing.locale', $isAr ? 'en' : 'ar') }}"
                   class="px-3 py-1.5 rounded-xl lp-card text-xs font-bold">
                    {{ $isAr ? 'EN' : 'عربي' }}
                </a>
                <a href="{{ route('landing.home') }}"
                   class="px-3.5 py-1.5 rounded-xl lp-card text-xs font-bold">
                    {{ $isAr ? 'العودة للرئيسية' : 'Back to Home' }}
                </a>
            </div>
        </div>
    </header>

    <main class="flex-1 py-10 px-4 sm:px-6">
        <div class="max-w-2xl mx-auto space-y-6">
            @if ($created)
                <section class="lp-card rounded-3xl p-6 sm:p-8 shadow-xl text-center space-y-5">
                    <div class="w-16 h-16 rounded-2xl bg-emerald-500/15 text-emerald-500 border border-emerald-500/30 flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-[36px]">check_circle</span>
                    </div>
                    <div class="space-y-2">
                        <h1 class="text-2xl font-black">
                            {{ $isAr ? 'أهلاً بك! تم إنشاء عيادتك التجريبية بنجاح' : 'Welcome! Your 7-Day Trial Clinic Is Ready' }}
                        </h1>
                        <p class="text-sm lp-text-muted leading-relaxed">
                            {{ $isAr
                                ? 'لديك الآن 7 أيام مجانية لاستكشاف كل المميزات وتجهيز فرعك ومواعيدك وخدماتك، وعندما تكون جاهزاً اشترك من شاشة «باقتي والاشتراك بالمنصة».'
                                : 'You now have 7 free days to explore all features and set up your branch, schedule, and services.' }}
                        </p>
                    </div>

                    <div class="rounded-2xl border lp-border p-4 text-start space-y-2 text-sm">
                        <div class="flex items-center justify-between">
                            <span class="lp-text-muted font-bold">{{ $isAr ? 'العيادة' : 'Clinic' }}</span>
                            <strong>{{ $created['clinic_name'] }}</strong>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="lp-text-muted font-bold">{{ $isAr ? 'كود العيادة' : 'Workspace Code' }}</span>
                            <strong class="font-mono lp-text-primary">{{ $created['workspace_code'] ?? '-' }}</strong>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="lp-text-muted font-bold">{{ $isAr ? 'نهاية التجربة' : 'Trial Ends' }}</span>
                            <strong class="font-mono">{{ $created['trial_ends_at'] ?? '-' }}</strong>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-3 pt-2">
                        <a href="{{ $created['dashboard_url'] }}"
                           class="flex-1 py-3.5 px-5 rounded-2xl lp-btn-primary text-sm font-black text-center shadow-md">
                            {{ $isAr ? 'الدخول لعيادتك التجريبية الآن' : 'Enter Your Trial Clinic Now' }}
                        </a>
                        <a href="{{ $created['subscription_url'] }}"
                           class="flex-1 py-3.5 px-5 rounded-2xl lp-card text-sm font-bold text-center">
                            {{ $isAr ? 'عرض الباقات والاشتراك' : 'View Plans & Subscribe' }}
                        </a>
                    </div>
                </section>
            @else
                <div class="text-center space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full lp-card text-xs font-extrabold lp-text-primary">
                        <span class="material-symbols-outlined text-[16px]">science</span>
                        <span>{{ $isAr ? 'تجربة مجانية 7 أيام بدون التزام' : '7-Day Free Trial — No Commitment' }}</span>
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-black">
                        {{ $isAr ? 'انضم إلى منصة Dlinic وأنشئ عيادتك التجريبية' : 'Join Dlinic & Create Your Trial Clinic' }}
                    </h1>
                    <p class="text-sm lp-text-muted max-w-xl mx-auto">
                        {{ $isAr
                            ? 'أدخل بياناتك الأساسية، أكّد رقم موبايلك بكود التحقق، وابدأ تجربة كل مميزات المنصة لمدة 7 أيام فوراً.'
                            : 'Enter your basic details, verify your mobile number with an OTP code, and start exploring all platform features for 7 days.' }}
                    </p>
                </div>

                @if ($errors->any())
                    <div class="rounded-2xl bg-rose-500/10 border border-rose-500/30 p-4 text-rose-600 dark:text-rose-400 text-xs font-bold space-y-1">
                        @foreach ($errors->all() as $error)
                            <div>• {{ $error }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('landing.join.store') }}" method="POST" id="trial-signup-form" class="lp-card rounded-3xl p-5 sm:p-7 shadow-lg space-y-4">
                    @csrf
                    {{-- Honeypot anti-bot field --}}
                    <div class="hidden" aria-hidden="true">
                        <input type="text" name="website" tabindex="-1" autocomplete="off" value="">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="doctor_name" class="text-xs font-extrabold block">{{ $isAr ? 'اسم الطبيب *' : 'Doctor Name *' }}</label>
                            <input type="text" id="doctor_name" name="doctor_name" required value="{{ old('doctor_name') }}"
                                   placeholder="{{ $isAr ? 'د. أحمد محمد' : 'Dr. Ahmed Mohamed' }}"
                                   class="w-full rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                        </div>

                        <div class="space-y-1">
                            <label for="name" class="text-xs font-extrabold block">{{ $isAr ? 'اسم العيادة *' : 'Clinic Name *' }}</label>
                            <input type="text" id="name" name="name" required value="{{ old('name') }}"
                                   placeholder="{{ $isAr ? 'عيادة الشفاء التخصصية' : 'Al-Shifa Specialty Clinic' }}"
                                   class="w-full rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="specialty_id" class="text-xs font-extrabold block">{{ $isAr ? 'التخصص الطبي *' : 'Medical Specialty *' }}</label>
                            <select id="specialty_id" name="specialty_id" required
                                    class="w-full rounded-xl border lp-border bg-[var(--lp-card)] px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/40">
                                <option value="">{{ $isAr ? 'اختر التخصص...' : 'Select specialty...' }}</option>
                                @foreach ($specialties as $sp)
                                    <option value="{{ $sp->id }}" {{ old('specialty_id') == $sp->id ? 'selected' : '' }}>
                                        {{ $isAr ? $sp->name : ($sp->name_en ?: $sp->name) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="space-y-1">
                            <label for="doctor_email" class="text-xs font-extrabold block">{{ $isAr ? 'البريد الإلكتروني *' : 'Email Address *' }}</label>
                            <input type="email" id="doctor_email" name="doctor_email" required value="{{ old('doctor_email') }}" dir="ltr"
                                   placeholder="doctor@example.com"
                                   class="w-full rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="space-y-1">
                            <label for="password" class="text-xs font-extrabold block">{{ $isAr ? 'كلمة المرور (8 أحرف على الأقل) *' : 'Password (min 8 chars) *' }}</label>
                            <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password"
                                   class="w-full rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                        </div>

                        <div class="space-y-1">
                            <label for="password_confirmation" class="text-xs font-extrabold block">{{ $isAr ? 'تأكيد كلمة المرور *' : 'Confirm Password *' }}</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                                   class="w-full rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                        </div>
                    </div>

                    <!-- Phone & OTP Verification -->
                    <div class="rounded-2xl border lp-border p-4 space-y-3">
                        <div class="text-xs font-black lp-text-primary flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[17px]">sms</span>
                            <span>{{ $isAr ? 'تأكيد رقم الموبايل بكود التحقق' : 'Mobile Phone OTP Verification' }}</span>
                        </div>

                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <input type="text" id="doctor_phone" name="doctor_phone" required value="{{ old('doctor_phone') }}" dir="ltr"
                                   placeholder="01012345678"
                                   class="flex-1 rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-bold font-mono focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                            <button type="button" id="btn-send-trial-otp"
                                    class="px-5 py-2.5 rounded-xl lp-btn-primary text-xs font-black shadow-sm cursor-pointer shrink-0">
                                {{ $isAr ? 'إرسال كود التأكيد' : 'Send OTP Code' }}
                            </button>
                        </div>

                        <div id="trial-otp-feedback" class="hidden text-xs font-bold rounded-xl px-3 py-2"></div>

                        <div class="space-y-1">
                            <label for="otp_code" class="text-xs font-extrabold block">{{ $isAr ? 'كود التأكيد (6 أرقام) *' : 'Verification Code (6 digits) *' }}</label>
                            <input type="text" id="otp_code" name="otp_code" required maxlength="6" inputmode="numeric" dir="ltr"
                                   value="{{ old('otp_code') }}" placeholder="000000"
                                   class="w-full rounded-xl border lp-border bg-transparent px-3.5 py-2.5 text-sm font-black font-mono tracking-widest focus:outline-none focus:ring-2 focus:ring-sky-500/40" />
                        </div>
                    </div>

                    <button type="submit" id="btn-submit-trial"
                            class="w-full py-3.5 px-5 rounded-2xl lp-btn-primary text-sm font-black shadow-md cursor-pointer">
                        {{ $isAr ? 'إنشاء حسابي التجريبي (7 أيام مجاناً)' : 'Create My 7-Day Free Trial Account' }}
                    </button>
                </form>
            @endif
        </div>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        (function () {
            var sendBtn = document.getElementById('btn-send-trial-otp');
            var phoneInput = document.getElementById('doctor_phone');
            var feedback = document.getElementById('trial-otp-feedback');
            var csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

            if (!sendBtn || !phoneInput) return;

            sendBtn.addEventListener('click', function () {
                var phone = (phoneInput.value || '').trim();
                if (!phone) {
                    phoneInput.focus();
                    return;
                }
                sendBtn.disabled = true;
                var origLabel = sendBtn.textContent;
                sendBtn.textContent = {{ \Illuminate\Support\Js::from($isAr ? 'جارٍ الإرسال...' : 'Sending...') }};

                fetch({{ \Illuminate\Support\Js::from(route('landing.join.send-otp')) }}, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: JSON.stringify({ doctor_phone: phone })
                })
                .then(function (r) { return r.json().then(function (data) { return { ok: r.ok, data: data }; }); })
                .then(function (res) {
                    if (feedback) {
                        feedback.classList.remove('hidden', 'bg-emerald-500/10', 'text-emerald-600', 'bg-rose-500/10', 'text-rose-600');
                        if (res.ok && res.data && res.data.success) {
                            feedback.classList.add('bg-emerald-500/10', 'text-emerald-600');
                        } else {
                            feedback.classList.add('bg-rose-500/10', 'text-rose-600');
                        }
                        feedback.textContent = (res.data && res.data.message) ? res.data.message : '';
                    }
                })
                .catch(function () {
                    if (feedback) {
                        feedback.classList.remove('hidden', 'bg-emerald-500/10', 'text-emerald-600');
                        feedback.classList.add('bg-rose-500/10', 'text-rose-600');
                        feedback.textContent = {{ \Illuminate\Support\Js::from($isAr ? 'حدث خطأ أثناء الاتصال، حاول مرة أخرى.' : 'Connection error, please try again.') }};
                    }
                })
                .finally(function () {
                    sendBtn.disabled = false;
                    sendBtn.textContent = origLabel;
                });
            });
        })();
    </script>
</body>
</html>
