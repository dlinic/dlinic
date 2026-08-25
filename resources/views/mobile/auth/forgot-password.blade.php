<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>استعادة كلمة المرور - العيادة الرقمية</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/login"
            title="استعادة كلمة المرور"
            subtitle="إعادة تعيين أمان الحساب"
        />

        <!-- 🔹 2. Scrollable Forgot Password Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-6 text-right">

            <!-- Forgot Intro -->
            <x-mobile.auth.intro 
                title="هل نسيت كلمة المرور؟ 🔒"
                description="أدخل رقم هاتفك المسجل وسنرسل لك كود تحقق (OTP) لتتمكن من تعيين كلمة مرور جديدة لحسابك."
            />

            <!-- Forgot Form -->
            <form id="forgot-form" method="POST" action="/mobile/forgot-password" class="space-y-3.5" onsubmit="return false;">
                @csrf

                <!-- Phone Field -->
                <x-mobile.auth.phone-field 
                    id="forgot-phone-input"
                    name="phone"
                    value=""
                    label="رقم الهاتف المحمول المسجل *"
                    placeholder="010 1234 5678"
                />

                <!-- SMS Information Card -->
                <x-mobile.auth.forgot-password.sms-info-box />

                <!-- Actions Group (Submit, Return to Login) -->
                <x-mobile.auth.forgot-password.actions 
                    loginUrl="/mobile/login"
                    btnText="إرسال رمز التحقق"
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
    @vite(['resources/js/mobile/pages/forgotPasswordPage.js'])
    @endpush
</x-mobile.layout>
