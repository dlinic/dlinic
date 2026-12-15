<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>تطبيق العيادة الموحّد</title>
    
    <!-- Google Fonts: Cairo -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    <!-- FontAwesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    
    <!-- Tailwind CSS CDN -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- AlpineJS CDN -->
    <script nonce="{{ $cspNonce ?? '' }}" defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        body {
            font-family: 'Cairo', sans-serif;
            background-color: #0f172a;
            color: #f8fafc;
            min-height: 100vh;
        }

        .phone-frame {
            width: 100%;
            max-width: 420px;
            height: 840px;
            background: #ffffff;
            color: #0f172a;
            border-radius: 44px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.7), 0 0 0 12px #1e293b;
            position: relative;
            overflow: hidden;
            display: flex;
            flex-direction: column;
        }

        .notch {
            width: 150px;
            height: 26px;
            background: #1e293b;
            border-bottom-left-radius: 18px;
            border-bottom-right-radius: 18px;
            margin: 0 auto;
            position: absolute;
            top: 0;
            left: 50%;
            transform: translateX(-50%);
            z-index: 50;
        }

        .otp-input {
            width: 48px;
            height: 56px;
            text-align: center;
            font-size: 24px;
            font-weight: 700;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            transition: all 0.2s ease;
        }

        .otp-input:focus {
            border-color: var(--primary-color, #2563eb);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.15);
            outline: none;
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.85);
            backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.8);
        }
    </style>
    {{-- Runs data-on-* handlers without inline scripts (Content-Security-Policy). --}}
    @vite('resources/js/csp-actions.js')
</head>
<body class="flex items-center justify-center p-4 min-h-screen bg-slate-950">

    <div x-data="unifiedApp()" x-init="initApp()" class="w-full flex flex-col items-center">

        <!-- Header Info -->
        <div class="mb-4 text-center">
            <h1 class="text-xl font-bold text-slate-200 flex items-center justify-center gap-2">
                <i class="fa-solid fa-mobile-screen-button text-blue-400"></i>
                معاينة تطبيق العيادة الموحّد (White-Label App)
            </h1>
            <p class="text-xs text-slate-400 mt-1">تطبيق واحد لجميع المستخدمين (دكتور / سكرتيرة / تمريض / مريض)</p>
        </div>

        <!-- Phone Frame Container -->
        <div class="phone-frame">
            <div class="notch"></div>

            <!-- Dynamic Branding Styles -->
            <style>
                :root {
                    --primary-color: <template x-text="clinic.primary_color || '#2563eb'"></template>;
                    --secondary-color: <template x-text="clinic.secondary_color || '#0d9488'"></template>;
                }
            </style>

            <!-- Screen 1: Splash / Loading Initialization -->
            <div x-show="currentScreen === 'splash'" 
                 class="flex-1 flex flex-col items-center justify-center p-6 text-center bg-gradient-to-br from-slate-900 to-slate-800 text-white relative">
                
                <div class="w-36 h-36 rounded-3xl bg-blue-600/20 flex items-center justify-center mb-6 border border-blue-400/30 animate-pulse">
                    <template x-if="clinic.logo_url">
                        <img :src="clinic.logo_url" class="w-32 h-32 object-contain rounded-2xl" alt="Logo">
                    </template>
                    <template x-if="!clinic.logo_url">
                        <i class="fa-solid fa-hospital-user text-5xl text-blue-400"></i>
                    </template>
                </div>

                <h2 class="text-2xl font-bold mb-2" x-text="clinic.name || 'العيادة الطبية'"></h2>
                <p class="text-sm text-slate-300 mb-8" x-text="clinic.doctor_name ? 'د. ' + clinic.doctor_name : 'جاري التحميل...'"></p>

                <div class="flex items-center gap-3 bg-slate-800/80 px-4 py-2 rounded-full border border-slate-700">
                    <i class="fa-solid fa-circle-notch fa-spin text-blue-400"></i>
                    <span class="text-xs text-slate-300">جاري تهيئة إعدادات العيادة...</span>
                </div>
            </div>

            <!-- Screen 2: Step 1 — Phone Input (Unified Entry Point) -->
            <div x-show="currentScreen === 'phone_entry'" x-cloak class="flex-1 flex flex-col justify-between p-6 pt-12 bg-slate-50">
                <div>
                    <!-- Top Branding Bar -->
                    <div class="flex items-center gap-3 mb-8">
                        <div class="w-12 h-12 rounded-2xl bg-blue-600 text-white flex items-center justify-center font-bold text-xl shadow-md">
                            <template x-if="clinic.logo_url">
                                <img :src="clinic.logo_url" class="w-10 h-10 object-contain rounded-xl" alt="Logo">
                            </template>
                            <template x-if="!clinic.logo_url">
                                <i class="fa-solid fa-stethoscope"></i>
                            </template>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800 text-lg leading-tight" x-text="clinic.name || 'مرحباً بك'"></h3>
                            <p class="text-xs text-slate-500">أدخل رقم جوالك للمتابعة</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-2">رقم الجوال</label>
                            <div class="relative flex items-center">
                                <span class="absolute right-3 text-slate-400 text-sm">
                                    <i class="fa-solid fa-phone"></i>
                                </span>
                                <input type="tel" x-model="phone" 
                                       placeholder="05xxxxxxxx" 
                                       dir="ltr"
                                       class="w-full pr-10 pl-16 py-3 bg-white border border-slate-300 rounded-xl text-slate-800 font-semibold focus:ring-2 focus:ring-blue-500 focus:border-blue-500 text-right">
                                <span class="absolute left-3 text-slate-500 text-xs font-bold bg-slate-100 px-2 py-1 rounded-md" dir="ltr">+966</span>
                            </div>
                        </div>

                        <!-- Error Banner -->
                        <template x-if="errorMessage">
                            <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-600 text-xs font-medium flex items-center gap-2">
                                <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                                <span x-text="errorMessage"></span>
                            </div>
                        </template>

                        <button @click="checkPhone()" 
                                :disabled="loading || !phone"
                                class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-2">
                            <template x-if="loading">
                                <i class="fa-solid fa-circle-notch fa-spin"></i>
                            </template>
                            <span>متابعة</span>
                            <i class="fa-solid fa-arrow-left text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="text-center text-xs text-slate-400 pb-4">
                    <p>يتحدد نوع المستخدم تلقائياً بدون الحاجة لاختيار نوع الحساب</p>
                </div>
            </div>

            <!-- Screen 3A: Step 2A — Staff Password Entry -->
            <div x-show="currentScreen === 'staff_password'" x-cloak class="flex-1 flex flex-col justify-between p-6 pt-12 bg-slate-50">
                <div>
                    <button @click="backToPhone()" class="text-xs text-slate-500 hover:text-slate-800 mb-6 flex items-center gap-1 font-semibold">
                        <i class="fa-solid fa-arrow-right"></i>
                        <span>تغيير رقم الجوال</span>
                    </button>

                    <div class="mb-6">
                        <span class="inline-block px-3 py-1 bg-amber-100 text-amber-800 text-xs font-bold rounded-full mb-2">
                            <i class="fa-solid fa-user-shield ml-1"></i> طاقم العيادة
                        </span>
                        <h3 class="font-bold text-slate-800 text-xl">كلمة المرور</h3>
                        <p class="text-xs text-slate-500 mt-1">مرحباً بعودتك! أدخل كلمة المرور الخاصة بحسابك في العيادة</p>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-500 mb-1">رقم الجوال</label>
                            <input type="text" :value="phone" readonly dir="ltr"
                                   class="w-full px-4 py-2.5 bg-slate-200 border border-slate-300 rounded-xl text-slate-600 font-bold text-left cursor-not-allowed">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">كلمة المرور</label>
                            <div class="relative">
                                <input :type="showPassword ? 'text' : 'password'" x-model="password" 
                                       placeholder="••••••••" 
                                       class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl text-slate-800 font-semibold focus:ring-2 focus:ring-blue-500">
                                <button type="button" @click="showPassword = !showPassword" class="absolute left-3 top-3.5 text-slate-400 hover:text-slate-600">
                                    <i :class="showPassword ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye'"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Error Banner -->
                        <template x-if="errorMessage">
                            <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-600 text-xs font-medium flex items-start gap-2">
                                <i class="fa-solid fa-circle-exclamation text-red-500 mt-0.5"></i>
                                <span x-text="errorMessage"></span>
                            </div>
                        </template>

                        <button @click="loginStaff()" 
                                :disabled="loading || !password"
                                class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-2">
                            <template x-if="loading">
                                <i class="fa-solid fa-circle-notch fa-spin"></i>
                            </template>
                            <span>تسجيل الدخول</span>
                        </button>

                        <div class="p-3 bg-slate-100 rounded-xl text-center">
                            <p class="text-xs text-slate-500">نسيت كلمة المرور؟</p>
                            <p class="text-xs font-semibold text-slate-700 mt-0.5">يرجى التواصل مع دكتور العيادة لإعادة تعيينها</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Screen 3B: Step 2B — Patient OTP Verification -->
            <div x-show="currentScreen === 'patient_otp'" x-cloak class="flex-1 flex flex-col justify-between p-6 pt-12 bg-slate-50">
                <div>
                    <button @click="backToPhone()" class="text-xs text-slate-500 hover:text-slate-800 mb-6 flex items-center gap-1 font-semibold">
                        <i class="fa-solid fa-arrow-right"></i>
                        <span>تغيير رقم الجوال</span>
                    </button>

                    <div class="mb-6">
                        <span class="inline-block px-3 py-1 bg-emerald-100 text-emerald-800 text-xs font-bold rounded-full mb-2">
                            <i class="fa-solid fa-mobile-retro ml-1"></i> كود التحقق
                        </span>
                        <h3 class="font-bold text-slate-800 text-xl">إدخال كود SMS</h3>
                        <p class="text-xs text-slate-500 mt-1">تم إرسال كود مكوّن من 6 أرقام إلى الرقم <span dir="ltr" class="font-bold text-slate-700" x-text="phone"></span></p>
                        
                        <template x-if="debugOtpCode">
                            <div class="mt-2 p-2 bg-amber-50 border border-amber-200 text-amber-800 rounded-lg text-xs font-bold text-center">
                                كود الاختبار: <span x-text="debugOtpCode" class="tracking-widest text-sm"></span>
                            </div>
                        </template>
                    </div>

                    <!-- 6-Digit OTP Boxes -->
                    <div class="flex justify-between gap-2 mb-6" dir="ltr">
                        <template x-for="(digit, index) in otpDigits" :key="index">
                            <input type="text" maxlength="1" 
                                   :id="'otp-box-' + index"
                                   x-model="otpDigits[index]" 
                                   @input="handleOtpInput(index)"
                                   @keydown.backspace="handleOtpBackspace(index)"
                                   class="otp-input">
                        </template>
                    </div>

                    <!-- Error Banner -->
                    <template x-if="errorMessage">
                        <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-600 text-xs font-medium flex items-center gap-2 mb-4">
                            <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                            <span x-text="errorMessage"></span>
                        </div>
                    </template>

                    <button @click="verifyPatientOtp()" 
                            :disabled="loading || getOtpString().length !== 6"
                            class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-lg shadow-emerald-500/20 transition flex items-center justify-center gap-2 mb-4">
                        <template x-if="loading">
                            <i class="fa-solid fa-circle-notch fa-spin"></i>
                        </template>
                        <span>التحقق والدخول</span>
                    </button>

                    <!-- Resend Lock & Timer -->
                    <div class="text-center">
                        <template x-if="resendCountdown > 0">
                            <p class="text-xs text-slate-400 font-semibold">
                                إمكانية إعادة الإرسال خلال 
                                <span class="text-slate-700 font-bold" x-text="resendCountdown + ' ثانية'"></span>
                            </p>
                        </template>
                        <template x-if="resendCountdown === 0">
                            <button @click="resendOtpCode()" :disabled="loading" class="text-xs font-bold text-emerald-600 hover:underline">
                                إعادة إرسال كود التحقق الآن
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- Screen 4: New Patient Profile Completion Modal -->
            <div x-show="currentScreen === 'complete_profile'" x-cloak class="flex-1 flex flex-col justify-between p-6 pt-12 bg-slate-50">
                <div>
                    <div class="mb-6">
                        <span class="inline-block px-3 py-1 bg-blue-100 text-blue-800 text-xs font-bold rounded-full mb-2">
                            <i class="fa-solid fa-user-plus ml-1"></i> حساب جديد
                        </span>
                        <h3 class="font-bold text-slate-800 text-xl">إكمال البيانات الشخصية</h3>
                        <p class="text-xs text-slate-500 mt-1">يرجى كتابة الاسم للبدء في استخدام تطبيق العيادة</p>
                    </div>

                    <div class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">الاسم الكامل <span class="text-red-500">*</span></label>
                            <input type="text" x-model="profileName" placeholder="أدخل اسمك الثلاثي"
                                   class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl text-slate-800 font-semibold focus:ring-2 focus:ring-blue-500">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-700 mb-1">البريد الإلكتروني <span class="text-slate-400 font-normal">(اختياري)</span></label>
                            <input type="email" x-model="profileEmail" placeholder="example@domain.com" dir="ltr"
                                   class="w-full px-4 py-3 bg-white border border-slate-300 rounded-xl text-slate-800 font-semibold focus:ring-2 focus:ring-blue-500 text-left">
                        </div>

                        <!-- Error Banner -->
                        <template x-if="errorMessage">
                            <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-600 text-xs font-medium flex items-center gap-2">
                                <i class="fa-solid fa-circle-exclamation text-red-500"></i>
                                <span x-text="errorMessage"></span>
                            </div>
                        </template>

                        <button @click="submitProfileCompletion()" 
                                :disabled="loading || !profileName"
                                class="w-full py-3.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-bold rounded-xl shadow-lg shadow-blue-500/20 transition flex items-center justify-center gap-2">
                            <template x-if="loading">
                                <i class="fa-solid fa-circle-notch fa-spin"></i>
                            </template>
                            <span>حفظ والمتابعة</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Screen 5: Authenticated App Dashboard (Staff or Patient) -->
            <div x-show="currentScreen === 'dashboard'" x-cloak class="flex-1 flex flex-col justify-between p-6 pt-12 bg-slate-100">
                <div>
                    <!-- User Header -->
                    <div class="flex items-center justify-between pb-4 border-b border-slate-200 mb-6">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-blue-600 text-white font-bold flex items-center justify-center shadow">
                                <span x-text="user.name ? user.name.charAt(0) : 'U'"></span>
                            </div>
                            <div>
                                <h4 class="font-bold text-slate-800 text-sm" x-text="user.name"></h4>
                                <span class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                      :class="userGuard === 'staff' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800'"
                                      x-text="userGuard === 'staff' ? 'طاقم العيادة (' + (user.role_name || user.staff_type) + ')' : 'مريض'">
                                </span>
                            </div>
                        </div>

                        <button @click="logout()" class="text-slate-400 hover:text-red-600 p-2 text-sm" title="تسجيل الخروج">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </button>
                    </div>

                    <!-- Staff View Features -->
                    <template x-if="userGuard === 'staff'">
                        <div class="space-y-3">
                            <div class="p-4 bg-white rounded-2xl shadow-sm border border-slate-200">
                                <h5 class="text-xs font-bold text-slate-400 uppercase mb-2">صلاحياتك الحالية</h5>
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="perm in (user.permissions || [])" :key="perm">
                                        <span class="text-[11px] bg-slate-100 text-slate-700 font-semibold px-2 py-1 rounded-md" x-text="perm"></span>
                                    </template>
                                    <template x-if="!user.permissions || user.permissions.length === 0">
                                        <span class="text-xs text-slate-400">كامل الصلاحيات (Doctor Owner)</span>
                                    </template>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-4 bg-white rounded-2xl shadow-sm border border-slate-200 text-center">
                                    <i class="fa-solid fa-calendar-check text-blue-600 text-2xl mb-1"></i>
                                    <p class="text-xs font-bold text-slate-700">جدول المواعيد</p>
                                </div>
                                <div class="p-4 bg-white rounded-2xl shadow-sm border border-slate-200 text-center">
                                    <i class="fa-solid fa-users text-amber-600 text-2xl mb-1"></i>
                                    <p class="text-xs font-bold text-slate-700">إدارة الطاقم</p>
                                </div>
                            </div>
                        </div>
                    </template>

                    <!-- Patient View Features -->
                    <template x-if="userGuard === 'patient'">
                        <div class="space-y-3">
                            <div class="p-4 bg-emerald-600 text-white rounded-2xl shadow-md">
                                <h5 class="font-bold text-base mb-1">حجز موعد جديد</h5>
                                <p class="text-xs text-emerald-100">اختر الطبيب والفرع المناسب لك للحجز المباشر</p>
                            </div>

                            <div class="grid grid-cols-2 gap-3">
                                <div class="p-4 bg-white rounded-2xl shadow-sm border border-slate-200 text-center">
                                    <i class="fa-solid fa-clock-history text-emerald-600 text-2xl mb-1"></i>
                                    <p class="text-xs font-bold text-slate-700">مواعيدي</p>
                                </div>
                                <div class="p-4 bg-white rounded-2xl shadow-sm border border-slate-200 text-center">
                                    <i class="fa-solid fa-comments text-blue-600 text-2xl mb-1"></i>
                                    <p class="text-xs font-bold text-slate-700">محادثة العيادة</p>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <div class="text-center text-xs text-slate-400">
                    <p>تم حفظ التوكن بأمان على الجهاز (Sanctum Token Active)</p>
                </div>
            </div>

        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        function unifiedApp() {
            return {
                currentScreen: 'splash', // splash, phone_entry, staff_password, patient_otp, complete_profile, dashboard
                clinic: {},
                phone: '',
                password: '',
                showPassword: false,
                otpDigits: ['', '', '', '', '', ''],
                debugOtpCode: null,
                resendCountdown: 0,
                resendInterval: null,
                profileName: '',
                profileEmail: '',
                loading: false,
                errorMessage: '',
                token: null,
                userGuard: null,
                user: {},

                async initApp() {
                    try {
                        const res = await fetch('/api/v1/clinic-app/config');
                        const data = await res.json();
                        if (data.success && data.clinic) {
                            this.clinic = data.clinic;
                        }
                    } catch (e) {
                        console.error('Config fetch failed:', e);
                    }

                    // Simulate splash delay
                    setTimeout(() => {
                        const storedToken = localStorage.getItem('sanctum_token');
                        const storedGuard = localStorage.getItem('user_guard');
                        const storedUser = localStorage.getItem('user_data');

                        if (storedToken && storedUser) {
                            this.token = storedToken;
                            this.userGuard = storedGuard;
                            this.user = JSON.parse(storedUser);
                            this.currentScreen = 'dashboard';
                        } else {
                            this.currentScreen = 'phone_entry';
                        }
                    }, 1200);
                },

                backToPhone() {
                    this.errorMessage = '';
                    this.password = '';
                    this.otpDigits = ['', '', '', '', '', ''];
                    this.currentScreen = 'phone_entry';
                },

                async checkPhone() {
                    if (!this.phone) return;
                    this.loading = true;
                    this.errorMessage = '';

                    try {
                        const res = await fetch('/api/v1/auth/check-phone', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ phone: this.phone })
                        });

                        const data = await res.json();
                        this.loading = false;

                        if (!res.ok) {
                            this.errorMessage = data.message || 'حدث خطأ أثناء التحقق من رقم الجوال.';
                            return;
                        }

                        if (data.user_type === 'staff') {
                            this.currentScreen = 'staff_password';
                        } else if (data.user_type === 'patient') {
                            this.debugOtpCode = data.otp_debug_code;
                            this.startResendTimer(data.resend_available_in_seconds || 60);
                            this.currentScreen = 'patient_otp';
                        }
                    } catch (e) {
                        this.loading = false;
                        this.errorMessage = 'فشل الاتصال بالسيرفر. يرجى التأكد من تشغيل الخادم.';
                    }
                },

                async loginStaff() {
                    if (!this.password) return;
                    this.loading = true;
                    this.errorMessage = '';

                    try {
                        const res = await fetch('/api/v1/auth/staff-login', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({
                                phone: this.phone,
                                password: this.password,
                                device_token: 'fcm_web_preview_token_' + Math.random().toString(36).substring(7)
                            })
                        });

                        const data = await res.json();
                        this.loading = false;

                        if (!res.ok) {
                            this.errorMessage = data.message || 'بيانات الدخول غير صحيحة.';
                            return;
                        }

                        this.token = data.token;
                        this.userGuard = 'staff';
                        this.user = data.user;

                        localStorage.setItem('sanctum_token', data.token);
                        localStorage.setItem('user_guard', 'staff');
                        localStorage.setItem('user_data', JSON.stringify(data.user));

                        this.currentScreen = 'dashboard';
                    } catch (e) {
                        this.loading = false;
                        this.errorMessage = 'حدث خطأ في الاتصال.';
                    }
                },

                getOtpString() {
                    return this.otpDigits.join('');
                },

                handleOtpInput(index) {
                    if (this.otpDigits[index] && index < 5) {
                        document.getElementById('otp-box-' + (index + 1))?.focus();
                    }
                },

                handleOtpBackspace(index) {
                    if (!this.otpDigits[index] && index > 0) {
                        document.getElementById('otp-box-' + (index - 1))?.focus();
                    }
                },

                startResendTimer(seconds) {
                    this.resendCountdown = seconds;
                    if (this.resendInterval) clearInterval(this.resendInterval);
                    this.resendInterval = setInterval(() => {
                        if (this.resendCountdown > 0) {
                            this.resendCountdown--;
                        } else {
                            clearInterval(this.resendInterval);
                        }
                    }, 1000);
                },

                async resendOtpCode() {
                    this.loading = true;
                    this.errorMessage = '';
                    try {
                        const res = await fetch('/api/v1/auth/resend-otp', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({ phone: this.phone })
                        });
                        const data = await res.json();
                        this.loading = false;
                        if (res.ok) {
                            this.debugOtpCode = data.otp_debug_code;
                            this.startResendTimer(60);
                        } else {
                            this.errorMessage = data.message || 'فشل إعادة الإرسال.';
                        }
                    } catch (e) {
                        this.loading = false;
                    }
                },

                async verifyPatientOtp() {
                    const otpCode = this.getOtpString();
                    if (otpCode.length !== 6) return;

                    this.loading = true;
                    this.errorMessage = '';

                    try {
                        const res = await fetch('/api/v1/auth/patient-verify-otp', {
                            method: 'POST',
                            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                            body: JSON.stringify({
                                phone: this.phone,
                                otp_code: otpCode,
                                device_token: 'fcm_web_preview_token_' + Math.random().toString(36).substring(7)
                            })
                        });

                        const data = await res.json();
                        this.loading = false;

                        if (!res.ok) {
                            this.errorMessage = data.message || 'كود التحقق غير صحيح.';
                            return;
                        }

                        this.token = data.token;
                        this.userGuard = 'patient';
                        this.user = data.user;

                        localStorage.setItem('sanctum_token', data.token);
                        localStorage.setItem('user_guard', 'patient');
                        localStorage.setItem('user_data', JSON.stringify(data.user));

                        if (data.is_new_patient) {
                            this.currentScreen = 'complete_profile';
                        } else {
                            this.currentScreen = 'dashboard';
                        }
                    } catch (e) {
                        this.loading = false;
                        this.errorMessage = 'حدث خطأ أثناء التحقق.';
                    }
                },

                async submitProfileCompletion() {
                    if (!this.profileName) return;
                    this.loading = true;
                    this.errorMessage = '';

                    try {
                        const res = await fetch('/api/v1/auth/patient-complete-profile', {
                            method: 'POST',
                            headers: { 
                                'Content-Type': 'application/json', 
                                'Accept': 'application/json',
                                'Authorization': 'Bearer ' + this.token
                            },
                            body: JSON.stringify({ name: this.profileName, email: this.profileEmail })
                        });

                        const data = await res.json();
                        this.loading = false;

                        if (!res.ok) {
                            this.errorMessage = data.message || 'فشل حفظ البيانات.';
                            return;
                        }

                        this.user = data.user;
                        localStorage.setItem('user_data', JSON.stringify(data.user));
                        this.currentScreen = 'dashboard';
                    } catch (e) {
                        this.loading = false;
                        this.errorMessage = 'فشل الاتصال.';
                    }
                },

                async logout() {
                    if (this.token) {
                        fetch('/api/v1/auth/logout', {
                            method: 'POST',
                            headers: { 
                                'Content-Type': 'application/json', 
                                'Authorization': 'Bearer ' + this.token 
                            }
                        }).catch(() => {});
                    }

                    localStorage.removeItem('sanctum_token');
                    localStorage.removeItem('user_guard');
                    localStorage.removeItem('user_data');

                    this.token = null;
                    this.userGuard = null;
                    this.user = {};
                    this.phone = '';
                    this.password = '';
                    this.otpDigits = ['', '', '', '', '', ''];
                    this.currentScreen = 'phone_entry';
                }
            };
        }
    </script>
</body>
</html>
