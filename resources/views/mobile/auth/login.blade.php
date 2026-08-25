<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>تسجيل الدخول - الوصول لملفك الطبي ومواعيدك</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            backUrl="/mobile/workspaces"
            title="تسجيل الدخول"
            subtitle="الوصول لملفك الطبي ومواعيدك"
        />

        <!-- 🔹 2. Vertically Centered Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-2 flex flex-col justify-center my-auto space-y-5 text-right">
            
            <!-- Doctor Brand Avatar Header -->
            <div class="text-center pb-1 space-y-1.5">
                <div class="w-16 h-16 rounded-full overflow-hidden border-2 border-clinic-primary shadow-xs mx-auto bg-clinic-bg">
                    <img src="https://images.unsplash.com/photo-1622253692010-333f2da6031d?w=300&auto=format&fit=crop&q=80" alt="د. أحمد خليل" class="w-full h-full object-cover rounded-full" />
                </div>
                <div>
                    <h3 class="text-xs font-black text-clinic-text">عيادة د. أحمد خليل</h3>
                    <p class="text-[10px] text-clinic-primary font-bold mt-0.5">استشاري أمراض القلب والأوعية الدموية</p>
                </div>
            </div>

            <!-- Welcome Intro -->
            <x-mobile.auth.login.intro 
                title="تسجيل الدخول"
                description="أدخل بيانات حسابك للمتابعة والوصول لملفك الطبي."
            />

            <!-- Login Form -->
            <form id="login-form" method="POST" action="/mobile/login" class="space-y-3.5" onsubmit="return false;">
                @csrf

                <!-- Phone Field -->
                <x-mobile.auth.login.phone-field 
                    name="phone"
                    value="01012345678"
                    label="رقم الهاتف المحمول"
                    placeholder="010 1234 5678"
                />

                <!-- Password Field -->
                <x-mobile.auth.login.password-field 
                    name="password"
                    value="secret123"
                    label="كلمة المرور"
                    placeholder="••••••••"
                    forgotPasswordUrl="/mobile/forgot-password"
                />

                <!-- Actions Group (Submit, OTP, Register, Guest) -->
                <x-mobile.auth.login.actions 
                    otpUrl="/mobile/login-otp"
                    registerUrl="/mobile/register"
                    guestBookingUrl="/mobile/booking"
                />
            </form>

        </div>

        <!-- 🔹 3. Bottom Security Trust Badge -->
        <div class="shrink-0 pb-3">
            <x-mobile.auth.login.security-badge 
                text="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
            />
        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/loginPage.js'])
    @endpush
</x-mobile.layout>
