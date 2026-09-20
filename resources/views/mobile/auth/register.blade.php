<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>إنشاء حساب مريض جديد - فتح ملف طبي</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">

        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header
            backUrl="/mobile/auth-welcome"
            title="إنشاء حساب مريض جديد"
            subtitle="فتح ملف طبي وسجل صحي"
        />

        <!-- 🔹 2. Scrollable Registration Form Content (Natural Native Flow) -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar px-6 py-5 space-y-5 text-right">

            <!-- Registration Intro -->
            <div class="space-y-2 pt-1">
                <x-mobile.auth.intro
                    title="بيانات الملف الطبي والشخصي 🩺"
                    description="أدخل بياناتك بدقة لربطها بملفك الصحي وكشوفات العيادة."
                />
            </div>

            <form id="register-form" method="POST" action="/mobile/register" class="space-y-4 pt-1" onsubmit="return false;">
                @csrf

                <!-- Full Name Field -->
                <x-mobile.auth.register.name-field
                    name="name"
                    value=""
                    label="الاسم بالكامل (ثلاثي أو رباعي) *"
                    placeholder="مثال: محمد عبد الله محمود"
                />

                <!-- Phone Field -->
                <x-mobile.auth.phone-field
                    id="register-phone-input"
                    name="phone"
                    value=""
                    label="رقم الهاتف المحمول (لتلقي الـ OTP) *"
                    placeholder="01012345678"
                />

                <!-- Gender & Birth Date 2-Column Row -->
                <x-mobile.auth.register.gender-age-row
                    genderName="gender"
                    birthDateName="birth_date"
                    selectedGender="male"
                    defaultBirthDate="1995-05-15"
                />

                <!-- Password Field -->
                <x-mobile.auth.password-field
                    id="register-password-input"
                    toggleBtnId="toggle-register-password-btn"
                    toggleIconId="register-password-icon"
                    name="password"
                    value=""
                    label="كلمة المرور *"
                    placeholder="8 أحرف على الأقل تحتوي أرقام ورموز"
                    autocomplete="new-password"
                />

                <!-- Password Confirmation Field -->
                <x-mobile.auth.password-field
                    id="register-password-conf-input"
                    toggleBtnId="toggle-register-password-conf-btn"
                    toggleIconId="register-password-conf-icon"
                    name="password_confirmation"
                    value=""
                    label="تأكيد كلمة المرور *"
                    placeholder="أعد إدخال كلمة المرور للتأكيد"
                    autocomplete="new-password"
                />

                <!-- Terms & Medical Consent Checkbox -->
                <div class="pt-1">
                    <x-mobile.auth.register.terms-check/>
                </div>
            </form>

        </div>

        <!-- 🔹 3. Unified Sticky Action Bottom Bar (Identical to Gateway Pattern) -->
        <x-mobile.auth.sticky-bottom-action
            type="submit"
            formId="register-form"
            buttonId="register-submit-btn"
            buttonTextId="register-submit-text"
            buttonIconId="register-submit-icon"
            btnText="المتابعة والتحقق من الهاتف (OTP)"
            btnIcon="verified_user"
            switchText="لديك حساب بالفعل؟"
            switchActionText="تسجيل الدخول"
            switchActionUrl="/mobile/login"
            securityText="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
        />

        <!-- 🔹 4. Medical Terms & Conditions Slide-up Drawer Modal -->
        <x-mobile.auth.register.terms-modal/>

    </div>

    @push('scripts')
        @vite(['resources/js/mobile/pages/registerPage.js'])
    @endpush
</x-mobile.layout>
