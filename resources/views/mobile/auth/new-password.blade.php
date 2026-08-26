<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>تعيين كلمة مرور جديدة - تأمين الحساب</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/login-otp"
            title="تعيين كلمة مرور جديدة"
            subtitle="تأمين حسابك الطبي"
        />

        <!-- 🔹 2. Scrollable New Password Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-6 text-right">

            <!-- Intro Heading -->
            <x-mobile.auth.intro 
                title="اختر كلمة مرور قوية 🛡️"
                description="تأكد من اختيار كلمة مرور يصعب تخمينها لحماية ملفك الطبي وسجلاتك الصحية."
            />

            <!-- Form -->
            <form id="new-password-form" method="POST" action="/mobile/new-password" class="space-y-3.5" onsubmit="return false;">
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
                <x-mobile.auth.new-password.strength-meter />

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

                <!-- Submit Action -->
                <div class="space-y-3 pt-2 select-none">
                    <x-mobile.auth.submit-button 
                        id="new-password-submit-btn"
                        textId="new-password-submit-text"
                        iconId="new-password-submit-icon"
                        text="حفظ وتحديث كلمة المرور"
                        icon="check"
                    />
                </div>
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
    @vite(['resources/js/mobile/pages/newPasswordPage.js'])
    @endpush
</x-mobile.layout>
