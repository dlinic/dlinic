@props([
    'loginUrl' => '/mobile/login',
    'btnText' => 'المتابعة والتحقق من الهاتف (OTP)',
])

{{--
    ==============================================================================
    🌟 Patient Register Bottom Action & Login Switcher Component
    ==============================================================================
--}}
<div class="space-y-3 pt-2 select-none">
    <!-- Submit / Next Button -->
    <button type="submit"
            id="register-submit-btn"
            class="w-full py-3.5 px-4 rounded-2xl bg-gradient-to-r from-clinic-primary-hover via-clinic-primary to-clinic-accent hover:opacity-95 active:scale-[0.98] text-white font-black text-xs flex items-center justify-center gap-2 shadow-md shadow-clinic-primary/25 transition-all cursor-pointer">
        <span id="register-submit-icon" class="material-symbols-outlined text-[18px]" aria-hidden="true">verified_user</span>
        <span id="register-submit-text">{{ $btnText }}</span>
    </button>

    <!-- Already Have Account Link -->
    <div class="text-center pt-1">
        <p class="text-xs text-clinic-muted">
            لديك حساب بالفعل؟
            <a href="{{ $loginUrl }}" class="text-clinic-primary font-bold hover:underline mr-1 cursor-pointer">تسجيل الدخول</a>
        </p>
    </div>
</div>
