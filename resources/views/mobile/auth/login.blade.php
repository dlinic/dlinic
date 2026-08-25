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
            
            <!-- Welcome Intro -->
            <x-mobile.auth.intro 
                title="تسجيل الدخول 👋"
                description="أدخل بيانات حسابك للمتابعة والوصول لملفك الطبي."
            />

            <!-- Login Form -->
            <form id="login-form" method="POST" action="/mobile/login" class="space-y-3.5" onsubmit="return false;">
                @csrf

                <!-- Phone Field -->
                <x-mobile.auth.phone-field 
                    id="login-phone-input"
                    name="phone"
                    value="01012345678"
                    label="رقم الهاتف المحمول *"
                    placeholder="010 1234 5678"
                />

                <!-- Password Field -->
                <x-mobile.auth.password-field 
                    id="login-password-input"
                    toggleBtnId="toggle-password-btn"
                    toggleIconId="password-visibility-icon"
                    name="password"
                    value="secret123"
                    label="كلمة المرور *"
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

        <!-- 🔹 3. Pinned Bottom Security Trust Badge -->
        <div class="shrink-0 pb-3 pt-1 bg-clinic-bg/80 backdrop-blur-xs border-t border-clinic-border/30">
            <x-mobile.auth.security-badge 
                text="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
            />
        </div>

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/loginPage.js'])
    @endpush
</x-mobile.layout>
