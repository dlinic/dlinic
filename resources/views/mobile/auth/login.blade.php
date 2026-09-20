<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>تسجيل الدخول - الوصول لملفك الطبي ومواعيدك</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/auth-welcome"
            title="تسجيل الدخول"
            subtitle="الوصول لملفك الطبي ومواعيدك"
        />

        <!-- 🔹 2. Scrollable Login Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col justify-center space-y-6 text-right">

            <!-- Welcome Intro & Brand Greeting -->
            <div class="space-y-2">
                <x-mobile.auth.intro
                    title="تسجيل الدخول 👋"
                    description="أدخل بيانات حسابك للمتابعة والوصول لملفك الطبي ومواعيدك."
                />
            </div>

            <!-- Login Form -->
            <form id="login-form" method="POST" action="/mobile/login" class="space-y-4" onsubmit="return false;">
                @csrf

                <!-- Phone Field -->
                <x-mobile.auth.phone-field
                    id="login-phone-input"
                    name="phone"
                    value=""
                    label="رقم الهاتف المحمول *"
                    placeholder="01012345678"
                />

                <!-- Password Field -->
                <x-mobile.auth.password-field
                    id="login-password-input"
                    toggleBtnId="toggle-password-btn"
                    toggleIconId="password-visibility-icon"
                    name="password"
                    value=""
                    label="كلمة المرور *"
                    placeholder="••••••••"
                    forgotPasswordUrl="/mobile/forgot-password"
                />

                <!-- Remember Me Checkbox -->
                <div class="flex items-center justify-between pt-1 select-none">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox"
                               name="remember"
                               value="1"
                               checked
                               class="w-4 h-4 rounded-md text-clinic-primary focus:ring-clinic-primary border-clinic-border cursor-pointer">
                        <span class="text-xs font-bold text-clinic-text">تذكرني على هذا الجهاز</span>
                    </label>
                </div>
            </form>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="login-form"
            buttonId="login-submit-btn"
            buttonTextId="login-submit-text"
            buttonIconId="login-submit-icon"
            btnText="تسجيل الدخول"
            btnIcon="arrow_back"
            switchText="ليس لديك حساب بعد؟"
            switchActionText="إنشاء حساب جديد"
            switchActionUrl="/mobile/register"
            securityText="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/loginPage.js'])
    @endpush
</x-mobile.layout>
