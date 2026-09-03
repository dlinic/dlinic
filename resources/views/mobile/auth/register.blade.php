<x-mobile.layout :hideBottomNav="true">
    <x-slot:title>إنشاء حساب مريض جديد - فتح ملف طبي</x-slot:title>

    <div class="h-full flex flex-col justify-between select-none relative overflow-hidden bg-clinic-bg">
        
        <!-- 🔹 1. Unified Master Pre-Auth Header -->
        <x-mobile.preauth-header 
            backUrl="/mobile/auth-welcome"
            title="إنشاء حساب مريض جديد"
            subtitle="فتح ملف طبي وسجل صحي"
        />

        <!-- 🔹 2. Scrollable Registration Form Content -->
        <div class="flex-1 w-full overflow-y-auto hide-scrollbar p-5 space-y-4 pb-6 text-right">
            
            <!-- Registration Intro -->
            <x-mobile.auth.intro 
                title="بيانات الملف الطبي والشخصي 🩺"
                description="أدخل بياناتك بدقة لربطها بملفك الصحي وكشوفات العيادة."
            />

            <form id="register-form" method="POST" action="/mobile/register" class="space-y-3.5" onsubmit="return false;">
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
                    placeholder="010 1234 5678"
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
                <x-mobile.auth.register.terms-check />

                <!-- 🔹 3. Actions Group (Submit, Switch to Login) -->
                <x-mobile.auth.register.bottom-action 
                    loginUrl="/mobile/login"
                    btnText="المتابعة والتحقق من الهاتف (OTP)"
                />
            </form>

        </div>

        <!-- 🔹 4. Pinned Bottom Security Trust Badge -->
        <div class="shrink-0 pb-3 pt-1 bg-clinic-bg/80 backdrop-blur-xs border-t border-clinic-border">
            <x-mobile.auth.security-badge 
                text="اتصال مشفر 256-bit بمعايير الأمان الطبية الدولية"
            />
        </div>

        <!-- 🔹 5. Medical Terms & Conditions Slide-up Drawer Modal -->
        <x-mobile.auth.register.terms-modal />

    </div>

    @push('scripts')
    @vite(['resources/js/mobile/pages/registerPage.js'])
    @endpush
</x-mobile.layout>
