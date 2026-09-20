<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>تعيين كلمة مرور جديدة - تأمين الحساب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/login-otp"
            title="تعيين كلمة مرور جديدة"
            subtitle="تأمين حسابك الطبي"
        />

        <!-- 🔹 2. Scrollable New Password Form Content (Centered Vertically) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 flex flex-col justify-center space-y-6 text-right">

            <!-- Intro Heading -->
            <div class="space-y-2 pt-1">
                <x-mobile.auth.intro
                    title="اختر كلمة مرور قوية 🛡️"
                    description="تأكد من اختيار كلمة مرور يصعب تخمينها لحماية ملفك الطبي وسجلاتك الصحية."
                />
            </div>

            <!-- Form -->
            <form id="new-password-form" method="POST" action="/mobile/new-password" class="space-y-4 pt-1" onsubmit="return false;">
                @csrf

                <!-- New Password Field -->
                <x-mobile.auth.password-field
                    id="new-password-input"
                    toggleBtnId="toggle-new-password-btn"
                    toggleIconId="new-password-icon"
                    name="password"
                    value=""
                    label="كلمة المرور الجديدة *"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    icon="lock"
                />

                <!-- Dynamic Strength Meter -->
                <x-mobile.auth.new-password.strength-meter/>

                <!-- Confirm Password Field -->
                <x-mobile.auth.password-field
                    id="confirm-password-input"
                    toggleBtnId="toggle-confirm-password-btn"
                    toggleIconId="confirm-password-icon"
                    name="password_confirmation"
                    value=""
                    label="تأكيد كلمة المرور الجديدة *"
                    placeholder="••••••••"
                    autocomplete="new-password"
                    icon="lock_clock"
                />
            </form>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="new-password-form"
            buttonId="new-password-submit-btn"
            buttonTextId="new-password-submit-text"
            buttonIconId="new-password-submit-icon"
            btnText="حفظ وتحديث كلمة المرور"
            btnIcon="check"
            switchText="تذكرت كلمة المرور القديمة؟"
            switchActionText="تسجيل الدخول"
            switchActionUrl="/mobile/login"
            securityText="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
        />

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/newPasswordPage.js'])
    @endpush
</x-mobile.layout>
